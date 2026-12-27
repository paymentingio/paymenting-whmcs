<?php
/**
 * Paymenting for WHMCS — public endpoint.
 *
 *   POST action=pay (form on the invoice)  → creates the Paymenting payment and redirects to it
 *   POST JSON from the gateway (webhook)    → verifies X-Gateway-Signature, updates the invoice
 *
 * @package Paymenting
 */

require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../includes/gatewayfunctions.php';
require_once __DIR__ . '/../../../includes/invoicefunctions.php';
require_once __DIR__ . '/../paymenting/bootstrap.php';

use Paymenting\Core\ApiException;
use Paymenting\Core\I18n;
use Paymenting\Core\Webhook;
use Paymenting\Whmcs\Store;
use Paymenting\Whmcs\Sync;

$gatewayModuleName = 'paymenting';
$params = getGatewayVariables($gatewayModuleName);
if (empty($params['type'])) {
    http_response_code(404);
    die('Module Not Activated');
}
if (empty($params['systemurl'])) {
    $params['systemurl'] = (string) \WHMCS\Config\Setting::getValue('SystemURL');
}
$systemUrl = rtrim($params['systemurl'], '/');

// ── Pay button ─────────────────────────────────────────────────────────────
if (isset($_POST['action']) && $_POST['action'] === 'pay') {
    $invoiceId = isset($_POST['invoice_id']) ? (int) $_POST['invoice_id'] : 0;
    $token     = isset($_POST['token']) ? (string) $_POST['token'] : '';
    $expected  = hash_hmac('sha256', 'pay|' . $invoiceId, (string) $params['apiSecret']);
    $back      = $systemUrl . '/viewinvoice.php?id=' . $invoiceId;

    if ($invoiceId <= 0 || !hash_equals($expected, $token)) {
        paymenting_page('en', 'Invalid request.', $systemUrl . '/clientarea.php');
    }

    $invoice = localAPI('GetInvoice', array('invoiceid' => $invoiceId));
    if (!isset($invoice['result']) || $invoice['result'] !== 'success' || strcasecmp((string) $invoice['status'], 'Unpaid') !== 0) {
        header('Location: ' . $back);
        exit;
    }
    $client = localAPI('GetClientsDetails', array('clientid' => (int) $invoice['userid'], 'stats' => false));
    $details = isset($client['client']) && is_array($client['client']) ? $client['client'] : $client;
    $language = isset($details['language']) ? strtolower((string) $details['language']) : '';
    $locale   = strpos($language, 'farsi') !== false || strpos($language, 'persian') !== false ? 'fa' : 'en';
    $currency = isset($client['currency_code']) ? $client['currency_code'] : (isset($details['currency_code']) ? $details['currency_code'] : '');
    $amount   = round((float) $invoice['balance'], 2);

    if ($amount <= 0 || $currency === '') {
        header('Location: ' . $back);
        exit;
    }

    $pageLang = isset($params['pageLanguage']) ? (string) $params['pageLanguage'] : 'auto';
    if (!in_array($pageLang, array('fa', 'en', 'ar', 'tr'), true)) {
        $map = array('farsi' => 'fa', 'persian' => 'fa', 'english' => 'en', 'arabic' => 'ar', 'turkish' => 'tr');
        $pageLang = isset($map[$language]) ? $map[$language] : null;
    }
    $email = isset($details['email']) ? (string) $details['email'] : '';

    $payload = array(
        'amount'         => $amount,
        'currency'       => strtoupper($currency),
        'order_id'       => (string) $invoiceId,
        'customer_email' => filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null,
        'customer_name'  => trim((isset($details['firstname']) ? $details['firstname'] : '') . ' ' . (isset($details['lastname']) ? $details['lastname'] : '')),
        'description'    => 'Invoice #' . $invoiceId . (empty($params['companyname']) ? '' : ' - ' . $params['companyname']),
        'callback_url'   => $systemUrl . '/modules/gateways/callback/paymenting.php',
        'redirect_url'   => $back . '&paymenting=return',
        'expires_in'     => max(5, min(1440, (int) (isset($params['expiresIn']) ? $params['expiresIn'] : 60))),
        'crypto'         => isset($params['crypto']) ? trim((string) $params['crypto']) : null,
        'lang'           => $pageLang,
    );

    try {
        $payment = Sync::client($params)->createPayment($payload);
    } catch (ApiException $e) {
        logTransaction($params['name'], array('invoice' => $invoiceId, 'error' => $e->getErrorCode(), 'message' => $e->getMessage()), 'Error');
        paymenting_page($locale, I18n::apiError($e, $locale), $back);
    }

    if (empty($payment['uuid']) || empty($payment['payment_url'])) {
        paymenting_page($locale, I18n::t('err_unreachable', array(), $locale), $back);
    }

    $expires = !empty($payment['expires_at']) ? strtotime($payment['expires_at']) : false;
    Store::insert(array(
        'invoice_id' => $invoiceId,
        'uuid'       => (string) $payment['uuid'],
        'amount'     => $amount,
        'currency'   => strtoupper($currency),
        'status'     => isset($payment['status']) ? (string) $payment['status'] : 'awaiting',
        'pay_url'    => (string) $payment['payment_url'],
        'expires_at' => $expires ? $expires : time() + 3600,
    ));
    logTransaction($params['name'], array(
        'invoice' => $invoiceId,
        'note'    => I18n::t('invoice_created', array($payment['uuid'], $amount . ' ' . strtoupper($currency)), Sync::locale($params)),
    ), 'Invoice created');

    header('Location: ' . $payment['payment_url']);
    exit;
}

