<?php
/**
 * What a store should do with a payment state from the gateway — the same rules as the
 * WooCommerce plugin (class-cryptogate-order-sync.php), without any platform code, so every
 * integration makes the same decision for the same state.
 *
 * Input order context:
 *   paid              bool    the store already treats the order as paid
 *   status            string  pending | on_hold | cancelled | failed | other
 *   current_uuid      string  the order's current Paymenting payment id ('' if none yet)
 *   state             string  the last state key applied (to ignore repeats)
 *   expected_amount   float|null  amount sent to the gateway for this order
 *   expected_currency string|null
 *
 * Output:
 *   state   string|null  key to store; null = nothing new (same state reported twice)
 *   action  paid | hold | cancel | fail | none
 *           hold  = move to "on hold" when the order is pending / failed / cancelled, otherwise only note
 *           paid  = mark paid (the adapter must still be idempotent, e.g. by transaction id)
 *   notes   string[]  order notes, already translated
 *   tx      string    transaction hash ('' if none)
 *   current bool      whether the payment is the order's current one
 *   status  string    gateway status (store it when current)
 *   details array     tx_hash / crypto (invoice amount + symbol) / received, to show on the order
 *
 * @package Paymenting
 */

namespace Paymenting\Core;

class Decision
{
    const FINAL_STATUSES = array('completed', 'expired', 'failed', 'refunded');

    /**
     * @param array  $order  Order context (see above)
     * @param array  $data   Webhook body, or Webhook::fromApi(Client::getPayment())
     * @param string $locale fa | en
     * @return array
     */
    public static function decide(array $order, array $data, $locale = 'en')
    {
        $t = function ($key, array $args = array()) use ($locale) {
            return I18n::t($key, $args, $locale);
        };

        $status  = isset($data['status']) ? strtolower((string) $data['status']) : '';
        $event   = isset($data['event']) ? (string) $data['event'] : '';
        $uuid    = isset($data['payment_id']) ? (string) $data['payment_id'] : '';
        $current = isset($order['current_uuid']) ? (string) $order['current_uuid'] : '';
        $paid    = !empty($order['paid']);
        $ostatus = isset($order['status']) ? (string) $order['status'] : 'other';
        $tx      = !empty($data['tx_hash']) ? (string) $data['tx_hash'] : '';

        $out = array(
            'state' => null, 'action' => 'none', 'notes' => array(), 'tx' => $tx,
            'current' => $current === '' || $current === $uuid, 'status' => $status, 'details' => array(),
        );

        // A new deposit to the address of an invoice that had already finished.
        if (!empty($data['parent_payment_id'])) {
            return self::child($out, $order, $data, $event, $status, $t);
        }

        if ($event === 'payment.late_refunded') {
            $out['state'] = 'refund|' . $uuid;
            if ($out['state'] === (isset($order['state']) ? $order['state'] : '')) {
                $out['state'] = null;
                return $out;
            }
            $out['notes'][] = self::refundNote($data, $t);
            return $out;
        }

        $received = self::received($data);
        $state    = $status . '|' . $uuid . '|' . $received;
        if ($state === (isset($order['state']) ? (string) $order['state'] : '')) {
            return $out; // the same state reported twice changes nothing
        }
        $out['state'] = $state;
        $isCurrent = $out['current'];

        if ($paid) {
            if ($status === 'completed' && !$isCurrent) {
                $out['notes'][] = $t('double_paid', array(self::cryptoAmount($data), $uuid));
            }
            return $out;
        }

        if ($isCurrent || $status === 'completed') {
            $out['details'] = array(
                'tx_hash'  => $tx,
                'crypto'   => !empty($data['crypto_symbol']) ? self::invoiceCrypto($data) : '',
                'received' => (float) $received > 0 ? $received : '',
            );
        }

        switch ($status) {
            case 'completed':
                if (!self::amountMatches($order, $data)) {
                    $out['action']  = 'hold';
                    $out['notes'][] = $t('amount_mismatch', array(self::fiat($data), self::expectedLabel($order)));
                    break;
                }
                $out['action']  = 'paid';
                $out['notes'][] = $t('confirmed', array(self::cryptoAmount($data), $tx !== '' ? $tx : '-'));
                if (self::wasUnderpaid($data)) {
                    $out['notes'][] = $t('underpaid_accepted', array(self::cryptoAmount($data), self::invoiceCrypto($data)));
                }
                if (!empty($data['was_late'])) {
                    $out['notes'][] = self::lateAcceptedNote($data, $t);
                }
                break;

            case 'confirming':
                if ($isCurrent) {
                    $out['action']  = 'hold';
                    $out['notes'][] = $t('confirming', array(self::cryptoAmount($data)));
                }
                break;

            case 'underpaid':
                $out['action']  = $isCurrent ? 'hold' : 'none';
                $out['notes'][] = $t('underpaid', array(self::cryptoAmount($data), self::invoiceCrypto($data)));
                break;

            case 'late':
                $out['action']  = 'hold';
                $out['notes'][] = $t('late', array(self::cryptoAmount($data)));
                break;

            case 'expired':
                if (!$isCurrent) {
                    break;
                }
                if ((float) $received > 0) {
                    $out['action']  = 'hold';
                    $out['notes'][] = $t('expired_partial', array(self::cryptoAmount($data)));
                } elseif (in_array($ostatus, array('pending', 'on_hold'), true)) {
                    $out['action']  = 'cancel';
                    $out['notes'][] = $t('expired');
                }
                break;

            case 'failed':
                if ($isCurrent && in_array($ostatus, array('pending', 'on_hold'), true)) {
                    $out['action']  = 'fail';
                    $out['notes'][] = $t('failed');
                }
                break;

            case 'refunded':
                $out['notes'][] = $t('refunded');
                if ($isCurrent && in_array($ostatus, array('pending', 'on_hold'), true)) {
                    $out['action'] = 'cancel';
                }
                break;

            default:
                // pending / awaiting: the customer has not paid yet.
                break;
        }

        return $out;
    }

