<?php

namespace App\Services;

use App\Models\Fee;
use App\Models\FeeType;
use App\Models\Student;
use App\Models\Transaction;
use App\Core\Database;
use App\Core\Container;

/**
 * Fee Service
 * Handles complex fee operations and business logic
 */
class FeeService
{
    private $db;

    public function __construct(Database $db = null)
    {
        $this->db = $db ?? Container::getInstance()->resolve(Database::class);
    }

    /**
     * Create bulk fees for a class
     */
    public function createBulkFeesForClass(int $classId, string $feeType, float $amount, string $dueDate, int $schoolId): array
    {
        $students = Student::where('class_id', $classId)
                          ->where('school_id', $schoolId)
                          ->where('status', 'active')
                          ->get();

        $createdFees = [];
        
        foreach ($students as $student) {
            $fee = Fee::create([
                'student_id' => $student->id,
                'fee_type' => $feeType,
                'amount' => $amount,
                'due_date' => $dueDate,
                'school_id' => $schoolId,
                'description' => ucfirst($feeType) . ' fee for ' . date('F Y', strtotime($dueDate))
            ]);
            
            $createdFees[] = $fee;
        }

        return $createdFees;
    }

    /**
     * Calculate fee summary for a student
     */
    public function getStudentFeeSummary(int $studentId): array
    {
        $fees = Fee::where('student_id', $studentId)->get();
        
        $summary = [
            'total_fees' => 0,
            'paid_fees' => 0,
            'pending_fees' => 0,
            'overdue_fees' => 0,
            'total_amount' => 0.0,
            'paid_amount' => 0.0,
            'pending_amount' => 0.0,
            'penalty_amount' => 0.0,
            'fees_by_type' => []
        ];

        foreach ($fees as $fee) {
            $summary['total_fees']++;
            $summary['total_amount'] += $fee->amount;
            
            if ($fee->isPaid()) {
                $summary['paid_fees']++;
                $summary['paid_amount'] += $fee->amount;
            } elseif ($fee->isOverdue()) {
                $summary['overdue_fees']++;
                $summary['pending_amount'] += $fee->getTotalAmount();
                $summary['penalty_amount'] += $fee->calculatePenalty();
            } else {
                $summary['pending_fees']++;
                $summary['pending_amount'] += $fee->amount;
            }

            // Group by fee type
            if (!isset($summary['fees_by_type'][$fee->fee_type])) {
                $summary['fees_by_type'][$fee->fee_type] = [
                    'count' => 0,
                    'total_amount' => 0.0,
                    'paid_amount' => 0.0,
                    'pending_amount' => 0.0
                ];
            }
            
            $summary['fees_by_type'][$fee->fee_type]['count']++;
            $summary['fees_by_type'][$fee->fee_type]['total_amount'] += $fee->amount;
            
            if ($fee->isPaid()) {
                $summary['fees_by_type'][$fee->fee_type]['paid_amount'] += $fee->amount;
            } else {
                $summary['fees_by_type'][$fee->fee_type]['pending_amount'] += $fee->getTotalAmount();
            }
        }

        return $summary;
    }

    /**
     * Get school fee collection summary
     */
    public function getSchoolCollectionSummary(int $schoolId, string $period = 'current_month'): array
    {
        $dateCondition = $this->getDateCondition($period);
        
        $sql = "SELECT 
                    COUNT(*) as total_fees,
                    SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) as paid_fees,
                    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_fees,
                    SUM(CASE WHEN status = 'overdue' THEN 1 ELSE 0 END) as overdue_fees,
                    SUM(amount) as total_amount,
                    SUM(CASE WHEN status = 'paid' THEN amount ELSE 0 END) as collected_amount,
                    SUM(CASE WHEN status IN ('pending', 'overdue') THEN amount ELSE 0 END) as pending_amount
                FROM fees 
                WHERE school_id = ? {$dateCondition}";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$schoolId]);
        
        $result = $stmt->fetch(\PDO::FETCH_ASSOC);
        
        // Calculate collection percentage
        $result['collection_percentage'] = $result['total_amount'] > 0 
            ? round(($result['collected_amount'] / $result['total_amount']) * 100, 2)
            : 0;

