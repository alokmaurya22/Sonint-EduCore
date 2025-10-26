<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Services\PaymentGateway\RazorpayGateway;
use App\Services\PaymentGateway\PaytmGateway;
use App\Services\PaymentGateway\UpiGateway;
use App\Services\PaymentGatewayFactory;

/**
 * Payment Gateway Test
 * Tests payment gateway implementations and factory
 */
class PaymentGatewayTest extends TestCase
{
    public function testPaymentGatewayFactory()
    {
        // Test Razorpay gateway creation
        $razorpayGateway = PaymentGatewayFactory::create('razorpay', [
            'key_id' => 'test_key',
            'key_secret' => 'test_secret'
        ]);
        $this->assertInstanceOf(RazorpayGateway::class, $razorpayGateway);

        // Test Paytm gateway creation
        $paytmGateway = PaymentGatewayFactory::create('paytm', [
            'merchant_id' => 'test_merchant',
            'merchant_key' => 'test_key'
        ]);
        $this->assertInstanceOf(PaytmGateway::class, $paytmGateway);

        // Test UPI gateway creation
        $upiGateway = PaymentGatewayFactory::create('upi', [
            'merchant_vpa' => 'test@upi',
            'merchant_name' => 'Test Merchant'
        ]);
        $this->assertInstanceOf(UpiGateway::class, $upiGateway);

        // Test invalid gateway
        $this->expectException(\InvalidArgumentException::class);
        PaymentGatewayFactory::create('invalid_gateway');
    }

    public function testAvailableGateways()
    {
        $gateways = PaymentGatewayFactory::getAvailableGateways();
        
        $this->assertIsArray($gateways);
        $this->assertArrayHasKey('razorpay', $gateways);
        $this->assertArrayHasKey('paytm', $gateways);
        $this->assertArrayHasKey('upi', $gateways);
        
        // Test gateway structure
        $razorpayInfo = $gateways['razorpay'];
        $this->assertArrayHasKey('name', $razorpayInfo);
        $this->assertArrayHasKey('description', $razorpayInfo);
        $this->assertArrayHasKey('methods', $razorpayInfo);
        $this->assertArrayHasKey('config_required', $razorpayInfo);
    }

    public function testConfigRequirements()
    {
        $razorpayConfig = PaymentGatewayFactory::getConfigRequirements('razorpay');
        $this->assertContains('key_id', $razorpayConfig);
        $this->assertContains('key_secret', $razorpayConfig);

        $paytmConfig = PaymentGatewayFactory::getConfigRequirements('paytm');
        $this->assertContains('merchant_id', $paytmConfig);
        $this->assertContains('merchant_key', $paytmConfig);

        $upiConfig = PaymentGatewayFactory::getConfigRequirements('upi');
        $this->assertContains('merchant_vpa', $upiConfig);
        $this->assertContains('merchant_name', $upiConfig);
    }

    public function testConfigValidation()
    {
        // Test valid config
        $validConfig = ['key_id' => 'test', 'key_secret' => 'secret'];
        $errors = PaymentGatewayFactory::validateConfig('razorpay', $validConfig);
        $this->assertEmpty($errors);

        // Test invalid config
        $invalidConfig = ['key_id' => 'test']; // missing key_secret
        $errors = PaymentGatewayFactory::validateConfig('razorpay', $invalidConfig);
        $this->assertNotEmpty($errors);
    }

    public function testRazorpayGateway()
    {
        $gateway = new RazorpayGateway([
            'key_id' => 'test_key',
            'key_secret' => 'test_secret'
        ]);

        // Test supported methods
        $methods = $gateway->getSupportedMethods();
        $this->assertContains('card', $methods);
        $this->assertContains('upi', $methods);
        $this->assertContains('netbanking', $methods);

        // Test payment data validation
        $validData = [
            'amount' => 100.00,
            'currency' => 'INR',
            'order_id' => 'ORDER_001',
            'customer_name' => 'John Doe',
            'customer_email' => 'john@example.com',
            'customer_phone' => '9876543210'
        ];

        $errors = $gateway->validatePaymentData($validData);
        $this->assertEmpty($errors);

        // Test invalid data
        $invalidData = [
            'amount' => -100, // negative amount
            'customer_email' => 'invalid-email'
        ];

        $errors = $gateway->validatePaymentData($invalidData);
        $this->assertNotEmpty($errors);
    }

