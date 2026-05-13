<?php

/***************************************************************************
 *                                                                          *
 *   (c) 2004-2025 CS-Cart Team                                             *
 *                                                                          *
 *   This is commercial software. Only users who have purchased a valid    *
 *   license and accepted the License Agreement may install and use this   *
 *   program.                                                               *
 *                                                                          *
 ***************************************************************************/

require_once dirname(dirname(__FILE__)) . '/vendor/autoload.php';

use Tygh\Tygh;

use Retailpay\Services\Cybersource;

if (!defined('BOOTSTRAP')) {
    die('Access denied');
}

if ($mode === 'place_order') {

    $request = $_REQUEST;
    
    $currentYear = (int) date('Y');
    $currentMonth = (int) date('n'); // Month without leading zero

    $expiryYear = (int) ($request['card']['expirationYear'] ?? 0);
    $expiryMonth = (int) ($request['card']['expirationMonth'] ?? 0);
    
    if ($expiryYear > 0 && $expiryYear < 100) {
        $expiryYear += 2000;
    }

    if ($expiryYear < $currentYear || ($expiryYear === $currentYear && $expiryMonth < $currentMonth)) {
        
        fn_set_notification('E', __('error'), 'You entered the expired card date.');
        return;
        
    }

    $order_info = fn_get_order_info($order_id);
    
    // Call Cybersource service    
    if (RETAIL_PAY_DEBUG == true) {
        echo '<pre>';
        print_r($order_info);
        echo '</pre>';
    }
    
    // Call Cybersource service    
    if (RETAIL_PAY_DEBUG == true) {
        echo '<pre>';
        print_r($_REQUEST);
        echo '</pre>';
    }

    $fullName = isset($request['user_data']['b_fullname']) ? $request['user_data']['b_fullname'] : $request['user_data']['fullname'];
    $nameParts = explode(' ', $fullName, 2);

    $firstName = $nameParts[0] ?? '';
    $lastName = $nameParts[1] ?? '';

    if (isset($request['user_data']['b_address'])) {
        $locality = $request['user_data']['b_address'] . ' - ' . $request['user_data']['b_zipcode'] . ', ' . $request['user_data']['b_city'];
    } else {
        $locality = $request['user_data']['s_address'] . ' - ' . $request['user_data']['s_zipcode'];
    }

    $orderCode = "RCS-".date('Y')."-".$order_id;
    $cybersourceRequest = [
        'clientReferenceInformation' => [
            'code' => $orderCode,
        ],
        'paymentInformation' => [
            'card' => $request['card']
        ],
        'orderInformation' => [
            'amountDetails' => [
                'totalAmount' => $order_info['total'],
                'currency' => 'AUD',
            ],
            'billTo' => [
                'firstName' => $firstName,
                'lastName' => $lastName,
                'postalCode' => $request['user_data']['b_zipcode'] ?? $request['user_data']['s_zipcode'],
                'phoneNumber' => $request['user_data']['b_phone'] ?? $request['user_data']['phone'],
                'country' => $request['user_data']['b_country'] ?? $request['user_data']['s_country'] ?? 'AU',
                'address1' => $request['user_data']['b_address'] ?? $request['user_data']['s_address'],
                'locality' => $locality,
                'email' => $request['user_data']['email'],
                'administrativeArea' => 'Unknown',
            ],
        ],
        'custInfo' => [
            'storefront_id' => $order_info['storefront_id'] ?? 0,
            'company_id' => $order_info['company_id'] ?? 1,
            'customer_id' => $order_info['user_id'] ?? 0,
            'order_id' => $order_id,
            'amount' => $order_info['total'],
        ],
    ];

    $cybersource = Cybersource::getInstance();
    $response = $cybersource->processPayment($cybersourceRequest);

    if (RETAIL_PAY_DEBUG == true) {
        echo '<pre>';
        print_r($response);
        echo '</pre>';
    }

    if ($response['success'] == true) {
        $pp_response['order_status'] = 'P';
        $pp_response['reason_text'] = __('payment_successful');
        $pp_response['transaction_id'] = $response['captureID'] ?? uniqid('txn_');
    } else {
        $pp_response['order_status'] = 'F';
        $pp_response['reason_text'] = $response['message'] ?? __('payment_failed');
    }

    if (RETAIL_PAY_DEBUG == true) {
        echo '<pre>';
        print_r($pp_response);
        echo '</pre>';
        die(__FILE__);
    }


    // Only proceed if the processor is correct
    if (fn_check_payment_script('retailpay.php', $order_id)) {
        fn_finish_payment($order_id, $pp_response);
        fn_order_placement_routines('route', $order_id);
    }
}
