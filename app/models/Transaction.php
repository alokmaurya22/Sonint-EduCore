<?php

namespace App\Models;

use App\Core\Model;

/**
 * Transaction Model
 * Represents payment transactions for fees
 */
class Transaction extends Model
{
    protected $table = 'transactions';
    
    protected $fillable = [
        'fee_id',
        'transaction_id',
        'amount',
        'payment_method',
        'payment_status',
        'gateway_response',
        'receipt_path',
        'processed_at',
        'school_id'
    ];

    protected $guarded = [
        'id',
        'created_at',
        'updated_at'
    ];

    /**
     * Get associated fee
     */
    public function fee(): ?Fee
    {
        return Fee::find($this->fee_id);
    }

    /**
     * Get school
     */
    public function school(): ?School
    {
        return School::find($this->school_id);
    }

    /**
     * Check if transaction is successful
     */
    public function isSuccessful(): bool
    {
        return $this->payment_status === 'success';
    }

    /**
     * Check if transaction is pending
     */
    public function isPending(): bool
    {
        return $this->payment_status === 'pending';
    }

    /**
     * Check if transaction failed
     */
    public function isFailed(): bool
    {
        return $this->payment_status === 'failed';
    }

    /**
     * Mark transaction as successful
     */
    public function markAsSuccessful(): bool
    {
        $this->payment_status = 'success';
        $this->processed_at = date('Y-m-d H:i:s');
        return $this->save();
    }

    /**
     * Mark transaction as failed
     */
    public function markAsFailed(): bool
    {
        $this->payment_status = 'failed';
        $this->processed_at = date('Y-m-d H:i:s');
        return $this->save();
    }

    /**
     * Generate unique transaction ID
     */
    public static function generateTransactionId(): string
    {
        return 'TXN_' . date('Ymd') . '_' . strtoupper(uniqid());
    }

    /**
     * Validate transaction data
     */
    public function validate(array $rules = []): array
    {
        $defaultRules = [
            'fee_id' => 'required|integer|exists:fees,id',
            'transaction_id' => 'required|string|unique:transactions,transaction_id',
            'amount' => 'required|numeric|min:0',
            'payment_method' => 'required|in:cash,upi,gpay,paytm,bank_transfer',
            'payment_status' => 'required|in:pending,success,failed,refunded',
            'school_id' => 'required|integer|exists:schools,id'
        ];

        return parent::validate(array_merge($defaultRules, $rules));
    }

    /**
     * Get transactions by payment method
     */
    public static function byPaymentMethod(string $method): array
    {
        $instance = new static();
        return static::where('payment_method', $method)->get();
    }

    /**
     * Get successful transactions for a school
     */
    public static function getSuccessfulForSchool(int $schoolId): array
    {
        return static::where('school_id', $schoolId)
                    ->where('payment_status', 'success')
                    ->get();
    }

    /**
     * Get total revenue for a school
     */
    public static function getTotalRevenueForSchool(int $schoolId): float
    {
        $instance = new static();
        $sql = "SELECT SUM(amount) as total FROM {$instance->table} 
                WHERE school_id = ? AND payment_status = 'success'";
        
        $stmt = $instance->db->prepare($sql);
        $stmt->execute([$schoolId]);
        
        $result = $stmt->fetch(\PDO::FETCH_ASSOC);
        return (float) ($result['total'] ?? 0);
    }

    /**
     * Get monthly revenue for a school
     */
    public static function getMonthlyRevenueForSchool(int $schoolId, string $month): float
    {
        $instance = new static();
        $sql = "SELECT SUM(amount) as total FROM {$instance->table} 
                WHERE school_id = ? AND payment_status = 'success' 
                AND DATE_FORMAT(processed_at, '%Y-%m') = ?";
        
        $stmt = $instance->db->prepare($sql);
        $stmt->execute([$schoolId, $month]);
        
        $result = $stmt->fetch(\PDO::FETCH_ASSOC);
        return (float) ($result['total'] ?? 0);
    }
}