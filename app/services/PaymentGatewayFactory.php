<?php

namespace App\Services;

use App\Interfaces\PaymentGatewayInterface;
use App\Services\PaymentGateway\RazorpayGateway;
use App\Services\PaymentGateway\PaytmGateway;
use App\Services\PaymentGateway\UpiGateway;

/**
 * Payment Gateway Factory
 * Creates and manages payment gateway instances
 */
class PaymentGatewayFactory
{
    private static $gateways = [];

    /**
     * Create payment gateway instance
     */
    public static function create(string $gateway, array $config = []): PaymentGatewayInterface
    {
        $gatewayKey = $gateway . '_' . md5(serialize($config));
        
        if (isset(self::$gateways[$gatewayKey])) {
            return self::$gateways[$gatewayKey];
        }

        switch (strtolower($gateway)) {
            case 'razorpay':
                self::$gateways[$gatewayKey] = new RazorpayGateway($config);
                break;
            case 'paytm':
                self::$gateways[$gatewayKey] = new PaytmGateway($config);
                break;
            case 'upi':
                self::$gateways[$gatewayKey] = new UpiGateway($config);
                break;
            default:
                throw new \InvalidArgumentException("Unsupported payment gateway: {$gateway}");
        }

        return self::$gateways[$gatewayKey];
    }

    /**
     * Get available gateways
     */
    public static function getAvailableGateways(): array
    {
        return [
            'razorpay' => [
                'name' => 'Razorpay',
                'description' => 'Complete payment solution with cards, UPI, wallets',
                'methods' => ['card', 'netbanking', 'wallet', 'upi', 'emi'],
                'config_required' => ['key_id', 'key_secret']
            ],
            'paytm' => [
                'name' => 'Paytm',
                'description' => 'Popular wallet and payment gateway',
                'methods' => ['card', 'netbanking', 'wallet', 'upi', 'emi'],
                'config_required' => ['merchant_id', 'merchant_key']
            ],
            'upi' => [
                'name' => 'UPI Direct',
                'description' => 'Direct UPI payments with QR code',
                'methods' => ['upi'],
                'config_required' => ['merchant_vpa', 'merchant_name']
            ]
        ];
    }

    /**
     * Get gateway configuration requirements
     */
    public static function getConfigRequirements(string $gateway): array
    {
        $gateways = self::getAvailableGateways();
        return $gateways[strtolower($gateway)]['config_required'] ?? [];
    }

    /**
     * Validate gateway configuration
     */
    public static function validateConfig(string $gateway, array $config): array
    {
        $required = self::getConfigRequirements($gateway);
        $errors = [];

        foreach ($required as $field) {
            if (empty($config[$field])) {
                $errors[] = "Configuration field '{$field}' is required for {$gateway}";
            }
        }

        return $errors;
    }

    /**
     * Get default gateway configuration from environment
     */
    public static function getDefaultConfig(string $gateway): array
    {
        switch (strtolower($gateway)) {
            case 'razorpay':
                return [
                    'key_id' => $_ENV['RAZORPAY_KEY_ID'] ?? '',
                    'key_secret' => $_ENV['RAZORPAY_KEY_SECRET'] ?? '',
                    'environment' => $_ENV['RAZORPAY_ENVIRONMENT'] ?? 'test'
                ];
            case 'paytm':
                return [
                    'merchant_id' => $_ENV['PAYTM_MERCHANT_ID'] ?? '',
                    'merchant_key' => $_ENV['PAYTM_MERCHANT_KEY'] ?? '',
                    'environment' => $_ENV['PAYTM_ENVIRONMENT'] ?? 'staging'
                ];
            case 'upi':
                return [
                    'merchant_vpa' => $_ENV['UPI_MERCHANT_VPA'] ?? '',
                    'merchant_name' => $_ENV['UPI_MERCHANT_NAME'] ?? 'School'
                ];
            default:
                return [];
        }
    }

    /**
     * Create gateway with default configuration
     */
    public static function createWithDefaults(string $gateway): PaymentGatewayInterface
    {
        $config = self::getDefaultConfig($gateway);
        return self::create($gateway, $config);
    }

    /**
     * Test gateway connection
     */
    public static function testGateway(string $gateway, array $config = []): array
    {
        try {
            $gatewayInstance = self::create($gateway, $config);
            
            // Test with minimal payment data
            $testData = [
                'amount' => 1.00,
                'currency' => 'INR',
                'order_id' => 'TEST_' . time(),
                'customer_name' => 'Test Customer',
                'customer_email' => 'test@example.com',
                'customer_phone' => '9999999999'
            ];

            $validation = $gatewayInstance->validatePaymentData($testData);
            
            if (empty($validation)) {
                return [
                    'success' => true,
                    'message' => 'Gateway configuration is valid',
                    'supported_methods' => $gatewayInstance->getSupportedMethods()
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Gateway validation failed',
                    'errors' => $validation
                ];
            }
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Gateway test failed: ' . $e->getMessage()
            ];
        }
    }
}