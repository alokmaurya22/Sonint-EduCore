<?php

namespace App\Models;

use App\Core\Model;
use PDO;

/**
 * AssetIssue Model
 * Represents asset issue and return transactions
 */
class AssetIssue extends Model
{
    protected $table = 'asset_issues';
    
    protected $fillable = [
        'asset_id',
        'issued_to_type',
        'issued_to_id',
        'issued_by',
        'quantity',
        'issue_date',
        'expected_return_date',
        'return_date',
        'returned_by',
        'condition_on_issue',
        'condition_on_return',
        'notes',
        'status',
        'school_id'
    ];

    protected $guarded = [
        'id',
        'created_at',
        'updated_at'
    ];

    /**
     * Get associated asset
     */
    public function asset(): ?Asset
    {
        return Asset::find($this->asset_id);
    }

    /**
     * Get issued to user (student, teacher, or staff)
     */
    public function issuedTo()
    {
        switch ($this->issued_to_type) {
            case 'student':
                return Student::find($this->issued_to_id);
            case 'teacher':
            case 'staff':
                return User::find($this->issued_to_id);
            default:
                return null;
        }
    }

    /**
     * Get user who issued the asset
     */
    public function issuedBy(): ?User
    {
        return User::find($this->issued_by);
    }

    /**
     * Get user who returned the asset
     */
    public function returnedBy(): ?User
    {
        return $this->returned_by ? User::find($this->returned_by) : null;
    }

    /**
     * Get school
     */
    public function school(): ?School
    {
        return School::find($this->school_id);
    }

    /**
     * Check if asset is overdue
     */
    public function isOverdue(): bool
    {
        return $this->status === 'issued' && 
               $this->expected_return_date && 
               strtotime($this->expected_return_date) < strtotime(date('Y-m-d'));
    }

    /**
     * Get days overdue
     */
    public function getDaysOverdue(): int
    {
        if (!$this->isOverdue()) {
            return 0;
        }
        
        return (int) ((strtotime(date('Y-m-d')) - strtotime($this->expected_return_date)) / (60 * 60 * 24));
    }

    /**
     * Get active issues for user
     */
    public static function activeIssuesForUser(string $userType, int $userId, int $schoolId): array
    {
        return static::forSchool($schoolId)
                    ->where('issued_to_type', '=', $userType)
                    ->where('issued_to_id', '=', $userId)
                    ->where('status', '=', 'issued')
                    ->orderBy('issue_date', 'DESC')
                    ->get();
    }

    /**
     * Get overdue issues for school
     */
    public static function overdueIssues(int $schoolId): array
    {
        $instance = new static();
        $db = $instance->db;
        
        $sql = "
            SELECT ai.*, a.name as asset_name, a.asset_code, a.category
            FROM {$instance->table} ai
            INNER JOIN assets a ON ai.asset_id = a.id
            WHERE ai.school_id = ? AND ai.status = 'issued' AND ai.expected_return_date IS NOT NULL AND ai.expected_return_date < CURDATE()
            ORDER BY ai.expected_return_date ASC
        ";
        
        $stmt = $db->prepare($sql);
        $stmt->execute([$schoolId]);
        
        $results = [];
        while ($data = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $issue = $instance->newFromBuilder($data);
            $issue->asset_name = $data['asset_name'];
            $issue->asset_code = $data['asset_code'];
            $issue->asset_category = $data['category'];
            
            // Get issued to user details
            $issuedTo = $issue->issuedTo();
            if ($issuedTo) {
                if ($issue->issued_to_type === 'student') {
                    $issue->issued_to_name = $issuedTo->getFullName();
                    $issue->issued_to_identifier = $issuedTo->admission_number;
                } else {
                    $issue->issued_to_name = $issuedTo->first_name . ' ' . $issuedTo->last_name;
                    $issue->issued_to_identifier = $issuedTo->email;
                }
            }
            
            $results[] = $issue;
        }
        
        return $results;
    }

    /**
     * Get issues due today
     */
    public static function dueToday(int $schoolId): array
    {
        return static::forSchool($schoolId)
                    ->where('status', '=', 'issued')
                    ->where('expected_return_date', '=', date('Y-m-d'))
                    ->orderBy('asset_id', 'ASC')
                    ->get();
    }

