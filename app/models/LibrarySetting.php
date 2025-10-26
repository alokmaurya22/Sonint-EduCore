<?php

namespace App\Models;

use App\Core\Model;

/**
 * LibrarySetting Model
 * Represents library configuration settings for each school
 */
class LibrarySetting extends Model
{
    protected $table = 'library_settings';
    
    protected $fillable = [
        'school_id',
        'max_books_per_student',
        'default_issue_days',
        'fine_per_day',
        'max_fine_amount',
        'allow_renewals',
        'max_renewals',
        'renewal_days',
        'reservation_expiry_days',
        'overdue_reminder_days'
    ];

    protected $guarded = [
        'id',
        'created_at',
        'updated_at'
    ];

    /**
     * Get associated school
     */
    public function school(): ?School
    {
        return School::find($this->school_id);
    }

    /**
     * Get default settings for a school
     */
    public static function getDefaultSettings(): array
    {
        return [
            'max_books_per_student' => 3,
            'default_issue_days' => 14,
            'fine_per_day' => 1.00,
            'max_fine_amount' => 100.00,
            'allow_renewals' => true,
            'max_renewals' => 2,
            'renewal_days' => 7,
            'reservation_expiry_days' => 3,
            'overdue_reminder_days' => 3
        ];
    }

    /**
     * Get settings for school (create if not exists)
     */
    public static function getForSchool(int $schoolId): self
    {
        $settings = static::forSchool($schoolId)->first();
        
        if (!$settings) {
            $defaultSettings = static::getDefaultSettings();
            $defaultSettings['school_id'] = $schoolId;
            $settings = static::create($defaultSettings);
        }
        
        return $settings;
    }

    /**
     * Update settings for school
     */
    public static function updateForSchool(int $schoolId, array $data): self
    {
        $settings = static::getForSchool($schoolId);
        $settings->fill($data);
        $settings->save();
        
        return $settings;
    }

    /**
     * Check if student can borrow more books
     */
    public function canStudentBorrowMore(int $studentId): bool
    {
        $activeIssues = BookIssue::activeIssuesForStudent($studentId, $this->school_id);
        return count($activeIssues) < $this->max_books_per_student;
    }

    /**
     * Get remaining book quota for student
     */
    public function getRemainingQuota(int $studentId): int
    {
        $activeIssues = BookIssue::activeIssuesForStudent($studentId, $this->school_id);
        return max(0, $this->max_books_per_student - count($activeIssues));
    }

    /**
     * Calculate fine for overdue days
     */
    public function calculateFine(int $overdueDays): float
    {
        $fine = $overdueDays * $this->fine_per_day;
        return min($fine, $this->max_fine_amount);
    }

    /**
     * Get due date for new issue
     */
    public function getDueDate(string $issueDate = null): string
    {
        $issueDate = $issueDate ?: date('Y-m-d');
        return date('Y-m-d', strtotime($issueDate . " +{$this->default_issue_days} days"));
    }

    /**
     * Get renewal due date
     */
    public function getRenewalDueDate(string $currentDueDate): string
    {
        return date('Y-m-d', strtotime($currentDueDate . " +{$this->renewal_days} days"));
    }

    /**
     * Get reservation expiry date
     */
    public function getReservationExpiryDate(string $reservationDate = null): string
    {
        $reservationDate = $reservationDate ?: date('Y-m-d');
        return date('Y-m-d', strtotime($reservationDate . " +{$this->reservation_expiry_days} days"));
    }

    /**
     * Check if renewals are allowed
     */
    public function areRenewalsAllowed(): bool
    {
        return (bool) $this->allow_renewals;
    }

    /**
     * Check if book issue can be renewed
     */
    public function canRenewIssue(BookIssue $issue): bool
    {
        if (!$this->areRenewalsAllowed()) {
            return false;
        }
        
        // Check if issue is not overdue
        if ($issue->isOverdue()) {
            return false;
        }
        
        // Check renewal count (this would need to be tracked in BookIssue model)
        // For now, assume it's allowed
        return true;
    }

    /**
     * Get overdue reminder date
     */
    public function getOverdueReminderDate(string $dueDate): string
    {
        return date('Y-m-d', strtotime($dueDate . " +{$this->overdue_reminder_days} days"));
    }

    /**
     * Validate settings data
     */
    public function validate(array $rules = []): array
    {
        $defaultRules = [
            'school_id' => 'required|integer|exists:schools,id',
            'max_books_per_student' => 'required|integer|min:1|max:10',
            'default_issue_days' => 'required|integer|min:1|max:365',
            'fine_per_day' => 'required|numeric|min:0|max:100',
            'max_fine_amount' => 'required|numeric|min:0|max:10000',
            'allow_renewals' => 'boolean',
            'max_renewals' => 'integer|min:0|max:10',
            'renewal_days' => 'integer|min:1|max:365',
            'reservation_expiry_days' => 'required|integer|min:1|max:30',
            'overdue_reminder_days' => 'required|integer|min:0|max:30'
        ];

        return parent::validate(array_merge($defaultRules, $rules));
    }

    /**
     * Get settings as array
     */
    public function toSettingsArray(): array
    {
        return [
            'max_books_per_student' => $this->max_books_per_student,
            'default_issue_days' => $this->default_issue_days,
            'fine_per_day' => $this->fine_per_day,
            'max_fine_amount' => $this->max_fine_amount,
            'allow_renewals' => $this->allow_renewals,
            'max_renewals' => $this->max_renewals,
            'renewal_days' => $this->renewal_days,
            'reservation_expiry_days' => $this->reservation_expiry_days,
            'overdue_reminder_days' => $this->overdue_reminder_days
        ];
    }

    /**
     * Reset to default settings
     */
    public function resetToDefaults(): self
    {
        $defaults = static::getDefaultSettings();
        $this->fill($defaults);
        $this->save();
        
        return $this;
    }
}