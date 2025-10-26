<?php

namespace App\Services\PaymentGateway;

/**
 * Razorpay Payment Gateway Implementation
 * Handles Razorpay payment processing
 */
class RazorpayGateway extends BasePaymentGateway
{
    private $keyId;
    private $keySecret;
    private $baseUrl = 'https://api.razorpay.com/v1/';

    public function __construct(array $config = [])
    {
        parent::__construct($config);
        $this->keyId = $config['key_id'] ?? $_ENV['RAZORPAY_KEY_ID'] ?? '';
        $this->keySecret = $config['key_secret'] ?? $_ENV['RAZORPAY_KEY_SECRET'] ?? '';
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

        $orderData = [
            'amount' => $this->formatAmount($paymentData['amount']),
            'currency' => $paymentData['currency'] ?? 'INR',
            'receipt' => $paymentData['order_id'],
            'notes' => [
                'student_id' => $paymentData['student_id'] ?? '',
                'fee_id' => $paymentData['fee_id'] ?? '',
                'school_id' => $paymentData['school_id'] ?? ''
            ]
        ];

        try {
            $response = $this->makeApiCall('orders', 'POST', $orderData);
            
            if ($response['success']) {
                $this->logTransaction($response['data']['id'], [
                    'request' => $orderData,
                    'response' => $response['data'],
                    'status' => 'initiated'
                ]);

                return [
                    'success' => true,
                    'order_id' => $response['data']['id'],
                    'amount' => $this->parseAmount($response['data']['amount']),
                    'currency' => $response['data']['currency'],
                    'key_id' => $this->keyId,
                    'payment_url' => $this->generatePaymentUrl($response['data'])
                ];
            }

            return ['success' => false, 'message' => $response['message']];
        } catch (\Exception $e) {
            return ['success' => false, 'message' => 'Payment initiation failed: ' . $e->getMessage()];
        }
    }

    /**
     * Verify payment
     */
    public function verifyPayment(string $transactionId): array
    {
        try {
            $response = $this->makeApiCall("payments/{$transactionId}", 'GET');
            
            if ($response['success']) {
                $payment = $response['data'];
                $status = $this->mapPaymentStatus($payment['status']);
                
                $this->logTransaction($transactionId, [
                    'response' => $payment,
                    'status' => $status
                ]);

                return [
                    'success' => true,
                    'status' => $status,
                    'amount' => $this->parseAmount($payment['amount']),
                    'method' => $payment['method'] ?? 'unknown',
                    'captured' => $payment['captured'] ?? false,
                    'gateway_data' => $payment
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
            'amount' => $this->formatAmount($amount),
            'speed' => 'normal',
            'notes' => [
                'reason' => 'Refund requested',
                'processed_at' => date('Y-m-d H:i:s')
            ]
        ];

        try {
            $response = $this->makeApiCall("payments/{$transactionId}/refund", 'POST', $refundData);
            
            if ($response['success']) {
                $refund = $response['data'];
                
                $this->logTransaction($refund['id'], [
                    'request' => $refundData,
                    'response' => $refund,
                    'status' => 'refund_initiated'
                ]);

                return [
                    'success' => true,
                    'refund_id' => $refund['id'],
                    'amount' => $this->parseAmount($refund['amount']),
                    'status' => $refund['status']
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
        // For Razorpay, we typically use their checkout.js
        // This would return a URL to the payment page or checkout form
        return "https://checkout.razorpay.com/v1/checkout.js";
    }

    /**
     * Handle webhook
     */
    public function handleWebhook(array $webhookData): array
    {
        // Verify webhook signature
        if (!$this->verifyWebhookSignature($webhookData)) {
            return ['success' => false, 'message' => 'Invalid webhook signature'];
        }

        $event = $webhookData['event'] ?? '';
        $payload = $webhookData['payload'] ?? [];

        switch ($event) {
            case 'payment.captured':
                return $this->handlePaymentCaptured($payload);
            case 'payment.failed':
                return $this->handlePaymentFailed($payload);
            case 'refund.processed':
                return $this->handleRefundProcessed($payload);
            default:
                return ['success' => true, 'message' => 'Event not handled'];
        }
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
        return 'razorpay';
    }

    /**
     * Make API call to Razorpay
     */
    private function makeApiCall(string $endpoint, string $method = 'GET', array $data = []): array
    {
        $url = $this->baseUrl . $endpoint;
        $headers = [
            'Content-Type: application/json',
            'Authorization: Basic ' . base64_encode($this->keyId . ':' . $this->keySecret)
        ];

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_SSL_VERIFYPEER => true
        ]);

        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }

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
            'message' => $decodedResponse['error']['description'] ?? 'API call failed',
            'code' => $httpCode
        ];
    }

    /**
     * Map Razorpay status to internal status
     */
    private function mapPaymentStatus(string $razorpayStatus): string
    {
        $statusMap = [
            'created' => 'pending',
            'authorized' => 'pending',
            'captured' => 'success',
            'refunded' => 'refunded',
            'failed' => 'failed'
        ];

        return $statusMap[$razorpayStatus] ?? 'failed';
    }

    /**
     * Verify webhook signature
     */
    private function verifyWebhookSignature(array $webhookData): bool
    {
        $signature = $_SERVER['HTTP_X_RAZORPAY_SIGNATURE'] ?? '';
        $payload = json_encode($webhookData);
        
        $expectedSignature = hash_hmac('sha256', $payload, $this->keySecret);
        
        return hash_equals($expectedSignature, $signature);
    }

    /**
     * Handle payment captured webhook
     */
    private function handlePaymentCaptured(array $payload): array
    {
        $payment = $payload['payment']['entity'] ?? [];
        
        // Update transaction status in database
        // This would typically update the Transaction model
        
        return ['success' => true, 'message' => 'Payment captured successfully'];
    }

    /**
     * Handle payment failed webhook
     */
    private function handlePaymentFailed(array $payload): array
    {
        $payment = $payload['payment']['entity'] ?? [];
        
        // Update transaction status in database
        
        return ['success' => true, 'message' => 'Payment failure handled'];
    }

    /**
     * Handle refund processed webhook
     */
    private function handleRefundProcessed(array $payload): array
    {
        $refund = $payload['refund']['entity'] ?? [];
        
        // Update refund status in database
        
        return ['success' => true, 'message' => 'Refund processed successfully'];
    }
}