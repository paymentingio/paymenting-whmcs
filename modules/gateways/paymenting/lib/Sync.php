<?php
/**
 * Paymenting for WHMCS — applies a Paymenting payment state to a WHMCS invoice.
 *
 * Shared by the signed webhook, the background re-check (AfterCronJob) and the invoice page,
 * so every path makes the same decision (Paymenting\Core\Decision, the same rules as the
 * WooCommerce plugin). WHMCS invoices have no "on hold" or "cancelled by gateway" states:
 * only "paid" changes the invoice; everything else is written to the Gateway Log, and an
 * expired invoice simply stays unpaid so the client can pay it again.
 *
 * @package Paymenting
 */

namespace Paymenting\Whmcs;

use Paymenting\Core\ApiException;
use Paymenting\Core\Client;
use Paymenting\Core\Decision;
use Paymenting\Core\Webhook;

class Sync
{
    const GATEWAY = 'paymenting';

    /**
     * @param array $params getGatewayVariables('paymenting')
     * @return Client
     */
    public static function client(array $params)
    {
        $version = defined('PAYMENTING_WHMCS_VERSION') ? PAYMENTING_WHMCS_VERSION : '1';
        $site = isset($params['systemurl']) ? $params['systemurl'] : '';

        return new Client(
            isset($params['gatewayUrl']) ? $params['gatewayUrl'] : '',
            isset($params['apiKey']) ? $params['apiKey'] : '',
            'Paymenting-WHMCS/' . $version . '; ' . $site
        );
    }

    /** Notes language from the module settings. */
    public static function locale(array $params)
    {
        return isset($params['notesLanguage']) && $params['notesLanguage'] === 'en' ? 'en' : 'fa';
    }

    /**
     * Finds the record a payment belongs to: its own id, then the parent of a repeat deposit,
     * then the invoice number (only if that invoice has a Paymenting payment).
     *
     * @param array $data
     * @return object|null
     */
    public static function findRecord(array $data)
    {
        foreach (array('payment_id', 'parent_payment_id') as $key) {
            if (!empty($data[$key]) && ($row = Store::byUuid($data[$key]))) {
                return $row;
            }
        }
        if (!empty($data['order_id']) && ctype_digit((string) $data['order_id'])) {
            return Store::currentForInvoice((int) $data['order_id']);
        }

        return null;
    }

    /**
     * Re-checks one record with the gateway.
     *
     * @return true|ApiException
     */
    public static function refresh($row, array $params)
    {
        try {
            $payment = self::client($params)->getPayment($row->uuid);
        } catch (ApiException $e) {
            Store::update($row->id, array('checked_at' => time()));
            return $e;
        }
        Store::update($row->id, array('checked_at' => time()));
        self::apply($row, Webhook::fromApi($payment), $params);

        return true;
    }

    /**
     * Applies a payment state (webhook body or Webhook::fromApi(API payment)).
     *
     * @param object $row    Record the payment belongs to (for a repeat deposit: its parent)
     * @param array  $data
     * @param array  $params Gateway variables
     */
    public static function apply($row, array $data, array $params)
    {
        $invoice = Store::invoice($row->invoice_id);
        if (!$invoice) {
            return;
        }
        $current = Store::currentForInvoice($row->invoice_id);
        $isPaid  = strcasecmp((string) $invoice->status, 'Paid') === 0;

        $decision = Decision::decide(array(
            'paid'              => $isPaid,
            'status'            => strcasecmp((string) $invoice->status, 'Cancelled') === 0 ? 'cancelled' : ($isPaid ? 'other' : 'pending'),
            'current_uuid'      => $current ? $current->uuid : '',
            'state'             => $row->state,
            'expected_amount'   => (float) $row->amount,
            'expected_currency' => $row->currency,
        ), $data, self::locale($params));

        if ($decision['state'] === null) {
            return; // nothing new
        }

        $uuid = isset($data['payment_id']) ? (string) $data['payment_id'] : $row->uuid;
        $log  = array('invoice' => $row->invoice_id, 'payment' => $uuid, 'status' => $decision['status']);
        foreach ($decision['notes'] as $i => $note) {
            $log['note' . ($i + 1)] = $note;
        }

        if ($decision['action'] === 'paid' && !$isPaid) {
            // The payment id is unique per payment, so it is the transaction id; WHMCS shows it on the invoice.
            if (!Store::transactionExists($uuid)) {
                addInvoicePayment($row->invoice_id, $uuid, $row->amount, 0, self::GATEWAY);
                logTransaction($params['name'], $log, 'Success');
            } else {
                logTransaction($params['name'], $log, 'Duplicate');
            }
        } else {
            logTransaction($params['name'], $log, ucfirst($decision['status'] !== '' ? $decision['status'] : 'Info'));
        }

        $fields = array('state' => $decision['state']);
        if ($decision['current'] && $decision['status'] !== '' && $uuid === $row->uuid) {
            $fields['status'] = $decision['status'];
        }
        foreach (array('tx_hash', 'crypto', 'received') as $k) {
            if (!empty($decision['details'][$k])) {
                $fields[$k] = (string) $decision['details'][$k];
            }
        }
        Store::update($row->id, $fields);
    }

    /**
     * Background re-check of open payments (WHMCS cron, every 5 minutes): the gateway pushes only
     * completion and late-payment notices, so expiry and partial payments are picked up here,
     * and so are payments whose webhook a firewall blocked.
     */
    public static function recheckOpen(array $params)
    {
        $checked = 0;
        foreach (Store::open(120) as $row) {
            if ($checked >= 40) {
                break;
            }
            $invoice = Store::invoice($row->invoice_id);
            if (!$invoice || strcasecmp((string) $invoice->status, 'Unpaid') !== 0 || !self::isDue($row)) {
                continue;
            }
            $result = self::refresh($row, $params);
            $checked++;
            if ($result instanceof ApiException && $result->isTemporary()) {
                break; // the gateway is down or refusing us — try again next run
            }
        }

        return $checked;
    }

    /** Re-check often while the invoice is fresh, then back off (as the WooCommerce plugin). */
    private static function isDue($row)
    {
        $age = time() - (int) $row->created_at;
        $nearExpiry = $row->expires_at && abs(time() - (int) $row->expires_at) < 3600;
        if ($age < 7200 || $nearExpiry) {
            $every = 240;
        } elseif ($age < 86400) {
            $every = 900;
        } else {
            $every = 3600;
        }

        return time() - (int) $row->checked_at >= $every;
    }
}
