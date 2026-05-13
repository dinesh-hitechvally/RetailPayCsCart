<?php

namespace Retailpay\Services;

use \CyberSource\ApiClient;
use \Cybersource\ApiException;
use \CyberSource\Api\RefundApi;
use \CyberSource\Api\CaptureApi;
use \CyberSource\Api\PaymentsApi;
use \CyberSource\ObjectSerializer;
use \CyberSource\Model\RefundPaymentRequest;
use \CyberSource\Model\CreatePaymentRequest;
use \CyberSource\Model\CapturePaymentRequest;
use \CyberSource\Model\Ptsv2paymentsOrderInformation;
use \CyberSource\Model\Ptsv2paymentsPaymentInformation;
use \CyberSource\Model\Ptsv2paymentsProcessingInformation;
use \CyberSource\Model\Ptsv2paymentsPaymentInformationCard;
use \CyberSource\Model\Ptsv2paymentsOrderInformationBillTo;
use \CyberSource\Model\Ptsv2paymentsClientReferenceInformation;
use \CyberSource\Model\Ptsv2paymentsidrefundsClientReferenceInformation;
use \CyberSource\Model\Ptsv2paymentsOrderInformationAmountDetails;

use Retailpay\Services\CybersourceConfiguration;
use Exception;

class Cybersource
{
    /** @var Cybersource|null Singleton instance */
    private static $instance = null;

    /** @var \CyberSource\ApiClient|null API client instance */
    private $apiClient = null;

    /**
     * Private constructor to prevent direct instantiation
     */
    private function __construct() {}

    /**
     * Prevent cloning of the object
     */
    private function __clone() {}

