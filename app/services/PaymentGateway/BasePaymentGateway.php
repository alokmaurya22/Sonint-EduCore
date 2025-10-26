<?php

namespace App\Services\PaymentGateway;

use App\Interfaces\PaymentGatewayInterface;
use App\Models\Transaction;
use App\Core\Container;
use App\Core\Database;

/**
 * Base Payment Gateway
 * Abstract base class for payment gateway implementations
 */
abstract class BasePaymentGateway implements PaymentGatewayInterface
{
    protected $config;
    protected $db;

    public function __construct(array $config = [])
    {
        $this->config = $config;
        $this->db = Container::getInstance()->resolve(Database::class);
    }

    /**
     * Log transaction
     */
    protected function logTransaction(string $transactionId, array $data): void
    {
        $logData = [
            'transaction_id' => $transactionId,
            'gateway' => $this->getGatewayName(),
            'request_data' => json_encode($data['request'] ?? []),
            'response_data' => json_encode($data['response'] ?? []),
            'status' => $data['status'] ?? 'pending',
            'created_at' => date('Y-m-d H:i:s')
        ];

        // Log to payment_logs table (would need to create this table)
        // For now, we'll use error_log
        error_log("Payment Gateway Log: " . json_encode($logData));
    }

    /**
     * Generate unique transaction reference
     */
    protected function generateTransactionReference(): string
    {
        return $this->getGatewayName() . '_' . date('Ymd') . '_' . strtoupper(uniqid());
    }

    /**
     * Validate required fields
     */
    protected function validateRequiredFields(array $data, array $requiredFields): array
    {
        $errors = [];
        
        foreach ($requiredFields as $field) {
            if (!isset($data[$field]) || empty($data[$field])) {
                $errors[] = "Field '{$field}' is required";
            }
        }

        return $errors;
    }

    /**
     * Format amount for gateway (convert to smallest currency unit)
     */
    protected function formatAmount(float $amount): int
    {
        return (int) ($amount * 100); // Convert to paise/cents
    }

    /**
     * Parse amount from gateway response
     */
    protected function parseAmount(int $amount): float
    {
        return $amount / 100; // Convert from paise/cents
    }

    /**
     * Get gateway name
     */
    abstract protected function getGatewayName(): string;

    /**
     * Default validation for payment data
     */
    public function validatePaymentData(array $paymentData): array
    {
        $requiredFields = [
            'amount',
            'currency',
            'order_id',
            'customer_name',
            'customer_email',
            'customer_phone'
        ];

        $errors = $this->validateRequiredFields($paymentData, $requiredFields);

        // Validate amount
        if (isset($paymentData['amount']) && (!is_numeric($paymentData['amount']) || $paymentData['amount'] <= 0)) {
            $errors[] = "Amount must be a positive number";
        }

        // Validate email
        if (isset($paymentData['customer_email']) && !filter_var($paymentData['customer_email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Invalid email address";
        }

        // Validate phone
        if (isset($paymentData['customer_phone']) && !preg_match('/^[0-9]{10}$/', $paymentData['customer_phone'])) {
            $errors[] = "Phone number must be 10 digits";
        }

        return $errors;
    }

    /**
     * Get common supported methods
     */
    public function getSupportedMethods(): array
    {
        return ['upi', 'card', 'netbanking', 'wallet'];
    }
}