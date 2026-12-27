<?php
/**
 * Loads the Paymenting core and the WHMCS classes.
 *
 * @package Paymenting
 */

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

if (!defined('PAYMENTING_WHMCS_VERSION')) {
    define('PAYMENTING_WHMCS_VERSION', '1.0.0');
}

require_once __DIR__ . '/core/autoload.php';
require_once __DIR__ . '/lib/Store.php';
require_once __DIR__ . '/lib/Sync.php';
