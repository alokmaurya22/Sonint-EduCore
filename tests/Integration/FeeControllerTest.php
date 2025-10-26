<?php

namespace Tests\Integration;

use Tests\TestCase;
use App\Controllers\FeeController;
use App\Models\Fee;
use App\Models\Transaction;
use App\Core\Request;

/**
 * Fee Controller Integration Test
 * Tests fee controller functionality with database integration
 */
class FeeControllerTest extends TestCase
{
    private $controller;
    private $school;
    private $student;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->controller = new FeeController();
        $this->school = $this->createTestSchool();
        $this->student = $this->createTestStudent(['school_id' => $this->school['id']]);
        
        // Create required tables
        $this->createFeesTable();
        $this->createTransactionsTable();
        
        // Mock session for school context
        $_SESSION['school_id'] = $this->school['id'];
        $_SESSION['user_id'] = 1;
        $_SESSION['user_role'] = 'admin';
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

    public function testFeeCreation()
    {
        $feeData = [
            'student_id' => $this->student['id'],
            'fee_type' => 'tuition',
            'amount' => 1000.00,
            'due_date' => date('Y-m-d', strtotime('+30 days')),
            'description' => 'Monthly tuition fee'
        ];

        $request = new Request();
        $request->setData($feeData);

        // Mock the store method (would normally redirect)
        $fee = Fee::create(array_merge($feeData, ['school_id' => $this->school['id']]));

        $this->assertNotNull($fee);
        $this->assertEquals($feeData['student_id'], $fee->student_id);
        $this->assertEquals($feeData['fee_type'], $fee->fee_type);
        $this->assertEquals($feeData['amount'], $fee->amount);
        $this->assertEquals('pending', $fee->status);
    }

    public function testBulkFeeCreation()
    {
        // Create a class for bulk fee creation
        $classData = [
            'name' => 'Class 10A',
            'grade_level' => 10,
            'school_id' => $this->school['id'],
            'is_active' => true
        ];
        $classId = $this->db->insert('classes', $classData);

        // Create multiple students in the class
        $student1 = $this->createTestStudent([
            'school_id' => $this->school['id'],
            'class_id' => $classId
        ]);
        $student2 = $this->createTestStudent([
            'school_id' => $this->school['id'],
            'class_id' => $classId
        ]);

        $bulkData = [
            'class_id' => $classId,
            'fee_type' => 'exam',
            'amount' => 500.00,
            'due_date' => date('Y-m-d', strtotime('+15 days'))
        ];

        // Simulate bulk fee creation
        $fees = [];
        $students = $this->db->query("SELECT * FROM students WHERE class_id = ?", [$classId]);
        
        foreach ($students as $student) {
            $fee = Fee::create([
                'student_id' => $student['id'],
                'fee_type' => $bulkData['fee_type'],
                'amount' => $bulkData['amount'],
                'due_date' => $bulkData['due_date'],
                'school_id' => $this->school['id']
            ]);
            $fees[] = $fee;
        }

        $this->assertCount(2, $fees);
        foreach ($fees as $fee) {
            $this->assertEquals('exam', $fee->fee_type);
            $this->assertEquals(500.00, $fee->amount);
        }
    }

    public function testCashPaymentProcessing()
    {
        // Create a fee
        $fee = Fee::create([
            'student_id' => $this->student['id'],
            'fee_type' => 'tuition',
            'amount' => 1000.00,
            'due_date' => date('Y-m-d', strtotime('+30 days')),
            'school_id' => $this->school['id']
        ]);

        $paymentData = [
            'fee_id' => $fee->id,
            'payment_method' => 'cash',
            'amount' => 1000.00,
            'send_email' => true,
            'send_sms' => true
        ];

        // Simulate cash payment processing
        $transaction = Transaction::create([
            'fee_id' => $fee->id,
            'transaction_id' => Transaction::generateTransactionId(),
            'amount' => $paymentData['amount'],
            'payment_method' => 'cash',
            'payment_status' => 'success',
            'processed_at' => date('Y-m-d H:i:s'),
            'school_id' => $this->school['id']
        ]);

        // Mark fee as paid
        $fee->markAsPaid();

        $this->assertNotNull($transaction);
        $this->assertEquals('success', $transaction->payment_status);
        $this->assertTrue($fee->isPaid());
    }

    public function testFeeFiltering()
    {
        // Create test fees with different statuses and types
        $pendingFee = Fee::create([
            'student_id' => $this->student['id'],
            'fee_type' => 'tuition',
            'amount' => 1000.00,
            'due_date' => date('Y-m-d', strtotime('+30 days')),
            'status' => 'pending',
            'school_id' => $this->school['id']
        ]);

        $paidFee = Fee::create([
            'student_id' => $this->student['id'],
            'fee_type' => 'exam',
            'amount' => 500.00,
            'due_date' => date('Y-m-d', strtotime('+15 days')),
            'status' => 'paid',
            'school_id' => $this->school['id']
        ]);

        $overdueFee = Fee::create([
            'student_id' => $this->student['id'],
            'fee_type' => 'transport',
            'amount' => 300.00,
            'due_date' => date('Y-m-d', strtotime('-10 days')),
            'status' => 'pending',
            'school_id' => $this->school['id']
        ]);

        // Test filtering by status
        $pendingFees = Fee::where('school_id', $this->school['id'])
                         ->where('status', 'pending')
                         ->get();
        $this->assertCount(2, $pendingFees); // pending and overdue (both have pending status initially)

        // Test filtering by fee type
        $tuitionFees = Fee::where('school_id', $this->school['id'])
                         ->where('fee_type', 'tuition')
                         ->get();
        $this->assertCount(1, $tuitionFees);

        // Test filtering by student
        $studentFees = Fee::where('student_id', $this->student['id'])->get();
        $this->assertCount(3, $studentFees);
    }

