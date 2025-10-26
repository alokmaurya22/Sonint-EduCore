<?php

namespace App\Models;

use App\Core\Model;

/**
 * Fee Model
 * Represents fee records for students
 */
class Fee extends Model
{
    protected $table = 'fees';
    
    protected $fillable = [
        'student_id',
        'fee_type',
        'amount',
        'due_date',
        'status',
        'description',
        'school_id'
    ];

    protected $guarded = [
        'id',
        'created_at',
        'updated_at'
    ];

    // Fee type constants
    const TYPE_TUITION = 'tuition';
    const TYPE_EXAM = 'exam';
    const TYPE_TRANSPORT = 'transport';
    const TYPE_LIBRARY = 'library';
    const TYPE_OTHER = 'other';

    // Status constants
    const STATUS_PENDING = 'pending';
    const STATUS_PAID = 'paid';
    const STATUS_OVERDUE = 'overdue';
    const STATUS_WAIVED = 'waived';

    // Penalty configuration (per day after due date)
    const PENALTY_RATES = [
        self::TYPE_TUITION => 2.0,    // 2% per day
        self::TYPE_EXAM => 1.5,       // 1.5% per day
        self::TYPE_TRANSPORT => 1.0,  // 1% per day
        self::TYPE_LIBRARY => 0.5,    // 0.5% per day
        self::TYPE_OTHER => 1.0       // 1% per day
    ];

    // Maximum penalty percentage
    const MAX_PENALTY_PERCENT = 25.0;

    /**
     * Get student
     */
    public function student(): ?Student
    {
        return Student::find($this->student_id);
    }

    /**
     * Get school
     */
    public function school(): ?School
    {
        return School::find($this->school_id);
    }

    /**
     * Get all transactions for this fee
     */
    public function transactions(): array
    {
        return Transaction::where('fee_id', $this->id)->get();
    }

    /**
     * Get successful transactions for this fee
     */
    public function successfulTransactions(): array
    {
        return Transaction::where('fee_id', $this->id)
                         ->where('payment_status', 'success')
                         ->get();
    }

    /**
     * Check if fee is overdue
     */
    public function isOverdue(): bool
    {
        return $this->status === 'pending' && strtotime($this->due_date) < time();
    }

    /**
     * Check if fee is paid
     */
    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    /**
     * Check if fee is waived
     */
    public function isWaived(): bool
    {
        return $this->status === 'waived';
    }

    /**
     * Get days overdue
     */
    public function getDaysOverdue(): int
    {
        if (!$this->isOverdue()) {
            return 0;
        }
        
        $dueDate = strtotime($this->due_date);
        $currentDate = time();
        
        return max(0, floor(($currentDate - $dueDate) / (24 * 60 * 60)));
    }

    /**
     * Calculate penalty amount based on days overdue
     */
    public function calculatePenalty(): float
    {
        $daysOverdue = $this->getDaysOverdue();
        
        if ($daysOverdue <= 0) {
            return 0.0;
        }

        $penaltyRate = self::PENALTY_RATES[$this->fee_type] ?? 1.0;
        $penaltyPercent = min($daysOverdue * $penaltyRate, self::MAX_PENALTY_PERCENT);
        
        return round(($this->amount * $penaltyPercent) / 100, 2);
    }

    /**
     * Get total amount including penalty
     */
    public function getTotalAmount(): float
    {
        return $this->amount + $this->calculatePenalty();
    }

    /**
     * Calculate discount based on early payment
     */
    public function calculateEarlyPaymentDiscount(): float
    {
        $dueDate = strtotime($this->due_date);
        $currentDate = time();
        $daysEarly = floor(($dueDate - $currentDate) / (24 * 60 * 60));
        
        // Early payment discount: 1% for every 7 days early, max 5%
        if ($daysEarly > 0) {
            $discountPercent = min(floor($daysEarly / 7) * 1.0, 5.0);
            return round(($this->amount * $discountPercent) / 100, 2);
        }
        
        return 0.0;
    }

    /**
     * Apply sibling discount (10% for 2nd child, 15% for 3rd+ child)
     */
    public function calculateSiblingDiscount(): float
    {
        $student = $this->student();
        if (!$student) {
            return 0.0;
        }

        // Count siblings in the same school
        $siblingCount = Student::where('guardian_phone', $student->guardian_phone)
                              ->where('school_id', $this->school_id)
                              ->where('status', 'active')
                              ->count();

        if ($siblingCount >= 3) {
            return round($this->amount * 0.15, 2); // 15% for 3rd+ child
        } elseif ($siblingCount >= 2) {
            return round($this->amount * 0.10, 2); // 10% for 2nd child
        }

        return 0.0;
    }

