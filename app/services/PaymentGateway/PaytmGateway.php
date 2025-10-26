<?php

namespace App\Services\PaymentGateway;

/**
 * Paytm Payment Gateway Implementation
 * Handles Paytm payment processing
 */
class PaytmGateway extends BasePaymentGateway
{
    private $merchantId;
    private $merchantKey;
    private $environment;
    private $baseUrl;

    public function __construct(array $config = [])
    {
        parent::__construct($config);
        $this->merchantId = $config['merchant_id'] ?? $_ENV['PAYTM_MERCHANT_ID'] ?? '';
        $this->merchantKey = $config['merchant_key'] ?? $_ENV['PAYTM_MERCHANT_KEY'] ?? '';
        $this->environment = $config['environment'] ?? $_ENV['PAYTM_ENVIRONMENT'] ?? 'staging';
        
        $this->baseUrl = $this->environment === 'production' 
            ? 'https://securegw.paytm.in/'
            : 'https://securegw-stage.paytm.in/';
    }

    /**
     * Initiate payment
     */
    public function initiatePayment(array $paymentData): array
    {
        $errors = $this->validatePaymentData($paymentData);
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $orderId = $paymentData['order_id'];
        $amount = number_format($paymentData['amount'], 2, '.', '');
        
        $paytmParams = [
            'MID' => $this->merchantId,
            'ORDER_ID' => $orderId,
            'CUST_ID' => $paymentData['customer_id'] ?? 'CUST_' . time(),
            'TXN_AMOUNT' => $amount,
            'CHANNEL_ID' => 'WEB',
            'INDUSTRY_TYPE_ID' => 'Retail',
            'WEBSITE' => $this->environment === 'production' ? 'DEFAULT' : 'WEBSTAGING',
            'CALLBACK_URL' => $paymentData['callback_url'] ?? '',
            'EMAIL' => $paymentData['customer_email'],
            'MOBILE_NO' => $paymentData['customer_phone']
        ];

        try {
            // Generate checksum
            $checksum = $this->generateChecksum($paytmParams);
            $paytmParams['CHECKSUMHASH'] = $checksum;

            $this->logTransaction($orderId, [
                'request' => $paytmParams,
                'status' => 'initiated'
            ]);

            return [
                'success' => true,
                'order_id' => $orderId,
                'amount' => $amount,
                'payment_url' => $this->generatePaymentUrl($paytmParams),
                'form_data' => $paytmParams
            ];
        } catch (\Exception $e) {
            return ['success' => false, 'message' => 'Payment initiation failed: ' . $e->getMessage()];
        }
    }

    /**
     * Verify payment
     */
    public function verifyPayment(string $transactionId): array
    {
        $requestData = [
            'MID' => $this->merchantId,
            'ORDERID' => $transactionId
        ];

        try {
            $checksum = $this->generateChecksum($requestData);
            $requestData['CHECKSUMHASH'] = $checksum;

            $response = $this->makeApiCall('order/status', $requestData);
            
            if ($response['success']) {
                $status = $this->mapPaymentStatus($response['data']['STATUS'] ?? '');
                
                $this->logTransaction($transactionId, [
                    'response' => $response['data'],
                    'status' => $status
                ]);

                return [
                    'success' => true,
                    'status' => $status,
                    'amount' => (float) ($response['data']['TXNAMOUNT'] ?? 0),
                    'method' => $response['data']['PAYMENTMODE'] ?? 'unknown',
                    'gateway_transaction_id' => $response['data']['TXNID'] ?? '',
                    'gateway_data' => $response['data']
                ];
            }

            return ['success' => false, 'message' => $response['message']];
        } catch (\Exception $e) {
            return ['success' => false, 'message' => 'Payment verification failed: ' . $e->getMessage()];
        }
    }