        return $result;
    }

    /**
     * Process fee payment
     */
    public function processPayment(int $feeId, float $amount, string $paymentMethod, array $discounts = []): array
    {
        $fee = Fee::find($feeId);
        if (!$fee) {
            return ['success' => false, 'message' => 'Fee not found'];
        }

        if ($fee->isPaid()) {
            return ['success' => false, 'message' => 'Fee already paid'];
        }

        $netAmount = $fee->getNetPayableAmount($discounts);
        
        if ($amount < $netAmount) {
            return ['success' => false, 'message' => 'Insufficient payment amount'];
        }

        // Create transaction
        $transaction = Transaction::create([
            'fee_id' => $feeId,
            'transaction_id' => Transaction::generateTransactionId(),
            'amount' => $amount,
            'payment_method' => $paymentMethod,
            'payment_status' => 'success',
            'processed_at' => date('Y-m-d H:i:s'),
            'school_id' => $fee->school_id
        ]);

        // Mark fee as paid
        $fee->markAsPaid();

        return [
            'success' => true,
            'message' => 'Payment processed successfully',
            'transaction' => $transaction,
            'fee' => $fee
        ];
    }

    /**
     * Generate fee reminders for overdue payments
     */
    public function generateFeeReminders(int $schoolId): array
    {
        $overdueFees = Fee::getOverdueForSchool($schoolId);
        $reminders = [];

        foreach ($overdueFees as $fee) {
            $student = $fee->student();
            if (!$student || !$student->guardian_email) {
                continue;
            }

            $penalty = $fee->calculatePenalty();
            $totalAmount = $fee->getTotalAmount();
            
            $reminders[] = [
                'student_id' => $student->id,
                'student_name' => $student->first_name . ' ' . $student->last_name,
                'guardian_email' => $student->guardian_email,
                'guardian_phone' => $student->guardian_phone,
                'fee_type' => $fee->fee_type,
                'original_amount' => $fee->amount,
                'penalty_amount' => $penalty,
                'total_amount' => $totalAmount,
                'due_date' => $fee->due_date,
                'days_overdue' => $fee->getDaysOverdue()
            ];
        }

        return $reminders;
    }

    /**
     * Apply bulk discount to fees
     */
    public function applyBulkDiscount(array $feeIds, float $discountPercent, string $reason): array
    {
        $results = [];
        
        foreach ($feeIds as $feeId) {
            $fee = Fee::find($feeId);
            if (!$fee || $fee->isPaid()) {
                continue;
            }

            $discountAmount = $fee->applyCustomDiscount($discountPercent, $reason);
            $newAmount = $fee->amount - $discountAmount;
            
            $fee->amount = max(0, $newAmount);
            $fee->description = ($fee->description ?? '') . " | Discount: {$discountPercent}% - {$reason}";
            $fee->save();
            
            $results[] = [
                'fee_id' => $feeId,
                'original_amount' => $fee->amount + $discountAmount,
                'discount_amount' => $discountAmount,
                'new_amount' => $fee->amount
            ];
        }

        return $results;
    }

    /**
     * Get payment analytics for dashboard
     */
    public function getPaymentAnalytics(int $schoolId, string $period = 'last_6_months'): array
    {
        $months = $this->getMonthsForPeriod($period);
        $analytics = [];

        foreach ($months as $month) {
            $monthlyData = Fee::getMonthlyCollectionSummary($schoolId, $month);
            $transactionData = Transaction::getMonthlyRevenueForSchool($schoolId, $month);
            
            $analytics[] = [
                'month' => $month,
                'month_name' => date('F Y', strtotime($month . '-01')),
                'fees_data' => $monthlyData,
                'revenue' => $transactionData
            ];
        }

        return $analytics;
    }

    /**
     * Auto-update overdue fees and calculate penalties
     */
    public function updateOverdueFees(int $schoolId): array
    {
        $updatedCount = Fee::updateOverdueFees($schoolId);
        $overdueFees = Fee::getOverdueForSchool($schoolId);
        
        $totalPenalty = 0;
        foreach ($overdueFees as $fee) {
            $totalPenalty += $fee->calculatePenalty();
        }

        return [
            'updated_fees' => $updatedCount,
            'total_overdue' => count($overdueFees),
            'total_penalty' => $totalPenalty
        ];
    }

    /**
     * Get date condition for SQL queries
     */
    private function getDateCondition(string $period): string
    {
        switch ($period) {
            case 'current_month':
                return "AND DATE_FORMAT(created_at, '%Y-%m') = DATE_FORMAT(NOW(), '%Y-%m')";
            case 'last_month':
                return "AND DATE_FORMAT(created_at, '%Y-%m') = DATE_FORMAT(DATE_SUB(NOW(), INTERVAL 1 MONTH), '%Y-%m')";
            case 'current_year':
                return "AND YEAR(created_at) = YEAR(NOW())";
            case 'last_year':
                return "AND YEAR(created_at) = YEAR(NOW()) - 1";
            default:
                return "";
        }
    }

    /**
     * Get months for analytics period
     */
    private function getMonthsForPeriod(string $period): array
    {
        $months = [];
        $count = $period === 'last_6_months' ? 6 : 12;
        
        for ($i = $count - 1; $i >= 0; $i--) {
            $months[] = date('Y-m', strtotime("-{$i} months"));
        }
        
        return $months;
    }
}