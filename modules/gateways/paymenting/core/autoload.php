<?php
/**
 * Loads the Paymenting core without Composer. Copied next to each integration's code.
 *
 * @package Paymenting
 */

if (!class_exists('Paymenting\Core\Client', false)) {
    foreach (array('ApiException', 'Client', 'Webhook', 'I18n', 'Decision') as $paymentingCoreClass) {
        require_once __DIR__ . '/src/' . $paymentingCoreClass . '.php';
    }
    unset($paymentingCoreClass);
}
