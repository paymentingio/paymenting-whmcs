<?php
/**
 * Paymenting for WHMCS — hooks.
 *
 *  - AfterCronJob: re-checks open Paymenting payments (the gateway only pushes completion and
 *    late-payment notices; expiry and partial payments are learned here, and so are payments
 *    whose webhook a firewall blocked).
 *  - ClientAreaPageViewInvoice: when the client comes back to an unpaid invoice, its payment is
 *    checked right away (at most every 15 seconds), so a confirmed payment shows as paid.
 *
 * @package Paymenting
 */

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

add_hook('AfterCronJob', 1, function ($vars) {
    if (!function_exists('getGatewayVariables')) {
        require_once ROOTDIR . '/includes/gatewayfunctions.php';
    }
    require_once ROOTDIR . '/includes/invoicefunctions.php';
    require_once ROOTDIR . '/modules/gateways/paymenting/bootstrap.php';

    $params = getGatewayVariables('paymenting');
    if (empty($params['type']) || empty($params['apiKey'])) {
        return;
    }
    try {
        \Paymenting\Whmcs\Sync::recheckOpen($params);
    } catch (\Throwable $e) {
        logActivity('Paymenting re-check failed: ' . $e->getMessage());
    }
});

add_hook('ClientAreaPageViewInvoice', 1, function ($vars) {
    $invoiceId = isset($vars['invoiceid']) ? (int) $vars['invoiceid'] : 0;
    if ($invoiceId <= 0 || !isset($vars['status']) || strcasecmp((string) $vars['status'], 'Unpaid') !== 0) {
        return array();
    }
    if (!function_exists('getGatewayVariables')) {
        require_once ROOTDIR . '/includes/gatewayfunctions.php';
    }
    require_once ROOTDIR . '/includes/invoicefunctions.php';
    require_once ROOTDIR . '/modules/gateways/paymenting/bootstrap.php';

    $params = getGatewayVariables('paymenting');
    if (empty($params['type']) || empty($params['apiKey'])) {
        return array();
    }
    $row = \Paymenting\Whmcs\Store::currentForInvoice($invoiceId);
    if (!$row || in_array($row->status, array('completed', 'expired', 'failed', 'refunded'), true) || time() - (int) $row->checked_at < 15) {
        return array();
    }
    try {
        \Paymenting\Whmcs\Sync::refresh($row, $params);
        $invoice = \Paymenting\Whmcs\Store::invoice($invoiceId);
        if ($invoice && strcasecmp((string) $invoice->status, 'Paid') === 0) {
            // Reload so the client sees the invoice as paid.
            header('Location: viewinvoice.php?id=' . $invoiceId . '&paymentsuccess=true');
            exit;
        }
    } catch (\Throwable $e) {
        logActivity('Paymenting check failed for invoice ' . $invoiceId . ': ' . $e->getMessage());
    }

    return array();
});