    /**
     * Get the singleton instance of Cybersource
     *
     * @return Cybersource
     */
    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }


    /**
     * Get or initialize the CyberSource API client
     *
     * @return \CyberSource\ApiClient
     */
    private function getApiClient(): ApiClient|null
    {
        if ($this->apiClient instanceof ApiClient) {
            return $this->apiClient;
        }

        $commonElement = new CybersourceConfiguration();
        $config = $commonElement->ConnectionHost();
        $merchantConfig = $commonElement->merchantConfigObject();

        $this->apiClient = new ApiClient($config, $merchantConfig);

        return $this->apiClient;
    }

    /**
     * Capture payment by authorizing and then capturing it
     *
     * @param array $order
     * @return array
     */
    private function capturePayment(array $order): array
    {
        $apiClient = $this->getApiClient();
        $apiInstance = new PaymentsApi($apiClient);

        $requestObj = $this->buildPaymentRequest($order);

        $requestJson = ObjectSerializer::sanitizeForSerialization($requestObj);

        if (RETAIL_PAY_DEBUG == true) {
            echo '<pre>';
            print_r($requestJson);
            echo '</pre>';
        }

        $custInfo = $order['custInfo'] ?? [];

        try {
            $apiResponse = $apiInstance->createPayment($requestObj);
            $responseObject = $apiResponse[0];
            $status = $responseObject->getStatus();
            $paymentId = $responseObject->getId();

            $responseArray = ObjectSerializer::sanitizeForSerialization($apiResponse[0]);
            $data = [
                'storefront_id' => $custInfo['storefront_id'] ?? null,
                'company_id' => $custInfo['company_id'] ?? null,
                'customer_id' => $custInfo['customer_id'] ?? null,
                'order_id' => $custInfo['order_id'] ?? null,
                'amount' => $custInfo['amount'],
                'paymentID' => $paymentId,
                'body' => json_encode($responseArray),
                'status' => $apiResponse[1],
                'header' => json_encode($apiResponse[2]),
            ];
            if (RETAIL_PAY_DEBUG == true) {
                echo '<pre>';
                print_r($data);
                echo '</pre>';
            }
            // Log successful authorization
            db_query("INSERT INTO ?:cybersource_authorize_details ?e", $data);

            if ($status === 'AUTHORIZED') {
                return $this->captureAuthorizedPayment($paymentId, $order);
            }

            return [
                'success' => false,
                'message' => 'Payment authorization failed.',
                'status' => $status,
            ];
        } catch (ApiException $e) {

            $this->saveAuthorizeException($e, $custInfo);

            return $this->handleApiException($e);
        }
    }

    private function getCaptureDetails($captureID)
    {

        $apiClient = $this->getApiClient();

        try {
            // This will use the SDK’s signature generation and HTTP client
            $response = $apiClient->callApi("/pts/v2/captures/{$captureID}", 'GET', [], [], []);
            return $response[0]; // API returns [data, statusCode, headers]
        } catch (Exception $e) {
            return [
                'code' => $e->getCode(),
                'message' => $e->getMessage(),

            ];
        }
    }

    /**
     * Capture an already authorized payment
     *
     * @param string $paymentId
     * @param array $order
     * @return array
     */
    private function captureAuthorizedPayment(string $paymentId, array $order): array
    {
        $apiClient = $this->getApiClient();
        $captureApi = new CaptureApi($apiClient);

        $captureRequest = new CapturePaymentRequest([
            'clientReferenceInformation' => new Ptsv2paymentsClientReferenceInformation($order['clientReferenceInformation'] ?? []),
            'orderInformation' => new Ptsv2paymentsOrderInformation([
                'amountDetails' => new Ptsv2paymentsOrderInformationAmountDetails($order['orderInformation']['amountDetails'] ?? []),
            ]),
        ]);

        $custInfo = $order['custInfo'] ?? [];

        

        try {

            $captureResponse = $captureApi->capturePayment($captureRequest, $paymentId);
            $captureStatus = $captureResponse[0]->getStatus();
            $captureID = $captureResponse[0]->getId();

            $responseArray = ObjectSerializer::sanitizeForSerialization($captureResponse[0]);
            $data = [
                'storefront_id' => $custInfo['storefront_id'] ?? null,
                'company_id' => $custInfo['company_id'] ?? null,
                'customer_id' => $custInfo['customer_id'] ?? null,
                'order_id' => $custInfo['order_id'] ?? null,
                'amount' => $custInfo['amount'],
                'captureID' => $captureID,
                'paymentID' => $paymentId,
                'body' => json_encode($responseArray),
                'status' => $captureResponse[1],
                'header' => json_encode($captureResponse[2]),
            ];

            if (RETAIL_PAY_DEBUG == true) {
                echo '<pre>';
                print_r($data);
                echo '</pre>';
            }

            // Log successful capture
            db_query("INSERT INTO ?:cybersource_capture_details ?e", $data);

            return [
                'success' => in_array($captureStatus, ['PENDING', 'COMPLETED']),
                'status' => $captureStatus,
                'message' => $captureStatus === 'COMPLETED' ? 'Payment captured successfully.' : 'Payment capture is pending.',
                'paymentID' => $paymentId,
                'captureID' => $captureID,
                'referenceNumber' => $captureID,
                //'getCapture' => $this->getCaptureDetails($captureID),
            ];
        } catch (ApiException $e) {

            $this->saveCaptureException($e, $custInfo);
            return $this->handleApiException($e);
            
        }
    }

    /**
     * Build the payment request object
     *
     * @param array $order
     * @return \CyberSource\Model\CreatePaymentRequest
     */
    private function buildPaymentRequest(array $order): CreatePaymentRequest
    {

        if (RETAIL_PAY_DEBUG == true) {
            echo '<pre>';
            print_r($order);
            echo '</pre>';
        }

        return new CreatePaymentRequest([
            'clientReferenceInformation' => new Ptsv2paymentsClientReferenceInformation($order['clientReferenceInformation'] ?? []),
            'processingInformation' => new Ptsv2paymentsProcessingInformation(['capture' => false]),
            'paymentInformation' => new Ptsv2paymentsPaymentInformation([
                'card' => new Ptsv2paymentsPaymentInformationCard($order['paymentInformation']['card'] ?? []),
            ]),
            'orderInformation' => new Ptsv2paymentsOrderInformation([
                'billTo' => new Ptsv2paymentsOrderInformationBillTo($order['orderInformation']['billTo'] ?? []),
                'amountDetails' => new Ptsv2paymentsOrderInformationAmountDetails($order['orderInformation']['amountDetails'] ?? []),
            ]),
        ]);
    }

    /**
     * Handle API exceptions
     *
     * @param \Cybersource\ApiException $e
     * @return array
     */
    private function handleApiException(ApiException $e): array
    {

        return [
            'success' => false,
            'isException' => true,
            'message' => $e->getResponseBody()->message ?? $e->getMessage(),
            'code' => $e->getCode(),
            'data' => $e->getResponseBody(),
        ];
    }
    
    private function safeJsonEncode($data)
    {
        try {
            return json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (\Throwable $e) {
            return json_encode([
                'error' => 'json_encode_failed',
                'message' => $e->getMessage()
            ]);
        }
    }


    /**
     * Save Authorize API exceptions
     *
     * @param \Cybersource\ApiException $e
     * @return array
     */
    private function saveAuthorizeException(ApiException $e, $custInfo)
    {
        
        $responseBody = $e->getResponseBody();
        $responseHeaders = $e->getResponseHeaders();
    
        $data = [
            'storefront_id'  => $custInfo['storefront_id'] ?? null,
            'company_id'  => $custInfo['company_id'] ?? null,
            'customer_id'  => $custInfo['customer_id'] ?? null,
            'order_id'  => $custInfo['order_id'] ?? null,
            'amount'     => $custInfo['amount'] ?? null,
            'paymentID'  => $custInfo['paymentID'] ?? null,
    
            'status'     => $e->getCode(),
    
            'body' => $this->safeJsonEncode($responseBody),
            'header' => $this->safeJsonEncode($responseHeaders),
        ];
    
        if (defined('RETAIL_PAY_DEBUG') && RETAIL_PAY_DEBUG) {
            echo '<pre>';
            print_r($data);
            echo '</pre>';
        }
    
        // Log to authorize details table
        db_query("INSERT INTO ?:cybersource_authorize_details ?e", $data);
        
        // Also log to error log table
        $this->logError(
            $custInfo['storefront_id'] ?? null,
            $custInfo['company_id'] ?? null,
            $custInfo['customer_id'] ?? null,
            $custInfo['order_id'] ?? null,
            $e->getCode(),
            'Authorization Exception',
            $e->getMessage(),
            $this->safeJsonEncode($responseBody)
        );
        
    }


    /**
     * Save Capture API exceptions
     *
     * @param \Cybersource\ApiException $e
     * @return array
     */
    private function saveCaptureException(ApiException $e, $custInfo)
    {

        $data = [
            'storefront_id' => $custInfo['storefront_id'] ?? null,
            'company_id' => $custInfo['company_id'] ?? null,
            'customer_id' => $custInfo['customer_id'] ?? null,
            'order_id' => $custInfo['order_id'] ?? null,
            'amount' => $custInfo['amount'],
            'captureID' => null,
            'paymentID' => null,
            'body' => json_encode($e->getResponseBody()),
            'status' => $e->getCode(),
            'header' => json_encode($e->getResponseHeaders()),
        ];

        // Log capture exception
        db_query("INSERT INTO ?:cybersource_capture_details ?e", $data);
        
        // Also log to error log table
        $this->logError(
            $custInfo['storefront_id'] ?? null,
            $custInfo['company_id'] ?? null,
            $custInfo['customer_id'] ?? null,
            $custInfo['order_id'] ?? null,
            $e->getCode(),
            'Capture Exception',
            $e->getMessage(),
            $this->safeJsonEncode($e->getResponseBody())
        );

    }

    /**
     * Save Refund API exceptions
     *
     * @param \Cybersource\ApiException $e
     * @return array
     */
    private function saveRefundException(ApiException $e, $custInfo)
    {

        $data = [
            'storefront_id' => $custInfo['storefront_id'] ?? null,
            'company_id' => $custInfo['company_id'] ?? null,
            'customer_id' => $custInfo['customer_id'] ?? null,
            'order_id' => $custInfo['order_id'] ?? null,
            'amount' => $custInfo['amount'],
            'paymentID' => null,
            'refundID' => null,
            'body' => json_encode($e->getResponseBody()),
            'status' => $e->getCode(),
            'header' => json_encode($e->getResponseHeaders()),
        ];

        // Log refund exception
        db_query("INSERT INTO ?:cybersource_refund_payments ?e", $data);
        
        // Also log to error log table
        $this->logError(
            $custInfo['storefront_id'] ?? null,
            $custInfo['company_id'] ?? null,
            $custInfo['customer_id'] ?? null,
            $custInfo['order_id'] ?? null,
            $e->getCode(),
            'Refund Exception',
            $e->getMessage(),
            $this->safeJsonEncode($e->getResponseBody())
        );
    }

    /**
     * Refund a captured payment.
     *
     * @param array $data {
     *     @type string 'paymentID'   Required.
     *     @type string 'amount'      Required.
     *     @type string 'currency'    Required.
     *     @type int    'storefront_id'   Optional.
     *     @type int    'company_id'   Required.
     *     @type int    'order_id'   Required.
     *     @type string 'reason'      Optional.
     * }
     *
     * @return array
     */
    public function refundPayment($data)
    {

        $apiClient = $this->getApiClient();
        $refundApi = new RefundApi($apiClient);

        $clientReferenceInformation = new Ptsv2paymentsidrefundsClientReferenceInformation([
            'code' => 'RCS-' . date('Y') . '-' . $data['order_id'],
        ]);

        //dump($clientReferenceInformation->getPartner());

        $orderInformation = new Ptsv2paymentsOrderInformation([
            'amountDetails' => new Ptsv2paymentsOrderInformationAmountDetails([
                'currency' => $data['currency'],
                'totalAmount' => $data['amount'],
            ]),
        ]);

        $refundRequest = new RefundPaymentRequest([
            'clientReferenceInformation' => $clientReferenceInformation,
            'orderInformation' => $orderInformation,
            // Add reason if provided
            'reason' => $data['reason'] ?? null,
        ]);

        //dump($clientReferenceInformation->getPartner(), ObjectSerializer::sanitizeForSerialization($refundRequest), $data['paymentID']);

        try {

            $refundResponse = $refundApi->refundPayment($refundRequest, $data['paymentID']);

            $refundID = $refundResponse[0]->getId();
            $status = $refundResponse[0]->getStatus();
            $responseArray = ObjectSerializer::sanitizeForSerialization($refundResponse[0]);

            db_query("INSERT INTO ?:cybersource_refund_payments ?e", [
                'storefront_id' => $data['storefront_id'] ?? null,
                'company_id' => $data['company_id'] ?? null,
                'customer_id' => $data['customer_id'] ?? null,
                'order_id' => $data['order_id'] ?? null,
                'amount' => $data['amount'],
                'refundID' => $refundID,
                'paymentID' => $data['paymentID'],
                'status' => $refundResponse[1] ?? $status,
                'header' => json_encode($refundResponse[2] ?? []),
                'body' => json_encode($responseArray),
            ]);

            return [
                'success' => in_array($status, ['PENDING', 'COMPLETED']),
                'status' => $status,
                'refundID' => $refundID,
                'message' => $status === 'COMPLETED'
                    ? 'Refund completed successfully.'
                    : 'Refund is pending.',
            ];
        } catch (ApiException $e) {

            // Optional Debug
            //dump($clientReferenceInformation->getPartner(), ObjectSerializer::sanitizeForSerialization($refundRequest), $data['paymentID']);

            $this->saveRefundException($e, $data);
            return $this->handleApiException($e);
        }
    }

    /**
     * Log errors to the error log table
     *
     * @param int|null $storefront_id Storefront ID
     * @param int|null $company_id Company ID
     * @param int|null $customer_id Customer ID
     * @param int|null $order_id Order ID
     * @param int|null $errorCode Error code
     * @param string $errorMessage Error message
     * @param string|null $exceptionMessage Exception message
     * @param string|null $responseData Response data
     * @return void
     */
    private function logError($storefront_id = null, $company_id = null, $customer_id = null, $order_id = null, $errorCode = null, $errorMessage = '', $exceptionMessage = null, $responseData = null)
    {
        try {
            $data = [
                'storefront_id' => $storefront_id,
                'company_id' => $company_id,
                'customer_id' => $customer_id,
                'order_id' => $order_id,
                'error_code' => $errorCode,
                'error_message' => $errorMessage,
                'exception_message' => $exceptionMessage,
                'response_data' => $responseData,
                'stack_trace' => null,
            ];
            
            db_query("INSERT INTO ?:cybersource_error_logs ?e", $data);
        } catch (Exception $logException) {
            // Silently fail if logging fails
            if (defined('RETAIL_PAY_DEBUG') && RETAIL_PAY_DEBUG) {
                error_log('Failed to log error: ' . $logException->getMessage());
            }
        }
    }

    /**
     * Main loader to capture the payment
     */
    public function processPayment($order)
    {
        $response = $this->capturePayment($order);
        return $response;
    }
}