    /** Repeat deposit to a finished invoice's address. */
    private static function child(array $out, array $order, array $data, $event, $status, $t)
    {
        $uuid  = isset($data['payment_id']) ? (string) $data['payment_id'] : '-';
        $state = 'child|' . $uuid . '|' . $status . '|' . $event;
        if ($state === (isset($order['state']) ? (string) $order['state'] : '')) {
            return $out;
        }
        $out['state']   = $state;
        $out['current'] = false;
        $amount = self::cryptoAmount($data);
        $kind   = isset($data['deposit_kind']) ? (string) $data['deposit_kind'] : '';

        if ($event === 'payment.late_refunded') {
            $out['notes'][] = self::refundNote($data, $t);
        } elseif ($status === 'late') {
            $out['notes'][] = $t('child_late', array($amount, $uuid));
        } elseif ($status !== 'completed') {
            $out['notes'][] = $t('child_status', array($status, $amount));
        } elseif ($kind === 'late' && empty($order['paid'])) {
            $out['action']  = 'paid';
            $out['notes'][] = self::lateAcceptedNote($data, $t);
        } else {
            $out['notes'][] = $t('child_repeat', array($amount, $out['tx'] !== '' ? $out['tx'] : '-'));
        }

        return $out;
    }

    /** Paid fiat amount covers the order (0.1% / 0.01 tolerance), in the same currency. */
    public static function amountMatches(array $order, array $data)
    {
        if (!isset($data['amount'], $data['currency']) || !is_numeric($data['amount'])) {
            return true; // nothing to compare against
        }
        if (!isset($order['expected_amount'], $order['expected_currency']) || $order['expected_amount'] === null) {
            return true;
        }
        $expected = (float) $order['expected_amount'];
        if (strtoupper((string) $data['currency']) !== strtoupper((string) $order['expected_currency'])) {
            return false;
        }

        return (float) $data['amount'] + max(0.01, $expected * 0.001) >= $expected;
    }

    private static function wasUnderpaid(array $data)
    {
        if (!empty($data['was_underpaid'])) {
            return true;
        }
        $received = (float) self::received($data);
        $invoice  = isset($data['amount_crypto']) ? (float) $data['amount_crypto'] : 0.0;

        return $received > 0 && $invoice > 0 && $received < $invoice * 0.999;
    }

    private static function received(array $data)
    {
        return isset($data['amount_received']) && is_numeric($data['amount_received']) ? self::number($data['amount_received']) : '0';
    }

    /** Received amount with symbol (the invoice amount when nothing arrived yet). */
    public static function cryptoAmount(array $data)
    {
        $received = self::received($data);
        if ((float) $received <= 0) {
            return self::invoiceCrypto($data);
        }

        return trim($received . ' ' . (isset($data['crypto_symbol']) ? $data['crypto_symbol'] : ''));
    }

    public static function invoiceCrypto(array $data)
    {
        $amount = isset($data['amount_crypto']) && is_numeric($data['amount_crypto']) ? self::number($data['amount_crypto']) : '-';

        return trim($amount . ' ' . (isset($data['crypto_symbol']) ? $data['crypto_symbol'] : ''));
    }

    private static function fiat(array $data)
    {
        return trim((isset($data['amount']) ? (float) $data['amount'] : '-') . ' ' . (isset($data['currency']) ? $data['currency'] : ''));
    }

    private static function expectedLabel(array $order)
    {
        return isset($order['expected_amount']) && $order['expected_amount'] !== null
            ? $order['expected_amount'] . ' ' . (isset($order['expected_currency']) ? $order['expected_currency'] : '')
            : '-';
    }

    /** "12.50000000" → "12.5" */
    public static function number($value)
    {
        $text = (string) $value;
        if (stripos($text, 'e') !== false) {
            $text = sprintf('%.10F', (float) $value);
        }

        return strpos($text, '.') !== false ? rtrim(rtrim($text, '0'), '.') : $text;
    }

    private static function lateAcceptedNote(array $data, $t)
    {
        $late = isset($data['late']) && is_array($data['late']) ? $data['late'] : array();
        $fiat = isset($late['fiat_value']) && is_numeric($late['fiat_value']) ? (float) $late['fiat_value'] : null;
        if ($fiat === null) {
            return $t('late_accepted_unknown');
        }
        $invoice  = isset($data['amount']) && is_numeric($data['amount']) ? (float) $data['amount'] : 0.0;
        $currency = isset($data['currency']) ? (string) $data['currency'] : '';
        $share    = $invoice > 0 ? number_format($fiat / $invoice * 100, 1) . '%' : '?';
        $rate     = isset($late['accept_rate_usd']) ? (string) $late['accept_rate_usd'] : '-';
        $by       = isset($late['accepted_by']) && $late['accepted_by'] !== '' ? (string) $late['accepted_by'] : '-';

        return $t('late_accepted', array(number_format($fiat, 2), $currency, $share, $rate, $by));
    }

    private static function refundNote(array $data, $t)
    {
        $refund = isset($data['refund']) && is_array($data['refund']) ? $data['refund'] : array();
        $symbol = isset($data['crypto_symbol']) ? (string) $data['crypto_symbol'] : '';

        return $t('late_refunded', array(
            isset($refund['amount']) ? trim(self::number($refund['amount']) . ' ' . $symbol) : self::cryptoAmount($data),
            isset($refund['to_address']) ? (string) $refund['to_address'] : '-',
            isset($refund['status']) ? (string) $refund['status'] : '-',
        ));
    }
}