    /**
     * Get issues due soon
     */
    public static function dueSoon(int $schoolId, int $days = 3): array
    {
        $endDate = date('Y-m-d', strtotime("+{$days} days"));
        
        return static::forSchool($schoolId)
                    ->where('status', '=', 'issued')
                    ->where('expected_return_date', '>', date('Y-m-d'))
                    ->where('expected_return_date', '<=', $endDate)
                    ->orderBy('expected_return_date', 'ASC')
                    ->get();
    }

    /**
     * Get issue history for user
     */
    public static function historyForUser(string $userType, int $userId, int $schoolId, int $limit = 10): array
    {
        $instance = new static();
        $db = $instance->db;
        
        $sql = "
            SELECT ai.*, a.name as asset_name, a.asset_code, a.category
            FROM {$instance->table} ai
            INNER JOIN assets a ON ai.asset_id = a.id
            WHERE ai.issued_to_type = ? AND ai.issued_to_id = ? AND ai.school_id = ?
            ORDER BY ai.issue_date DESC
            LIMIT {$limit}
        ";
        
        $stmt = $db->prepare($sql);
        $stmt->execute([$userType, $userId, $schoolId]);
        
        $results = [];
        while ($data = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $issue = $instance->newFromBuilder($data);
            $issue->asset_name = $data['asset_name'];
            $issue->asset_code = $data['asset_code'];
            $issue->asset_category = $data['category'];
            $results[] = $issue;
        }
        
        return $results;
    }

    /**
     * Get issue history for asset
     */
    public static function historyForAsset(int $assetId, int $schoolId, int $limit = 10): array
    {
        $instance = new static();
        $db = $instance->db;
        
        $sql = "
            SELECT ai.*
            FROM {$instance->table} ai
            WHERE ai.asset_id = ? AND ai.school_id = ?
            ORDER BY ai.issue_date DESC
            LIMIT {$limit}
        ";
        
        $stmt = $db->prepare($sql);
        $stmt->execute([$assetId, $schoolId]);
        
        $results = [];
        while ($data = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $issue = $instance->newFromBuilder($data);
            
            // Get issued to user details
            $issuedTo = $issue->issuedTo();
            if ($issuedTo) {
                if ($issue->issued_to_type === 'student') {
                    $issue->issued_to_name = $issuedTo->getFullName();
                    $issue->issued_to_identifier = $issuedTo->admission_number;
                } else {
                    $issue->issued_to_name = $issuedTo->first_name . ' ' . $issuedTo->last_name;
                    $issue->issued_to_identifier = $issuedTo->email;
                }
            }
            
            $results[] = $issue;
        }
        
        return $results;
    }

