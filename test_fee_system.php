<?php

/**
 * Fee System Test Runner
 * Tests fee models, payment gateways, and services
 */

require_once __DIR__ . '/app/core/Autoloader.php';

use App\Core\Autoloader;
use App\Core\Database;
use App\Models\Fee;
use App\Models\Transaction;
use App\Models\School;
use App\Models\Student;
use App\Services\PaymentGatewayFactory;
use App\Services\PaymentService;
use App\Services\FeeService;

// Initialize autoloader
$autoloader = new Autoloader();
$autoloader->register();

// Define APP_ROOT constant
define('APP_ROOT', __DIR__);

// Load environment variables
if (file_exists(__DIR__ . '/.env')) {
    $lines = file(__DIR__ . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos($line, '=') !== false && strpos($line, '#') !== 0) {
            list($key, $value) = explode('=', $line, 2);
            $_ENV[trim($key)] = trim($value);
        }
    }
}

class FeeSystemTestRunner
{
    private $db;
    private $passed = 0;
    private $failed = 0;
    private $testSchool;
    private $testStudent;

    public function __construct()
    {
        $this->db = new Database([
            'host' => $_ENV['DB_HOST'] ?? 'localhost',
            'database' => $_ENV['DB_DATABASE'] ?? 'educore',
            'username' => $_ENV['DB_USERNAME'] ?? 'root',
            'password' => $_ENV['DB_PASSWORD'] ?? '',
            'charset' => 'utf8mb4'
        ]);
        
        $this->setupTestData();
    }

    private function setupTestData()
    {
        // Create test school
        $this->testSchool = new School($this->db);
        $this->testSchool->fill([
            'name' => 'Test School for Fees',
            'code' => 'FEETEST' . rand(1000, 9999),
            'email' => 'feetest@school.com',
            'phone' => '1234567890'
        ]);
        $this->testSchool->save();

        // Create test student
        $this->testStudent = new Student($this->db);
        $this->testStudent->fill([
            'admission_number' => 'ADM' . rand(10000, 99999),
            'first_name' => 'John',
            'last_name' => 'Doe',
            'date_of_birth' => '2010-01-01',
            'gender' => 'male',
            'guardian_name' => 'Jane Doe',
            'guardian_phone' => '9876543210',
            'guardian_email' => 'jane@example.com',
            'admission_date' => date('Y-m-d'),
            'school_id' => $this->testSchool->id
        ]);
        $this->testStudent->save();
    }

    public function run()
    {
        echo "Running Fee System Tests...\n\n";

        $this->testFeeModel();
        $this->testTransactionModel();
        $this->testPaymentGateways();
        $this->testFeeCalculations();
        $this->testPaymentService();
        $this->testFeeService();

        $this->cleanup();

        echo "\n" . str_repeat("=", 50) . "\n";
        echo "Test Results: {$this->passed} passed, {$this->failed} failed\n";
        
        if ($this->failed > 0) {
            echo "Some tests failed!\n";
            exit(1);
        } else {
            echo "All tests passed!\n";
        }
    }

    private function assert($condition, $message)
    {
        if ($condition) {
            echo "✓ {$message}\n";
            $this->passed++;
        } else {
            echo "✗ {$message}\n";
            $this->failed++;
        }
    }

    private function testFeeModel()
    {
        echo "Testing Fee Model:\n";
        
        try {
            // Test fee creation
            $fee = new Fee($this->db);
            $fee->fill([
                'student_id' => $this->testStudent->id,
                'fee_type' => 'tuition',
                'amount' => 1000.00,
                'due_date' => date('Y-m-d', strtotime('+30 days')),
                'school_id' => $this->testSchool->id
            ]);
            
            $saved = $fee->save();
            $this->assert($saved, "Fee creation successful");
            $this->assert($fee->status === 'pending', "Default fee status is pending");

            // Test fee status methods
            $this->assert(!$fee->isPaid(), "New fee is not paid");
            $this->assert(!$fee->isOverdue(), "Future fee is not overdue");

            // Test fee validation
            $errors = $fee->validate([
                'student_id' => $this->testStudent->id,
                'fee_type' => 'tuition',
                'amount' => 1000.00,
                'due_date' => date('Y-m-d', strtotime('+30 days')),
                'school_id' => $this->testSchool->id
            ]);
            $this->assert(empty($errors), "Valid fee data passes validation");

            // Test invalid fee validation
            $invalidErrors = $fee->validate([
                'fee_type' => 'invalid_type',
                'amount' => -100
            ]);
            $this->assert(!empty($invalidErrors), "Invalid fee data fails validation");

        } catch (Exception $e) {
            $this->assert(false, "Fee model test failed: " . $e->getMessage());
        }
        
        echo "\n";
    }

