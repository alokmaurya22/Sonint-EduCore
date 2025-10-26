<?php

namespace App\Models;

use App\Core\Model;

/**
 * NoticeTag Model
 * Represents tags associated with notices for better categorization
 */
class NoticeTag extends Model
{
    protected $table = 'notice_tags';
    
    protected $fillable = [
        'notice_id',
        'tag_name',
        'school_id'
    ];

    protected $guarded = [
        'id',
        'created_at'
    ];

    protected $timestamps = false; // Only has created_at

    /**
     * Get associated notice
     */
    public function notice(): ?Notice
    {
        return Notice::find($this->notice_id);
    }

    /**
     * Get school
     */
    public function school(): ?School
    {
        return School::find($this->school_id);
    }

    /**
     * Get all tags for a notice
     */
    public static function getTagsForNotice(int $noticeId): array
    {
        $tags = static::where('notice_id', $noticeId)->get();
        return array_column($tags, 'tag_name');
    }

    /**
     * Get all notices with a specific tag
     */
    public static function getNoticesWithTag(string $tagName, int $schoolId): array
    {
        $noticeTags = static::where('tag_name', $tagName)
                           ->where('school_id', $schoolId)
                           ->get();
        
        $noticeIds = array_column($noticeTags, 'notice_id');
        
        if (empty($noticeIds)) {
            return [];
        }
        
        return Notice::whereIn('id', $noticeIds)
                    ->where('is_published', true)
                    ->orderBy('published_at', 'DESC')
                    ->get();
    }

