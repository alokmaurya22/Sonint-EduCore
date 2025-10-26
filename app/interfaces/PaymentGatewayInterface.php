<?php

namespace App\Interfaces;

/**
 * Payment Gateway Interface
 * Defines contract for payment gateway implementations
 */
interface PaymentGatewayInterface
{
    /**
     * Initialize payment
     */
    public function initiatePayment(array $paymentData): array;

    /**
     * Verify payment status
     */
    public function verifyPayment(string $transactionId): array;

    /**
     * Process refund
     */
    public function processRefund(string $transactionId, float $amount): array;

    /**
     * Get payment status
     */
    public function getPaymentStatus(string $transactionId): string;

    /**
     * Generate payment URL
     */
    public function generatePaymentUrl(array $paymentData): string;

    /**
     * Handle webhook callback
     */
    public function handleWebhook(array $webhookData): array;

    /**
     * Get supported payment methods
     */
    public function getSupportedMethods(): array;

    /**
     * Validate payment data
     */
    public function validatePaymentData(array $paymentData): array;
}