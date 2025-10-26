<?php

namespace App\Models;

use App\Core\Model;
use PDO;

/**
 * Student Model
 * Represents student records and profiles
 */
class Student extends Model
{
    protected $table = 'students';
    
    protected $fillable = [
        'user_id',
        'admission_number',
        'first_name',
        'last_name',
        'date_of_birth',
        'gender',
        'class_id',
        'section_id',
        'roll_number',
        'photo_path',
        'guardian_name',
        'guardian_phone',
        'guardian_email',
        'address',
        'admission_date',
        'status',
        'school_id'
    ];

    protected $guarded = [
        'id',
        'created_at',
        'updated_at'
    ];

    /**
     * Get student's full name
     */
    public function getFullName(): string
    {
        return trim($this->first_name . ' ' . $this->last_name);
    }

    /**
     * Get student's user account
     */
    public function user(): ?User
    {
        return $this->user_id ? User::find($this->user_id) : null;
    }

    /**
     * Get student's school
     */
    public function school(): ?School
    {
        return School::find($this->school_id);
    }

    /**
     * Get student's class
     */
    public function class(): ?SchoolClass
    {
        return $this->class_id ? SchoolClass::find($this->class_id) : null;
    }

    /**
     * Get student's section
     */
    public function section(): ?Section
    {
        return $this->section_id ? Section::find($this->section_id) : null;
    }

    /**
     * Get student's attendance records
     */
    public function attendance()
    {
        return Attendance::where('student_id', $this->id);
    }

    /**
     * Get student's fee records
     */
    public function fees()
    {
        return Fee::where('student_id', $this->id);
    }

    /**
     * Get student's exam results
     */
    public function examResults()
    {
        return ExamResult::where('student_id', $this->id);
    }

    /**
     * Check if student is active
     */
    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /**
     * Get student's age
     */
    public function getAge(): int
    {
        return (int) date_diff(date_create($this->date_of_birth), date_create('today'))->y;
    }