    /**
     * Get issues with pagination and filters
     */
    public static function searchWithPagination(array $filters = [], int $perPage = 20, int $page = 1): array
    {
        $instance = new static();
        $db = $instance->db;
        $schoolId = $filters['school_id'] ?? 0;
        
        // Build base query
        $whereConditions = ["ai.school_id = ?"];
        $bindings = [$schoolId];
        
        // Apply search term
        if (!empty($filters['search'])) {
            $term = $filters['search'];
            $whereConditions[] = "(a.name LIKE ? OR a.asset_code LIKE ? OR a.category LIKE ?)";
            $searchTerm = "%{$term}%";
            $bindings = array_merge($bindings, [$searchTerm, $searchTerm, $searchTerm]);
        }
        
        // Apply other filters
        if (!empty($filters['status'])) {
            $whereConditions[] = "ai.status = ?";
            $bindings[] = $filters['status'];
        }
        
        if (!empty($filters['issued_to_type'])) {
            $whereConditions[] = "ai.issued_to_type = ?";
            $bindings[] = $filters['issued_to_type'];
        }
        
        if (!empty($filters['issued_to_id'])) {
            $whereConditions[] = "ai.issued_to_id = ?";
            $bindings[] = $filters['issued_to_id'];
        }
        
        if (!empty($filters['asset_id'])) {
            $whereConditions[] = "ai.asset_id = ?";
            $bindings[] = $filters['asset_id'];
        }
        
        if (!empty($filters['category'])) {
            $whereConditions[] = "a.category = ?";
            $bindings[] = $filters['category'];
        }
        
        if (!empty($filters['issue_date_from'])) {
            $whereConditions[] = "ai.issue_date >= ?";
            $bindings[] = $filters['issue_date_from'];
        }
        
        if (!empty($filters['issue_date_to'])) {
            $whereConditions[] = "ai.issue_date <= ?";
            $bindings[] = $filters['issue_date_to'];
        }
        
        if (!empty($filters['expected_return_date_from'])) {
            $whereConditions[] = "ai.expected_return_date >= ?";
            $bindings[] = $filters['expected_return_date_from'];
        }
        
        if (!empty($filters['expected_return_date_to'])) {
            $whereConditions[] = "ai.expected_return_date <= ?";
            $bindings[] = $filters['expected_return_date_to'];
        }
        
        if (isset($filters['overdue']) && $filters['overdue']) {
            $whereConditions[] = "ai.status = 'issued' AND ai.expected_return_date IS NOT NULL AND ai.expected_return_date < CURDATE()";
        }
        
        $whereClause = implode(' AND ', $whereConditions);
        
        // Get total count
        $countSql = "
            SELECT COUNT(*) as total 
            FROM {$instance->table} ai
            INNER JOIN assets a ON ai.asset_id = a.id
            WHERE {$whereClause}
        ";
        $countStmt = $db->prepare($countSql);
        $countStmt->execute($bindings);
        $total = (int) $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        // Apply sorting
        $sortBy = $filters['sort_by'] ?? 'issue_date';
        $sortOrder = $filters['sort_order'] ?? 'DESC';
        
        // Validate sort column to prevent SQL injection
        $allowedSortColumns = ['issue_date', 'expected_return_date', 'return_date', 'quantity', 'status'];
        if (!in_array($sortBy, $allowedSortColumns)) {
            $sortBy = 'issue_date';
        }
        
        $sortOrder = strtoupper($sortOrder) === 'ASC' ? 'ASC' : 'DESC';
        
        // Apply pagination
        $offset = ($page - 1) * $perPage;
        
        // Build final query
        $sql = "
            SELECT ai.*, a.name as asset_name, a.asset_code, a.category
            FROM {$instance->table} ai
            INNER JOIN assets a ON ai.asset_id = a.id
            WHERE {$whereClause}
            ORDER BY ai.{$sortBy} {$sortOrder}
            LIMIT {$perPage} OFFSET {$offset}
        ";
        
        $stmt = $db->prepare($sql);
        $stmt->execute($bindings);
        
        // Convert to model instances
        $models = [];
        while ($data = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $issue = $instance->newFromBuilder($data);
            $issue->asset_name = $data['asset_name'];
            $issue->asset_code = $data['asset_code'];
            $issue->asset_category = $data['category'];
            
            // Get issued to user details
            $issuedTo = $issue->issuedTo();
            if ($issuedTo) {
                if ($issue->issued_to_type === 'student') {
                    $issue->issued_to_name = $issuedTo->getFullName();
                    $issue->issued_to_identifier = $issuedTo->admission_number;
                } else {
                    $issue->issued_to_name = $issuedTo->first_name . ' ' . $issuedTo->last_name;
                    $issue->issued_to_identifier = $issuedTo->email;
                }
            }
            
            $models[] = $issue;
        }
        
        return [
            'data' => $models,
            'total' => $total,
            'per_page' => $perPage,
            'current_page' => $page,
            'last_page' => ceil($total / $perPage),
            'from' => $offset + 1,
            'to' => min($offset + $perPage, $total)
        ];
    }

