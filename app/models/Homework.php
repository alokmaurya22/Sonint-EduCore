<?php

namespace App\Models;

use App\Core\Model;

/**
 * Homework Model
 * Represents homework assignments in the school
 */
class Homework extends Model
{
    protected $table = 'homework';
    
    protected $fillable = [
        'title',
        'description',
        'class_id',
        'subject_id',
        'teacher_id',
        'due_date',
        'attachment_path',
        'school_id'
    ];

    protected $guarded = [
        'id',
        'created_at',
        'updated_at'
    ];

    /**
     * Get homework class
     */
    public function class(): ?SchoolClass
    {
        return SchoolClass::find($this->class_id);
    }

    /**
     * Get homework subject
     */
    public function subject(): ?Subject
    {
        return Subject::find($this->subject_id);
    }

    /**
     * Get teacher who assigned the homework
     */
    public function teacher(): ?User
    {
        return User::find($this->teacher_id);
    }

    /**
     * Get school
     */
    public function school(): ?School
    {
        return School::find($this->school_id);
    }

    /**
     * Check if homework is overdue
     */
    public function isOverdue(): bool
    {
        return strtotime($this->due_date) < time();
    }

    /**
     * Get days until due date (negative if overdue)
     */
    public function getDaysUntilDue(): int
    {
        $dueDate = strtotime($this->due_date);
        $currentDate = time();
        
        return (int) floor(($dueDate - $currentDate) / (24 * 60 * 60));
    }

    /**
     * Check if homework has attachment
     */
    public function hasAttachment(): bool
    {
        return !empty($this->attachment_path);
    }

    /**
     * Get attachment URL
     */
    public function getAttachmentUrl(): ?string
    {
        if ($this->hasAttachment()) {
            return '/uploads/' . ltrim($this->attachment_path, '/');
        }
        
        return null;
    }

    /**
     * Get attachment file name
     */
    public function getAttachmentFileName(): ?string
    {
        if ($this->hasAttachment()) {
            return basename($this->attachment_path);
        }
        
        return null;
    }

    /**
     * Set attachment path
     */
    public function setAttachment(string $attachmentPath): void
    {
        // Delete old attachment if exists
        if ($this->attachment_path && file_exists(public_path('uploads/' . $this->attachment_path))) {
            unlink(public_path('uploads/' . $this->attachment_path));
        }
        
        $this->attachment_path = $attachmentPath;
    }

    /**
     * Get homework for a specific class
     */
    public static function forClass(int $classId, int $schoolId): array
    {
        return static::where('class_id', $classId)
                    ->where('school_id', $schoolId)
                    ->orderBy('due_date', 'DESC')
                    ->get();
    }

    /**
     * Get homework for a specific subject
     */
    public static function forSubject(int $subjectId, int $schoolId): array
    {
        return static::where('subject_id', $subjectId)
                    ->where('school_id', $schoolId)
                    ->orderBy('due_date', 'DESC')
                    ->get();
    }

    /**
     * Get homework assigned by a teacher
     */
    public static function byTeacher(int $teacherId, int $schoolId): array
    {
        return static::where('teacher_id', $teacherId)
                    ->where('school_id', $schoolId)
                    ->orderBy('created_at', 'DESC')
                    ->get();
    }

    /**
     * Get upcoming homework (due in next 7 days)
     */
    public static function getUpcoming(int $schoolId, int $days = 7): array
    {
        $endDate = date('Y-m-d', strtotime("+{$days} days"));
        
        return static::where('school_id', $schoolId)
                    ->where('due_date', '>=', date('Y-m-d'))
                    ->where('due_date', '<=', $endDate)
                    ->orderBy('due_date', 'ASC')
                    ->get();
    }

    /**
     * Get overdue homework
     */
    public static function getOverdue(int $schoolId): array
    {
        return static::where('school_id', $schoolId)
                    ->where('due_date', '<', date('Y-m-d'))
                    ->orderBy('due_date', 'DESC')
                    ->get();
    }

