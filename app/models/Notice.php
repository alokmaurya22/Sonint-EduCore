<?php

namespace App\Models;

use App\Core\Model;

/**
 * Notice Model
 * Represents school notices and announcements
 */
class Notice extends Model
{
    protected $table = 'notices';
    
    protected $fillable = [
        'title',
        'content',
        'attachment_path',
        'attachment_name',
        'category',
        'priority',
        'target_audience',
        'class_id',
        'is_published',
        'published_at',
        'expires_at',
        'created_by',
        'school_id'
    ];

    protected $guarded = [
        'id',
        'created_at',
        'updated_at'
    ];

    // Category constants
    const CATEGORY_GENERAL = 'general';
    const CATEGORY_ACADEMIC = 'academic';
    const CATEGORY_EVENT = 'event';
    const CATEGORY_HOLIDAY = 'holiday';
    const CATEGORY_URGENT = 'urgent';

    // Priority constants
    const PRIORITY_LOW = 'low';
    const PRIORITY_NORMAL = 'normal';
    const PRIORITY_HIGH = 'high';

    // Target audience constants
    const AUDIENCE_ALL = 'all';
    const AUDIENCE_STUDENTS = 'students';
    const AUDIENCE_PARENTS = 'parents';
    const AUDIENCE_TEACHERS = 'teachers';

    /**
     * Get notice class (if targeted to specific class)
     */
    public function class(): ?SchoolClass
    {
        return $this->class_id ? SchoolClass::find($this->class_id) : null;
    }

    /**
     * Get user who created the notice
     */
    public function creator(): ?User
    {
        return User::find($this->created_by);
    }

    /**
     * Get school
     */
    public function school(): ?School
    {
        return School::find($this->school_id);
    }

    /**
     * Check if notice is published
     */
    public function isPublished(): bool
    {
        return (bool) $this->is_published;
    }

    /**
     * Check if notice is urgent
     */
    public function isUrgent(): bool
    {
        return $this->category === self::CATEGORY_URGENT;
    }

    /**
     * Check if notice is high priority
     */
    public function isHighPriority(): bool
    {
        return $this->priority === self::PRIORITY_HIGH;
    }

    /**
     * Check if notice is expired
     */
    public function isExpired(): bool
    {
        return $this->expires_at && strtotime($this->expires_at) < time();
    }

    /**
     * Check if notice has attachment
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
        return $this->attachment_name ?: ($this->hasAttachment() ? basename($this->attachment_path) : null);
    }

    /**
     * Set attachment
     */
    public function setAttachment(string $attachmentPath, string $fileName = null): void
    {
        // Delete old attachment if exists
        if ($this->attachment_path && file_exists(public_path('uploads/' . $this->attachment_path))) {
            unlink(public_path('uploads/' . $this->attachment_path));
        }
        
        $this->attachment_path = $attachmentPath;
        $this->attachment_name = $fileName ?: basename($attachmentPath);
    }

    /**
     * Publish the notice
     */
    public function publish(): bool
    {
        $this->is_published = true;
        $this->published_at = date('Y-m-d H:i:s');
        
        return $this->save();
    }

    /**
     * Unpublish the notice
     */
    public function unpublish(): bool
    {
        $this->is_published = false;
        $this->published_at = null;
        
        return $this->save();
    }

    /**
     * Get notice tags from database
     */
    public function getTags(): array
    {
        return NoticeTag::getTagsForNotice($this->id);
    }

    /**
     * Get notice tags from content (hashtags) - for auto-extraction
     */
    public function getHashtagsFromContent(): array
    {
        return NoticeTag::extractTagsFromContent($this->content);
    }

    /**
     * Add tags to this notice
     */
    public function addTags(array $tags): void
    {
        NoticeTag::addTagsToNotice($this->id, $tags, $this->school_id);
    }

    /**
     * Update tags for this notice
     */
    public function updateTags(array $tags): void
    {
        NoticeTag::updateTagsForNotice($this->id, $tags, $this->school_id);
    }

    /**
     * Remove all tags from this notice
     */
    public function removeTags(): void
    {
        NoticeTag::removeTagsFromNotice($this->id);
    }

    /**
     * Get content excerpt
     */
    public function getExcerpt(int $length = 150): string
    {
        $content = strip_tags($this->content);
        
        if (strlen($content) <= $length) {
            return $content;
        }
        
        return substr($content, 0, $length) . '...';
    }

