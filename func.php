<?php

use Tygh\Enum\YesNo;
use Tygh\Enum\ObjectStatuses;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

/**
 * Hook function to register RetailPay payment processor
 *
 * @param array $processors List of payment processors
 * @return array Updated list of payment processors
 */
function fn_retailpay_get_payment_processors(&$processors)
{
    
    if (!is_array($processors)) {
        // Unexpected argument, just return
        $processors = [];
    }

    $processors['retailpay'] = array(
        'processor' => 'retailpay',
        'processor_script' => 'retailpay.php',
        'name' => 'retailpay',
        'description' => 'Accept payments via RetailPay ( A payment gateway ). Supports credit card payments, digital wallets, and bank transfers.',
        'admin_template' => 'retailpay.tpl',
        'callback' => 'N',
        'type' => 'P', // Payment processor
        'addon' => 'retailpay'
    );

    return $processors;
}

/**
 * Installs RetailPay payment processor.
 *
 * @return void
 */
function fn_retailpay_install()
{
    /** @var \Tygh\Database\Connection $db */
    $db = Tygh::$app['db'];

    // Check if already installed
    if (
        $db->getField(
            'SELECT type FROM ?:payment_processors WHERE processor_script = ?s',
            'retailpay.php'
        )
    ) {
        return;
    }

    // Insert processor
    $db->query(
        'INSERT INTO ?:payment_processors ?e',
        [
            'processor'          => 'retailpay',
            'processor_script'   => 'retailpay.php',
            'processor_template' => 'addons/retailpay/views/checkout/components/payments/retailpay.tpl',
            'admin_template'     => 'retailpay.tpl',
            'callback'           => YesNo::NO,
            'type'               => 'P',
            'addon'              => 'retailpay',
        ]
    );
}

/**
 * Uninstalls RetailPay processor and disables related payments.
 *
 * @return void
 */
function fn_retailpay_uninstall()
{
    /** @var \Tygh\Database\Connection $db */
    $db = Tygh::$app['db'];

    $processor_id = $db->getField(
        'SELECT processor_id FROM ?:payment_processors WHERE processor_script = ?s',
        'retailpay.php'
    );

    if (!$processor_id) {
        return;
    }

    // Delete processor record
    $db->query('DELETE FROM ?:payment_processors WHERE processor_id = ?i', $processor_id);

    // Disable and unlink payment methods using this processor
    $db->query(
        'UPDATE ?:payments SET ?u WHERE processor_id = ?i',
        [
            'processor_id'     => 0,
            'processor_params' => '',
            'status'           => ObjectStatuses::DISABLED,
        ],
        $processor_id
    );
}

/**
 * Send payment request to RetailPay API
 *
 * @param array $payment_data Payment data
 * @param array $processor_data Processor configuration
 * @return array Response from RetailPay
 */
function fn_retailpay_send_request($payment_data, $processor_data)
{
    $api_key = $processor_data['processor_params']['api_key'];
    $merchant_id = $processor_data['processor_params']['merchant_id'];
    $test_mode = $processor_data['processor_params']['test_mode'];
    $timeout = !empty($processor_data['processor_params']['timeout']) ? $processor_data['processor_params']['timeout'] : 30;
    
    // Determine API URL
    if (!empty($processor_data['processor_params']['api_url'])) {
        $api_url = $processor_data['processor_params']['api_url'];
    } else {
        if ($test_mode == 'Y') {
            $api_url = 'https://test-api.retailpay.com/v1';
        } else {
            $api_url = 'https://api.retailpay.com/v1';
        }
    }
    
    // Build signature
    $signature_data = $merchant_id . $payment_data['order_id'] . $payment_data['amount'] . $payment_data['currency'];
    $signature = hash_hmac('sha256', $signature_data, $api_key);
    
    $request_data = array_merge($payment_data, array(
        'merchant_id' => $merchant_id,
        'signature' => $signature,
        'timestamp' => time()
    ));
    
    // Prepare cURL request
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $api_url . '/payment');
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($request_data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
        'Content-Type: application/json',
        'Accept: application/json',
        'User-Agent: CS-Cart-RetailPay/1.0'
    ));
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    if ($error) {
        return array(
            'success' => false,
            'message' => 'cURL Error: ' . $error
        );
    }
    
    $response_data = json_decode($response, true);
    
    if ($http_code >= 200 && $http_code < 300) {
        return array(
            'success' => true,
            'data' => $response_data
        );
    } else {
        return array(
            'success' => false,
            'message' => isset($response_data['message']) ? $response_data['message'] : 'HTTP Error: ' . $http_code,
            'data' => $response_data
        );
    }
}