    /**
     * Apply custom discount
     */
    public function applyCustomDiscount(float $discountPercent, string $reason = ''): float
    {
        $discountPercent = max(0, min(100, $discountPercent)); // Clamp between 0-100%
        return round(($this->amount * $discountPercent) / 100, 2);
    }

    /**
     * Get net payable amount after all calculations
     */
    public function getNetPayableAmount(array $discounts = []): float
    {
        $baseAmount = $this->amount;
        $penalty = $this->calculatePenalty();
        
        // Calculate total discounts
        $totalDiscount = 0.0;
        
        // Early payment discount
        if (isset($discounts['early_payment']) && $discounts['early_payment']) {
            $totalDiscount += $this->calculateEarlyPaymentDiscount();
        }
        
        // Sibling discount
        if (isset($discounts['sibling']) && $discounts['sibling']) {
            $totalDiscount += $this->calculateSiblingDiscount();
        }
        
        // Custom discount
        if (isset($discounts['custom_percent'])) {
            $totalDiscount += $this->applyCustomDiscount($discounts['custom_percent']);
        }
        
        // Net amount = Base + Penalty - Discounts (minimum 0)
        return max(0, $baseAmount + $penalty - $totalDiscount);
    }

    /**
     * Mark fee as paid
     */
    public function markAsPaid(): bool
    {
        $this->status = self::STATUS_PAID;
        return $this->save();
    }

    /**
     * Mark fee as overdue
     */
    public function markAsOverdue(): bool
    {
        $this->status = self::STATUS_OVERDUE;
        return $this->save();
    }

    /**
     * Waive the fee
     */
    public function waive(): bool
    {
        $this->status = self::STATUS_WAIVED;
        return $this->save();
    }

    /**
     * Get pending fees for a student
     */
    public static function getPendingForStudent(int $studentId): array
    {
        return static::where('student_id', $studentId)
                    ->where('status', self::STATUS_PENDING)
                    ->get();
    }

    /**
     * Get overdue fees for a school
     */
    public static function getOverdueForSchool(int $schoolId): array
    {
        return static::where('school_id', $schoolId)
                    ->where('status', self::STATUS_PENDING)
                    ->where('due_date', '<', date('Y-m-d'))
                    ->get();
    }

    /**
     * Get fees by type for a school
     */
    public static function getByTypeForSchool(int $schoolId, string $feeType): array
    {
        return static::where('school_id', $schoolId)
                    ->where('fee_type', $feeType)
                    ->get();
    }

    /**
     * Get monthly fee collection summary
     */
    public static function getMonthlyCollectionSummary(int $schoolId, string $month): array
    {
        $instance = new static();
        $sql = "SELECT 
                    fee_type,
                    COUNT(*) as total_fees,
                    SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) as paid_fees,
                    SUM(amount) as total_amount,
                    SUM(CASE WHEN status = 'paid' THEN amount ELSE 0 END) as collected_amount
                FROM {$instance->table} 
                WHERE school_id = ? AND DATE_FORMAT(created_at, '%Y-%m') = ?
                GROUP BY fee_type";
        
        $stmt = $instance->db->prepare($sql);
        $stmt->execute([$schoolId, $month]);
        
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Auto-update overdue fees
     */
    public static function updateOverdueFees(int $schoolId): int
    {
        $instance = new static();
        $sql = "UPDATE {$instance->table} 
                SET status = 'overdue' 
                WHERE school_id = ? AND status = 'pending' AND due_date < CURDATE()";
        
        $stmt = $instance->db->prepare($sql);
        $stmt->execute([$schoolId]);
        
        return $stmt->rowCount();
    }

    /**
     * Validate fee data
     */
    public function validate(array $rules = []): array
    {
        $defaultRules = [
            'student_id' => 'required|integer|exists:students,id',
            'fee_type' => 'required|in:tuition,exam,transport,library,other',
            'amount' => 'required|numeric|min:0',
            'due_date' => 'required|date',
            'status' => 'in:pending,paid,overdue,waived',
            'school_id' => 'required|integer|exists:schools,id'
        ];

        return parent::validate(array_merge($defaultRules, $rules));
    }
}