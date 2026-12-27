<?php
/**
 * Paymenting gateway API client — shared by every Paymenting integration
 * (WHMCS, OpenCart, PrestaShop, XenForo). Plain PHP 7.2+, cURL only.
 *
 * The same file ships in every integration and is generated there on each release:
 * edit the shared core, never a copy.
 *
 * @package Paymenting
 */

namespace Paymenting\Core;

class Client
{
    const DEFAULT_URL = 'https://account.paymenting.io';

    /** @var string */
    private $baseUrl;
    /** @var string */
    private $apiKey;
    /** @var string */
    private $userAgent;
    /** @var int */
    private $timeout;

    /**
     * @param string $baseUrl   Gateway URL, e.g. https://account.paymenting.io
     * @param string $apiKey    Public key (pk_…); may be empty for the public endpoints
     * @param string $userAgent e.g. "Paymenting-WHMCS/1.0.0; https://shop.example"
     * @param int    $timeout   Seconds
     */
    public function __construct($baseUrl, $apiKey, $userAgent = 'Paymenting-PHP', $timeout = 30)
    {
        $baseUrl = trim((string) $baseUrl);
        $this->baseUrl   = rtrim($baseUrl !== '' ? $baseUrl : self::DEFAULT_URL, '/');
        $this->apiKey    = trim((string) $apiKey);
        $this->userAgent = (string) $userAgent;
        $this->timeout   = (int) $timeout;
    }

    /**
     * Creates a payment (invoice). The same open order_id + amount + currency returns the
     * existing payment instead of a new one.
     *
     * Fields: amount, currency, crypto, order_id, customer_email, customer_name, description,
     * callback_url, redirect_url, expires_in (5–1440 minutes), lang.
     *
     * @param array $payload
     * @return array Payment: uuid, status, payment_url, expires_at, amount, currency, …
     * @throws ApiException
     */
    public function createPayment(array $payload)
    {
        $payload = array_filter($payload, function ($v) {
            return $v !== null && $v !== '';
        });

        try {
            return $this->request('POST', '/api/v1/payments', $payload);
        } catch (ApiException $e) {
            // The payment page language may be switched off on the gateway: try again without it.
            $validation = $e->getValidation();
            if (isset($payload['lang']) && $e->getErrorCode() === 'VALIDATION_ERROR' && isset($validation['lang'])) {
                unset($payload['lang']);
                return $this->request('POST', '/api/v1/payments', $payload);
            }
            throw $e;
        }
    }

    /**
     * @param string $uuid
     * @return array
     * @throws ApiException
     */
    public function getPayment($uuid)
    {
        return $this->request('GET', '/api/v1/payments/' . rawurlencode((string) $uuid));
    }

    /**
     * Checks the keys; returns the site the key belongs to.
     *
     * @return array
     * @throws ApiException
     */
    public function ping()
    {
        return $this->request('GET', '/api/v1/ping');
    }

    /**
     * Cryptocurrencies enabled on the gateway (public).
     *
     * @return array
     * @throws ApiException
     */
    public function currencies()
    {
        return $this->request('GET', '/api/v1/currencies', null, false);
    }

    /**
     * Store (fiat) currencies the gateway accepts (public).
     *
     * @return array
     * @throws ApiException
     */
    public function fiatCurrencies()
    {
        return $this->request('GET', '/api/v1/fiat-currencies', null, false);
    }

    /**
     * @param string     $method
     * @param string     $path
     * @param array|null $body
     * @param bool       $auth
     * @return array
     * @throws ApiException
     */
    private function request($method, $path, $body = null, $auth = true)
    {
        if ($auth && $this->apiKey === '') {
            throw new ApiException('NO_KEY', 'The API key is not set.');
        }
        if (!function_exists('curl_init')) {
            throw new ApiException('NO_CURL', 'The PHP cURL extension is required.');
        }

        $headers = array('Accept: application/json', 'Content-Type: application/json');
        if ($auth) {
            $headers[] = 'X-API-Key: ' . $this->apiKey;
        }

        $ch = curl_init($this->baseUrl . $path);
        curl_setopt_array($ch, array(
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $this->timeout,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_USERAGENT      => $this->userAgent,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ));
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
        }

        $raw    = curl_exec($ch);
        $errno  = curl_errno($ch);
        $error  = curl_error($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($errno || $raw === false) {
            throw new ApiException('NETWORK', 'Could not reach the gateway: ' . $error);
        }

        $parsed = json_decode((string) $raw, true);
        if (!is_array($parsed)) {
            throw new ApiException('BAD_RESPONSE', 'The gateway response could not be read (HTTP ' . $status . ').', $status);
        }

        // Maintenance: show the gateway's own message.
        if ($status === 503 || (isset($parsed['error']['code']) && $parsed['error']['code'] === 'MAINTENANCE')) {
            $message = isset($parsed['error']['message']) ? $parsed['error']['message'] : 'The payment gateway is temporarily unavailable.';
            if (!empty($parsed['maintenance']['until'])) {
                $message .= ' (' . $parsed['maintenance']['until'] . ')';
            }
            throw new ApiException('MAINTENANCE', $message, $status);
        }

        if ($status >= 400 || empty($parsed['success'])) {
            $message = isset($parsed['error']['message']) ? $parsed['error']['message'] : 'Unknown error from the gateway.';
            $validation = isset($parsed['validation']) && is_array($parsed['validation']) ? $parsed['validation'] : array();
            if ($validation) {
                $details = array();
                foreach ($validation as $field => $errors) {
                    $details[] = $field . ': ' . implode(' ', (array) $errors);
                }
                $message .= ' (' . implode(' | ', $details) . ')';
            }
            $code = isset($parsed['error']['code']) ? (string) $parsed['error']['code'] : 'ERROR';
            throw new ApiException($code, $message, $status, $validation);
        }

        return isset($parsed['data']) && is_array($parsed['data']) ? $parsed['data'] : array();
    }
}