    /**
     * Get issue statistics
     */
    public static function getStatistics(int $schoolId): array
    {
        $instance = new static();
        $db = $instance->db;
        
        // Total issues
        $totalIssues = static::forSchool($schoolId)->count();
        
        // Active issues
        $activeIssues = static::forSchool($schoolId)->where('status', '=', 'issued')->count();
        
        // Overdue issues
        $overdueStmt = $db->prepare("
            SELECT COUNT(*) as count 
            FROM {$instance->table} 
            WHERE school_id = ? AND status = 'issued' AND expected_return_date IS NOT NULL AND expected_return_date < CURDATE()
        ");
        $overdueStmt->execute([$schoolId]);
        $overdueIssues = $overdueStmt->fetch(PDO::FETCH_ASSOC)['count'];
        
        // Issues this month
        $thisMonthStmt = $db->prepare("
            SELECT COUNT(*) as count 
            FROM {$instance->table} 
            WHERE school_id = ? AND issue_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01')
        ");
        $thisMonthStmt->execute([$schoolId]);
        $thisMonthIssues = $thisMonthStmt->fetch(PDO::FETCH_ASSOC)['count'];
        
        // Issues by category
        $categoryStmt = $db->prepare("
            SELECT a.category, COUNT(ai.id) as count
            FROM {$instance->table} ai
            INNER JOIN assets a ON ai.asset_id = a.id
            WHERE ai.school_id = ? AND ai.status = 'issued'
            GROUP BY a.category
            ORDER BY count DESC
        ");
        $categoryStmt->execute([$schoolId]);
        $issuesByCategory = [];
        while ($row = $categoryStmt->fetch(PDO::FETCH_ASSOC)) {
            $issuesByCategory[$row['category']] = $row['count'];
        }
        
        return [
            'total_issues' => $totalIssues,
            'active_issues' => $activeIssues,
            'overdue_issues' => $overdueIssues,
            'this_month_issues' => $thisMonthIssues,
            'issues_by_category' => $issuesByCategory,
            'return_rate' => $totalIssues > 0 ? round((($totalIssues - $activeIssues) / $totalIssues) * 100, 1) : 0
        ];
    }

    /**
     * Send overdue reminders
     */
    public static function sendOverdueReminders(int $schoolId): array
    {
        $overdueIssues = static::overdueIssues($schoolId);
        $reminders = [];
        
        foreach ($overdueIssues as $issue) {
            // Here you would integrate with notification service
            // For now, just collect the data
            $reminders[] = [
                'issued_to_type' => $issue->issued_to_type,
                'issued_to_id' => $issue->issued_to_id,
                'issued_to_name' => $issue->issued_to_name,
                'asset_name' => $issue->asset_name,
                'asset_code' => $issue->asset_code,
                'expected_return_date' => $issue->expected_return_date,
                'days_overdue' => $issue->getDaysOverdue(),
                'quantity' => $issue->quantity
            ];
        }
        
        return $reminders;
    }

    /**
     * Validate issue data
     */
    public function validate(array $rules = []): array
    {
        $defaultRules = [
            'asset_id' => 'required|integer|exists:assets,id',
            'issued_to_type' => 'required|in:student,teacher,staff',
            'issued_to_id' => 'required|integer',
            'issued_by' => 'required|integer|exists:users,id',
            'quantity' => 'required|integer|min:1',
            'issue_date' => 'required|date',
            'expected_return_date' => 'date|after_or_equal:issue_date',
            'return_date' => 'date|after_or_equal:issue_date',
            'returned_by' => 'integer|exists:users,id',
            'condition_on_issue' => 'in:excellent,good,fair,poor',
            'condition_on_return' => 'in:excellent,good,fair,poor,damaged,lost',
            'status' => 'in:issued,returned,overdue,lost,damaged',
            'school_id' => 'required|integer|exists:schools,id'
        ];

        return parent::validate(array_merge($defaultRules, $rules));
    }

    /**
     * Export issues data
     */
    public static function exportData(array $filters = [], string $format = 'csv'): array
    {
        $issues = static::searchWithPagination($filters, 1000, 1); // Get up to 1000 records
        
        $data = [];
        foreach ($issues['data'] as $issue) {
            $data[] = [
                'asset_name' => $issue->asset_name,
                'asset_code' => $issue->asset_code,
                'asset_category' => $issue->asset_category,
                'issued_to_type' => $issue->issued_to_type,
                'issued_to_name' => $issue->issued_to_name ?? '',
                'issued_to_identifier' => $issue->issued_to_identifier ?? '',
                'quantity' => $issue->quantity,
                'issue_date' => $issue->issue_date,
                'expected_return_date' => $issue->expected_return_date,
                'return_date' => $issue->return_date,
                'condition_on_issue' => $issue->condition_on_issue,
                'condition_on_return' => $issue->condition_on_return,
                'status' => $issue->status,
                'notes' => $issue->notes,
                'created_at' => $issue->created_at
            ];
        }
        
        return $data;
    }
}