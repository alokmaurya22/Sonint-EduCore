<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\Fee;
use App\Models\Student;
use App\Models\School;

/**
 * Fee Model Test
 * Tests fee model functionality including calculations and validations
 */
class FeeModelTest extends TestCase
{
    private $school;
    private $student;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create test data
        $this->school = $this->createTestSchool();
        $this->student = $this->createTestStudent(['school_id' => $this->school['id']]);
        
        // Create fees table for testing
        $this->createFeesTable();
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

    public function testFeeCreation()
    {
        $feeData = [
            'student_id' => $this->student['id'],
            'fee_type' => 'tuition',
            'amount' => 1000.00,
            'due_date' => date('Y-m-d', strtotime('+30 days')),
            'school_id' => $this->school['id']
        ];

        $fee = Fee::create($feeData);

        $this->assertNotNull($fee);
        $this->assertEquals($feeData['student_id'], $fee->student_id);
        $this->assertEquals($feeData['fee_type'], $fee->fee_type);
        $this->assertEquals($feeData['amount'], $fee->amount);
        $this->assertEquals('pending', $fee->status);
    }

    public function testFeeValidation()
    {
        $fee = new Fee($this->db);
        
        // Test missing required fields
        $errors = $fee->validate([]);
        $this->assertNotEmpty($errors);
        
        // Test valid data
        $validData = [
            'student_id' => $this->student['id'],
            'fee_type' => 'tuition',
            'amount' => 1000.00,
            'due_date' => date('Y-m-d', strtotime('+30 days')),
            'school_id' => $this->school['id']
        ];
        
        $errors = $fee->validate($validData);
        $this->assertEmpty($errors);
    }

    public function testFeeStatusChecks()
    {
        $fee = Fee::create([
            'student_id' => $this->student['id'],
            'fee_type' => 'tuition',
            'amount' => 1000.00,
            'due_date' => date('Y-m-d', strtotime('+30 days')),
            'school_id' => $this->school['id']
        ]);

        // Test pending status
        $this->assertFalse($fee->isPaid());
        $this->assertFalse($fee->isOverdue());
        $this->assertFalse($fee->isWaived());

        // Test paid status
        $fee->markAsPaid();
        $this->assertTrue($fee->isPaid());

        // Test waived status
        $fee->status = 'waived';
        $fee->save();
        $this->assertTrue($fee->isWaived());
    }

    public function testOverdueFeeDetection()
    {
        // Create overdue fee
        $overdueFee = Fee::create([
            'student_id' => $this->student['id'],
            'fee_type' => 'tuition',
            'amount' => 1000.00,
            'due_date' => date('Y-m-d', strtotime('-10 days')),
            'school_id' => $this->school['id']
        ]);

        $this->assertTrue($overdueFee->isOverdue());
        $this->assertEquals(10, $overdueFee->getDaysOverdue());
    }

    public function testPenaltyCalculation()
    {
        // Create overdue fee
        $overdueFee = Fee::create([
            'student_id' => $this->student['id'],
            'fee_type' => 'tuition',
            'amount' => 1000.00,
            'due_date' => date('Y-m-d', strtotime('-10 days')),
            'school_id' => $this->school['id']
        ]);

        $penalty = $overdueFee->calculatePenalty();
        
        // Tuition fee has 2% penalty per day, so 10 days = 20% of 1000 = 200
        $expectedPenalty = 200.00;
        $this->assertEquals($expectedPenalty, $penalty);

        // Test total amount including penalty
        $totalAmount = $overdueFee->getTotalAmount();
        $this->assertEquals(1200.00, $totalAmount);
    }

    public function testMaximumPenalty()
    {
        // Create fee overdue by 50 days (should hit max penalty of 25%)
        $overdueFee = Fee::create([
            'student_id' => $this->student['id'],
            'fee_type' => 'tuition',
            'amount' => 1000.00,
            'due_date' => date('Y-m-d', strtotime('-50 days')),
            'school_id' => $this->school['id']
        ]);

        $penalty = $overdueFee->calculatePenalty();
        
        // Maximum penalty is 25% of amount
        $expectedPenalty = 250.00;
        $this->assertEquals($expectedPenalty, $penalty);
    }

    public function testEarlyPaymentDiscount()
    {
        // Create fee due in 21 days (3 weeks early = 3% discount)
        $futureFee = Fee::create([
            'student_id' => $this->student['id'],
            'fee_type' => 'tuition',
            'amount' => 1000.00,
            'due_date' => date('Y-m-d', strtotime('+21 days')),
            'school_id' => $this->school['id']
        ]);

        $discount = $futureFee->calculateEarlyPaymentDiscount();
        
        // 21 days early = 3 weeks = 3% discount = 30
        $expectedDiscount = 30.00;
        $this->assertEquals($expectedDiscount, $discount);
    }