    public function testPaytmGateway()
    {
        $gateway = new PaytmGateway([
            'merchant_id' => 'test_merchant',
            'merchant_key' => 'test_key'
        ]);

        // Test supported methods
        $methods = $gateway->getSupportedMethods();
        $this->assertContains('card', $methods);
        $this->assertContains('upi', $methods);
        $this->assertContains('wallet', $methods);

        // Test payment URL generation
        $paymentData = ['test' => 'data'];
        $url = $gateway->generatePaymentUrl($paymentData);
        $this->assertStringContainsString('paytm.in', $url);
    }

    public function testUpiGateway()
    {
        $gateway = new UpiGateway([
            'merchant_vpa' => 'test@upi',
            'merchant_name' => 'Test Merchant'
        ]);

        // Test supported methods
        $methods = $gateway->getSupportedMethods();
        $this->assertEquals(['upi'], $methods);

        // Test VPA validation
        $this->assertTrue($gateway->validateVpa('test@paytm'));
        $this->assertTrue($gateway->validateVpa('merchant@upi'));
        $this->assertFalse($gateway->validateVpa('invalid-vpa'));

        // Test QR code data generation
        $paymentData = [
            'order_id' => 'ORDER_001',
            'amount' => 100.00,
            'description' => 'Test payment'
        ];

        $qrData = $gateway->generateQrCodeData($paymentData);
        $this->assertStringStartsWith('upi://pay?', $qrData);
        $this->assertStringContainsString('pa=test@upi', $qrData);
        $this->assertStringContainsString('am=100.00', $qrData);
    }

    public function testPaymentDataValidation()
    {
        $gateway = new RazorpayGateway([
            'key_id' => 'test_key',
            'key_secret' => 'test_secret'
        ]);

        // Test missing required fields
        $errors = $gateway->validatePaymentData([]);
        $this->assertNotEmpty($errors);

        // Test invalid amount
        $errors = $gateway->validatePaymentData([
            'amount' => 'invalid',
            'currency' => 'INR',
            'order_id' => 'ORDER_001',
            'customer_name' => 'John Doe',
            'customer_email' => 'john@example.com',
            'customer_phone' => '9876543210'
        ]);
        $this->assertContains('Amount must be a positive number', $errors);

        // Test invalid email
        $errors = $gateway->validatePaymentData([
            'amount' => 100.00,
            'currency' => 'INR',
            'order_id' => 'ORDER_001',
            'customer_name' => 'John Doe',
            'customer_email' => 'invalid-email',
            'customer_phone' => '9876543210'
        ]);
        $this->assertContains('Invalid email address', $errors);

        // Test invalid phone
        $errors = $gateway->validatePaymentData([
            'amount' => 100.00,
            'currency' => 'INR',
            'order_id' => 'ORDER_001',
            'customer_name' => 'John Doe',
            'customer_email' => 'john@example.com',
            'customer_phone' => '123' // too short
        ]);
        $this->assertContains('Phone number must be 10 digits', $errors);
    }

    public function testGatewayTesting()
    {
        // Test valid gateway configuration
        $result = PaymentGatewayFactory::testGateway('upi', [
            'merchant_vpa' => 'test@upi',
            'merchant_name' => 'Test Merchant'
        ]);
        $this->assertTrue($result['success']);

        // Test invalid gateway configuration
        $result = PaymentGatewayFactory::testGateway('upi', [
            'merchant_vpa' => '', // empty VPA
            'merchant_name' => 'Test Merchant'
        ]);
        $this->assertFalse($result['success']);
    }

    public function testDefaultConfiguration()
    {
        // Mock environment variables
        $_ENV['RAZORPAY_KEY_ID'] = 'env_key_id';
        $_ENV['RAZORPAY_KEY_SECRET'] = 'env_key_secret';

        $config = PaymentGatewayFactory::getDefaultConfig('razorpay');
        $this->assertEquals('env_key_id', $config['key_id']);
        $this->assertEquals('env_key_secret', $config['key_secret']);

        // Clean up
        unset($_ENV['RAZORPAY_KEY_ID'], $_ENV['RAZORPAY_KEY_SECRET']);
    }

    public function testGatewaySingleton()
    {
        $config = ['key_id' => 'test', 'key_secret' => 'secret'];
        
        $gateway1 = PaymentGatewayFactory::create('razorpay', $config);
        $gateway2 = PaymentGatewayFactory::create('razorpay', $config);
        
        // Should return the same instance for same config
        $this->assertSame($gateway1, $gateway2);
        
        // Different config should create new instance
        $gateway3 = PaymentGatewayFactory::create('razorpay', ['key_id' => 'different']);
        $this->assertNotSame($gateway1, $gateway3);
    }
}