    /**
     * Generate admission number
     */
    public static function generateAdmissionNumber(int $schoolId): string
    {
        $year = date('Y');
        $school = School::find($schoolId);
        $prefix = $school ? strtoupper(substr($school->code, 0, 3)) : 'SCH';
        
        // Get last admission number for this year
        $lastStudent = static::where('school_id', $schoolId)
                           ->where('admission_number', 'LIKE', "{$prefix}{$year}%")
                           ->orderBy('admission_number', 'DESC')
                           ->first();
        
        if ($lastStudent) {
            $lastNumber = (int) substr($lastStudent->admission_number, -4);
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }
        
        return $prefix . $year . str_pad($newNumber, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Find student by admission number
     */
    public static function findByAdmissionNumber(string $admissionNumber): ?self
    {
        return static::where('admission_number', $admissionNumber)->first();
    }

    /**
     * Get students by class
     */
    public static function byClass(int $classId, int $sectionId = null): array
    {
        $query = static::where('class_id', $classId)->where('status', 'active');
        
        if ($sectionId) {
            $query->where('section_id', $sectionId);
        }
        
        return $query->orderBy('roll_number')->get();
    }

    /**
     * Search students with advanced filters
     */
    public static function search(string $term, int $schoolId, array $filters = []): array
    {
        $instance = new static();
        $db = $instance->db;
        
        $sql = "SELECT * FROM {$instance->table} WHERE school_id = ?";
        $bindings = [$schoolId];
        
        // Apply search term
        if (!empty($term)) {
            $sql .= " AND (first_name LIKE ? OR last_name LIKE ? OR admission_number LIKE ? OR guardian_name LIKE ? OR guardian_phone LIKE ?)";
            $searchTerm = "%{$term}%";
            $bindings = array_merge($bindings, [$searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm]);
        }
        
        // Apply filters
        if (!empty($filters['class_id'])) {
            $sql .= " AND class_id = ?";
            $bindings[] = $filters['class_id'];
        }
        
        if (!empty($filters['section_id'])) {
            $sql .= " AND section_id = ?";
            $bindings[] = $filters['section_id'];
        }
        
        if (!empty($filters['status'])) {
            $sql .= " AND status = ?";
            $bindings[] = $filters['status'];
        }
        
        if (!empty($filters['gender'])) {
            $sql .= " AND gender = ?";
            $bindings[] = $filters['gender'];
        }
        
        if (!empty($filters['admission_year'])) {
            $sql .= " AND admission_date >= ? AND admission_date <= ?";
            $bindings[] = $filters['admission_year'] . '-01-01';
            $bindings[] = $filters['admission_year'] . '-12-31';
        }
        
        if (!empty($filters['age_min'])) {
            $maxBirthDate = date('Y-m-d', strtotime("-{$filters['age_min']} years"));
            $sql .= " AND date_of_birth <= ?";
            $bindings[] = $maxBirthDate;
        }
        
        if (!empty($filters['age_max'])) {
            $minBirthDate = date('Y-m-d', strtotime("-{$filters['age_max']} years"));
            $sql .= " AND date_of_birth >= ?";
            $bindings[] = $minBirthDate;
        }
        
        $sql .= " ORDER BY first_name ASC LIMIT 100";
        
        $stmt = $db->prepare($sql);
        $stmt->execute($bindings);
        
        $results = [];
        while ($data = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $results[] = $instance->newFromBuilder($data);
        }
        
        return $results;
    }

    /**
     * Get students with pagination and filters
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
            $whereConditions[] = "(first_name LIKE ? OR last_name LIKE ? OR admission_number LIKE ? OR guardian_name LIKE ? OR guardian_phone LIKE ?)";
            $searchTerm = "%{$term}%";
            $bindings = array_merge($bindings, [$searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm]);
        }
        
        // Apply other filters
        if (!empty($filters['class_id'])) {
            $whereConditions[] = "class_id = ?";
            $bindings[] = $filters['class_id'];
        }
        
        if (!empty($filters['section_id'])) {
            $whereConditions[] = "section_id = ?";
            $bindings[] = $filters['section_id'];
        }
        
        if (!empty($filters['status'])) {
            $whereConditions[] = "status = ?";
            $bindings[] = $filters['status'];
        }
        
        if (!empty($filters['gender'])) {
            $whereConditions[] = "gender = ?";
            $bindings[] = $filters['gender'];
        }
        
        if (!empty($filters['admission_year'])) {
            $whereConditions[] = "admission_date >= ? AND admission_date <= ?";
            $bindings[] = $filters['admission_year'] . '-01-01';
            $bindings[] = $filters['admission_year'] . '-12-31';
        }
        
        $whereClause = implode(' AND ', $whereConditions);
        
        // Get total count
        $countSql = "SELECT COUNT(*) as total FROM {$instance->table} WHERE {$whereClause}";
        $countStmt = $db->prepare($countSql);
        $countStmt->execute($bindings);
        $total = (int) $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        // Apply sorting
        $sortBy = $filters['sort_by'] ?? 'first_name';
        $sortOrder = $filters['sort_order'] ?? 'ASC';
        
        // Validate sort column to prevent SQL injection
        $allowedSortColumns = ['first_name', 'last_name', 'admission_number', 'admission_date', 'roll_number', 'status'];
        if (!in_array($sortBy, $allowedSortColumns)) {
            $sortBy = 'first_name';
        }
        
        $sortOrder = strtoupper($sortOrder) === 'DESC' ? 'DESC' : 'ASC';
        
        // Apply pagination
        $offset = ($page - 1) * $perPage;
        
        // Build final query
        $sql = "SELECT * FROM {$instance->table} WHERE {$whereClause} ORDER BY {$sortBy} {$sortOrder} LIMIT {$perPage} OFFSET {$offset}";
        
        $stmt = $db->prepare($sql);
        $stmt->execute($bindings);
        
        // Convert to model instances
        $models = [];
        while ($data = $stmt->fetch(PDO::FETCH_ASSOC)) {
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
     * Promote student to next class
     */
    public function promote(int $newClassId, int $newSectionId = null): bool
    {
        $this->class_id = $newClassId;
        $this->section_id = $newSectionId;
        $this->roll_number = null; // Will be assigned later
        
        return $this->save();
    }

    /**
     * Validate student data
     */
    public function validate(array $rules = []): array
    {
        $defaultRules = [
            'admission_number' => 'required|string|max:50|unique:students,admission_number,' . ($this->id ?? 'NULL'),
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'date_of_birth' => 'required|date',
            'gender' => 'required|in:male,female,other',
            'guardian_name' => 'required|string|max:200',
            'guardian_phone' => 'required|string|max:20',
            'guardian_email' => 'email|max:100',
            'admission_date' => 'required|date',
            'school_id' => 'required|integer|exists:schools,id',
            'status' => 'in:active,transferred,graduated,dropped'
        ];

        return parent::validate(array_merge($defaultRules, $rules));
    }

    /**
     * Get photo URL
     */
    public function getPhotoUrl(): string
    {
        if ($this->photo_path) {
            return '/uploads/' . ltrim($this->photo_path, '/');
        }
        
        // Return default avatar
        return '/assets/images/default-avatar.svg';
    }

    /**
     * Set photo path
     */
    public function setPhoto(string $photoPath): void
    {
        // Delete old photo if exists
        if ($this->photo_path && file_exists(public_path('uploads/' . $this->photo_path))) {
            unlink(public_path('uploads/' . $this->photo_path));
        }
        
        $this->photo_path = $photoPath;
    }

    /**
     * Get documents directory path
     */
    public function getDocumentsPath(): string
    {
        return 'students/' . $this->id . '/documents';
    }

    /**
     * Get photos directory path
     */
    public function getPhotosPath(): string
    {
        return 'students/' . $this->id . '/photos';
    }

    /**
     * Transfer student to another school
     */
    public function transfer(int $newSchoolId, string $reason = ''): bool
    {
        $this->status = 'transferred';
        $this->school_id = $newSchoolId;
        $this->class_id = null;
        $this->section_id = null;
        $this->roll_number = null;
        
        return $this->save();
    }

    /**
     * Archive student record
     */
    public function archive(): bool
    {
        $this->status = 'graduated';
        return $this->save();
    }

    /**
     * Get student statistics
     */
    public function getStats(): array
    {
        return [
            'attendance_percentage' => $this->getAttendancePercentage(),
            'total_fees_paid' => $this->getTotalFeesPaid(),
            'pending_fees' => $this->getPendingFees(),
            'exam_average' => $this->getExamAverage()
        ];
    }

    /**
     * Get attendance percentage for current academic year
     */
    private function getAttendancePercentage(): float
    {
        // This would be implemented based on attendance records
        // For now, return a placeholder
        return 0.0;
    }

    /**
     * Get total fees paid
     */
    private function getTotalFeesPaid(): float
    {
        // This would be implemented based on fee records
        // For now, return a placeholder
        return 0.0;
    }

    /**
     * Get pending fees amount
     */
    private function getPendingFees(): float
    {
        // This would be implemented based on fee records
        // For now, return a placeholder
        return 0.0;
    }

    /**
     * Get exam average score
     */
    private function getExamAverage(): float
    {
        // This would be implemented based on exam results
        // For now, return a placeholder
        return 0.0;
    }

    /**
     * Validate age based on date of birth
     */
    public function validateAge(int $minAge = 3, int $maxAge = 25): array
    {
        $errors = [];
        $age = $this->getAge();
        
        if ($age < $minAge) {
            $errors[] = "Student must be at least {$minAge} years old";
        }
        
        if ($age > $maxAge) {
            $errors[] = "Student cannot be older than {$maxAge} years";
        }
        
        return $errors;
    }

    /**
     * Get next available roll number for class and section
     */
    public static function getNextRollNumber(int $classId, int $sectionId = null): int
    {
        $query = static::where('class_id', $classId)->where('status', 'active');
        
        if ($sectionId) {
            $query->where('section_id', $sectionId);
        }
        
        $lastStudent = $query->orderBy('roll_number', 'DESC')->first();
        
        return $lastStudent ? $lastStudent->roll_number + 1 : 1;
    }

    /**
     * Bulk promote students to next class
     */
    public static function bulkPromote(array $studentIds, int $newClassId, int $newSectionId = null): array
    {
        $results = ['success' => [], 'failed' => []];
        
        foreach ($studentIds as $studentId) {
            try {
                $student = static::find($studentId);
                if ($student && $student->status === 'active') {
                    $rollNumber = static::getNextRollNumber($newClassId, $newSectionId);
                    $student->promote($newClassId, $newSectionId);
                    $student->roll_number = $rollNumber;
                    $student->save();
                    
                    $results['success'][] = [
                        'id' => $studentId,
                        'name' => $student->getFullName(),
                        'new_roll' => $rollNumber
                    ];
                } else {
                    $results['failed'][] = [
                        'id' => $studentId,
                        'reason' => 'Student not found or not active'
                    ];
                }
            } catch (Exception $e) {
                $results['failed'][] = [
                    'id' => $studentId,
                    'reason' => $e->getMessage()
                ];
            }
        }
        
        return $results;
    }

    /**
     * Bulk transfer students
     */
    public static function bulkTransfer(array $studentIds, int $newSchoolId, string $reason = ''): array
    {
        $results = ['success' => [], 'failed' => []];
        
        foreach ($studentIds as $studentId) {
            try {
                $student = static::find($studentId);
                if ($student && $student->status === 'active') {
                    $student->transfer($newSchoolId, $reason);
                    
                    $results['success'][] = [
                        'id' => $studentId,
                        'name' => $student->getFullName()
                    ];
                } else {
                    $results['failed'][] = [
                        'id' => $studentId,
                        'reason' => 'Student not found or not active'
                    ];
                }
            } catch (Exception $e) {
                $results['failed'][] = [
                    'id' => $studentId,
                    'reason' => $e->getMessage()
                ];
            }
        }
        
        return $results;
    }

    /**
     * Bulk archive students
     */
    public static function bulkArchive(array $studentIds): array
    {
        $results = ['success' => [], 'failed' => []];
        
        foreach ($studentIds as $studentId) {
            try {
                $student = static::find($studentId);
                if ($student) {
                    $student->archive();
                    
                    $results['success'][] = [
                        'id' => $studentId,
                        'name' => $student->getFullName()
                    ];
                } else {
                    $results['failed'][] = [
                        'id' => $studentId,
                        'reason' => 'Student not found'
                    ];
                }
            } catch (Exception $e) {
                $results['failed'][] = [
                    'id' => $studentId,
                    'reason' => $e->getMessage()
                ];
            }
        }
        
        return $results;
    }

    /**
     * Get students by admission year
     */
    public static function byAdmissionYear(int $year, int $schoolId): array
    {
        return static::forSchool($schoolId)
                    ->where('admission_date', '>=', "{$year}-01-01")
                    ->where('admission_date', '<=', "{$year}-12-31")
                    ->orderBy('admission_date', 'ASC')
                    ->get();
    }

    /**
     * Get student statistics for dashboard
     */
    public static function getStatistics(int $schoolId): array
    {
        $total = static::forSchool($schoolId)->count();
        $active = static::forSchool($schoolId)->where('status', '=', 'active')->count();
        $transferred = static::forSchool($schoolId)->where('status', '=', 'transferred')->count();
        $graduated = static::forSchool($schoolId)->where('status', '=', 'graduated')->count();
        $dropped = static::forSchool($schoolId)->where('status', '=', 'dropped')->count();
        
        $maleCount = static::forSchool($schoolId)->where('gender', '=', 'male')->where('status', '=', 'active')->count();
        $femaleCount = static::forSchool($schoolId)->where('gender', '=', 'female')->where('status', '=', 'active')->count();
        
        return [
            'total' => $total,
            'active' => $active,
            'transferred' => $transferred,
            'graduated' => $graduated,
            'dropped' => $dropped,
            'male' => $maleCount,
            'female' => $femaleCount,
            'gender_ratio' => $total > 0 ? round(($maleCount / $total) * 100, 1) : 0
        ];
    }

    /**
     * Export students data
     */
    public static function exportData(array $filters = [], string $format = 'csv'): array
    {
        $students = static::searchWithPagination($filters, 1000, 1); // Get up to 1000 records
        
        $data = [];
        foreach ($students['data'] as $student) {
            $class = $student->class();
            $section = $student->section();
            
            $data[] = [
                'admission_number' => $student->admission_number,
                'first_name' => $student->first_name,
                'last_name' => $student->last_name,
                'full_name' => $student->getFullName(),
                'date_of_birth' => $student->date_of_birth,
                'age' => $student->getAge(),
                'gender' => $student->gender,
                'class' => $class ? $class->name : '',
                'section' => $section ? $section->name : '',
                'roll_number' => $student->roll_number,
                'guardian_name' => $student->guardian_name,
                'guardian_phone' => $student->guardian_phone,
                'guardian_email' => $student->guardian_email,
                'address' => $student->address,
                'admission_date' => $student->admission_date,
                'status' => $student->status,
                'created_at' => $student->created_at
            ];
        }
        
        return $data;
    }
}