<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\Transaction;
use App\Models\Fee;

/**
 * Transaction Model Test
 * Tests transaction model functionality
 */
class TransactionModelTest extends TestCase
{
    private $school;
    private $student;
    private $fee;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create test data
        $this->school = $this->createTestSchool();
        $this->student = $this->createTestStudent(['school_id' => $this->school['id']]);
        
        // Create required tables
        $this->createFeesTable();
        $this->createTransactionsTable();
        
        // Create test fee
        $this->fee = $this->createTestFee();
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

    private function createTestFee(): array
    {
        $feeData = [
            'student_id' => $this->student['id'],
            'fee_type' => 'tuition',
            'amount' => 1000.00,
            'due_date' => date('Y-m-d', strtotime('+30 days')),
            'school_id' => $this->school['id']
        ];

        $id = $this->db->insert('fees', $feeData);
        return array_merge($feeData, ['id' => $id]);
    }

    public function testTransactionCreation()
    {
        $transactionData = [
            'fee_id' => $this->fee['id'],
            'transaction_id' => 'TXN_TEST_001',
            'amount' => 1000.00,
            'payment_method' => 'cash',
            'payment_status' => 'success',
            'school_id' => $this->school['id']
        ];

        $transaction = Transaction::create($transactionData);

        $this->assertNotNull($transaction);
        $this->assertEquals($transactionData['fee_id'], $transaction->fee_id);
        $this->assertEquals($transactionData['transaction_id'], $transaction->transaction_id);
        $this->assertEquals($transactionData['amount'], $transaction->amount);
        $this->assertEquals($transactionData['payment_method'], $transaction->payment_method);
        $this->assertEquals($transactionData['payment_status'], $transaction->payment_status);
    }

    public function testTransactionValidation()
    {
        $transaction = new Transaction($this->db);
        
        // Test missing required fields
        $errors = $transaction->validate([]);
        $this->assertNotEmpty($errors);
        
        // Test valid data
        $validData = [
            'fee_id' => $this->fee['id'],
            'transaction_id' => 'TXN_TEST_002',
            'amount' => 1000.00,
            'payment_method' => 'upi',
            'payment_status' => 'pending',
            'school_id' => $this->school['id']
        ];
        
        $errors = $transaction->validate($validData);
        $this->assertEmpty($errors);
    }

    public function testTransactionStatusChecks()
    {
        $transaction = Transaction::create([
            'fee_id' => $this->fee['id'],
            'transaction_id' => 'TXN_TEST_003',
            'amount' => 1000.00,
            'payment_method' => 'cash',
            'payment_status' => 'pending',
            'school_id' => $this->school['id']
        ]);

        // Test pending status
        $this->assertTrue($transaction->isPending());
        $this->assertFalse($transaction->isSuccessful());
        $this->assertFalse($transaction->isFailed());

        // Test successful status
        $transaction->markAsSuccessful();
        $this->assertTrue($transaction->isSuccessful());
        $this->assertFalse($transaction->isPending());
        $this->assertNotNull($transaction->processed_at);

        // Test failed status
        $transaction->payment_status = 'failed';
        $transaction->save();
        $this->assertTrue($transaction->isFailed());
    }

    public function testTransactionIdGeneration()
    {
        $transactionId = Transaction::generateTransactionId();
        
        $this->assertStringStartsWith('TXN_', $transactionId);
        $this->assertStringContainsString(date('Ymd'), $transactionId);
        
        // Test uniqueness
        $transactionId2 = Transaction::generateTransactionId();
        $this->assertNotEquals($transactionId, $transactionId2);
    }

    public function testTransactionRelationships()
    {
        $transaction = Transaction::create([
            'fee_id' => $this->fee['id'],
            'transaction_id' => 'TXN_TEST_004',
            'amount' => 1000.00,
            'payment_method' => 'cash',
            'payment_status' => 'success',
            'school_id' => $this->school['id']
        ]);

        // Test fee relationship
        $fee = $transaction->fee();
        $this->assertNotNull($fee);
        $this->assertEquals($this->fee['id'], $fee->id);

        // Test school relationship
        $school = $transaction->school();
        $this->assertNotNull($school);
        $this->assertEquals($this->school['id'], $school->id);
    }

