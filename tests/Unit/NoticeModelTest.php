<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\Notice;
use App\Models\NoticeTag;

/**
 * Notice Model Unit Tests
 */
class NoticeModelTest extends TestCase
{
    private $school;
    private $admin;
    private $class;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create test data
        $this->school = $this->createTestSchool();
        $this->admin = $this->createTestUser([
            'role' => 'admin',
            'school_id' => $this->school['id']
        ]);
        
        // Create class
        $this->class = [
            'id' => $this->db->insert('classes', [
                'name' => 'Class 10A',
                'grade_level' => 10,
                'school_id' => $this->school['id']
            ])
        ];
        
        // Create notices table
        $this->db->execute("
            CREATE TABLE IF NOT EXISTS notices (
                id INT PRIMARY KEY AUTO_INCREMENT,
                title VARCHAR(200) NOT NULL,
                content TEXT NOT NULL,
                attachment_path VARCHAR(255),
                attachment_name VARCHAR(255),
                category ENUM('general', 'academic', 'event', 'holiday', 'urgent') DEFAULT 'general',
                priority ENUM('low', 'normal', 'high') DEFAULT 'normal',
                target_audience ENUM('all', 'students', 'parents', 'teachers') DEFAULT 'all',
                class_id INT NULL,
                is_published BOOLEAN DEFAULT FALSE,
                published_at TIMESTAMP NULL,
                expires_at TIMESTAMP NULL,
                created_by INT NOT NULL,
                school_id INT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            )
        ");

        // Create notice_tags table
        $this->db->execute("
            CREATE TABLE IF NOT EXISTS notice_tags (
                id INT PRIMARY KEY AUTO_INCREMENT,
                notice_id INT NOT NULL,
                tag_name VARCHAR(50) NOT NULL,
                school_id INT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )
        ");
    }

    public function testNoticeCreation()
    {
        $noticeData = [
            'title' => 'School Holiday Notice',
            'content' => 'School will be closed tomorrow due to festival.',
            'category' => Notice::CATEGORY_HOLIDAY,
            'priority' => Notice::PRIORITY_HIGH,
            'target_audience' => Notice::AUDIENCE_ALL,
            'created_by' => $this->admin['id'],
            'school_id' => $this->school['id']
        ];

        $notice = new Notice($this->db);
        $notice->fill($noticeData);
        $result = $notice->save();

        $this->assertTrue($result);
        $this->assertNotNull($notice->id);
        $this->assertEquals($noticeData['title'], $notice->title);
        $this->assertEquals($noticeData['content'], $notice->content);
        $this->assertEquals($noticeData['category'], $notice->category);
    }

    public function testNoticeValidation()
    {
        $notice = new Notice($this->db);
        
        // Test missing required fields
        $errors = $notice->validate();
        $this->assertNotEmpty($errors);
        
        // Test valid data
        $validData = [
            'title' => 'Test Notice',
            'content' => 'This is a test notice content.',
            'category' => Notice::CATEGORY_GENERAL,
            'target_audience' => Notice::AUDIENCE_ALL,
            'created_by' => $this->admin['id'],
            'school_id' => $this->school['id']
        ];
        
        $notice->fill($validData);
        $errors = $notice->validate();
        $this->assertEmpty($errors);
    }

    public function testIsPublished()
    {
        $notice = new Notice($this->db);
        
        // Test unpublished notice
        $notice->is_published = false;
        $this->assertFalse($notice->isPublished());
        
        // Test published notice
        $notice->is_published = true;
        $this->assertTrue($notice->isPublished());
    }

    public function testIsUrgent()
    {
        $notice = new Notice($this->db);
        
        // Test non-urgent notice
        $notice->category = Notice::CATEGORY_GENERAL;
        $this->assertFalse($notice->isUrgent());
        
        // Test urgent notice
        $notice->category = Notice::CATEGORY_URGENT;
        $this->assertTrue($notice->isUrgent());
    }

    public function testIsHighPriority()
    {
        $notice = new Notice($this->db);
        
        // Test normal priority
        $notice->priority = Notice::PRIORITY_NORMAL;
        $this->assertFalse($notice->isHighPriority());
        
        // Test high priority
        $notice->priority = Notice::PRIORITY_HIGH;
        $this->assertTrue($notice->isHighPriority());
    }

    public function testIsExpired()
    {
        $notice = new Notice($this->db);
        
        // Test notice without expiry
        $notice->expires_at = null;
        $this->assertFalse($notice->isExpired());
        
        // Test expired notice
        $notice->expires_at = date('Y-m-d H:i:s', strtotime('-1 day'));
        $this->assertTrue($notice->isExpired());
        
        // Test future expiry
        $notice->expires_at = date('Y-m-d H:i:s', strtotime('+1 day'));
        $this->assertFalse($notice->isExpired());
    }

    public function testHasAttachment()
    {
        $notice = new Notice($this->db);
        
        // Test without attachment
        $this->assertFalse($notice->hasAttachment());
        
        // Test with attachment
        $notice->attachment_path = 'notices/test.pdf';
        $this->assertTrue($notice->hasAttachment());
        
        // Test with empty attachment path
        $notice->attachment_path = '';
        $this->assertFalse($notice->hasAttachment());
    }

    public function testGetAttachmentFileName()
    {
        $notice = new Notice($this->db);
        
        // Test without attachment
        $this->assertNull($notice->getAttachmentFileName());
        
        // Test with attachment name
        $notice->attachment_name = 'Holiday Notice.pdf';
        $this->assertEquals('Holiday Notice.pdf', $notice->getAttachmentFileName());
        
        // Test with attachment path but no name
        $notice->attachment_name = null;
        $notice->attachment_path = 'notices/school1/test_notice.pdf';
        $this->assertEquals('test_notice.pdf', $notice->getAttachmentFileName());
    }

    public function testPublishUnpublish()
    {
        $noticeData = [
            'title' => 'Test Notice',
            'content' => 'Test content',
            'category' => Notice::CATEGORY_GENERAL,
            'target_audience' => Notice::AUDIENCE_ALL,
            'created_by' => $this->admin['id'],
            'school_id' => $this->school['id']
        ];

        $notice = new Notice($this->db);
        $notice->fill($noticeData);
        $notice->save();

        // Test publish
        $this->assertFalse($notice->isPublished());
        $result = $notice->publish();
        $this->assertTrue($result);
        $this->assertTrue($notice->isPublished());
        $this->assertNotNull($notice->published_at);

        // Test unpublish
        $result = $notice->unpublish();
        $this->assertTrue($result);
        $this->assertFalse($notice->isPublished());
        $this->assertNull($notice->published_at);
    }

    public function testGetExcerpt()
    {
        $notice = new Notice($this->db);
        
        // Test short content
        $notice->content = 'Short content';
        $this->assertEquals('Short content', $notice->getExcerpt());
        
        // Test long content
        $longContent = str_repeat('This is a long content. ', 20);
        $notice->content = $longContent;
        $excerpt = $notice->getExcerpt(50);
        $this->assertLessThanOrEqual(53, strlen($excerpt)); // 50 + '...'
        $this->assertStringEndsWith('...', $excerpt);
    }

    public function testGetFormattedContent()
    {
        $notice = new Notice($this->db);
        
        // Test content with hashtags
        $notice->content = 'This is a notice with #important hashtag and http://example.com link.';
        $formatted = $notice->getFormattedContent();
        
        $this->assertStringContains('class="badge bg-primary">#important</span>', $formatted);
        $this->assertStringContains('target="_blank"', $formatted);
    }

    public function testGetPublished()
    {
        // Create published notice
        $publishedData = [
            'title' => 'Published Notice',
            'content' => 'This is published',
            'category' => Notice::CATEGORY_GENERAL,
            'target_audience' => Notice::AUDIENCE_ALL,
            'is_published' => true,
            'published_at' => date('Y-m-d H:i:s'),
            'created_by' => $this->admin['id'],
            'school_id' => $this->school['id']
        ];

        $notice1 = new Notice($this->db);
        $notice1->fill($publishedData);
        $notice1->save();

        // Create unpublished notice
        $unpublishedData = $publishedData;
        $unpublishedData['title'] = 'Unpublished Notice';
        $unpublishedData['is_published'] = false;
        $unpublishedData['published_at'] = null;

        $notice2 = new Notice($this->db);
        $notice2->fill($unpublishedData);
        $notice2->save();

        // Test getPublished method
        $publishedNotices = Notice::getPublished($this->school['id']);
        $this->assertCount(1, $publishedNotices);
        $this->assertEquals('Published Notice', $publishedNotices[0]['title']);
    }

    public function testByCategory()
    {
        // Create notices with different categories
        $categories = [
            Notice::CATEGORY_ACADEMIC => 'Academic Notice',
            Notice::CATEGORY_EVENT => 'Event Notice',
            Notice::CATEGORY_HOLIDAY => 'Holiday Notice'
        ];

        foreach ($categories as $category => $title) {
            $noticeData = [
                'title' => $title,
                'content' => "Content for {$title}",
                'category' => $category,
                'target_audience' => Notice::AUDIENCE_ALL,
                'is_published' => true,
                'published_at' => date('Y-m-d H:i:s'),
                'created_by' => $this->admin['id'],
                'school_id' => $this->school['id']
            ];

            $notice = new Notice($this->db);
            $notice->fill($noticeData);
            $notice->save();
        }

        // Test byCategory method
        $academicNotices = Notice::byCategory(Notice::CATEGORY_ACADEMIC, $this->school['id']);
        $this->assertCount(1, $academicNotices);
        $this->assertEquals('Academic Notice', $academicNotices[0]['title']);
    }

    public function testByAudience()
    {
        // Create notices with different audiences
        $audiences = [
            Notice::AUDIENCE_STUDENTS => 'Student Notice',
            Notice::AUDIENCE_PARENTS => 'Parent Notice',
            Notice::AUDIENCE_TEACHERS => 'Teacher Notice'
        ];

        foreach ($audiences as $audience => $title) {
            $noticeData = [
                'title' => $title,
                'content' => "Content for {$title}",
                'category' => Notice::CATEGORY_GENERAL,
                'target_audience' => $audience,
                'is_published' => true,
                'published_at' => date('Y-m-d H:i:s'),
                'created_by' => $this->admin['id'],
                'school_id' => $this->school['id']
            ];

            $notice = new Notice($this->db);
            $notice->fill($noticeData);
            $notice->save();
        }

        // Test byAudience method
        $studentNotices = Notice::byAudience(Notice::AUDIENCE_STUDENTS, $this->school['id']);
        $this->assertCount(1, $studentNotices);
        $this->assertEquals('Student Notice', $studentNotices[0]['title']);
    }

    public function testGetUrgent()
    {
        // Create urgent notice
        $urgentData = [
            'title' => 'Urgent Notice',
            'content' => 'This is urgent',
            'category' => Notice::CATEGORY_URGENT,
            'target_audience' => Notice::AUDIENCE_ALL,
            'is_published' => true,
            'published_at' => date('Y-m-d H:i:s'),
            'created_by' => $this->admin['id'],
            'school_id' => $this->school['id']
        ];

        $notice1 = new Notice($this->db);
        $notice1->fill($urgentData);
        $notice1->save();

        // Create non-urgent notice
        $normalData = $urgentData;
        $normalData['title'] = 'Normal Notice';
        $normalData['category'] = Notice::CATEGORY_GENERAL;

        $notice2 = new Notice($this->db);
        $notice2->fill($normalData);
        $notice2->save();

        // Test getUrgent method
        $urgentNotices = Notice::getUrgent($this->school['id']);
        $this->assertCount(1, $urgentNotices);
        $this->assertEquals('Urgent Notice', $urgentNotices[0]['title']);
    }

    public function testGetStatistics()
    {
        // Create various notices
        $noticeTypes = [
            ['title' => 'Published 1', 'is_published' => true, 'category' => Notice::CATEGORY_GENERAL],
            ['title' => 'Published 2', 'is_published' => true, 'category' => Notice::CATEGORY_URGENT],
            ['title' => 'Draft 1', 'is_published' => false, 'category' => Notice::CATEGORY_ACADEMIC],
            ['title' => 'Draft 2', 'is_published' => false, 'category' => Notice::CATEGORY_EVENT]
        ];

        foreach ($noticeTypes as $noticeData) {
            $fullData = array_merge([
                'content' => 'Test content',
                'target_audience' => Notice::AUDIENCE_ALL,
                'published_at' => $noticeData['is_published'] ? date('Y-m-d H:i:s') : null,
                'created_by' => $this->admin['id'],
                'school_id' => $this->school['id']
            ], $noticeData);

            $notice = new Notice($this->db);
            $notice->fill($fullData);
            $notice->save();
        }

        // Test statistics
        $stats = Notice::getStatistics($this->school['id']);
        
        $this->assertEquals(4, $stats['total']);
        $this->assertEquals(2, $stats['published']);
        $this->assertEquals(2, $stats['draft']);
        $this->assertEquals(1, $stats['urgent']);
        $this->assertEquals(4, $stats['this_week']); // All created this week
    }

    public function testSearchWithPagination()
    {
        // Create multiple notices
        for ($i = 1; $i <= 5; $i++) {
            $noticeData = [
                'title' => "Notice {$i}",
                'content' => "Content for notice {$i}",
                'category' => Notice::CATEGORY_GENERAL,
                'target_audience' => Notice::AUDIENCE_ALL,
                'is_published' => true,
                'published_at' => date('Y-m-d H:i:s'),
                'created_by' => $this->admin['id'],
                'school_id' => $this->school['id']
            ];

            $notice = new Notice($this->db);
            $notice->fill($noticeData);
            $notice->save();
        }

        // Test pagination
        $filters = ['school_id' => $this->school['id']];
        $result = Notice::searchWithPagination($filters, 3, 1);

        $this->assertEquals(5, $result['total']);
        $this->assertEquals(3, $result['per_page']);
        $this->assertEquals(1, $result['current_page']);
        $this->assertEquals(2, $result['last_page']);
        $this->assertCount(3, $result['data']);

        // Test search filter
        $searchFilters = [
            'school_id' => $this->school['id'],
            'search' => 'Notice 1'
        ];
        $searchResult = Notice::searchWithPagination($searchFilters, 10, 1);
        $this->assertEquals(1, $searchResult['total']);
        $this->assertEquals('Notice 1', $searchResult['data'][0]['title']);
    }

    public function testBulkPublish()
    {
        // Create unpublished notices
        $noticeIds = [];
        for ($i = 1; $i <= 3; $i++) {
            $noticeData = [
                'title' => "Notice {$i}",
                'content' => "Content {$i}",
                'category' => Notice::CATEGORY_GENERAL,
                'target_audience' => Notice::AUDIENCE_ALL,
                'is_published' => false,
                'created_by' => $this->admin['id'],
                'school_id' => $this->school['id']
            ];

            $notice = new Notice($this->db);
            $notice->fill($noticeData);
            $notice->save();
            $noticeIds[] = $notice->id;
        }

        // Test bulk publish
        $result = Notice::bulkPublish([$noticeIds[0], $noticeIds[1]]);
        
        $this->assertCount(2, $result['success']);
        $this->assertEmpty($result['failed']);

        // Verify publication
        $publishedNotices = Notice::getPublished($this->school['id']);
        $this->assertCount(2, $publishedNotices);
    }

    public function testGetAvailableCategories()
    {
        $categories = Notice::getCategories();
        
        $this->assertIsArray($categories);
        $this->assertArrayHasKey(Notice::CATEGORY_GENERAL, $categories);
        $this->assertArrayHasKey(Notice::CATEGORY_URGENT, $categories);
        $this->assertEquals('General', $categories[Notice::CATEGORY_GENERAL]);
    }

    public function testGetAvailableAudiences()
    {
        $audiences = Notice::getTargetAudiences();
        
        $this->assertIsArray($audiences);
        $this->assertArrayHasKey(Notice::AUDIENCE_ALL, $audiences);
        $this->assertArrayHasKey(Notice::AUDIENCE_STUDENTS, $audiences);
        $this->assertEquals('All', $audiences[Notice::AUDIENCE_ALL]);
    }

    public function testGetAvailablePriorities()
    {
        $priorities = Notice::getPriorities();
        
        $this->assertIsArray($priorities);
        $this->assertArrayHasKey(Notice::PRIORITY_LOW, $priorities);
        $this->assertArrayHasKey(Notice::PRIORITY_HIGH, $priorities);
        $this->assertEquals('High', $priorities[Notice::PRIORITY_HIGH]);
    }
}