<?php

if (!defined('BOOTSTRAP')) {
    die('Access denied');
}

define('RETAIL_PAY_DEBUG', false);

// RetailPay autoloader setup
spl_autoload_register(
    function ($class) {

        // Only autoload classes under the "Retailpay" namespace
        if (strpos($class, 'Retailpay\\') === 0) {

            $path = str_replace('\\', '/', substr($class, strlen('Retailpay\\')));
            $file = __DIR__ . '/' . $path . '.php';

            if (file_exists($file)) {
                require_once $file;
            }

        }

    }

);

// Register payment processor hook
fn_register_hooks('get_payment_processors');
