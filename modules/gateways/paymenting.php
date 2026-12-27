<?php
/**
 * Paymenting — crypto payments for WHMCS (third-party gateway module).
 *
 * The client clicks "Pay with crypto" on the invoice, is sent to the Paymenting payment page
 * (USDT, TRX, BTC, …) and the invoice is marked paid by the signed webhook, the background
 * re-check (WHMCS cron) or when the client returns to the invoice.
 *
 * Files: modules/gateways/paymenting.php (this), modules/gateways/paymenting/ (library),
 * modules/gateways/callback/paymenting.php (pay + webhook), includes/hooks/paymenting.php (cron).
 *
 * @package Paymenting
 */

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

require_once __DIR__ . '/paymenting/bootstrap.php';

use Paymenting\Core\I18n;
use Paymenting\Whmcs\Store;

function paymenting_MetaData()
{
    return array(
        'DisplayName'                 => 'Paymenting (Crypto)',
        'APIVersion'                  => '1.1',
        'DisableLocalCreditCardInput' => true,
        'TokenisedStorage'            => false,
    );
}

function paymenting_config()
{
    return array(
        'FriendlyName' => array('Type' => 'System', 'Value' => 'Paymenting (Crypto / ارز دیجیتال)'),
        'apiKey' => array(
            'FriendlyName' => 'API key / کلید API',
            'Type'         => 'text',
            'Size'         => '50',
            'Description'  => 'pk_... — ' . I18n::t('set_keys_help', array(), 'en') . ' / ' . I18n::t('set_keys_help', array(), 'fa'),
        ),
        'apiSecret' => array(
            'FriendlyName' => 'Secret key / کلید محرمانه',
            'Type'         => 'password',
            'Size'         => '50',
            'Description'  => 'sk_... — checks that notifications really come from Paymenting / برای بررسی امضای اعلان‌ها',
        ),
        'gatewayUrl' => array(
            'FriendlyName' => 'Gateway URL / نشانی درگاه',
            'Type'         => 'text',
            'Size'         => '50',
            'Default'      => 'https://account.paymenting.io',
        ),
        'crypto' => array(
            'FriendlyName' => 'Cryptocurrency / ارز دیجیتال',
            'Type'         => 'text',
            'Size'         => '20',
            'Description'  => 'e.g. USDT-TRC20. Empty = the client chooses / خالی = انتخاب مشتری',
        ),
        'expiresIn' => array(
            'FriendlyName' => 'Payment window (minutes) / مهلت پرداخت (دقیقه)',
            'Type'         => 'text',
            'Size'         => '6',
            'Default'      => '60',
            'Description'  => '5-1440',
        ),
        'pageLanguage' => array(
            'FriendlyName' => 'Payment page language / زبان صفحهٔ پرداخت',
            'Type'         => 'dropdown',
            'Options'      => array('auto' => 'Client language / زبان مشتری', 'fa' => 'فارسی', 'en' => 'English', 'ar' => 'العربية', 'tr' => 'Türkçe'),
            'Default'      => 'auto',
        ),
        'notesLanguage' => array(
            'FriendlyName' => 'Log language / زبان گزارش',
            'Type'         => 'dropdown',
            'Options'      => array('fa' => 'فارسی', 'en' => 'English'),
            'Default'      => 'fa',
            'Description'  => 'Gateway Log notes / یادداشت‌های Gateway Log. ' . I18n::t('set_webhook_help', array(), 'en'),
        ),
    );
}

/**
 * "Pay" button on the invoice. Nothing is sent to the gateway until the client clicks it;
 * the form carries a signed token so only real invoices of this WHMCS can start a payment.
 */
function paymenting_link($params)
{
    $invoiceId = (int) $params['invoiceid'];
    $locale    = isset($params['clientdetails']['language']) && stripos((string) $params['clientdetails']['language'], 'farsi') !== false ? 'fa' : 'en';
    $url       = rtrim($params['systemurl'], '/') . '/modules/gateways/callback/paymenting.php';
    $token     = hash_hmac('sha256', 'pay|' . $invoiceId, (string) $params['apiSecret']);

    $notice = '';
    $row = Store::currentForInvoice($invoiceId);
    if ($row && in_array($row->status, array('confirming', 'late'), true)) {
        $notice = '<p style="margin:.5em 0">' . htmlspecialchars(I18n::t('status_confirming', array(), $locale), ENT_QUOTES, 'UTF-8') . '</p>';
    } elseif ($row && $row->status === 'underpaid') {
        $notice = '<p style="margin:.5em 0">' . htmlspecialchars(I18n::t('status_underpaid', array(), $locale), ENT_QUOTES, 'UTF-8') . '</p>';
    }

    return $notice
        . '<form method="post" action="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '">'
        . '<input type="hidden" name="action" value="pay">'
        . '<input type="hidden" name="invoice_id" value="' . $invoiceId . '">'
        . '<input type="hidden" name="token" value="' . $token . '">'
        . '<button type="submit" class="btn btn-success">' . htmlspecialchars($params['langpaynow'], ENT_QUOTES, 'UTF-8') . '</button>'
        . '</form>';
}