    /**
     * Get homework with pagination and filters
     */
    public static function searchWithPagination(array $filters = [], int $perPage = 20, int $page = 1): array
    {
        $instance = new static();
        $db = $instance->db;
        $schoolId = $filters['school_id'] ?? 0;
        
        // Build base query
        $whereConditions = ["school_id = ?"];
        $bindings = [$schoolId];
        
        // Apply search term
        if (!empty($filters['search'])) {
            $term = $filters['search'];
            $whereConditions[] = "(title LIKE ? OR description LIKE ?)";
            $searchTerm = "%{$term}%";
            $bindings = array_merge($bindings, [$searchTerm, $searchTerm]);
        }
        
        // Apply filters
        if (!empty($filters['class_id'])) {
            $whereConditions[] = "class_id = ?";
            $bindings[] = $filters['class_id'];
        }
        
        if (!empty($filters['subject_id'])) {
            $whereConditions[] = "subject_id = ?";
            $bindings[] = $filters['subject_id'];
        }
        
        if (!empty($filters['teacher_id'])) {
            $whereConditions[] = "teacher_id = ?";
            $bindings[] = $filters['teacher_id'];
        }
        
        if (!empty($filters['due_date_from'])) {
            $whereConditions[] = "due_date >= ?";
            $bindings[] = $filters['due_date_from'];
        }
        
        if (!empty($filters['due_date_to'])) {
            $whereConditions[] = "due_date <= ?";
            $bindings[] = $filters['due_date_to'];
        }
        
        if (isset($filters['overdue']) && $filters['overdue']) {
            $whereConditions[] = "due_date < CURDATE()";
        }
        
        $whereClause = implode(' AND ', $whereConditions);
        
        // Get total count
        $countSql = "SELECT COUNT(*) as total FROM {$instance->table} WHERE {$whereClause}";
        $countStmt = $db->prepare($countSql);
        $countStmt->execute($bindings);
        $total = (int) $countStmt->fetch(\PDO::FETCH_ASSOC)['total'];
        
        // Apply sorting
        $sortBy = $filters['sort_by'] ?? 'due_date';
        $sortOrder = $filters['sort_order'] ?? 'DESC';
        
        // Validate sort column to prevent SQL injection
        $allowedSortColumns = ['title', 'due_date', 'created_at'];
        if (!in_array($sortBy, $allowedSortColumns)) {
            $sortBy = 'due_date';
        }
        
        $sortOrder = strtoupper($sortOrder) === 'ASC' ? 'ASC' : 'DESC';
        
        // Apply pagination
        $offset = ($page - 1) * $perPage;
        
        // Build final query
        $sql = "SELECT * FROM {$instance->table} WHERE {$whereClause} ORDER BY {$sortBy} {$sortOrder} LIMIT {$perPage} OFFSET {$offset}";
        
        $stmt = $db->prepare($sql);
        $stmt->execute($bindings);
        
        // Convert to model instances
        $models = [];
        while ($data = $stmt->fetch(\PDO::FETCH_ASSOC)) {
            $models[] = $instance->newFromBuilder($data);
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
     * Get homework statistics for dashboard
     */
    public static function getStatistics(int $schoolId): array
    {
        $total = static::forSchool($schoolId)->count();
        $upcoming = count(static::getUpcoming($schoolId));
        $overdue = count(static::getOverdue($schoolId));
        $thisWeek = static::forSchool($schoolId)
                         ->where('created_at', '>=', date('Y-m-d', strtotime('-7 days')))
                         ->count();
        
        return [
            'total' => $total,
            'upcoming' => $upcoming,
            'overdue' => $overdue,
            'this_week' => $thisWeek
        ];
    }

    /**
     * Validate homework data
     */
    public function validate(array $rules = []): array
    {
        $defaultRules = [
            'title' => 'required|string|max:200',
            'description' => 'string',
            'class_id' => 'required|integer|exists:classes,id',
            'subject_id' => 'required|integer|exists:subjects,id',
            'teacher_id' => 'required|integer|exists:users,id',
            'due_date' => 'required|date|after:today',
            'school_id' => 'required|integer|exists:schools,id'
        ];

        return parent::validate(array_merge($defaultRules, $rules));
    }

    /**
     * Get homework directory path for file uploads
     */
    public function getHomeworkPath(): string
    {
        return 'homework/' . $this->school_id . '/' . $this->class_id;
    }

    /**
     * Delete homework and associated files
     */
    public function delete(): bool
    {
        // Delete attachment file if exists
        if ($this->hasAttachment()) {
            $filePath = public_path('uploads/' . $this->attachment_path);
            if (file_exists($filePath)) {
                unlink($filePath);
            }
        }
        
        return parent::delete();
    }

    /**
     * Get homework for student's class
     */
    public static function forStudent(int $studentId): array
    {
        $student = Student::find($studentId);
        if (!$student || !$student->class_id) {
            return [];
        }
        
        return static::forClass($student->class_id, $student->school_id);
    }

    /**
     * Get recent homework (last 30 days)
     */
    public static function getRecent(int $schoolId, int $days = 30): array
    {
        $startDate = date('Y-m-d', strtotime("-{$days} days"));
        
        return static::where('school_id', $schoolId)
                    ->where('created_at', '>=', $startDate)
                    ->orderBy('created_at', 'DESC')
                    ->get();
    }

    /**
     * Bulk delete homework
     */
    public static function bulkDelete(array $homeworkIds): array
    {
        $results = ['success' => [], 'failed' => []];
        
        foreach ($homeworkIds as $homeworkId) {
            try {
                $homework = static::find($homeworkId);
                if ($homework) {
                    $homework->delete();
                    $results['success'][] = [
                        'id' => $homeworkId,
                        'title' => $homework->title
                    ];
                } else {
                    $results['failed'][] = [
                        'id' => $homeworkId,
                        'reason' => 'Homework not found'
                    ];
                }
            } catch (\Exception $e) {
                $results['failed'][] = [
                    'id' => $homeworkId,
                    'reason' => $e->getMessage()
                ];
            }
        }
        
        return $results;
    }

    /**
     * Export homework data
     */
    public static function exportData(array $filters = [], string $format = 'csv'): array
    {
        $homework = static::searchWithPagination($filters, 1000, 1); // Get up to 1000 records
        
        $data = [];
        foreach ($homework['data'] as $hw) {
            $class = $hw->class();
            $subject = $hw->subject();
            $teacher = $hw->teacher();
            
            $data[] = [
                'title' => $hw->title,
                'description' => $hw->description,
                'class' => $class ? $class->name : '',
                'subject' => $subject ? $subject->name : '',
                'teacher' => $teacher ? $teacher->name : '',
                'due_date' => $hw->due_date,
                'has_attachment' => $hw->hasAttachment() ? 'Yes' : 'No',
                'is_overdue' => $hw->isOverdue() ? 'Yes' : 'No',
                'days_until_due' => $hw->getDaysUntilDue(),
                'created_at' => $hw->created_at
            ];
        }
        
        return $data;
    }
}