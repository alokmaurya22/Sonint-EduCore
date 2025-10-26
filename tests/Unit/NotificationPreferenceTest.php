<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\NotificationPreference;

/**
 * NotificationPreference Model Unit Tests
 */
class NotificationPreferenceTest extends TestCase
{
    private $school;
    private $user;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create test data
        $this->school = $this->createTestSchool();
        $this->user = $this->createTestUser([
            'role' => 'parent',
            'school_id' => $this->school['id']
        ]);
        
        // Create notification_preferences table
        $this->db->execute("
            CREATE TABLE IF NOT EXISTS notification_preferences (
                id INT PRIMARY KEY AUTO_INCREMENT,
                user_id INT NOT NULL,
                notification_type ENUM('homework', 'notice', 'fee', 'exam', 'attendance') NOT NULL,
                email_enabled BOOLEAN DEFAULT TRUE,
                sms_enabled BOOLEAN DEFAULT TRUE,
                push_enabled BOOLEAN DEFAULT TRUE,
                school_id INT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            )
        ");
    }

    public function testCreateDefaultPreferences()
    {
        // Create default preferences
        NotificationPreference::createDefaultPreferences($this->user['id'], $this->school['id']);
        
        // Verify all types were created
        $preferences = NotificationPreference::getPreferencesForUser($this->user['id']);
        
        $this->assertCount(5, $preferences);
        $this->assertArrayHasKey(NotificationPreference::TYPE_HOMEWORK, $preferences);
        $this->assertArrayHasKey(NotificationPreference::TYPE_NOTICE, $preferences);
        $this->assertArrayHasKey(NotificationPreference::TYPE_FEE, $preferences);
        $this->assertArrayHasKey(NotificationPreference::TYPE_EXAM, $preferences);
        $this->assertArrayHasKey(NotificationPreference::TYPE_ATTENDANCE, $preferences);
        
        // Verify all are enabled by default
        foreach ($preferences as $type => $settings) {
            $this->assertTrue($settings['email']);
            $this->assertTrue($settings['sms']);
            $this->assertTrue($settings['push']);
        }
    }

    public function testUpdatePreferences()
    {
        // Create default preferences first
        NotificationPreference::createDefaultPreferences($this->user['id'], $this->school['id']);
        
        // Update specific preferences
        $newPreferences = [
            NotificationPreference::TYPE_HOMEWORK => [
                'email' => false,
                'sms' => true,
                'push' => false
            ],
            NotificationPreference::TYPE_NOTICE => [
                'email' => true,
                'sms' => false,
                'push' => true
            ]
        ];
        
        NotificationPreference::updatePreferencesForUser($this->user['id'], $this->school['id'], $newPreferences);
        
        // Verify updates
        $preferences = NotificationPreference::getPreferencesForUser($this->user['id']);
        
        $this->assertFalse($preferences[NotificationPreference::TYPE_HOMEWORK]['email']);
        $this->assertTrue($preferences[NotificationPreference::TYPE_HOMEWORK]['sms']);
        $this->assertFalse($preferences[NotificationPreference::TYPE_HOMEWORK]['push']);
        
        $this->assertTrue($preferences[NotificationPreference::TYPE_NOTICE]['email']);
        $this->assertFalse($preferences[NotificationPreference::TYPE_NOTICE]['sms']);
        $this->assertTrue($preferences[NotificationPreference::TYPE_NOTICE]['push']);
    }

    public function testShouldReceiveNotification()
    {
        // Create preferences with specific settings
        NotificationPreference::createDefaultPreferences($this->user['id'], $this->school['id']);
        
        // Update to disable email for homework
        NotificationPreference::updatePreferencesForUser($this->user['id'], $this->school['id'], [
            NotificationPreference::TYPE_HOMEWORK => [
                'email' => false,
                'sms' => true,
                'push' => true
            ]
        ]);
        
        // Test notification checking
        $shouldReceiveEmail = NotificationPreference::shouldReceiveNotification(
            $this->user['id'], 
            NotificationPreference::TYPE_HOMEWORK, 
            'email'
        );
        $this->assertFalse($shouldReceiveEmail);
        
        $shouldReceiveSms = NotificationPreference::shouldReceiveNotification(
            $this->user['id'], 
            NotificationPreference::TYPE_HOMEWORK, 
            'sms'
        );
        $this->assertTrue($shouldReceiveSms);
        
        // Test for non-existent preference (should default to true)
        $newUser = $this->createTestUser([
            'role' => 'teacher',
            'school_id' => $this->school['id']
        ]);
        
        $shouldReceiveDefault = NotificationPreference::shouldReceiveNotification(
            $newUser['id'], 
            NotificationPreference::TYPE_HOMEWORK, 
            'email'
        );
        $this->assertTrue($shouldReceiveDefault);
    }