    /**
     * Process refund
     */
    public function processRefund(string $transactionId, float $amount): array
    {
        $refundData = [
            'MID' => $this->merchantId,
            'TXNID' => $transactionId,
            'ORDERID' => $transactionId, // Assuming order ID same as transaction ID
            'REFUNDAMOUNT' => number_format($amount, 2, '.', ''),
            'TXNTYPE' => 'REFUND'
        ];

        try {
            $checksum = $this->generateChecksum($refundData);
            $refundData['CHECKSUMHASH'] = $checksum;

            $response = $this->makeApiCall('refund/apply', $refundData);
            
            if ($response['success']) {
                $this->logTransaction($transactionId . '_REFUND', [
                    'request' => $refundData,
                    'response' => $response['data'],
                    'status' => 'refund_initiated'
                ]);

                return [
                    'success' => true,
                    'refund_id' => $response['data']['REFUNDID'] ?? '',
                    'amount' => (float) ($response['data']['REFUNDAMOUNT'] ?? 0),
                    'status' => $response['data']['STATUS'] ?? 'pending'
                ];
            }

            return ['success' => false, 'message' => $response['message']];
        } catch (\Exception $e) {
            return ['success' => false, 'message' => 'Refund processing failed: ' . $e->getMessage()];
        }
    }

    /**
     * Get payment status
     */
    public function getPaymentStatus(string $transactionId): string
    {
        $verification = $this->verifyPayment($transactionId);
        return $verification['success'] ? $verification['status'] : 'failed';
    }

    /**
     * Generate payment URL
     */
    public function generatePaymentUrl(array $paymentData): string
    {
        return $this->baseUrl . 'theia/processTransaction';
    }

    /**
     * Handle webhook
     */
    public function handleWebhook(array $webhookData): array
    {
        // Verify checksum
        if (!$this->verifyChecksum($webhookData)) {
            return ['success' => false, 'message' => 'Invalid checksum'];
        }

        $status = $this->mapPaymentStatus($webhookData['STATUS'] ?? '');
        $orderId = $webhookData['ORDERID'] ?? '';

        $this->logTransaction($orderId, [
            'response' => $webhookData,
            'status' => $status
        ]);

        return [
            'success' => true,
            'order_id' => $orderId,
            'status' => $status,
            'amount' => (float) ($webhookData['TXNAMOUNT'] ?? 0),
            'gateway_transaction_id' => $webhookData['TXNID'] ?? ''
        ];
    }

    /**
     * Get supported methods
     */
    public function getSupportedMethods(): array
    {
        return ['card', 'netbanking', 'wallet', 'upi', 'emi'];
    }

    /**
     * Get gateway name
     */
    protected function getGatewayName(): string
    {
        return 'paytm';
    }

    /**
     * Make API call to Paytm
     */
    private function makeApiCall(string $endpoint, array $data): array
    {
        $url = $this->baseUrl . $endpoint;
        
        $postData = json_encode($data);
        
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $postData,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Content-Length: ' . strlen($postData)
            ],
            CURLOPT_TIMEOUT => 30,
            CURLOPT_SSL_VERIFYPEER => true
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($error) {
            throw new \Exception("cURL Error: {$error}");
        }

        $decodedResponse = json_decode($response, true);

        if ($httpCode >= 200 && $httpCode < 300) {
            return ['success' => true, 'data' => $decodedResponse];
        }

        return [
            'success' => false,
            'message' => $decodedResponse['RESPMSG'] ?? 'API call failed',
            'code' => $httpCode
        ];
    }

    /**
     * Generate checksum
     */
    private function generateChecksum(array $params): string
    {
        ksort($params);
        $paramStr = '';
        
        foreach ($params as $key => $value) {
            if ($key !== 'CHECKSUMHASH') {
                $paramStr .= $key . '=' . $value . '&';
            }
        }
        
        $paramStr = rtrim($paramStr, '&');
        
        // Simple checksum generation (in production, use Paytm's official library)
        return hash('sha256', $paramStr . $this->merchantKey);
    }

    /**
     * Verify checksum
     */
    private function verifyChecksum(array $params): bool
    {
        $receivedChecksum = $params['CHECKSUMHASH'] ?? '';
        unset($params['CHECKSUMHASH']);
        
        $calculatedChecksum = $this->generateChecksum($params);
        
        return hash_equals($calculatedChecksum, $receivedChecksum);
    }

    /**
     * Map Paytm status to internal status
     */
    private function mapPaymentStatus(string $paytmStatus): string
    {
        $statusMap = [
            'TXN_SUCCESS' => 'success',
            'TXN_FAILURE' => 'failed',
            'PENDING' => 'pending',
            'OPEN' => 'pending'
        ];

        return $statusMap[$paytmStatus] ?? 'failed';
    }
}