    public function testStaticMethods()
    {
        // Create test transactions
        $cashTransaction = Transaction::create([
            'fee_id' => $this->fee['id'],
            'transaction_id' => 'TXN_CASH_001',
            'amount' => 500.00,
            'payment_method' => 'cash',
            'payment_status' => 'success',
            'school_id' => $this->school['id']
        ]);

        $upiTransaction = Transaction::create([
            'fee_id' => $this->fee['id'],
            'transaction_id' => 'TXN_UPI_001',
            'amount' => 300.00,
            'payment_method' => 'upi',
            'payment_status' => 'success',
            'school_id' => $this->school['id']
        ]);

        $failedTransaction = Transaction::create([
            'fee_id' => $this->fee['id'],
            'transaction_id' => 'TXN_FAILED_001',
            'amount' => 200.00,
            'payment_method' => 'gpay',
            'payment_status' => 'failed',
            'school_id' => $this->school['id']
        ]);

        // Test byPaymentMethod
        $cashTransactions = Transaction::byPaymentMethod('cash');
        $this->assertCount(1, $cashTransactions);

        // Test getSuccessfulForSchool
        $successfulTransactions = Transaction::getSuccessfulForSchool($this->school['id']);
        $this->assertCount(2, $successfulTransactions);

        // Test getTotalRevenueForSchool
        $totalRevenue = Transaction::getTotalRevenueForSchool($this->school['id']);
        $this->assertEquals(800.00, $totalRevenue); // 500 + 300

        // Test getMonthlyRevenueForSchool
        $currentMonth = date('Y-m');
        $monthlyRevenue = Transaction::getMonthlyRevenueForSchool($this->school['id'], $currentMonth);
        $this->assertEquals(800.00, $monthlyRevenue);
    }

    public function testTransactionGatewayResponse()
    {
        $gatewayResponse = [
            'gateway_transaction_id' => 'GTW_123456',
            'gateway_status' => 'SUCCESS',
            'gateway_message' => 'Payment completed successfully'
        ];

        $transaction = Transaction::create([
            'fee_id' => $this->fee['id'],
            'transaction_id' => 'TXN_TEST_005',
            'amount' => 1000.00,
            'payment_method' => 'upi',
            'payment_status' => 'success',
            'gateway_response' => json_encode($gatewayResponse),
            'school_id' => $this->school['id']
        ]);

        $this->assertNotNull($transaction->gateway_response);
        
        $decodedResponse = json_decode($transaction->gateway_response, true);
        $this->assertEquals($gatewayResponse['gateway_transaction_id'], $decodedResponse['gateway_transaction_id']);
    }

    public function testTransactionReceipt()
    {
        $transaction = Transaction::create([
            'fee_id' => $this->fee['id'],
            'transaction_id' => 'TXN_TEST_006',
            'amount' => 1000.00,
            'payment_method' => 'cash',
            'payment_status' => 'success',
            'receipt_path' => 'receipts/receipt_001.pdf',
            'school_id' => $this->school['id']
        ]);

        $this->assertNotNull($transaction->receipt_path);
        $this->assertEquals('receipts/receipt_001.pdf', $transaction->receipt_path);
    }

    public function testTransactionProcessedAt()
    {
        $transaction = Transaction::create([
            'fee_id' => $this->fee['id'],
            'transaction_id' => 'TXN_TEST_007',
            'amount' => 1000.00,
            'payment_method' => 'cash',
            'payment_status' => 'pending',
            'school_id' => $this->school['id']
        ]);

        // Initially no processed_at timestamp
        $this->assertNull($transaction->processed_at);

        // Mark as successful should set processed_at
        $transaction->markAsSuccessful();
        $this->assertNotNull($transaction->processed_at);

        // Test failed transaction also sets processed_at
        $failedTransaction = Transaction::create([
            'fee_id' => $this->fee['id'],
            'transaction_id' => 'TXN_TEST_008',
            'amount' => 1000.00,
            'payment_method' => 'upi',
            'payment_status' => 'pending',
            'school_id' => $this->school['id']
        ]);

        $failedTransaction->markAsFailed();
        $this->assertNotNull($failedTransaction->processed_at);
    }
}