    private function testTransactionModel()
    {
        echo "Testing Transaction Model:\n";
        
        try {
            // Create a fee first
            $fee = new Fee($this->db);
            $fee->fill([
                'student_id' => $this->testStudent->id,
                'fee_type' => 'exam',
                'amount' => 500.00,
                'due_date' => date('Y-m-d', strtotime('+15 days')),
                'school_id' => $this->testSchool->id
            ]);
            $fee->save();

            // Test transaction creation
            $transaction = new Transaction($this->db);
            $transactionId = Transaction::generateTransactionId();
            
            $transaction->fill([
                'fee_id' => $fee->id,
                'transaction_id' => $transactionId,
                'amount' => 500.00,
                'payment_method' => 'cash',
                'payment_status' => 'pending',
                'school_id' => $this->testSchool->id
            ]);
            
            $saved = $transaction->save();
            $this->assert($saved, "Transaction creation successful");
            $this->assert($transaction->isPending(), "New transaction is pending");

            // Test transaction ID generation
            $this->assert(strpos($transactionId, 'TXN_') === 0, "Transaction ID has correct prefix");
            $this->assert(strpos($transactionId, date('Ymd')) !== false, "Transaction ID contains date");

            // Test status changes
            $transaction->markAsSuccessful();
            $this->assert($transaction->isSuccessful(), "Transaction marked as successful");
            $this->assert(!empty($transaction->processed_at), "Processed timestamp set");

        } catch (Exception $e) {
            $this->assert(false, "Transaction model test failed: " . $e->getMessage());
        }
        
        echo "\n";
    }

    private function testPaymentGateways()
    {
        echo "Testing Payment Gateways:\n";
        
        try {
            // Test gateway factory
            $availableGateways = PaymentGatewayFactory::getAvailableGateways();
            $this->assert(is_array($availableGateways), "Available gateways returned as array");
            $this->assert(array_key_exists('razorpay', $availableGateways), "Razorpay gateway available");
            $this->assert(array_key_exists('paytm', $availableGateways), "Paytm gateway available");
            $this->assert(array_key_exists('upi', $availableGateways), "UPI gateway available");

            // Test UPI gateway (simplest to test)
            $upiGateway = PaymentGatewayFactory::create('upi', [
                'merchant_vpa' => 'test@upi',
                'merchant_name' => 'Test School'
            ]);
            
            $this->assert($upiGateway !== null, "UPI gateway created successfully");
            
            $supportedMethods = $upiGateway->getSupportedMethods();
            $this->assert(in_array('upi', $supportedMethods), "UPI gateway supports UPI method");

            // Test payment data validation
            $validData = [
                'amount' => 100.00,
                'currency' => 'INR',
                'order_id' => 'ORDER_001',
                'customer_name' => 'John Doe',
                'customer_email' => 'john@example.com',
                'customer_phone' => '9876543210'
            ];
            
            $errors = $upiGateway->validatePaymentData($validData);
            $this->assert(empty($errors), "Valid payment data passes validation");

        } catch (Exception $e) {
            $this->assert(false, "Payment gateway test failed: " . $e->getMessage());
        }
        
        echo "\n";
    }

    private function testFeeCalculations()
    {
        echo "Testing Fee Calculations:\n";
        
        try {
            // Test overdue fee with penalty
            $overdueFee = new Fee($this->db);
            $overdueFee->fill([
                'student_id' => $this->testStudent->id,
                'fee_type' => 'tuition',
                'amount' => 1000.00,
                'due_date' => date('Y-m-d', strtotime('-10 days')),
                'school_id' => $this->testSchool->id
            ]);
            $overdueFee->save();

            $this->assert($overdueFee->isOverdue(), "Fee correctly identified as overdue");
            $this->assert($overdueFee->getDaysOverdue() === 10, "Days overdue calculated correctly");

            $penalty = $overdueFee->calculatePenalty();
            $expectedPenalty = 200.00; // 10 days * 2% * 1000 = 200
            $this->assert($penalty === $expectedPenalty, "Penalty calculated correctly: ₹{$penalty}");

            $totalAmount = $overdueFee->getTotalAmount();
            $this->assert($totalAmount === 1200.00, "Total amount with penalty calculated correctly");

            // Test early payment discount
            $futureFee = new Fee($this->db);
            $futureFee->fill([
                'student_id' => $this->testStudent->id,
                'fee_type' => 'transport',
                'amount' => 500.00,
                'due_date' => date('Y-m-d', strtotime('+21 days')),
                'school_id' => $this->testSchool->id
            ]);
            $futureFee->save();

            $earlyDiscount = $futureFee->calculateEarlyPaymentDiscount();
            $expectedDiscount = 15.00; // 3 weeks early = 3% of 500 = 15
            $this->assert($earlyDiscount === $expectedDiscount, "Early payment discount calculated correctly");

            // Test custom discount
            $customDiscount = $futureFee->applyCustomDiscount(10.0, 'Merit scholarship');
            $this->assert($customDiscount === 50.00, "Custom discount calculated correctly");

        } catch (Exception $e) {
            $this->assert(false, "Fee calculations test failed: " . $e->getMessage());
        }
        
        echo "\n";
    }