    /**
     * Get popular tags for a school
     */
    public static function getPopularTags(int $schoolId, int $limit = 20): array
    {
        $instance = new static();
        $sql = "SELECT 
                    tag_name,
                    COUNT(*) as usage_count
                FROM {$instance->table} 
                WHERE school_id = ?
                GROUP BY tag_name
                ORDER BY usage_count DESC, tag_name ASC
                LIMIT ?";
        
        $stmt = $instance->db->prepare($sql);
        $stmt->execute([$schoolId, $limit]);
        
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Add tags to a notice
     */
    public static function addTagsToNotice(int $noticeId, array $tags, int $schoolId): void
    {
        // Remove existing tags first
        static::removeTagsFromNotice($noticeId);
        
        // Add new tags
        foreach ($tags as $tag) {
            $tag = trim(strtolower($tag));
            if (!empty($tag)) {
                static::create([
                    'notice_id' => $noticeId,
                    'tag_name' => $tag,
                    'school_id' => $schoolId
                ]);
            }
        }
    }

    /**
     * Remove all tags from a notice
     */
    public static function removeTagsFromNotice(int $noticeId): void
    {
        $instance = new static();
        $sql = "DELETE FROM {$instance->table} WHERE notice_id = ?";
        $stmt = $instance->db->prepare($sql);
        $stmt->execute([$noticeId]);
    }

    /**
     * Update tags for a notice
     */
    public static function updateTagsForNotice(int $noticeId, array $tags, int $schoolId): void
    {
        static::addTagsToNotice($noticeId, $tags, $schoolId);
    }

    /**
     * Get tag cloud data for school
     */
    public static function getTagCloud(int $schoolId): array
    {
        $tags = static::getPopularTags($schoolId, 50);
        
        if (empty($tags)) {
            return [];
        }
        
        $maxCount = max(array_column($tags, 'usage_count'));
        $minCount = min(array_column($tags, 'usage_count'));
        
        // Normalize weights to 1-5 scale
        foreach ($tags as &$tag) {
            if ($maxCount == $minCount) {
                $tag['weight'] = 3;
            } else {
                $tag['weight'] = 1 + (($tag['usage_count'] - $minCount) / ($maxCount - $minCount)) * 4;
            }
            $tag['weight'] = round($tag['weight']);
        }
        
        return $tags;
    }

    /**
     * Search tags by name
     */
    public static function searchTags(string $query, int $schoolId, int $limit = 10): array
    {
        $instance = new static();
        $sql = "SELECT DISTINCT tag_name, COUNT(*) as usage_count
                FROM {$instance->table} 
                WHERE school_id = ? AND tag_name LIKE ?
                GROUP BY tag_name
                ORDER BY usage_count DESC, tag_name ASC
                LIMIT ?";
        
        $stmt = $instance->db->prepare($sql);
        $stmt->execute([$schoolId, "%{$query}%", $limit]);
        
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Get related tags (tags that appear together with given tag)
     */
    public static function getRelatedTags(string $tagName, int $schoolId, int $limit = 10): array
    {
        $instance = new static();
        
        // Find notices that have the given tag
        $sql1 = "SELECT notice_id FROM {$instance->table} 
                WHERE tag_name = ? AND school_id = ?";
        $stmt1 = $instance->db->prepare($sql1);
        $stmt1->execute([$tagName, $schoolId]);
        $noticeIds = $stmt1->fetchAll(\PDO::FETCH_COLUMN);
        
        if (empty($noticeIds)) {
            return [];
        }
        
        // Find other tags used in those notices
        $placeholders = str_repeat('?,', count($noticeIds) - 1) . '?';
        $sql2 = "SELECT tag_name, COUNT(*) as co_occurrence
                FROM {$instance->table} 
                WHERE notice_id IN ({$placeholders}) 
                AND tag_name != ? 
                AND school_id = ?
                GROUP BY tag_name
                ORDER BY co_occurrence DESC, tag_name ASC
                LIMIT ?";
        
        $params = array_merge($noticeIds, [$tagName, $schoolId, $limit]);
        $stmt2 = $instance->db->prepare($sql2);
        $stmt2->execute($params);
        
        return $stmt2->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Clean up unused tags (optional maintenance function)
     */
    public static function cleanupUnusedTags(int $schoolId): int
    {
        $instance = new static();
        
        // Delete tags for notices that no longer exist
        $sql = "DELETE nt FROM {$instance->table} nt
                LEFT JOIN notices n ON nt.notice_id = n.id
                WHERE n.id IS NULL AND nt.school_id = ?";
        
        $stmt = $instance->db->prepare($sql);
        $stmt->execute([$schoolId]);
        
        return $stmt->rowCount();
    }

    /**
     * Get tag statistics for dashboard
     */
    public static function getTagStatistics(int $schoolId): array
    {
        $instance = new static();
        
        $sql = "SELECT 
                    COUNT(DISTINCT tag_name) as unique_tags,
                    COUNT(*) as total_tag_usages,
                    AVG(tag_count) as avg_tags_per_notice
                FROM (
                    SELECT notice_id, COUNT(*) as tag_count
                    FROM {$instance->table}
                    WHERE school_id = ?
                    GROUP BY notice_id
                ) as notice_tag_counts";
        
        $stmt = $instance->db->prepare($sql);
        $stmt->execute([$schoolId]);
        
        $result = $stmt->fetch(\PDO::FETCH_ASSOC);
        
        return [
            'unique_tags' => (int) ($result['unique_tags'] ?? 0),
            'total_usages' => (int) ($result['total_tag_usages'] ?? 0),
            'avg_per_notice' => round($result['avg_tags_per_notice'] ?? 0, 1)
        ];
    }

    /**
     * Validate tag data
     */
    public function validate(array $rules = []): array
    {
        $defaultRules = [
            'notice_id' => 'required|integer|exists:notices,id',
            'tag_name' => 'required|string|max:50|regex:/^[a-zA-Z0-9_]+$/',
            'school_id' => 'required|integer|exists:schools,id'
        ];

        return parent::validate(array_merge($defaultRules, $rules));
    }

    /**
     * Extract tags from text content
     */
    public static function extractTagsFromContent(string $content): array
    {
        preg_match_all('/#([a-zA-Z0-9_]+)/', $content, $matches);
        $tags = $matches[1] ?? [];
        
        // Clean and normalize tags
        $cleanTags = [];
        foreach ($tags as $tag) {
            $tag = trim(strtolower($tag));
            if (!empty($tag) && !in_array($tag, $cleanTags)) {
                $cleanTags[] = $tag;
            }
        }
        
        return $cleanTags;
    }
}