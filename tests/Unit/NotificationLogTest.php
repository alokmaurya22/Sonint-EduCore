<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\NotificationLog;

/**
 * NotificationLog Model Unit Tests
 */
class NotificationLogTest extends TestCase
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
        
        // Create notification_logs table
        $this->db->execute("
            CREATE TABLE IF NOT EXISTS notification_logs (
                id INT PRIMARY KEY AUTO_INCREMENT,
                user_id INT,
                notification_type VARCHAR(50) NOT NULL,
                delivery_method ENUM('email', 'sms', 'push') NOT NULL,
                recipient VARCHAR(255) NOT NULL,
                subject VARCHAR(255),
                message TEXT,
                status ENUM('pending', 'sent', 'failed', 'delivered', 'bounced') DEFAULT 'pending',
                error_message TEXT,
                reference_id INT,
                reference_type VARCHAR(50),
                school_id INT NOT NULL,
                sent_at TIMESTAMP NULL,
                delivered_at TIMESTAMP NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )
        ");
    }

    public function testLogNotification()
    {
        $logData = [
            'user_id' => $this->user['id'],
            'notification_type' => 'homework',
            'delivery_method' => NotificationLog::METHOD_EMAIL,
            'recipient' => 'test@example.com',
            'subject' => 'Test Notification',
            'message' => 'This is a test notification message',
            'status' => NotificationLog::STATUS_SENT,
            'school_id' => $this->school['id']
        ];

        $log = NotificationLog::logNotification($logData);

        $this->assertNotNull($log->id);
        $this->assertEquals($logData['user_id'], $log->user_id);
        $this->assertEquals($logData['notification_type'], $log->notification_type);
        $this->assertEquals($logData['delivery_method'], $log->delivery_method);
        $this->assertEquals($logData['recipient'], $log->recipient);
        $this->assertEquals($logData['subject'], $log->subject);
        $this->assertEquals($logData['message'], $log->message);
        $this->assertEquals($logData['status'], $log->status);
        $this->assertEquals($logData['school_id'], $log->school_id);
    }

    public function testStatusMethods()
    {
        $log = new NotificationLog($this->db);
        
        // Test pending status
        $log->status = NotificationLog::STATUS_PENDING;
        $this->assertFalse($log->isSent());
        $this->assertFalse($log->isFailed());
        
        // Test sent status
        $log->status = NotificationLog::STATUS_SENT;
        $this->assertTrue($log->isSent());
        $this->assertFalse($log->isFailed());
        
        // Test delivered status
        $log->status = NotificationLog::STATUS_DELIVERED;
        $this->assertTrue($log->isSent());
        $this->assertFalse($log->isFailed());
        
        // Test failed status
        $log->status = NotificationLog::STATUS_FAILED;
        $this->assertFalse($log->isSent());
        $this->assertTrue($log->isFailed());
        
        // Test bounced status
        $log->status = NotificationLog::STATUS_BOUNCED;
        $this->assertFalse($log->isSent());
        $this->assertTrue($log->isFailed());
    }

    public function testMarkAsSent()
    {
        $log = NotificationLog::logNotification([
            'user_id' => $this->user['id'],
            'notification_type' => 'notice',
            'delivery_method' => NotificationLog::METHOD_EMAIL,
            'recipient' => 'test@example.com',
            'message' => 'Test message',
            'school_id' => $this->school['id']
        ]);

        $this->assertEquals(NotificationLog::STATUS_PENDING, $log->status);
        $this->assertNull($log->sent_at);

        $result = $log->markAsSent();
        
        $this->assertTrue($result);
        $this->assertEquals(NotificationLog::STATUS_SENT, $log->status);
        $this->assertNotNull($log->sent_at);
        $this->assertTrue($log->isSent());
    }

    public function testMarkAsDelivered()
    {
        $log = NotificationLog::logNotification([
            'user_id' => $this->user['id'],
            'notification_type' => 'fee',
            'delivery_method' => NotificationLog::METHOD_SMS,
            'recipient' => '9876543210',
            'message' => 'Fee reminder',
            'school_id' => $this->school['id']
        ]);

        $result = $log->markAsDelivered();
        
        $this->assertTrue($result);
        $this->assertEquals(NotificationLog::STATUS_DELIVERED, $log->status);
        $this->assertNotNull($log->delivered_at);
        $this->assertTrue($log->isSent());
    }

    public function testMarkAsFailed()
    {
        $log = NotificationLog::logNotification([
            'user_id' => $this->user['id'],
            'notification_type' => 'exam',
            'delivery_method' => NotificationLog::METHOD_EMAIL,
            'recipient' => 'invalid@example.com',
            'message' => 'Exam notification',
            'school_id' => $this->school['id']
        ]);

        $errorMessage = 'Email address not found';
        $result = $log->markAsFailed($errorMessage);
        
        $this->assertTrue($result);
        $this->assertEquals(NotificationLog::STATUS_FAILED, $log->status);
        $this->assertEquals($errorMessage, $log->error_message);
        $this->assertTrue($log->isFailed());
    }

    public function testGetLogsForUser()
    {
        // Create multiple logs for the user
        for ($i = 1; $i <= 5; $i++) {
            NotificationLog::logNotification([
                'user_id' => $this->user['id'],
                'notification_type' => 'homework',
                'delivery_method' => NotificationLog::METHOD_EMAIL,
                'recipient' => "test{$i}@example.com",
                'message' => "Test message {$i}",
                'school_id' => $this->school['id']
            ]);
        }

        // Create logs for another user
        $otherUser = $this->createTestUser([
            'role' => 'teacher',
            'school_id' => $this->school['id']
        ]);

        NotificationLog::logNotification([
            'user_id' => $otherUser['id'],
            'notification_type' => 'notice',
            'delivery_method' => NotificationLog::METHOD_EMAIL,
            'recipient' => 'other@example.com',
            'message' => 'Other user message',
            'school_id' => $this->school['id']
        ]);

        $logs = NotificationLog::getLogsForUser($this->user['id'], 10);
        
        $this->assertCount(5, $logs);
        foreach ($logs as $log) {
            $this->assertEquals($this->user['id'], $log['user_id']);
        }
    }

    public function testGetLogsForSchool()
    {
        // Create logs for the school
        for ($i = 1; $i <= 3; $i++) {
            NotificationLog::logNotification([
                'user_id' => $this->user['id'],
                'notification_type' => 'homework',
                'delivery_method' => NotificationLog::METHOD_EMAIL,
                'recipient' => "test{$i}@example.com",
                'message' => "Test message {$i}",
                'status' => $i <= 2 ? NotificationLog::STATUS_SENT : NotificationLog::STATUS_FAILED,
                'school_id' => $this->school['id']
            ]);
        }

        // Create logs for another school
        $otherSchool = $this->createTestSchool();
        NotificationLog::logNotification([
            'user_id' => $this->user['id'],
            'notification_type' => 'notice',
            'delivery_method' => NotificationLog::METHOD_EMAIL,
            'recipient' => 'other@example.com',
            'message' => 'Other school message',
            'school_id' => $otherSchool['id']
        ]);

        // Test without filters
        $logs = NotificationLog::getLogsForSchool($this->school['id']);
        $this->assertCount(3, $logs);

        // Test with status filter
        $sentLogs = NotificationLog::getLogsForSchool($this->school['id'], [
            'status' => NotificationLog::STATUS_SENT
        ]);
        $this->assertCount(2, $sentLogs);

        // Test with notification type filter
        $homeworkLogs = NotificationLog::getLogsForSchool($this->school['id'], [
            'notification_type' => 'homework'
        ]);
        $this->assertCount(3, $homeworkLogs);

        // Test with delivery method filter
        $emailLogs = NotificationLog::getLogsForSchool($this->school['id'], [
            'delivery_method' => NotificationLog::METHOD_EMAIL
        ]);
        $this->assertCount(3, $emailLogs);
    }

    public function testGetDeliveryStats()
    {
        // Create logs with different statuses and types
        $logData = [
            ['type' => 'homework', 'method' => 'email', 'status' => NotificationLog::STATUS_SENT],
            ['type' => 'homework', 'method' => 'email', 'status' => NotificationLog::STATUS_SENT],
            ['type' => 'homework', 'method' => 'sms', 'status' => NotificationLog::STATUS_FAILED],
            ['type' => 'notice', 'method' => 'email', 'status' => NotificationLog::STATUS_DELIVERED],
            ['type' => 'fee', 'method' => 'sms', 'status' => NotificationLog::STATUS_SENT]
        ];

        foreach ($logData as $data) {
            NotificationLog::logNotification([
                'user_id' => $this->user['id'],
                'notification_type' => $data['type'],
                'delivery_method' => $data['method'],
                'recipient' => 'test@example.com',
                'message' => 'Test message',
                'status' => $data['status'],
                'school_id' => $this->school['id']
            ]);
        }

        $stats = NotificationLog::getDeliveryStats($this->school['id']);
        
        $this->assertNotEmpty($stats);
        
        // Find homework email stats
        $homeworkEmailStats = null;
        foreach ($stats as $stat) {
            if ($stat['notification_type'] === 'homework' && $stat['delivery_method'] === 'email') {
                $homeworkEmailStats = $stat;
                break;
            }
        }
        
        $this->assertNotNull($homeworkEmailStats);
        $this->assertEquals(2, $homeworkEmailStats['count']);
    }

    public function testGetSuccessRateStats()
    {
        // Create logs with mixed success/failure
        for ($i = 1; $i <= 10; $i++) {
            NotificationLog::logNotification([
                'user_id' => $this->user['id'],
                'notification_type' => 'homework',
                'delivery_method' => NotificationLog::METHOD_EMAIL,
                'recipient' => "test{$i}@example.com",
                'message' => "Test message {$i}",
                'status' => $i <= 7 ? NotificationLog::STATUS_SENT : NotificationLog::STATUS_FAILED,
                'school_id' => $this->school['id']
            ]);
        }

        $stats = NotificationLog::getSuccessRateStats($this->school['id']);
        
        $this->assertNotEmpty($stats);
        
        $homeworkStats = $stats[0];
        $this->assertEquals(10, $homeworkStats['total']);
        $this->assertEquals(7, $homeworkStats['successful']);
        $this->assertEquals(3, $homeworkStats['failed']);
        $this->assertEquals(70.0, $homeworkStats['success_rate']);
    }

    public function testGetFailedNotifications()
    {
        // Create mixed status logs
        for ($i = 1; $i <= 5; $i++) {
            NotificationLog::logNotification([
                'user_id' => $this->user['id'],
                'notification_type' => 'homework',
                'delivery_method' => NotificationLog::METHOD_EMAIL,
                'recipient' => "test{$i}@example.com",
                'message' => "Test message {$i}",
                'status' => $i <= 2 ? NotificationLog::STATUS_FAILED : NotificationLog::STATUS_SENT,
                'school_id' => $this->school['id']
            ]);
        }

        $failedLogs = NotificationLog::getFailedNotifications($this->school['id']);
        
        $this->assertCount(2, $failedLogs);
        foreach ($failedLogs as $log) {
            $this->assertEquals(NotificationLog::STATUS_FAILED, $log['status']);
        }
    }

    public function testCleanupOldLogs()
    {
        // Create old logs (simulate by updating created_at)
        for ($i = 1; $i <= 3; $i++) {
            $log = NotificationLog::logNotification([
                'user_id' => $this->user['id'],
                'notification_type' => 'homework',
                'delivery_method' => NotificationLog::METHOD_EMAIL,
                'recipient' => "old{$i}@example.com",
                'message' => "Old message {$i}",
                'school_id' => $this->school['id']
            ]);
            
            // Update to make it old (100 days ago)
            $oldDate = date('Y-m-d H:i:s', strtotime('-100 days'));
            $this->db->execute(
                "UPDATE notification_logs SET created_at = ? WHERE id = ?",
                [$oldDate, $log->id]
            );
        }

        // Create recent logs
        for ($i = 1; $i <= 2; $i++) {
            NotificationLog::logNotification([
                'user_id' => $this->user['id'],
                'notification_type' => 'notice',
                'delivery_method' => NotificationLog::METHOD_EMAIL,
                'recipient' => "recent{$i}@example.com",
                'message' => "Recent message {$i}",
                'school_id' => $this->school['id']
            ]);
        }

        // Cleanup logs older than 90 days
        $deletedCount = NotificationLog::cleanupOldLogs($this->school['id'], 90);
        
        $this->assertEquals(3, $deletedCount);
        
        // Verify only recent logs remain
        $remainingLogs = NotificationLog::getLogsForSchool($this->school['id']);
        $this->assertCount(2, $remainingLogs);
    }

    public function testValidation()
    {
        $log = new NotificationLog($this->db);
        
        // Test missing required fields
        $errors = $log->validate();
        $this->assertNotEmpty($errors);
        
        // Test valid data
        $validData = [
            'notification_type' => 'homework',
            'delivery_method' => NotificationLog::METHOD_EMAIL,
            'recipient' => 'test@example.com',
            'message' => 'Test message',
            'school_id' => $this->school['id']
        ];
        
        $log->fill($validData);
        $errors = $log->validate();
        $this->assertEmpty($errors);
    }

    public function testGetStatuses()
    {
        $statuses = NotificationLog::getStatuses();
        
        $this->assertIsArray($statuses);
        $this->assertArrayHasKey(NotificationLog::STATUS_PENDING, $statuses);
        $this->assertArrayHasKey(NotificationLog::STATUS_SENT, $statuses);
        $this->assertArrayHasKey(NotificationLog::STATUS_FAILED, $statuses);
        $this->assertArrayHasKey(NotificationLog::STATUS_DELIVERED, $statuses);
        $this->assertArrayHasKey(NotificationLog::STATUS_BOUNCED, $statuses);
        
        $this->assertEquals('Pending', $statuses[NotificationLog::STATUS_PENDING]);
        $this->assertEquals('Sent', $statuses[NotificationLog::STATUS_SENT]);
    }

    public function testGetDeliveryMethods()
    {
        $methods = NotificationLog::getDeliveryMethods();
        
        $this->assertIsArray($methods);
        $this->assertArrayHasKey(NotificationLog::METHOD_EMAIL, $methods);
        $this->assertArrayHasKey(NotificationLog::METHOD_SMS, $methods);
        $this->assertArrayHasKey(NotificationLog::METHOD_PUSH, $methods);
        
        $this->assertEquals('Email', $methods[NotificationLog::METHOD_EMAIL]);
        $this->assertEquals('SMS', $methods[NotificationLog::METHOD_SMS]);
        $this->assertEquals('Push Notification', $methods[NotificationLog::METHOD_PUSH]);
    }

    public function testRelationships()
    {
        $log = NotificationLog::logNotification([
            'user_id' => $this->user['id'],
            'notification_type' => 'homework',
            'delivery_method' => NotificationLog::METHOD_EMAIL,
            'recipient' => 'test@example.com',
            'message' => 'Test message',
            'school_id' => $this->school['id']
        ]);

        // Test user relationship
        $user = $log->user();
        $this->assertNotNull($user);
        $this->assertEquals($this->user['id'], $user['id']);

        // Test school relationship
        $school = $log->school();
        $this->assertNotNull($school);
        $this->assertEquals($this->school['id'], $school['id']);
    }
}