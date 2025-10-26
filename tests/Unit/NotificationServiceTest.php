<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Services\NotificationService;
use App\Models\Homework;
use App\Models\Notice;
use App\Models\Student;
use App\Models\Fee;
use App\Models\Transaction;
use App\Models\NotificationLog;
use App\Models\NotificationPreference;

/**
 * Notification Service Unit Tests
 */
class NotificationServiceTest extends TestCase
{
    private $school;
    private $teacher;
    private $student;
    private $parent;
    private $class;
    private $subject;
    private $notificationService;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create test data
        $this->school = $this->createTestSchool();
        
        $this->teacher = $this->createTestUser([
            'role' => 'teacher',
            'school_id' => $this->school['id']
        ]);
        
        $this->student = $this->createTestUser([
            'role' => 'student',
            'school_id' => $this->school['id']
        ]);
        
        $this->parent = $this->createTestUser([
            'role' => 'parent',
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
        
        // Create subject
        $this->db->execute("
            CREATE TABLE IF NOT EXISTS subjects (
                id INT PRIMARY KEY AUTO_INCREMENT,
                name VARCHAR(100) NOT NULL,
                code VARCHAR(20) NOT NULL,
                class_id INT NOT NULL,
                teacher_id INT,
                school_id INT NOT NULL,
                is_active BOOLEAN DEFAULT TRUE,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )
        ");
        
        $this->subject = [
            'id' => $this->db->insert('subjects', [
                'name' => 'Mathematics',
                'code' => 'MATH',
                'class_id' => $this->class['id'],
                'teacher_id' => $this->teacher['id'],
                'school_id' => $this->school['id']
            ])
        ];
        
        // Create required tables
        $this->createRequiredTables();
        
        // Create student record
        $this->studentRecord = $this->createTestStudent([
            'user_id' => $this->student['id'],
            'class_id' => $this->class['id'],
            'school_id' => $this->school['id'],
            'guardian_email' => $this->parent['email'],
            'guardian_phone' => '9876543210',
            'guardian_name' => 'Test Guardian'
        ]);
        
        $this->notificationService = new NotificationService();
    }

    private function createRequiredTables(): void
    {
        // Create homework table
        $this->db->execute("
            CREATE TABLE IF NOT EXISTS homework (
                id INT PRIMARY KEY AUTO_INCREMENT,
                title VARCHAR(200) NOT NULL,
                description TEXT,
                class_id INT NOT NULL,
                subject_id INT NOT NULL,
                teacher_id INT NOT NULL,
                due_date DATE NOT NULL,
                attachment_path VARCHAR(255),
                school_id INT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            )
        ");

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

        // Create fees table
        $this->db->execute("
            CREATE TABLE IF NOT EXISTS fees (
                id INT PRIMARY KEY AUTO_INCREMENT,
                student_id INT NOT NULL,
                fee_type ENUM('tuition', 'exam', 'transport', 'library', 'other') NOT NULL,
                amount DECIMAL(10,2) NOT NULL,
                due_date DATE NOT NULL,
                status ENUM('pending', 'paid', 'overdue', 'waived') DEFAULT 'pending',
                school_id INT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )
        ");

        // Create transactions table
        $this->db->execute("
            CREATE TABLE IF NOT EXISTS transactions (
                id INT PRIMARY KEY AUTO_INCREMENT,
                fee_id INT NOT NULL,
                transaction_id VARCHAR(100) UNIQUE NOT NULL,
                amount DECIMAL(10,2) NOT NULL,
                payment_method ENUM('cash', 'upi', 'gpay', 'paytm', 'bank_transfer') NOT NULL,
                payment_status ENUM('pending', 'success', 'failed', 'refunded') NOT NULL,
                gateway_response JSON,
                receipt_path VARCHAR(255),
                processed_at TIMESTAMP,
                school_id INT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )
        ");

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

    public function testHomeworkNotificationEmail()
    {
        // Create homework
        $homeworkData = [
            'title' => 'Math Assignment',
            'description' => 'Complete chapter 5 exercises',
            'class_id' => $this->class['id'],
            'subject_id' => $this->subject['id'],
            'teacher_id' => $this->teacher['id'],
            'due_date' => date('Y-m-d', strtotime('+7 days')),
            'school_id' => $this->school['id']
        ];

        $homework = new Homework($this->db);
        $homework->fill($homeworkData);
        $homework->save();

        // Test email notification
        $recipients = [
            [
                'email' => $this->parent['email'],
                'name' => 'Test Guardian',
                'type' => 'parent',
                'student_name' => 'Test Student'
            ]
        ];

        $result = $this->notificationService->sendHomeworkNotificationEmail($homework, $recipients);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('total', $result);
        $this->assertArrayHasKey('sent', $result);
        $this->assertArrayHasKey('failed', $result);
        $this->assertEquals(1, $result['total']);
    }

    public function testHomeworkNotificationSms()
    {
        // Create homework
        $homeworkData = [
            'title' => 'Science Assignment',
            'description' => 'Lab report submission',
            'class_id' => $this->class['id'],
            'subject_id' => $this->subject['id'],
            'teacher_id' => $this->teacher['id'],
            'due_date' => date('Y-m-d', strtotime('+5 days')),
            'school_id' => $this->school['id']
        ];

        $homework = new Homework($this->db);
        $homework->fill($homeworkData);
        $homework->save();

        // Test SMS notification
        $recipients = [
            [
                'phone' => '9876543210',
                'name' => 'Test Guardian',
                'type' => 'parent',
                'student_name' => 'Test Student'
            ]
        ];

        $result = $this->notificationService->sendHomeworkNotificationSms($homework, $recipients);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('total', $result);
        $this->assertArrayHasKey('sent', $result);
        $this->assertArrayHasKey('failed', $result);
        $this->assertEquals(1, $result['total']);
    }

    public function testNoticeNotificationEmail()
    {
        // Create notice
        $noticeData = [
            'title' => 'School Holiday Notice',
            'content' => 'School will be closed tomorrow due to festival.',
            'category' => Notice::CATEGORY_HOLIDAY,
            'priority' => Notice::PRIORITY_HIGH,
            'target_audience' => Notice::AUDIENCE_ALL,
            'is_published' => true,
            'published_at' => date('Y-m-d H:i:s'),
            'created_by' => $this->teacher['id'],
            'school_id' => $this->school['id']
        ];

        $notice = new Notice($this->db);
        $notice->fill($noticeData);
        $notice->save();

        // Test email notification
        $recipients = [
            [
                'email' => $this->parent['email'],
                'name' => 'Test Guardian',
                'type' => 'parent'
            ]
        ];

        $result = $this->notificationService->sendNoticeNotificationEmail($notice, $recipients);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('total', $result);
        $this->assertArrayHasKey('sent', $result);
        $this->assertArrayHasKey('failed', $result);
        $this->assertEquals(1, $result['total']);
    }

    public function testNoticeNotificationSms()
    {
        // Create urgent notice
        $noticeData = [
            'title' => 'Urgent: Class Cancelled',
            'content' => 'Due to weather conditions, all classes are cancelled today.',
            'category' => Notice::CATEGORY_URGENT,
            'priority' => Notice::PRIORITY_HIGH,
            'target_audience' => Notice::AUDIENCE_ALL,
            'is_published' => true,
            'published_at' => date('Y-m-d H:i:s'),
            'created_by' => $this->teacher['id'],
            'school_id' => $this->school['id']
        ];

        $notice = new Notice($this->db);
        $notice->fill($noticeData);
        $notice->save();

        // Test SMS notification
        $recipients = [
            [
                'phone' => '9876543210',
                'name' => 'Test Guardian',
                'type' => 'parent'
            ]
        ];

        $result = $this->notificationService->sendNoticeNotificationSms($notice, $recipients);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('total', $result);
        $this->assertArrayHasKey('sent', $result);
        $this->assertArrayHasKey('failed', $result);
        $this->assertEquals(1, $result['total']);
    }

    public function testFeeReminderEmail()
    {
        // Create fee
        $feeData = [
            'student_id' => $this->studentRecord['id'],
            'fee_type' => 'tuition',
            'amount' => 5000.00,
            'due_date' => date('Y-m-d', strtotime('+3 days')),
            'status' => 'pending',
            'school_id' => $this->school['id']
        ];

        $fee = new Fee($this->db);
        $fee->fill($feeData);
        $fee->save();

        // Test fee reminder email
        $result = $this->notificationService->sendFeeReminderEmail($fee);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('success', $result);
        $this->assertArrayHasKey('message', $result);
    }

    public function testFeeReminderSms()
    {
        // Create overdue fee
        $feeData = [
            'student_id' => $this->studentRecord['id'],
            'fee_type' => 'exam',
            'amount' => 1500.00,
            'due_date' => date('Y-m-d', strtotime('-5 days')), // Overdue
            'status' => 'overdue',
            'school_id' => $this->school['id']
        ];

        $fee = new Fee($this->db);
        $fee->fill($feeData);
        $fee->save();

        // Test fee reminder SMS
        $result = $this->notificationService->sendFeeReminderSms($fee);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('success', $result);
        $this->assertArrayHasKey('message', $result);
    }

    public function testReceiptEmail()
    {
        // Create fee and transaction
        $feeData = [
            'student_id' => $this->studentRecord['id'],
            'fee_type' => 'tuition',
            'amount' => 5000.00,
            'due_date' => date('Y-m-d'),
            'status' => 'paid',
            'school_id' => $this->school['id']
        ];

        $fee = new Fee($this->db);
        $fee->fill($feeData);
        $fee->save();

        $transactionData = [
            'fee_id' => $fee->id,
            'transaction_id' => 'TXN' . time(),
            'amount' => 5000.00,
            'payment_method' => 'upi',
            'payment_status' => 'success',
            'processed_at' => date('Y-m-d H:i:s'),
            'school_id' => $this->school['id']
        ];

        $transaction = new Transaction($this->db);
        $transaction->fill($transactionData);
        $transaction->save();

        // Test receipt email
        $result = $this->notificationService->sendReceiptEmail($transaction);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('success', $result);
        $this->assertArrayHasKey('message', $result);
    }

    public function testReceiptSms()
    {
        // Create fee and transaction
        $feeData = [
            'student_id' => $this->studentRecord['id'],
            'fee_type' => 'transport',
            'amount' => 2000.00,
            'due_date' => date('Y-m-d'),
            'status' => 'paid',
            'school_id' => $this->school['id']
        ];

        $fee = new Fee($this->db);
        $fee->fill($feeData);
        $fee->save();

        $transactionData = [
            'fee_id' => $fee->id,
            'transaction_id' => 'TXN' . time(),
            'amount' => 2000.00,
            'payment_method' => 'gpay',
            'payment_status' => 'success',
            'processed_at' => date('Y-m-d H:i:s'),
            'school_id' => $this->school['id']
        ];

        $transaction = new Transaction($this->db);
        $transaction->fill($transactionData);
        $transaction->save();

        // Test receipt SMS
        $result = $this->notificationService->sendReceiptSms($transaction);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('success', $result);
        $this->assertArrayHasKey('message', $result);
    }

    public function testBulkFeeReminders()
    {
        // Create multiple fees
        $fees = [];
        for ($i = 1; $i <= 3; $i++) {
            $feeData = [
                'student_id' => $this->studentRecord['id'],
                'fee_type' => 'tuition',
                'amount' => 1000.00 * $i,
                'due_date' => date('Y-m-d', strtotime("+{$i} days")),
                'status' => 'pending',
                'school_id' => $this->school['id']
            ];

            $fee = new Fee($this->db);
            $fee->fill($feeData);
            $fee->save();
            $fees[] = $fee;
        }

        // Test bulk reminders
        $result = $this->notificationService->sendBulkReminders($fees, ['email']);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('total', $result);
        $this->assertArrayHasKey('sent', $result);
        $this->assertArrayHasKey('failed', $result);
        $this->assertArrayHasKey('details', $result);
        $this->assertEquals(3, $result['total']);
    }

    public function testNotificationWithMissingData()
    {
        // Create homework without required relationships
        $homeworkData = [
            'title' => 'Incomplete Homework',
            'description' => 'Missing data test',
            'class_id' => 999, // Non-existent class
            'subject_id' => 999, // Non-existent subject
            'teacher_id' => 999, // Non-existent teacher
            'due_date' => date('Y-m-d', strtotime('+7 days')),
            'school_id' => $this->school['id']
        ];

        $homework = new Homework($this->db);
        $homework->fill($homeworkData);
        $homework->save();

        // Test notification with missing data
        $result = $this->notificationService->sendHomeworkNotificationEmail($homework);

        $this->assertIsArray($result);
        $this->assertFalse($result['success']);
        $this->assertStringContains('Required information not found', $result['message']);
    }

    public function testNotificationPreferences()
    {
        // Create notification preferences
        NotificationPreference::createDefaultPreferences($this->parent['id'], $this->school['id']);

        // Test preference checking
        $shouldReceiveEmail = NotificationPreference::shouldReceiveNotification(
            $this->parent['id'], 
            NotificationPreference::TYPE_HOMEWORK, 
            'email'
        );

        $this->assertTrue($shouldReceiveEmail);

        // Update preferences to disable email
        NotificationPreference::updatePreferencesForUser(
            $this->parent['id'], 
            $this->school['id'], 
            [
                NotificationPreference::TYPE_HOMEWORK => [
                    'email' => false,
                    'sms' => true,
                    'push' => true
                ]
            ]
        );

        // Test updated preference
        $shouldReceiveEmailAfterUpdate = NotificationPreference::shouldReceiveNotification(
            $this->parent['id'], 
            NotificationPreference::TYPE_HOMEWORK, 
            'email'
        );

        $this->assertFalse($shouldReceiveEmailAfterUpdate);
    }

    public function testNotificationLogging()
    {
        // Test notification logging
        $logData = [
            'user_id' => $this->parent['id'],
            'notification_type' => 'homework',
            'delivery_method' => 'email',
            'recipient' => $this->parent['email'],
            'subject' => 'Test Notification',
            'message' => 'This is a test notification',
            'status' => NotificationLog::STATUS_SENT,
            'school_id' => $this->school['id']
        ];

        $log = NotificationLog::logNotification($logData);

        $this->assertNotNull($log->id);
        $this->assertEquals($logData['notification_type'], $log->notification_type);
        $this->assertEquals($logData['delivery_method'], $log->delivery_method);
        $this->assertEquals($logData['recipient'], $log->recipient);
        $this->assertTrue($log->isSent());
    }

    public function testNotificationStatistics()
    {
        // Create some notification logs
        for ($i = 1; $i <= 5; $i++) {
            NotificationLog::logNotification([
                'user_id' => $this->parent['id'],
                'notification_type' => 'homework',
                'delivery_method' => 'email',
                'recipient' => $this->parent['email'],
                'subject' => "Test Notification {$i}",
                'message' => "Test message {$i}",
                'status' => $i <= 3 ? NotificationLog::STATUS_SENT : NotificationLog::STATUS_FAILED,
                'school_id' => $this->school['id']
            ]);
        }

        // Test delivery statistics
        $stats = NotificationLog::getDeliveryStats($this->school['id']);
        $this->assertNotEmpty($stats);

        // Test success rate statistics
        $successStats = NotificationLog::getSuccessRateStats($this->school['id']);
        $this->assertNotEmpty($successStats);
    }

    public function testEmailConfigurationValidation()
    {
        // Test with empty email configuration
        $originalConfig = $_ENV['MAIL_USERNAME'] ?? '';
        unset($_ENV['MAIL_USERNAME']);

        $notificationService = new NotificationService();
        
        // Create a simple homework for testing
        $homeworkData = [
            'title' => 'Test Homework',
            'class_id' => $this->class['id'],
            'subject_id' => $this->subject['id'],
            'teacher_id' => $this->teacher['id'],
            'due_date' => date('Y-m-d', strtotime('+7 days')),
            'school_id' => $this->school['id']
        ];

        $homework = new Homework($this->db);
        $homework->fill($homeworkData);
        $homework->save();

        $recipients = [
            [
                'email' => $this->parent['email'],
                'name' => 'Test Guardian',
                'type' => 'parent'
            ]
        ];

        $result = $notificationService->sendHomeworkNotificationEmail($homework, $recipients);

        // Should handle missing configuration gracefully
        $this->assertIsArray($result);
        $this->assertArrayHasKey('failed', $result);

        // Restore original config
        if ($originalConfig) {
            $_ENV['MAIL_USERNAME'] = $originalConfig;
        }
    }

    public function testSmsConfigurationValidation()
    {
        // Test with empty SMS configuration
        $originalConfig = $_ENV['SMS_API_KEY'] ?? '';
        unset($_ENV['SMS_API_KEY']);

        $notificationService = new NotificationService();
        
        // Create a simple notice for testing
        $noticeData = [
            'title' => 'Test Notice',
            'content' => 'Test content',
            'category' => Notice::CATEGORY_GENERAL,
            'target_audience' => Notice::AUDIENCE_ALL,
            'is_published' => true,
            'published_at' => date('Y-m-d H:i:s'),
            'created_by' => $this->teacher['id'],
            'school_id' => $this->school['id']
        ];

        $notice = new Notice($this->db);
        $notice->fill($noticeData);
        $notice->save();

        $recipients = [
            [
                'phone' => '9876543210',
                'name' => 'Test Guardian',
                'type' => 'parent'
            ]
        ];

        $result = $notificationService->sendNoticeNotificationSms($notice, $recipients);

        // Should handle missing configuration gracefully
        $this->assertIsArray($result);
        $this->assertArrayHasKey('failed', $result);

        // Restore original config
        if ($originalConfig) {
            $_ENV['SMS_API_KEY'] = $originalConfig;
        }
    }
}