// ── Webhook ───────────────────────────────────────────────────────────────
$raw = (string) file_get_contents('php://input');
if ($raw === '') {
    paymenting_json(400, 'empty body');
}
if (!Webhook::verify($raw, Webhook::header('X-Gateway-Signature'), (string) $params['apiSecret'])) {
    logTransaction($params['name'], array('error' => 'invalid signature'), 'Hash Verification Failure');
    paymenting_json(401, 'invalid signature');
}
$data = Webhook::parse($raw, Webhook::header('X-Gateway-Event'));
if ($data === null) {
    paymenting_json(400, 'invalid json');
}
if (!Webhook::isStorePayment($data)) {
    paymenting_json(200, 'ignored');
}
$row = Sync::findRecord($data);
if (!$row) {
    logTransaction($params['name'], array('payment' => isset($data['payment_id']) ? $data['payment_id'] : '', 'order_id' => isset($data['order_id']) ? $data['order_id'] : ''), 'Invoice Not Found');
    paymenting_json(200, 'invoice not found');
}
Sync::apply($row, $data, $params);
paymenting_json(200, 'ok');

// ── Helpers ───────────────────────────────────────────────────────────────

function paymenting_json($code, $message)
{
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode(array('status' => $message));
    exit;
}

function paymenting_page($locale, $message, $backUrl)
{
    $rtl = $locale === 'fa';
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><html lang="' . ($rtl ? 'fa' : 'en') . '" dir="' . ($rtl ? 'rtl' : 'ltr') . '"><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width,initial-scale=1"><title>Paymenting</title>'
        . '<body style="font-family:Tahoma,Arial,sans-serif;background:#f3f5f8;display:grid;place-items:center;min-height:100vh;margin:0">'
        . '<div style="background:#fff;border-radius:14px;padding:28px;max-width:420px;box-shadow:0 2px 12px rgba(0,0,0,.06)">'
        . '<p style="margin:0 0 18px;line-height:1.9">' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</p>'
        . '<a href="' . htmlspecialchars($backUrl, ENT_QUOTES, 'UTF-8') . '" style="display:inline-block;background:#0D2350;color:#fff;padding:9px 18px;border-radius:8px;text-decoration:none">'
        . ($rtl ? 'بازگشت به فاکتور' : 'Back to the invoice') . '</a></div></body></html>';
    exit;
}