    public function testGetUsersForNotification()
    {
        // Create multiple users with different preferences
        $user1 = $this->createTestUser(['role' => 'parent', 'school_id' => $this->school['id']]);
        $user2 = $this->createTestUser(['role' => 'parent', 'school_id' => $this->school['id']]);
        $user3 = $this->createTestUser(['role' => 'parent', 'school_id' => $this->school['id']]);
        
        // Set up preferences
        NotificationPreference::createDefaultPreferences($user1['id'], $this->school['id']);
        NotificationPreference::createDefaultPreferences($user2['id'], $this->school['id']);
        NotificationPreference::createDefaultPreferences($user3['id'], $this->school['id']);
        
        // Disable email for user2
        NotificationPreference::updatePreferencesForUser($user2['id'], $this->school['id'], [
            NotificationPreference::TYPE_HOMEWORK => [
                'email' => false,
                'sms' => true,
                'push' => true
            ]
        ]);
        
        // Get users who should receive email notifications for homework
        $users = NotificationPreference::getUsersForNotification(
            $this->school['id'], 
            NotificationPreference::TYPE_HOMEWORK, 
            'email'
        );
        
        // Should return user1 and user3, but not user2
        $userIds = array_column($users, 'id');
        $this->assertContains($user1['id'], $userIds);
        $this->assertNotContains($user2['id'], $userIds);
        $this->assertContains($user3['id'], $userIds);
    }

    public function testGetStatistics()
    {
        // Create users with different preferences
        $users = [];
        for ($i = 1; $i <= 5; $i++) {
            $users[] = $this->createTestUser([
                'role' => 'parent',
                'school_id' => $this->school['id']
            ]);
        }
        
        // Create preferences for all users
        foreach ($users as $user) {
            NotificationPreference::createDefaultPreferences($user['id'], $this->school['id']);
        }
        
        // Disable some preferences
        NotificationPreference::updatePreferencesForUser($users[0]['id'], $this->school['id'], [
            NotificationPreference::TYPE_HOMEWORK => [
                'email' => false,
                'sms' => true,
                'push' => true
            ]
        ]);
        
        NotificationPreference::updatePreferencesForUser($users[1]['id'], $this->school['id'], [
            NotificationPreference::TYPE_HOMEWORK => [
                'email' => false,
                'sms' => false,
                'push' => true
            ]
        ]);
        
        // Get statistics
        $stats = NotificationPreference::getStatistics($this->school['id']);
        
        $this->assertNotEmpty($stats);
        
        // Find homework stats
        $homeworkStats = null;
        foreach ($stats as $stat) {
            if ($stat['notification_type'] === NotificationPreference::TYPE_HOMEWORK) {
                $homeworkStats = $stat;
                break;
            }
        }
        
        $this->assertNotNull($homeworkStats);
        $this->assertEquals(5, $homeworkStats['total_users']);
        $this->assertEquals(3, $homeworkStats['email_enabled']); // 5 - 2 disabled
        $this->assertEquals(4, $homeworkStats['sms_enabled']); // 5 - 1 disabled
        $this->assertEquals(5, $homeworkStats['push_enabled']); // All enabled
    }

    public function testBulkUpdatePreferences()
    {
        // Create multiple users
        $users = [];
        for ($i = 1; $i <= 3; $i++) {
            $users[] = $this->createTestUser([
                'role' => 'parent',
                'school_id' => $this->school['id']
            ]);
        }
        
        $userIds = array_column($users, 'id');
        
        // Create default preferences
        foreach ($users as $user) {
            NotificationPreference::createDefaultPreferences($user['id'], $this->school['id']);
        }
        
        // Bulk update preferences
        $settings = [
            'email' => false,
            'sms' => true,
            'push' => false
        ];
        
        $result = NotificationPreference::bulkUpdatePreferences(
            $userIds, 
            $this->school['id'], 
            NotificationPreference::TYPE_HOMEWORK, 
            $settings
        );
        
        $this->assertCount(3, $result['success']);
        $this->assertEmpty($result['failed']);
        
        // Verify updates
        foreach ($users as $user) {
            $shouldReceiveEmail = NotificationPreference::shouldReceiveNotification(
                $user['id'], 
                NotificationPreference::TYPE_HOMEWORK, 
                'email'
            );
            $this->assertFalse($shouldReceiveEmail);
            
            $shouldReceiveSms = NotificationPreference::shouldReceiveNotification(
                $user['id'], 
                NotificationPreference::TYPE_HOMEWORK, 
                'sms'
            );
            $this->assertTrue($shouldReceiveSms);
        }
    }