    /**
     * Get formatted content (convert hashtags to links, etc.)
     */
    public function getFormattedContent(): string
    {
        $content = $this->content;
        
        // Convert hashtags to styled spans
        $content = preg_replace('/#([a-zA-Z0-9_]+)/', '<span class="badge bg-primary">#$1</span>', $content);
        
        // Convert URLs to links
        $content = preg_replace(
            '/(https?:\/\/[^\s]+)/',
            '<a href="$1" target="_blank" rel="noopener">$1</a>',
            $content
        );
        
        return $content;
    }

    /**
     * Get published notices
     */
    public static function getPublished(int $schoolId): array
    {
        return static::where('school_id', $schoolId)
                    ->where('is_published', true)
                    ->orderBy('published_at', 'DESC')
                    ->get();
    }

    /**
     * Get notices by category
     */
    public static function byCategory(string $category, int $schoolId): array
    {
        return static::where('school_id', $schoolId)
                    ->where('category', $category)
                    ->where('is_published', true)
                    ->orderBy('published_at', 'DESC')
                    ->get();
    }

    /**
     * Get notices by target audience
     */
    public static function byAudience(string $audience, int $schoolId): array
    {
        return static::where('school_id', $schoolId)
                    ->where('target_audience', $audience)
                    ->where('is_published', true)
                    ->orderBy('published_at', 'DESC')
                    ->get();
    }

    /**
     * Get urgent notices
     */
    public static function getUrgent(int $schoolId): array
    {
        return static::where('school_id', $schoolId)
                    ->where('category', self::CATEGORY_URGENT)
                    ->where('is_published', true)
                    ->orderBy('published_at', 'DESC')
                    ->get();
    }

    /**
     * Get recent notices (last 30 days)
     */
    public static function getRecent(int $schoolId, int $days = 30): array
    {
        $startDate = date('Y-m-d H:i:s', strtotime("-{$days} days"));
        
        return static::where('school_id', $schoolId)
                    ->where('is_published', true)
                    ->where('published_at', '>=', $startDate)
                    ->orderBy('published_at', 'DESC')
                    ->get();
    }

    /**
     * Get notices for a specific class
     */
    public static function forClass(int $classId, int $schoolId): array
    {
        return static::where('school_id', $schoolId)
                    ->where('is_published', true)
                    ->where(function($query) use ($classId) {
                        $query->where('class_id', $classId)
                              ->orWhere('class_id', null); // Include general notices
                    })
                    ->orderBy('published_at', 'DESC')
                    ->get();
    }

    /**
     * Search notices with pagination and filters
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
            $whereConditions[] = "(title LIKE ? OR content LIKE ?)";
            $searchTerm = "%{$term}%";
            $bindings = array_merge($bindings, [$searchTerm, $searchTerm]);
        }
        
        // Apply filters
        if (!empty($filters['category'])) {
            $whereConditions[] = "category = ?";
            $bindings[] = $filters['category'];
        }
        
        if (!empty($filters['target_audience'])) {
            $whereConditions[] = "target_audience = ?";
            $bindings[] = $filters['target_audience'];
        }
        
        if (!empty($filters['class_id'])) {
            $whereConditions[] = "(class_id = ? OR class_id IS NULL)";
            $bindings[] = $filters['class_id'];
        }
        
        if (!empty($filters['created_by'])) {
            $whereConditions[] = "created_by = ?";
            $bindings[] = $filters['created_by'];
        }
        
        if (isset($filters['is_published'])) {
            $whereConditions[] = "is_published = ?";
            $bindings[] = $filters['is_published'] ? 1 : 0;
        }
        
        if (!empty($filters['published_from'])) {
            $whereConditions[] = "published_at >= ?";
            $bindings[] = $filters['published_from'];
        }
        
        if (!empty($filters['published_to'])) {
            $whereConditions[] = "published_at <= ?";
            $bindings[] = $filters['published_to'];
        }
        
        $whereClause = implode(' AND ', $whereConditions);
        
        // Get total count
        $countSql = "SELECT COUNT(*) as total FROM {$instance->table} WHERE {$whereClause}";
        $countStmt = $db->prepare($countSql);
        $countStmt->execute($bindings);
        $total = (int) $countStmt->fetch(\PDO::FETCH_ASSOC)['total'];
        
        // Apply sorting
        $sortBy = $filters['sort_by'] ?? 'published_at';
        $sortOrder = $filters['sort_order'] ?? 'DESC';
        
        // Validate sort column to prevent SQL injection
        $allowedSortColumns = ['title', 'category', 'published_at', 'created_at'];
        if (!in_array($sortBy, $allowedSortColumns)) {
            $sortBy = 'published_at';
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
     * Get notice statistics for dashboard
     */
    public static function getStatistics(int $schoolId): array
    {
        $total = static::forSchool($schoolId)->count();
        $published = static::forSchool($schoolId)->where('is_published', true)->count();
        $draft = $total - $published;
        $urgent = static::forSchool($schoolId)
                       ->where('category', self::CATEGORY_URGENT)
                       ->where('is_published', true)
                       ->count();
        $thisWeek = static::forSchool($schoolId)
                         ->where('created_at', '>=', date('Y-m-d', strtotime('-7 days')))
                         ->count();
        
        return [
            'total' => $total,
            'published' => $published,
            'draft' => $draft,
            'urgent' => $urgent,
            'this_week' => $thisWeek
        ];
    }

