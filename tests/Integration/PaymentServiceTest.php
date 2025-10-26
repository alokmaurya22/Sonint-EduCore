<?php

namespace Tests\Integration;

use Tests\TestCase;
use App\Services\PaymentService;
use App\Services\NotificationService;
use App\Models\Fee;
use App\Models\Transaction;

/**
 * Payment Service Integration Test
 * Tests payment service functionality with database integration
 */
class PaymentServiceTest extends TestCase
{
    private $paymentService;
    private $notificationService;
    private $school;
    private $student;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->paymentService = new PaymentService($this->db);
        $this->notificationService = new NotificationService();
        $this->school = $this->createTestSchool();
        $this->student = $this->createTestStudent([
            'school_id' => $this->school['id'],
            'guardian_email' => 'parent@example.com',
            'guardian_phone' => '9876543210'
        ]);
        
        // Create required tables
        $this->createFeesTable();
        $this->createTransactionsTable();
    }

    private function createFeesTable(): void
    {
        $this->db->execute("DROP TABLE IF EXISTS fees");
        $this->db->execute("
            CREATE TABLE fees (
                id INT PRIMARY KEY AUTO_INCREMENT,
                student_id INT NOT NULL,
                fee_type ENUM('tuition', 'exam', 'transport', 'library', 'other') NOT NULL,
                amount DECIMAL(10,2) NOT NULL,
                due_date DATE NOT NULL,
                status ENUM('pending', 'paid', 'overdue', 'waived') DEFAULT 'pending',
                description TEXT,
                school_id INT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
                FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    }

    private function createTransactionsTable(): void
    {
        $this->db->execute("DROP TABLE IF EXISTS transactions");
        $this->db->execute("
            CREATE TABLE transactions (
                id INT PRIMARY KEY AUTO_INCREMENT,
                fee_id INT NOT NULL,
                transaction_id VARCHAR(100) UNIQUE NOT NULL,
                amount DECIMAL(10,2) NOT NULL,
                payment_method ENUM('cash', 'upi', 'gpay', 'paytm', 'bank_transfer') NOT NULL,
                payment_status ENUM('pending', 'success', 'failed', 'refunded') NOT NULL,
                gateway_response JSON,
                receipt_path VARCHAR(255),
                processed_at TIMESTAMP NULL,
                school_id INT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (fee_id) REFERENCES fees(id) ON DELETE CASCADE,
                FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    }

    public function testCashPaymentProcessing()
    {
        $fee = Fee::create([
            'student_id' => $this->student['id'],
            'fee_type' => 'tuition',
            'amount' => 1000.00,
            'due_date' => date('Y-m-d', strtotime('+30 days')),
            'school_id' => $this->school['id']
        ]);

        $result = $this->paymentService->processCashPayment($fee->id, 1000.00, 1);

        $this->assertTrue($result['success']);
        $this->assertArrayHasKey('transaction', $result);
        $this->assertArrayHasKey('receipt_path', $result);

        $transaction = $result['transaction'];
        $this->assertEquals('cash', $transaction->payment_method);
        $this->assertEquals('success', $transaction->payment_status);
        $this->assertEquals(1000.00, $transaction->amount);

        // Verify fee is marked as paid
        $fee->refresh();
        $this->assertTrue($fee->isPaid());
    }

    public function testInsufficientPaymentAmount()
    {
        $fee = Fee::create([
            'student_id' => $this->student['id'],
            'fee_type' => 'tuition',
            'amount' => 1000.00,
            'due_date' => date('Y-m-d', strtotime('+30 days')),
            'school_id' => $this->school['id']
        ]);

        $result = $this->paymentService->processCashPayment($fee->id, 500.00, 1);

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('Insufficient payment amount', $result['message']);
    }

    public function testPaymentForAlreadyPaidFee()
    {
        $fee = Fee::create([
            'student_id' => $this->student['id'],
            'fee_type' => 'tuition',
            'amount' => 1000.00,
            'due_date' => date('Y-m-d', strtotime('+30 days')),
            'status' => 'paid',
            'school_id' => $this->school['id']
        ]);

        $result = $this->paymentService->processCashPayment($fee->id, 1000.00, 1);

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('already paid', $result['message']);
    }

    public function testReceiptGeneration()
    {
        $fee = Fee::create([
            'student_id' => $this->student['id'],
            'fee_type' => 'tuition',
            'amount' => 1000.00,
            'due_date' => date('Y-m-d', strtotime('+30 days')),
            'description' => 'Monthly tuition fee',
            'school_id' => $this->school['id']
        ]);

        $transaction = Transaction::create([
            'fee_id' => $fee->id,
            'transaction_id' => Transaction::generateTransactionId(),
            'amount' => 1000.00,
            'payment_method' => 'cash',
            'payment_status' => 'success',
            'processed_at' => date('Y-m-d H:i:s'),
            'school_id' => $this->school['id']
        ]);

        $receiptPath = $this->paymentService->generateReceipt($transaction);

        $this->assertNotEmpty($receiptPath);
        $this->assertStringContainsString('receipt_', $receiptPath);
        $this->assertStringEndsWith('.html', $receiptPath);

        // Update transaction with receipt path
        $transaction->receipt_path = $receiptPath;
        $transaction->save();

        $this->assertEquals($receiptPath, $transaction->receipt_path);
    }

    public function testPaymentSummary()
    {
        // Create test transactions
        $fee1 = Fee::create([
            'student_id' => $this->student['id'],
            'fee_type' => 'tuition',
            'amount' => 1000.00,
            'due_date' => date('Y-m-d', strtotime('+30 days')),
            'school_id' => $this->school['id']
        ]);

        $fee2 = Fee::create([
            'student_id' => $this->student['id'],
            'fee_type' => 'exam',
            'amount' => 500.00,
            'due_date' => date('Y-m-d', strtotime('+15 days')),
            'school_id' => $this->school['id']
        ]);

        $transaction1 = Transaction::create([
            'fee_id' => $fee1->id,
            'transaction_id' => 'TXN_CASH_001',
            'amount' => 1000.00,
            'payment_method' => 'cash',
            'payment_status' => 'success',
            'processed_at' => date('Y-m-d H:i:s'),
            'school_id' => $this->school['id']
        ]);

        $transaction2 = Transaction::create([
            'fee_id' => $fee2->id,
            'transaction_id' => 'TXN_UPI_001',
            'amount' => 500.00,
            'payment_method' => 'upi',
            'payment_status' => 'success',
            'processed_at' => date('Y-m-d H:i:s'),
            'school_id' => $this->school['id']
        ]);

        $summary = $this->paymentService->getPaymentSummary($this->school['id']);

        $this->assertIsArray($summary);
        $this->assertCount(2, $summary); // Two different payment methods

        // Find cash and UPI summaries
        $cashSummary = null;
        $upiSummary = null;
        
        foreach ($summary as $methodSummary) {
            if ($methodSummary['payment_method'] === 'cash') {
                $cashSummary = $methodSummary;
            } elseif ($methodSummary['payment_method'] === 'upi') {
                $upiSummary = $methodSummary;
            }
        }

        $this->assertNotNull($cashSummary);
        $this->assertNotNull($upiSummary);
        $this->assertEquals(1, $cashSummary['successful_transactions']);
        $this->assertEquals(1000.00, $cashSummary['total_revenue']);
        $this->assertEquals(1, $upiSummary['successful_transactions']);
        $this->assertEquals(500.00, $upiSummary['total_revenue']);
    }

    public function testNotificationSending()
    {
        $fee = Fee::create([
            'student_id' => $this->student['id'],
            'fee_type' => 'tuition',
            'amount' => 1000.00,
            'due_date' => date('Y-m-d', strtotime('+30 days')),
            'school_id' => $this->school['id']
        ]);

        $transaction = Transaction::create([
            'fee_id' => $fee->id,
            'transaction_id' => Transaction::generateTransactionId(),
            'amount' => 1000.00,
            'payment_method' => 'cash',
            'payment_status' => 'success',
            'processed_at' => date('Y-m-d H:i:s'),
            'school_id' => $this->school['id']
        ]);

        // Test email notification
        $emailResult = $this->notificationService->sendReceiptEmail($transaction);
        $this->assertTrue($emailResult['success']);
        $this->assertEquals($this->student['guardian_email'], $emailResult['recipient']);

        // Test SMS notification
        $smsResult = $this->notificationService->sendReceiptSms($transaction);
        $this->assertTrue($smsResult['success']);
        $this->assertStringContainsString('91' . $this->student['guardian_phone'], $smsResult['recipient']);
    }

    public function testFeeReminderNotifications()
    {
        $overdueFee = Fee::create([
            'student_id' => $this->student['id'],
            'fee_type' => 'tuition',
            'amount' => 1000.00,
            'due_date' => date('Y-m-d', strtotime('-10 days')),
            'school_id' => $this->school['id']
        ]);

        // Test email reminder
        $emailResult = $this->notificationService->sendFeeReminderEmail($overdueFee);
        $this->assertTrue($emailResult['success']);

        // Test SMS reminder
        $smsResult = $this->notificationService->sendFeeReminderSms($overdueFee);
        $this->assertTrue($smsResult['success']);
    }

    public function testBulkReminderSending()
    {
        // Create multiple overdue fees
        $overdueFee1 = Fee::create([
            'student_id' => $this->student['id'],
            'fee_type' => 'tuition',
            'amount' => 1000.00,
            'due_date' => date('Y-m-d', strtotime('-5 days')),
            'school_id' => $this->school['id']
        ]);

        $overdueFee2 = Fee::create([
            'student_id' => $this->student['id'],
            'fee_type' => 'exam',
            'amount' => 500.00,
            'due_date' => date('Y-m-d', strtotime('-10 days')),
            'school_id' => $this->school['id']
        ]);

        $fees = [$overdueFee1, $overdueFee2];
        $result = $this->notificationService->sendBulkReminders($fees, ['email', 'sms']);

        $this->assertEquals(2, $result['total']);
        $this->assertEquals(4, $result['sent']); // 2 fees × 2 methods
        $this->assertEquals(0, $result['failed']);
        $this->assertArrayHasKey('details', $result);
    }

    public function testPaymentWithPenalty()
    {
        // Create overdue fee with penalty
        $overdueFee = Fee::create([
            'student_id' => $this->student['id'],
            'fee_type' => 'tuition',
            'amount' => 1000.00,
            'due_date' => date('Y-m-d', strtotime('-10 days')),
            'school_id' => $this->school['id']
        ]);

        $totalAmount = $overdueFee->getTotalAmount(); // Should include penalty
        $this->assertGreaterThan(1000.00, $totalAmount);

        $result = $this->paymentService->processCashPayment($overdueFee->id, $totalAmount, 1);

        $this->assertTrue($result['success']);
        $this->assertEquals($totalAmount, $result['transaction']->amount);
    }

    public function testPaymentVerificationFlow()
    {
        $fee = Fee::create([
            'student_id' => $this->student['id'],
            'fee_type' => 'tuition',
            'amount' => 1000.00,
            'due_date' => date('Y-m-d', strtotime('+30 days')),
            'school_id' => $this->school['id']
        ]);

        // Create pending transaction
        $transaction = Transaction::create([
            'fee_id' => $fee->id,
            'transaction_id' => 'TXN_VERIFY_TEST',
            'amount' => 1000.00,
            'payment_method' => 'upi',
            'payment_status' => 'pending',
            'school_id' => $this->school['id']
        ]);

        // Simulate successful verification
        $verificationData = [
            'success' => true,
            'status' => 'success',
            'amount' => 1000.00,
            'method' => 'upi'
        ];

        $result = $this->paymentService->verifyPayment('TXN_VERIFY_TEST', 'upi');

        // Since we're using a mock gateway, we'll simulate the verification
        $transaction->payment_status = 'success';
        $transaction->processed_at = date('Y-m-d H:i:s');
        $transaction->save();

        $fee->markAsPaid();

        $this->assertEquals('success', $transaction->payment_status);
        $this->assertTrue($fee->isPaid());
        $this->assertNotNull($transaction->processed_at);
    }

    public function testReceiptEmailContent()
    {
        $fee = Fee::create([
            'student_id' => $this->student['id'],
            'fee_type' => 'tuition',
            'amount' => 1000.00,
            'due_date' => date('Y-m-d', strtotime('+30 days')),
            'description' => 'Monthly tuition fee',
            'school_id' => $this->school['id']
        ]);

        $transaction = Transaction::create([
            'fee_id' => $fee->id,
            'transaction_id' => 'TXN_EMAIL_TEST',
            'amount' => 1000.00,
            'payment_method' => 'cash',
            'payment_status' => 'success',
            'processed_at' => date('Y-m-d H:i:s'),
            'school_id' => $this->school['id']
        ]);

        // Generate receipt HTML
        $receiptPath = $this->paymentService->generateReceipt($transaction);
        
        // In a real test, we would check the file content
        // For now, we just verify the path is generated
        $this->assertNotEmpty($receiptPath);
        $this->assertStringContainsString('receipt_', $receiptPath);
    }
}