    public function testResetToDefault()
    {
        // Create and modify preferences
        NotificationPreference::createDefaultPreferences($this->user['id'], $this->school['id']);
        
        NotificationPreference::updatePreferencesForUser($this->user['id'], $this->school['id'], [
            NotificationPreference::TYPE_HOMEWORK => [
                'email' => false,
                'sms' => false,
                'push' => false
            ]
        ]);
        
        // Verify preferences are disabled
        $shouldReceive = NotificationPreference::shouldReceiveNotification(
            $this->user['id'], 
            NotificationPreference::TYPE_HOMEWORK, 
            'email'
        );
        $this->assertFalse($shouldReceive);
        
        // Reset to default
        NotificationPreference::resetToDefault($this->user['id'], $this->school['id']);
        
        // Verify preferences are back to default (enabled)
        $shouldReceiveAfterReset = NotificationPreference::shouldReceiveNotification(
            $this->user['id'], 
            NotificationPreference::TYPE_HOMEWORK, 
            'email'
        );
        $this->assertTrue($shouldReceiveAfterReset);
    }

    public function testGetPreferenceSummary()
    {
        // Create preferences with mixed settings
        NotificationPreference::createDefaultPreferences($this->user['id'], $this->school['id']);
        
        NotificationPreference::updatePreferencesForUser($this->user['id'], $this->school['id'], [
            NotificationPreference::TYPE_HOMEWORK => [
                'email' => false,
                'sms' => true,
                'push' => true
            ],
            NotificationPreference::TYPE_NOTICE => [
                'email' => true,
                'sms' => false,
                'push' => false
            ]
        ]);
        
        $summary = NotificationPreference::getPreferenceSummary($this->user['id']);
        
        $this->assertEquals(5, $summary['total_types']);
        $this->assertEquals(4, $summary['email_enabled']); // 5 - 1 disabled
        $this->assertEquals(4, $summary['sms_enabled']); // 5 - 1 disabled
        $this->assertEquals(4, $summary['push_enabled']); // 5 - 1 disabled
    }

    public function testValidation()
    {
        $preference = new NotificationPreference($this->db);
        
        // Test missing required fields
        $errors = $preference->validate();
        $this->assertNotEmpty($errors);
        
        // Test valid data
        $validData = [
            'user_id' => $this->user['id'],
            'notification_type' => NotificationPreference::TYPE_HOMEWORK,
            'email_enabled' => true,
            'sms_enabled' => false,
            'push_enabled' => true,
            'school_id' => $this->school['id']
        ];
        
        $preference->fill($validData);
        $errors = $preference->validate();
        $this->assertEmpty($errors);
    }

    public function testGetNotificationTypes()
    {
        $types = NotificationPreference::getNotificationTypes();
        
        $this->assertIsArray($types);
        $this->assertArrayHasKey(NotificationPreference::TYPE_HOMEWORK, $types);
        $this->assertArrayHasKey(NotificationPreference::TYPE_NOTICE, $types);
        $this->assertArrayHasKey(NotificationPreference::TYPE_FEE, $types);
        $this->assertArrayHasKey(NotificationPreference::TYPE_EXAM, $types);
        $this->assertArrayHasKey(NotificationPreference::TYPE_ATTENDANCE, $types);
        
        $this->assertEquals('Homework Assignments', $types[NotificationPreference::TYPE_HOMEWORK]);
        $this->assertEquals('School Notices', $types[NotificationPreference::TYPE_NOTICE]);
    }

    public function testPreferenceModelMethods()
    {
        $preference = new NotificationPreference($this->db);
        $preference->fill([
            'user_id' => $this->user['id'],
            'notification_type' => NotificationPreference::TYPE_HOMEWORK,
            'email_enabled' => true,
            'sms_enabled' => false,
            'push_enabled' => true,
            'school_id' => $this->school['id']
        ]);
        $preference->save();
        
        // Test boolean methods
        $this->assertTrue($preference->isEmailEnabled());
        $this->assertFalse($preference->isSmsEnabled());
        $this->assertTrue($preference->isPushEnabled());
        
        // Test relationships
        $user = $preference->user();
        $this->assertNotNull($user);
        $this->assertEquals($this->user['id'], $user['id']);
        
        $school = $preference->school();
        $this->assertNotNull($school);
        $this->assertEquals($this->school['id'], $school['id']);
    }
}