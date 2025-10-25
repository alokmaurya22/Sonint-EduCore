<?php

namespace App\Models;

use App\Core\Model;

/**
 * School Model
 * Represents a school/institution in the multi-tenant system
 */
class School extends Model
{
    protected $table = 'schools';
    
    protected $fillable = [
        'name',
        'code',
        'address',
        'phone',
        'email',
        'subscription_status',
        'setup_fee_paid',
        'monthly_fee'
    ];

    protected $guarded = [
        'id',
        'created_at',
        'updated_at'
    ];

    /**
     * Get all users for this school
     */
    public function users()
    {
        return User::forSchool($this->id);
    }

    /**
     * Get all students for this school
     */
    public function students()
    {
        return Student::forSchool($this->id);
    }

    /**
     * Get all classes for this school
     */
    public function classes()
    {
        return SchoolClass::forSchool($this->id);
    }

    /**
     * Check if school subscription is active
     */
    public function isActive(): bool
    {
        return $this->subscription_status === 'active';
    }

    /**
     * Check if setup fee is paid
     */
    public function isSetupFeePaid(): bool
    {
        return (bool) $this->setup_fee_paid;
    }

    /**
     * Get subscription status with human readable format
     */
    public function getSubscriptionStatusText(): string
    {
        return match($this->subscription_status) {
            'active' => 'Active',
            'suspended' => 'Suspended',
            'expired' => 'Expired',
            default => 'Unknown'
        };
    }

    /**
     * Calculate next billing date (monthly)
     */
    public function getNextBillingDate(): string
    {
        return date('Y-m-d', strtotime('+1 month', strtotime($this->created_at)));
    }

    /**
     * Get total students count
     */
    public function getStudentCount(): int
    {
        return Student::where('school_id', $this->id)
                     ->where('status', 'active')
                     ->count();
    }

    /**
     * Get total teachers count
     */
    public function getTeacherCount(): int
    {
        return User::where('school_id', $this->id)
                   ->where('role', 'teacher')
                   ->where('is_active', true)
                   ->count();
    }

    /**
     * Suspend school subscription
     */
    public function suspend(): bool
    {
        $this->subscription_status = 'suspended';
        return $this->save();
    }

    /**
     * Activate school subscription
     */
    public function activate(): bool
    {
        $this->subscription_status = 'active';
        return $this->save();
    }

    /**
     * Mark setup fee as paid
     */
    public function markSetupFeePaid(): bool
    {
        $this->setup_fee_paid = true;
        return $this->save();
    }

    /**
     * Get school by code
     */
    public static function findByCode(string $code): ?self
    {
        return static::where('code', $code)->first();
    }

    /**
     * Get all active schools
     */
    public static function getActiveSchools(): array
    {
        return static::where('subscription_status', 'active')->get();
    }

    /**
     * Create new school with default settings
     */
    public static function createSchool(array $data): self
    {
        $school = new static();
        $school->fill($data);
        
        // Set defaults
        if (!isset($data['subscription_status'])) {
            $school->subscription_status = 'active';
        }
        if (!isset($data['setup_fee_paid'])) {
            $school->setup_fee_paid = false;
        }
        if (!isset($data['monthly_fee'])) {
            $school->monthly_fee = 500.00;
        }
        
        $school->save();
        return $school;
    }

    /**
     * Validate school data
     */
    public function validate(array $rules = []): array
    {
        $defaultRules = [
            'name' => 'required|string|max:200',
            'code' => 'required|string|max:20|unique:schools,code,' . ($this->id ?? 'NULL'),
            'email' => 'email|max:100',
            'phone' => 'string|max:20',
            'subscription_status' => 'in:active,suspended,expired',
            'monthly_fee' => 'numeric|min:0'
        ];

        return parent::validate(array_merge($defaultRules, $rules));
    }
}