    private function testPaymentService()
    {
        echo "Testing Payment Service:\n";
        
        try {
            $paymentService = new PaymentService($this->db);

            // Create a fee for payment testing
            $fee = new Fee($this->db);
            $fee->fill([
                'student_id' => $this->testStudent->id,
                'fee_type' => 'library',
                'amount' => 200.00,
                'due_date' => date('Y-m-d', strtotime('+30 days')),
                'school_id' => $this->testSchool->id
            ]);
            $fee->save();

            // Test cash payment processing
            $result = $paymentService->processCashPayment($fee->id, 200.00, 1);
            $this->assert($result['success'], "Cash payment processed successfully");
            $this->assert(isset($result['transaction']), "Transaction created for cash payment");

            // Verify fee is marked as paid
            $fee->refresh();
            $this->assert($fee->isPaid(), "Fee marked as paid after cash payment");

            // Test receipt generation
            $transaction = $result['transaction'];
            $receiptPath = $paymentService->generateReceipt($transaction);
            $this->assert(!empty($receiptPath), "Receipt generated successfully");
            $this->assert(strpos($receiptPath, 'receipt_') !== false, "Receipt path contains receipt identifier");

        } catch (Exception $e) {
            $this->assert(false, "Payment service test failed: " . $e->getMessage());
        }
        
        echo "\n";
    }

    private function testFeeService()
    {
        echo "Testing Fee Service:\n";
        
        try {
            $feeService = new FeeService($this->db);

            // Test student fee summary
            $summary = $feeService->getStudentFeeSummary($this->testStudent->id);
            $this->assert(is_array($summary), "Student fee summary returned as array");
            $this->assert(isset($summary['total_fees']), "Summary contains total fees count");
            $this->assert(isset($summary['paid_amount']), "Summary contains paid amount");
            $this->assert(isset($summary['pending_amount']), "Summary contains pending amount");

            // Test school collection summary
            $schoolSummary = $feeService->getSchoolCollectionSummary($this->testSchool->id);
            $this->assert(is_array($schoolSummary), "School collection summary returned as array");
            $this->assert(isset($schoolSummary['collection_percentage']), "Summary contains collection percentage");

            // Test overdue fee update
            $updateResult = $feeService->updateOverdueFees($this->testSchool->id);
            $this->assert(is_array($updateResult), "Overdue fee update returns result array");
            $this->assert(isset($updateResult['updated_fees']), "Update result contains updated count");

        } catch (Exception $e) {
            $this->assert(false, "Fee service test failed: " . $e->getMessage());
        }
        
        echo "\n";
    }

    private function cleanup()
    {
        echo "Cleaning up test data...\n";
        
        try {
            // Delete test transactions
            $this->db->execute("DELETE FROM transactions WHERE school_id = ?", [$this->testSchool->id]);
            
            // Delete test fees
            $this->db->execute("DELETE FROM fees WHERE school_id = ?", [$this->testSchool->id]);
            
            // Delete test student
            if ($this->testStudent && $this->testStudent->id) {
                $this->testStudent->delete();
            }
            
            // Delete test school
            if ($this->testSchool && $this->testSchool->id) {
                $this->testSchool->delete();
            }
            
            echo "✓ Test data cleaned up\n";
        } catch (Exception $e) {
            echo "✗ Cleanup failed: " . $e->getMessage() . "\n";
        }
    }
}

try {
    $runner = new FeeSystemTestRunner();
    $runner->run();
} catch (Exception $e) {
    echo "Test runner failed: " . $e->getMessage() . "\n";
    exit(1);
}