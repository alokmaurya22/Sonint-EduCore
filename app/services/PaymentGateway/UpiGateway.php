<?php

namespace App\Services\PaymentGateway;

/**
 * UPI Payment Gateway Implementation
 * Handles UPI payment processing (Generic UPI implementation)
 */
class UpiGateway extends BasePaymentGateway
{
    private $merchantVpa;
    private $merchantName;

    public function __construct(array $config = [])
    {
        parent::__construct($config);
        $this->merchantVpa = $config['merchant_vpa'] ?? $_ENV['UPI_MERCHANT_VPA'] ?? '';
        $this->merchantName = $config['merchant_name'] ?? $_ENV['UPI_MERCHANT_NAME'] ?? 'School';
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
        
        try {
            // Generate UPI payment URL
            $upiUrl = $this->generateUpiUrl([
                'pa' => $this->merchantVpa,
                'pn' => $this->merchantName,
                'tr' => $orderId,
                'am' => $amount,
                'cu' => 'INR',
                'tn' => $paymentData['description'] ?? 'Fee Payment'
            ]);

            $this->logTransaction($orderId, [
                'request' => $paymentData,
                'upi_url' => $upiUrl,
                'status' => 'initiated'
            ]);

            return [
                'success' => true,
                'order_id' => $orderId,
                'amount' => $amount,
                'payment_url' => $upiUrl,
                'qr_code_data' => $upiUrl,
                'merchant_vpa' => $this->merchantVpa
            ];
        } catch (\Exception $e) {
            return ['success' => false, 'message' => 'UPI payment initiation failed: ' . $e->getMessage()];
        }
    }

    /**
     * Verify payment
     */
    public function verifyPayment(string $transactionId): array
    {
        // For UPI, verification typically happens through bank APIs or webhook
        // This is a simplified implementation
        
        try {
            // In a real implementation, you would check with your payment aggregator
            // or bank API to verify the transaction status
            
            $this->logTransaction($transactionId, [
                'status' => 'verification_attempted'
            ]);

            // For demo purposes, we'll return a pending status
            // In production, implement actual verification logic
            return [
                'success' => true,
                'status' => 'pending',
                'message' => 'UPI payment verification requires manual confirmation or webhook'
            ];
        } catch (\Exception $e) {
            return ['success' => false, 'message' => 'UPI payment verification failed: ' . $e->getMessage()];
        }
    }

    /**
     * Process refund
     */
    public function processRefund(string $transactionId, float $amount): array
    {
        // UPI refunds typically require manual processing or bank API integration
        try {
            $this->logTransaction($transactionId . '_REFUND', [
                'amount' => $amount,
                'status' => 'refund_requested'
            ]);

            return [
                'success' => true,
                'message' => 'UPI refund request initiated. Manual processing required.',
                'refund_id' => 'UPI_REFUND_' . $transactionId,
                'amount' => $amount,
                'status' => 'pending'
            ];
        } catch (\Exception $e) {
            return ['success' => false, 'message' => 'UPI refund processing failed: ' . $e->getMessage()];
        }
    }

    /**
     * Get payment status
     */
    public function getPaymentStatus(string $transactionId): string
    {
        $verification = $this->verifyPayment($transactionId);
        return $verification['success'] ? ($verification['status'] ?? 'pending') : 'failed';
    }

    /**
     * Generate payment URL
     */
    public function generatePaymentUrl(array $paymentData): string
    {
        return $this->generateUpiUrl($paymentData);
    }

    /**
     * Handle webhook
     */
    public function handleWebhook(array $webhookData): array
    {
        // UPI webhook handling depends on the payment aggregator
        // This is a generic implementation
        
        $orderId = $webhookData['order_id'] ?? $webhookData['tr'] ?? '';
        $status = $this->mapPaymentStatus($webhookData['status'] ?? 'unknown');
        $amount = (float) ($webhookData['amount'] ?? $webhookData['am'] ?? 0);

        $this->logTransaction($orderId, [
            'response' => $webhookData,
            'status' => $status
        ]);

        return [
            'success' => true,
            'order_id' => $orderId,
            'status' => $status,
            'amount' => $amount,
            'gateway_transaction_id' => $webhookData['txn_id'] ?? ''
        ];
    }

    /**
     * Get supported methods
     */
    public function getSupportedMethods(): array
    {
        return ['upi'];
    }

    /**
     * Get gateway name
     */
    protected function getGatewayName(): string
    {
        return 'upi';
    }

    /**
     * Generate UPI URL
     */
    private function generateUpiUrl(array $params): string
    {
        $upiParams = [
            'pa' => $params['pa'], // Payee address (VPA)
            'pn' => $params['pn'], // Payee name
            'tr' => $params['tr'], // Transaction reference
            'am' => $params['am'], // Amount
            'cu' => $params['cu'] ?? 'INR', // Currency
            'tn' => $params['tn'] ?? 'Payment' // Transaction note
        ];

        $queryString = http_build_query($upiParams);
        return "upi://pay?" . $queryString;
    }

    /**
     * Generate QR code data for UPI
     */
    public function generateQrCodeData(array $paymentData): string
    {
        return $this->generateUpiUrl([
            'pa' => $this->merchantVpa,
            'pn' => $this->merchantName,
            'tr' => $paymentData['order_id'],
            'am' => number_format($paymentData['amount'], 2, '.', ''),
            'cu' => 'INR',
            'tn' => $paymentData['description'] ?? 'Fee Payment'
        ]);
    }

    /**
     * Validate UPI VPA
     */
    public function validateVpa(string $vpa): bool
    {
        return preg_match('/^[a-zA-Z0-9._-]+@[a-zA-Z0-9.-]+$/', $vpa);
    }

    /**
     * Map payment status to internal status
     */
    private function mapPaymentStatus(string $upiStatus): string
    {
        $statusMap = [
            'success' => 'success',
            'completed' => 'success',
            'failed' => 'failed',
            'pending' => 'pending',
            'initiated' => 'pending',
            'unknown' => 'pending'
        ];

        return $statusMap[strtolower($upiStatus)] ?? 'failed';
    }

    /**
     * Validate payment data for UPI
     */
    public function validatePaymentData(array $paymentData): array
    {
        $errors = parent::validatePaymentData($paymentData);

        // Additional UPI-specific validations
        if (empty($this->merchantVpa)) {
            $errors[] = "Merchant VPA is not configured";
        } elseif (!$this->validateVpa($this->merchantVpa)) {
            $errors[] = "Invalid merchant VPA format";
        }

        return $errors;
    }
}