    /**
     * Get category statistics
     */
    public static function getCategoryStats(int $schoolId): array
    {
        $instance = new static();
        $sql = "SELECT 
                    category,
                    COUNT(*) as count,
                    SUM(CASE WHEN is_published = 1 THEN 1 ELSE 0 END) as published_count
                FROM {$instance->table} 
                WHERE school_id = ?
                GROUP BY category";
        
        $stmt = $instance->db->prepare($sql);
        $stmt->execute([$schoolId]);
        
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Validate notice data
     */
    public function validate(array $rules = []): array
    {
        $defaultRules = [
            'title' => 'required|string|max:200',
            'content' => 'required|string',
            'category' => 'required|in:general,academic,event,holiday,urgent',
            'priority' => 'in:low,normal,high',
            'target_audience' => 'required|in:all,students,parents,teachers',
            'class_id' => 'integer|exists:classes,id',
            'expires_at' => 'date|after:now',
            'created_by' => 'required|integer|exists:users,id',
            'school_id' => 'required|integer|exists:schools,id'
        ];

        return parent::validate(array_merge($defaultRules, $rules));
    }

    /**
     * Get available categories
     */
    public static function getCategories(): array
    {
        return [
            self::CATEGORY_GENERAL => 'General',
            self::CATEGORY_ACADEMIC => 'Academic',
            self::CATEGORY_EVENT => 'Event',
            self::CATEGORY_HOLIDAY => 'Holiday',
            self::CATEGORY_URGENT => 'Urgent'
        ];
    }

    /**
     * Get available target audiences
     */
    public static function getTargetAudiences(): array
    {
        return [
            self::AUDIENCE_ALL => 'All',
            self::AUDIENCE_STUDENTS => 'Students',
            self::AUDIENCE_PARENTS => 'Parents',
            self::AUDIENCE_TEACHERS => 'Teachers'
        ];
    }

    /**
     * Get available priorities
     */
    public static function getPriorities(): array
    {
        return [
            self::PRIORITY_LOW => 'Low',
            self::PRIORITY_NORMAL => 'Normal',
            self::PRIORITY_HIGH => 'High'
        ];
    }

    /**
     * Bulk publish notices
     */
    public static function bulkPublish(array $noticeIds): array
    {
        $results = ['success' => [], 'failed' => []];
        
        foreach ($noticeIds as $noticeId) {
            try {
                $notice = static::find($noticeId);
                if ($notice) {
                    $notice->publish();
                    $results['success'][] = [
                        'id' => $noticeId,
                        'title' => $notice->title
                    ];
                } else {
                    $results['failed'][] = [
                        'id' => $noticeId,
                        'reason' => 'Notice not found'
                    ];
                }
            } catch (\Exception $e) {
                $results['failed'][] = [
                    'id' => $noticeId,
                    'reason' => $e->getMessage()
                ];
            }
        }
        
        return $results;
    }

    /**
     * Bulk unpublish notices
     */
    public static function bulkUnpublish(array $noticeIds): array
    {
        $results = ['success' => [], 'failed' => []];
        
        foreach ($noticeIds as $noticeId) {
            try {
                $notice = static::find($noticeId);
                if ($notice) {
                    $notice->unpublish();
                    $results['success'][] = [
                        'id' => $noticeId,
                        'title' => $notice->title
                    ];
                } else {
                    $results['failed'][] = [
                        'id' => $noticeId,
                        'reason' => 'Notice not found'
                    ];
                }
            } catch (\Exception $e) {
                $results['failed'][] = [
                    'id' => $noticeId,
                    'reason' => $e->getMessage()
                ];
            }
        }
        
        return $results;
    }

    /**
     * Bulk delete notices
     */
    public static function bulkDelete(array $noticeIds): array
    {
        $results = ['success' => [], 'failed' => []];
        
        foreach ($noticeIds as $noticeId) {
            try {
                $notice = static::find($noticeId);
                if ($notice) {
                    $notice->delete();
                    $results['success'][] = [
                        'id' => $noticeId,
                        'title' => $notice->title
                    ];
                } else {
                    $results['failed'][] = [
                        'id' => $noticeId,
                        'reason' => 'Notice not found'
                    ];
                }
            } catch (\Exception $e) {
                $results['failed'][] = [
                    'id' => $noticeId,
                    'reason' => $e->getMessage()
                ];
            }
        }
        
        return $results;
    }

    /**
     * Export notice data
     */
    public static function exportData(array $filters = [], string $format = 'csv'): array
    {
        $notices = static::searchWithPagination($filters, 1000, 1); // Get up to 1000 records
        
        $data = [];
        foreach ($notices['data'] as $notice) {
            $class = $notice->class();
            $creator = $notice->creator();
            
            $data[] = [
                'title' => $notice->title,
                'content' => strip_tags($notice->content),
                'excerpt' => $notice->getExcerpt(),
                'category' => $notice->category,
                'target_audience' => $notice->target_audience,
                'class' => $class ? $class->name : 'All Classes',
                'is_published' => $notice->isPublished() ? 'Yes' : 'No',
                'is_urgent' => $notice->isUrgent() ? 'Yes' : 'No',
                'created_by' => $creator ? $creator->name : '',
                'published_at' => $notice->published_at,
                'created_at' => $notice->created_at,
                'tags' => implode(', ', $notice->getTags())
            ];
        }
        
        return $data;
    }

    /**
     * Get notices for student (based on their class and target audience)
     */
    public static function forStudent(int $studentId): array
    {
        $student = Student::find($studentId);
        if (!$student) {
            return [];
        }
        
        $notices = static::where('school_id', $student->school_id)
                        ->where('is_published', true)
                        ->where(function($query) {
                            $query->where('target_audience', self::AUDIENCE_ALL)
                                  ->orWhere('target_audience', self::AUDIENCE_STUDENTS);
                        })
                        ->where(function($query) use ($student) {
                            $query->where('class_id', $student->class_id)
                                  ->orWhere('class_id', null);
                        })
                        ->orderBy('published_at', 'DESC')
                        ->get();
        
        return $notices;
    }

    /**
     * Get notices for parent (based on their children's classes)
     */
    public static function forParent(int $parentUserId): array
    {
        $parent = User::find($parentUserId);
        if (!$parent) {
            return [];
        }
        
        // Get parent's children
        $children = Student::where('guardian_email', $parent->email)
                          ->where('school_id', $parent->school_id)
                          ->where('status', 'active')
                          ->get();
        
        if (empty($children)) {
            return [];
        }
        
        $classIds = array_unique(array_column($children, 'class_id'));
        
        $notices = static::where('school_id', $parent->school_id)
                        ->where('is_published', true)
                        ->where(function($query) {
                            $query->where('target_audience', self::AUDIENCE_ALL)
                                  ->orWhere('target_audience', self::AUDIENCE_PARENTS);
                        })
                        ->where(function($query) use ($classIds) {
                            $query->whereIn('class_id', $classIds)
                                  ->orWhere('class_id', null);
                        })
                        ->orderBy('published_at', 'DESC')
                        ->get();
        
        return $notices;
    }

    /**
     * Delete notice and associated files/tags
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
        
        // Remove all tags
        $this->removeTags();
        
        return parent::delete();
    }

    /**
     * Get notice directory path for file uploads
     */
    public function getNoticePath(): string
    {
        return 'notices/' . $this->school_id;
    }
}