    public function testSiblingDiscount()
    {
        // Create second student with same guardian phone
        $sibling = $this->createTestStudent([
            'school_id' => $this->school['id'],
            'guardian_phone' => $this->student['guardian_phone']
        ]);

        $fee = Fee::create([
            'student_id' => $sibling['id'],
            'fee_type' => 'tuition',
            'amount' => 1000.00,
            'due_date' => date('Y-m-d', strtotime('+30 days')),
            'school_id' => $this->school['id']
        ]);

        $discount = $fee->calculateSiblingDiscount();
        
        // Second child gets 10% discount
        $expectedDiscount = 100.00;
        $this->assertEquals($expectedDiscount, $discount);
    }

    public function testCustomDiscount()
    {
        $fee = Fee::create([
            'student_id' => $this->student['id'],
            'fee_type' => 'tuition',
            'amount' => 1000.00,
            'due_date' => date('Y-m-d', strtotime('+30 days')),
            'school_id' => $this->school['id']
        ]);

        $discount = $fee->applyCustomDiscount(15.0, 'Merit scholarship');
        
        // 15% of 1000 = 150
        $expectedDiscount = 150.00;
        $this->assertEquals($expectedDiscount, $discount);
    }

    public function testNetPayableAmount()
    {
        // Create overdue fee
        $fee = Fee::create([
            'student_id' => $this->student['id'],
            'fee_type' => 'tuition',
            'amount' => 1000.00,
            'due_date' => date('Y-m-d', strtotime('-5 days')),
            'school_id' => $this->school['id']
        ]);

        // Test with early payment discount (should not apply to overdue)
        $netAmount = $fee->getNetPayableAmount(['early_payment' => true]);
        
        // Base amount (1000) + penalty (5 days * 2% = 100) = 1100
        $expectedAmount = 1100.00;
        $this->assertEquals($expectedAmount, $netAmount);

        // Test with custom discount
        $netAmount = $fee->getNetPayableAmount(['custom_percent' => 10]);
        
        // Base amount (1000) + penalty (100) - discount (100) = 1000
        $expectedAmount = 1000.00;
        $this->assertEquals($expectedAmount, $netAmount);
    }

    public function testFeeTypeConstants()
    {
        $this->assertEquals('tuition', Fee::TYPE_TUITION);
        $this->assertEquals('exam', Fee::TYPE_EXAM);
        $this->assertEquals('transport', Fee::TYPE_TRANSPORT);
        $this->assertEquals('library', Fee::TYPE_LIBRARY);
        $this->assertEquals('other', Fee::TYPE_OTHER);
    }

    public function testStatusConstants()
    {
        $this->assertEquals('pending', Fee::STATUS_PENDING);
        $this->assertEquals('paid', Fee::STATUS_PAID);
        $this->assertEquals('overdue', Fee::STATUS_OVERDUE);
        $this->assertEquals('waived', Fee::STATUS_WAIVED);
    }

    public function testPenaltyRatesConfiguration()
    {
        $this->assertEquals(2.0, Fee::PENALTY_RATES[Fee::TYPE_TUITION]);
        $this->assertEquals(1.5, Fee::PENALTY_RATES[Fee::TYPE_EXAM]);
        $this->assertEquals(1.0, Fee::PENALTY_RATES[Fee::TYPE_TRANSPORT]);
        $this->assertEquals(0.5, Fee::PENALTY_RATES[Fee::TYPE_LIBRARY]);
        $this->assertEquals(1.0, Fee::PENALTY_RATES[Fee::TYPE_OTHER]);
    }

    public function testStaticMethods()
    {
        // Create test fees
        $pendingFee = Fee::create([
            'student_id' => $this->student['id'],
            'fee_type' => 'tuition',
            'amount' => 1000.00,
            'due_date' => date('Y-m-d', strtotime('+30 days')),
            'school_id' => $this->school['id']
        ]);

        $overdueFee = Fee::create([
            'student_id' => $this->student['id'],
            'fee_type' => 'exam',
            'amount' => 500.00,
            'due_date' => date('Y-m-d', strtotime('-5 days')),
            'school_id' => $this->school['id']
        ]);

        // Test getPendingForStudent
        $pendingFees = Fee::getPendingForStudent($this->student['id']);
        $this->assertCount(2, $pendingFees);

        // Test getOverdueForSchool
        $overdueFees = Fee::getOverdueForSchool($this->school['id']);
        $this->assertCount(1, $overdueFees);

        // Test getByTypeForSchool
        $tuitionFees = Fee::getByTypeForSchool($this->school['id'], 'tuition');
        $this->assertCount(1, $tuitionFees);
    }
}