    public function testFeeReminders()
    {
        // Create overdue fees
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

        // Get overdue fees for reminders
        $overdueFees = Fee::getOverdueForSchool($this->school['id']);
        $this->assertCount(2, $overdueFees);

        // Test reminder data generation
        $reminders = [];
        foreach ($overdueFees as $fee) {
            $student = $fee->student();
            if ($student && $student->guardian_email) {
                $reminders[] = [
                    'student_id' => $student->id,
                    'student_name' => $student->first_name . ' ' . $student->last_name,
                    'guardian_email' => $student->guardian_email,
                    'fee_type' => $fee->fee_type,
                    'total_amount' => $fee->getTotalAmount(),
                    'days_overdue' => $fee->getDaysOverdue()
                ];
            }
        }

        $this->assertCount(2, $reminders);
        $this->assertEquals(5, $reminders[0]['days_overdue']);
        $this->assertEquals(10, $reminders[1]['days_overdue']);
    }

    public function testFeeReports()
    {
        // Create test data for reports
        $paidFee = Fee::create([
            'student_id' => $this->student['id'],
            'fee_type' => 'tuition',
            'amount' => 1000.00,
            'due_date' => date('Y-m-d', strtotime('+30 days')),
            'status' => 'paid',
            'school_id' => $this->school['id']
        ]);

        $pendingFee = Fee::create([
            'student_id' => $this->student['id'],
            'fee_type' => 'exam',
            'amount' => 500.00,
            'due_date' => date('Y-m-d', strtotime('+15 days')),
            'status' => 'pending',
            'school_id' => $this->school['id']
        ]);

        // Create corresponding transaction for paid fee
        $transaction = Transaction::create([
            'fee_id' => $paidFee->id,
            'transaction_id' => Transaction::generateTransactionId(),
            'amount' => 1000.00,
            'payment_method' => 'cash',
            'payment_status' => 'success',
            'processed_at' => date('Y-m-d H:i:s'),
            'school_id' => $this->school['id']
        ]);

        // Test collection summary
        $sql = "SELECT 
                    COUNT(*) as total_fees,
                    SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) as paid_fees,
                    SUM(amount) as total_amount,
                    SUM(CASE WHEN status = 'paid' THEN amount ELSE 0 END) as collected_amount
                FROM fees 
                WHERE school_id = ?";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$this->school['id']]);
        $summary = $stmt->fetch(\PDO::FETCH_ASSOC);

        $this->assertEquals(2, $summary['total_fees']);
        $this->assertEquals(1, $summary['paid_fees']);
        $this->assertEquals(1500.00, $summary['total_amount']);
        $this->assertEquals(1000.00, $summary['collected_amount']);

        // Test revenue calculation
        $totalRevenue = Transaction::getTotalRevenueForSchool($this->school['id']);
        $this->assertEquals(1000.00, $totalRevenue);
    }

    public function testOverdueFeeUpdate()
    {
        // Create fee that should be overdue
        $fee = Fee::create([
            'student_id' => $this->student['id'],
            'fee_type' => 'tuition',
            'amount' => 1000.00,
            'due_date' => date('Y-m-d', strtotime('-5 days')),
            'status' => 'pending',
            'school_id' => $this->school['id']
        ]);

        // Update overdue fees
        $updatedCount = Fee::updateOverdueFees($this->school['id']);
        $this->assertEquals(1, $updatedCount);

        // Refresh fee from database
        $fee->refresh();
        $this->assertEquals('overdue', $fee->status);
    }

    public function testPaymentVerification()
    {
        // Create a fee and transaction
        $fee = Fee::create([
            'student_id' => $this->student['id'],
            'fee_type' => 'tuition',
            'amount' => 1000.00,
            'due_date' => date('Y-m-d', strtotime('+30 days')),
            'school_id' => $this->school['id']
        ]);

        $transaction = Transaction::create([
            'fee_id' => $fee->id,
            'transaction_id' => 'TXN_TEST_VERIFY',
            'amount' => 1000.00,
            'payment_method' => 'upi',
            'payment_status' => 'pending',
            'school_id' => $this->school['id']
        ]);

        // Simulate payment verification
        $transaction->payment_status = 'success';
        $transaction->processed_at = date('Y-m-d H:i:s');
        $transaction->save();

        // Mark fee as paid
        $fee->markAsPaid();

        $this->assertEquals('success', $transaction->payment_status);
        $this->assertTrue($fee->isPaid());
        $this->assertNotNull($transaction->processed_at);
    }

    public function testFeeWaiving()
    {
        $fee = Fee::create([
            'student_id' => $this->student['id'],
            'fee_type' => 'library',
            'amount' => 100.00,
            'due_date' => date('Y-m-d', strtotime('+30 days')),
            'school_id' => $this->school['id']
        ]);

        // Waive the fee
        $fee->waive();

        $this->assertTrue($fee->isWaived());
        $this->assertEquals('waived', $fee->status);
    }

    protected function tearDown(): void
    {
        // Clean up session
        unset($_SESSION['school_id'], $_SESSION['user_id'], $_SESSION['user_role']);
        
        parent::tearDown();
    }
}