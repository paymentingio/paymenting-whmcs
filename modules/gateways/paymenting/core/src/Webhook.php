<?php
/**
 * Webhook from the gateway.
 *
 * The gateway POSTs the payment as JSON and signs the exact body bytes:
 *   X-Gateway-Signature: hex( HMAC-SHA256( raw body, secret key sk_… ) )
 *   X-Gateway-Event:     payment.completed | payment.repeat | payment.late | payment.late_refunded
 *   X-Gateway-Resend:    1 when the merchant re-sent it by hand from the panel
 * (app/Jobs/SendMerchantWebhookJob.php). Only completion and the late/refund notices are pushed;
 * expiry and partial payments are learned by re-checking the payment (Client::getPayment).
 *
 * @package Paymenting
 */

namespace Paymenting\Core;

class Webhook
{
    /**
     * Whether the body was signed with this secret. Compare the raw body exactly as received.
     *
     * @param string $rawBody
     * @param string $signature Value of the X-Gateway-Signature header
     * @param string $secret    Secret key (sk_…)
     * @return bool
     */
    public static function verify($rawBody, $signature, $secret)
    {
        $signature = strtolower(trim((string) $signature));
        $secret    = trim((string) $secret);

        if ($rawBody === '' || $signature === '' || $secret === '') {
            return false;
        }

        return hash_equals(hash_hmac('sha256', (string) $rawBody, $secret), $signature);
    }

    /**
     * Decodes the body; fills "event" from the header when the body has none.
     *
     * @param string      $rawBody
     * @param string|null $eventHeader
     * @return array|null
     */
    public static function parse($rawBody, $eventHeader = null)
    {
        $data = json_decode((string) $rawBody, true);
        if (!is_array($data)) {
            return null;
        }
        if (empty($data['event']) && $eventHeader) {
            $data['event'] = (string) $eventHeader;
        }

        return $data;
    }

    /**
     * Payments made through payment links, donation pages or POS are not store orders.
     *
     * @param array $data
     * @return bool
     */
    public static function isStorePayment(array $data)
    {
        return !isset($data['source']) || $data['source'] === 'api';
    }

    /**
     * API payment object → webhook shape (payment_id instead of uuid).
     *
     * @param array $payment
     * @return array
     */
    public static function fromApi(array $payment)
    {
        $payment['payment_id'] = isset($payment['uuid']) ? $payment['uuid'] : '';

        return $payment;
    }

    /**
     * Header value from $_SERVER (X-Gateway-Signature → HTTP_X_GATEWAY_SIGNATURE).
     *
     * @param string $name
     * @return string
     */
    public static function header($name)
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));

        return isset($_SERVER[$key]) ? (string) $_SERVER[$key] : '';
    }
}