/**
 * Verify RetailPay signature
 *
 * @param array $data Received data
 * @param string $api_key API key
 * @return bool Signature is valid
 */
function fn_retailpay_verify_signature($data, $api_key)
{
    if (empty($data['signature']) || empty($data['merchant_id']) || empty($data['order_id'])) {
        return false;
    }
    
    $signature_data = $data['merchant_id'] . $data['order_id'] . $data['amount'] . $data['currency'];
    $expected_signature = hash_hmac('sha256', $signature_data, $api_key);
    
    return hash_equals($expected_signature, $data['signature']);
}

/**
 * Process RetailPay payment notification
 *
 * @param array $notification_data Notification data from RetailPay
 * @param array $processor_data Processor configuration
 * @return array Payment response
 */
function fn_retailpay_process_notification($notification_data, $processor_data)
{
    $api_key = $processor_data['processor_params']['api_key'];
    
    // Verify signature
    if (!fn_retailpay_verify_signature($notification_data, $api_key)) {
        return array(
            'order_status' => 'F',
            'reason_text' => __('invalid_signature')
        );
    }
    
    $pp_response = array();
    
    switch ($notification_data['status']) {
        case 'success':
            $pp_response['order_status'] = 'P'; // Paid
            $pp_response['reason_text'] = __('payment_status_success');
            break;
        case 'pending':
            $pp_response['order_status'] = 'O'; // Open
            $pp_response['reason_text'] = __('payment_status_pending');
            break;
        case 'failed':
        case 'declined':
            $pp_response['order_status'] = 'F'; // Failed
            $pp_response['reason_text'] = $notification_data['message'] ?? __('payment_status_failed');
            break;
        default:
            $pp_response['order_status'] = 'F';
            $pp_response['reason_text'] = __('unknown_payment_status');
    }
    
    if (!empty($notification_data['transaction_id'])) {
        $pp_response['transaction_id'] = $notification_data['transaction_id'];
    }
    
    return $pp_response;
}

/**
 * Get RetailPay payment status
 *
 * @param string $transaction_id Transaction ID
 * @param array $processor_data Processor configuration
 * @return array Status response
 */
function fn_retailpay_get_payment_status($transaction_id, $processor_data)
{
    $api_key = $processor_data['processor_params']['api_key'];
    $merchant_id = $processor_data['processor_params']['merchant_id'];
    $test_mode = $processor_data['processor_params']['test_mode'];
    
    // Determine API URL
    if (!empty($processor_data['processor_params']['api_url'])) {
        $api_url = $processor_data['processor_params']['api_url'];
    } else {
        if ($test_mode == 'Y') {
            $api_url = 'https://test-api.retailpay.com/v1';
        } else {
            $api_url = 'https://api.retailpay.com/v1';
        }
    }
    
    $signature_data = $merchant_id . $transaction_id;
    $signature = hash_hmac('sha256', $signature_data, $api_key);
    
    $request_data = array(
        'merchant_id' => $merchant_id,
        'transaction_id' => $transaction_id,
        'signature' => $signature,
        'timestamp' => time()
    );
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $api_url . '/payment/status');
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($request_data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
        'Content-Type: application/json',
        'Accept: application/json'
    ));
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($http_code >= 200 && $http_code < 300) {
        return json_decode($response, true);
    }
    
    return false;
}

/**
 * Log RetailPay debug information
 *
 * @param string $message Log message
 * @param array $data Additional data
 */
function fn_retailpay_log($message, $data = array())
{
    if (defined('DEVELOPMENT') && DEVELOPMENT) {
        fn_log_event('general', 'runtime', array(
            'message' => 'RetailPay: ' . $message,
            'data' => $data
        ));
    }
}
