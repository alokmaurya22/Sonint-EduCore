<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\Fee;
use App\Models\Student;
use App\Models\Homework;
use App\Models\Notice;
use App\Models\User;

/**
 * Notification Service
 * Handles email and SMS notifications for receipts and reminders
 */
class NotificationService
{
    private $emailConfig;
    private $smsConfig;

    public function __construct()
    {
        $this->emailConfig = [
            'smtp_host' => $_ENV['MAIL_HOST'] ?? 'smtp.gmail.com',
            'smtp_port' => $_ENV['MAIL_PORT'] ?? 587,
            'smtp_username' => $_ENV['MAIL_USERNAME'] ?? '',
            'smtp_password' => $_ENV['MAIL_PASSWORD'] ?? '',
            'from_email' => $_ENV['MAIL_FROM_ADDRESS'] ?? 'noreply@school.com',
            'from_name' => $_ENV['MAIL_FROM_NAME'] ?? 'School ERP'
        ];

        $this->smsConfig = [
            'api_key' => $_ENV['SMS_API_KEY'] ?? '',
            'sender_id' => $_ENV['SMS_SENDER_ID'] ?? 'SCHOOL',
            'api_url' => $_ENV['SMS_API_URL'] ?? ''
        ];
    }

    /**
     * Send payment receipt via email
     */
    public function sendReceiptEmail(Transaction $transaction): array
    {
        $fee = $transaction->fee();
        $student = $fee ? $fee->student() : null;
        $school = $fee ? $fee->school() : null;

        if (!$student || !$student->guardian_email || !$school) {
            return ['success' => false, 'message' => 'Required information not found'];
        }

        try {
            $subject = "Payment Receipt - {$school->name}";
            $body = $this->generateReceiptEmailBody($transaction, $fee, $student, $school);
            
            $result = $this->sendEmail(
                $student->guardian_email,
                $student->guardian_name ?? 'Guardian',
                $subject,
                $body
            );

            if ($result['success']) {
                $this->logNotification([
                    'type' => 'email',
                    'recipient' => $student->guardian_email,
                    'subject' => $subject,
                    'transaction_id' => $transaction->id,
                    'status' => 'sent'
                ]);
            }

            return $result;
        } catch (\Exception $e) {
            return ['success' => false, 'message' => 'Email sending failed: ' . $e->getMessage()];
        }
    }

    /**
     * Send payment receipt via SMS
     */
    public function sendReceiptSms(Transaction $transaction): array
    {
        $fee = $transaction->fee();
        $student = $fee ? $fee->student() : null;
        $school = $fee ? $fee->school() : null;

        if (!$student || !$student->guardian_phone || !$school) {
            return ['success' => false, 'message' => 'Required information not found'];
        }

        try {
            $message = $this->generateReceiptSmsMessage($transaction, $fee, $student, $school);
            
            $result = $this->sendSms($student->guardian_phone, $message);

            if ($result['success']) {
                $this->logNotification([
                    'type' => 'sms',
                    'recipient' => $student->guardian_phone,
                    'message' => $message,
                    'transaction_id' => $transaction->id,
                    'status' => 'sent'
                ]);
            }

            return $result;
        } catch (\Exception $e) {
            return ['success' => false, 'message' => 'SMS sending failed: ' . $e->getMessage()];
        }
    }

    /**
     * Send fee reminder via email
     */
    public function sendFeeReminderEmail(Fee $fee): array
    {
        $student = $fee->student();
        $school = $fee->school();

        if (!$student || !$student->guardian_email || !$school) {
            return ['success' => false, 'message' => 'Required information not found'];
        }

        try {
            $subject = "Fee Payment Reminder - {$school->name}";
            $body = $this->generateReminderEmailBody($fee, $student, $school);
            
            $result = $this->sendEmail(
                $student->guardian_email,
                $student->guardian_name ?? 'Guardian',
                $subject,
                $body
            );

            if ($result['success']) {
                $this->logNotification([
                    'type' => 'email',
                    'recipient' => $student->guardian_email,
                    'subject' => $subject,
                    'fee_id' => $fee->id,
                    'status' => 'sent'
                ]);
            }

            return $result;
        } catch (\Exception $e) {
            return ['success' => false, 'message' => 'Email sending failed: ' . $e->getMessage()];
        }
    }

    /**
     * Send fee reminder via SMS
     */
    public function sendFeeReminderSms(Fee $fee): array
    {
        $student = $fee->student();
        $school = $fee->school();

        if (!$student || !$student->guardian_phone || !$school) {
            return ['success' => false, 'message' => 'Required information not found'];
        }

        try {
            $message = $this->generateReminderSmsMessage($fee, $student, $school);
            
            $result = $this->sendSms($student->guardian_phone, $message);

            if ($result['success']) {
                $this->logNotification([
                    'type' => 'sms',
                    'recipient' => $student->guardian_phone,
                    'message' => $message,
                    'fee_id' => $fee->id,
                    'status' => 'sent'
                ]);
            }

            return $result;
        } catch (\Exception $e) {
            return ['success' => false, 'message' => 'SMS sending failed: ' . $e->getMessage()];
        }
    }

    /**
     * Send bulk fee reminders
     */
    public function sendBulkReminders(array $fees, array $methods = ['email', 'sms']): array
    {
        $results = [
            'total' => count($fees),
            'sent' => 0,
            'failed' => 0,
            'details' => []
        ];

        foreach ($fees as $fee) {
            $feeResults = [];
            
            if (in_array('email', $methods)) {
                $emailResult = $this->sendFeeReminderEmail($fee);
                $feeResults['email'] = $emailResult;
                
                if ($emailResult['success']) {
                    $results['sent']++;
                } else {
                    $results['failed']++;
                }
            }
            
            if (in_array('sms', $methods)) {
                $smsResult = $this->sendFeeReminderSms($fee);
                $feeResults['sms'] = $smsResult;
                
                if ($smsResult['success']) {
                    $results['sent']++;
                } else {
                    $results['failed']++;
                }
            }
            
            $results['details'][$fee->id] = $feeResults;
        }

        return $results;
    }

    /**
     * Send homework notification via email
     */
    public function sendHomeworkNotificationEmail(Homework $homework, array $recipients = []): array
    {
        $class = $homework->class();
        $subject = $homework->subject();
        $teacher = $homework->teacher();
        $school = $homework->school();

        if (!$class || !$subject || !$teacher || !$school) {
            return ['success' => false, 'message' => 'Required information not found'];
        }

        // Get recipients if not provided
        if (empty($recipients)) {
            $recipients = $this->getHomeworkRecipients($homework);
        }

        $results = [
            'total' => count($recipients),
            'sent' => 0,
            'failed' => 0,
            'details' => []
        ];

        foreach ($recipients as $recipient) {
            try {
                $emailSubject = "New Homework Assignment - {$school->name}";
                $body = $this->generateHomeworkEmailBody($homework, $class, $subject, $teacher, $school, $recipient);
                
                $result = $this->sendEmail(
                    $recipient['email'],
                    $recipient['name'],
                    $emailSubject,
                    $body
                );

                if ($result['success']) {
                    $results['sent']++;
                    $this->logNotification([
                        'type' => 'email',
                        'recipient' => $recipient['email'],
                        'subject' => $emailSubject,
                        'homework_id' => $homework->id,
                        'status' => 'sent'
                    ]);
                } else {
                    $results['failed']++;
                }

                $results['details'][$recipient['email']] = $result;
            } catch (\Exception $e) {
                $results['failed']++;
                $results['details'][$recipient['email']] = [
                    'success' => false,
                    'message' => $e->getMessage()
                ];
            }
        }

        return $results;
    }

    /**
     * Send homework notification via SMS
     */
    public function sendHomeworkNotificationSms(Homework $homework, array $recipients = []): array
    {
        $class = $homework->class();
        $subject = $homework->subject();
        $school = $homework->school();

        if (!$class || !$subject || !$school) {
            return ['success' => false, 'message' => 'Required information not found'];
        }

        // Get recipients if not provided
        if (empty($recipients)) {
            $recipients = $this->getHomeworkRecipients($homework);
        }

        $results = [
            'total' => count($recipients),
            'sent' => 0,
            'failed' => 0,
            'details' => []
        ];

        foreach ($recipients as $recipient) {
            if (empty($recipient['phone'])) {
                continue;
            }

            try {
                $message = $this->generateHomeworkSmsMessage($homework, $class, $subject, $school);
                
                $result = $this->sendSms($recipient['phone'], $message);

                if ($result['success']) {
                    $results['sent']++;
                    $this->logNotification([
                        'type' => 'sms',
                        'recipient' => $recipient['phone'],
                        'message' => $message,
                        'homework_id' => $homework->id,
                        'status' => 'sent'
                    ]);
                } else {
                    $results['failed']++;
                }

                $results['details'][$recipient['phone']] = $result;
            } catch (\Exception $e) {
                $results['failed']++;
                $results['details'][$recipient['phone']] = [
                    'success' => false,
                    'message' => $e->getMessage()
                ];
            }
        }

        return $results;
    }

    /**
     * Send notice notification via email
     */
    public function sendNoticeNotificationEmail(Notice $notice, array $recipients = []): array
    {
        $creator = $notice->creator();
        $school = $notice->school();

        if (!$creator || !$school) {
            return ['success' => false, 'message' => 'Required information not found'];
        }

        // Get recipients if not provided
        if (empty($recipients)) {
            $recipients = $this->getNoticeRecipients($notice);
        }

        $results = [
            'total' => count($recipients),
            'sent' => 0,
            'failed' => 0,
            'details' => []
        ];

        foreach ($recipients as $recipient) {
            try {
                $emailSubject = "New Notice: {$notice->title} - {$school->name}";
                $body = $this->generateNoticeEmailBody($notice, $creator, $school, $recipient);
                
                $result = $this->sendEmail(
                    $recipient['email'],
                    $recipient['name'],
                    $emailSubject,
                    $body
                );

                if ($result['success']) {
                    $results['sent']++;
                    $this->logNotification([
                        'type' => 'email',
                        'recipient' => $recipient['email'],
                        'subject' => $emailSubject,
                        'notice_id' => $notice->id,
                        'status' => 'sent'
                    ]);
                } else {
                    $results['failed']++;
                }

                $results['details'][$recipient['email']] = $result;
            } catch (\Exception $e) {
                $results['failed']++;
                $results['details'][$recipient['email']] = [
                    'success' => false,
                    'message' => $e->getMessage()
                ];
            }
        }

        return $results;
    }

    /**
     * Send notice notification via SMS
     */
    public function sendNoticeNotificationSms(Notice $notice, array $recipients = []): array
    {
        $school = $notice->school();

        if (!$school) {
            return ['success' => false, 'message' => 'Required information not found'];
        }

        // Get recipients if not provided
        if (empty($recipients)) {
            $recipients = $this->getNoticeRecipients($notice);
        }

        $results = [
            'total' => count($recipients),
            'sent' => 0,
            'failed' => 0,
            'details' => []
        ];

        foreach ($recipients as $recipient) {
            if (empty($recipient['phone'])) {
                continue;
            }

            try {
                $message = $this->generateNoticeSmsMessage($notice, $school);
                
                $result = $this->sendSms($recipient['phone'], $message);

                if ($result['success']) {
                    $results['sent']++;
                    $this->logNotification([
                        'type' => 'sms',
                        'recipient' => $recipient['phone'],
                        'message' => $message,
                        'notice_id' => $notice->id,
                        'status' => 'sent'
                    ]);
                } else {
                    $results['failed']++;
                }

                $results['details'][$recipient['phone']] = $result;
            } catch (\Exception $e) {
                $results['failed']++;
                $results['details'][$recipient['phone']] = [
                    'success' => false,
                    'message' => $e->getMessage()
                ];
            }
        }

        return $results;
    }

    /**
     * Get homework notification recipients
     */
    private function getHomeworkRecipients(Homework $homework): array
    {
        $recipients = [];
        
        // Get students in the class
        $students = Student::where('class_id', $homework->class_id)
                          ->where('school_id', $homework->school_id)
                          ->where('status', 'active')
                          ->get();

        foreach ($students as $student) {
            // Add parent/guardian
            if ($student->guardian_email) {
                $recipients[] = [
                    'email' => $student->guardian_email,
                    'phone' => $student->guardian_phone,
                    'name' => $student->guardian_name ?: 'Guardian',
                    'type' => 'parent',
                    'student_name' => $student->getFullName()
                ];
            }

            // Add student if they have a user account
            $studentUser = $student->user();
            if ($studentUser && $studentUser->email) {
                $recipients[] = [
                    'email' => $studentUser->email,
                    'phone' => $student->guardian_phone, // Use guardian phone for student
                    'name' => $student->getFullName(),
                    'type' => 'student',
                    'student_name' => $student->getFullName()
                ];
            }
        }

        return $recipients;
    }

    /**
     * Get notice notification recipients
     */
    private function getNoticeRecipients(Notice $notice): array
    {
        $recipients = [];
        
        // Get recipients based on target audience
        switch ($notice->target_audience) {
            case Notice::AUDIENCE_ALL:
                $recipients = array_merge(
                    $this->getTeacherRecipients($notice->school_id),
                    $this->getParentRecipients($notice->school_id, $notice->class_id),
                    $this->getStudentRecipients($notice->school_id, $notice->class_id)
                );
                break;
                
            case Notice::AUDIENCE_TEACHERS:
                $recipients = $this->getTeacherRecipients($notice->school_id);
                break;
                
            case Notice::AUDIENCE_PARENTS:
                $recipients = $this->getParentRecipients($notice->school_id, $notice->class_id);
                break;
                
            case Notice::AUDIENCE_STUDENTS:
                $recipients = $this->getStudentRecipients($notice->school_id, $notice->class_id);
                break;
        }

        return $recipients;
    }

    /**
     * Get teacher recipients
     */
    private function getTeacherRecipients(int $schoolId): array
    {
        $teachers = User::where('school_id', $schoolId)
                       ->where('role', 'teacher')
                       ->where('is_active', true)
                       ->get();

        $recipients = [];
        foreach ($teachers as $teacher) {
            if ($teacher->email) {
                $recipients[] = [
                    'email' => $teacher->email,
                    'phone' => '', // Teachers don't have phone in user table
                    'name' => $teacher->name ?? 'Teacher',
                    'type' => 'teacher'
                ];
            }
        }

        return $recipients;
    }

    /**
     * Get parent recipients
     */
    private function getParentRecipients(int $schoolId, ?int $classId = null): array
    {
        $query = Student::where('school_id', $schoolId)
                       ->where('status', 'active');
        
        if ($classId) {
            $query->where('class_id', $classId);
        }
        
        $students = $query->get();
        
        $recipients = [];
        $addedEmails = []; // Prevent duplicate emails for siblings
        
        foreach ($students as $student) {
            if ($student->guardian_email && !in_array($student->guardian_email, $addedEmails)) {
                $recipients[] = [
                    'email' => $student->guardian_email,
                    'phone' => $student->guardian_phone,
                    'name' => $student->guardian_name ?: 'Guardian',
                    'type' => 'parent'
                ];
                $addedEmails[] = $student->guardian_email;
            }
        }

        return $recipients;
    }

    /**
     * Get student recipients
     */
    private function getStudentRecipients(int $schoolId, ?int $classId = null): array
    {
        $query = Student::where('school_id', $schoolId)
                       ->where('status', 'active');
        
        if ($classId) {
            $query->where('class_id', $classId);
        }
        
        $students = $query->get();
        
        $recipients = [];
        foreach ($students as $student) {
            $studentUser = $student->user();
            if ($studentUser && $studentUser->email) {
                $recipients[] = [
                    'email' => $studentUser->email,
                    'phone' => $student->guardian_phone,
                    'name' => $student->getFullName(),
                    'type' => 'student'
                ];
            }
        }

        return $recipients;
    }

    /**
     * Generate homework email body
     */
    private function generateHomeworkEmailBody(Homework $homework, $class, $subject, $teacher, $school, $recipient): string
    {
        $studentName = $recipient['student_name'] ?? '';
        $daysUntilDue = $homework->getDaysUntilDue();
        
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <title>New Homework Assignment</title>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #004aad; color: white; padding: 20px; text-align: center; }
                .content { padding: 20px; background: #f9f9f9; }
                .footer { padding: 20px; text-align: center; font-size: 12px; color: #666; }
                .homework-title { font-size: 20px; font-weight: bold; color: #004aad; margin: 20px 0; }
                .due-date { background: #fff3cd; border: 1px solid #ffeaa7; padding: 15px; margin: 20px 0; text-align: center; }
                table { width: 100%; border-collapse: collapse; margin: 20px 0; }
                th, td { padding: 10px; text-align: left; border-bottom: 1px solid #ddd; }
                th { background: #f8f9fa; }
                .attachment { background: #d4edda; border: 1px solid #c3e6cb; padding: 15px; margin: 20px 0; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>{$school->name}</h1>
                    <p>New Homework Assignment</p>
                </div>
                
                <div class='content'>
                    <p>Dear " . ($recipient['type'] === 'parent' ? $recipient['name'] : $studentName) . ",</p>
                    
                    <p>A new homework assignment has been posted" . ($recipient['type'] === 'parent' ? " for {$studentName}" : '') . ":</p>
                    
                    <div class='homework-title'>{$homework->title}</div>
                    
                    <table>
                        <tr><th>Class</th><td>{$class->name}</td></tr>
                        <tr><th>Subject</th><td>{$subject->name}</td></tr>
                        <tr><th>Teacher</th><td>{$teacher->name}</td></tr>
                        <tr><th>Assigned Date</th><td>" . date('M d, Y', strtotime($homework->created_at)) . "</td></tr>
                        <tr><th>Due Date</th><td>" . date('M d, Y', strtotime($homework->due_date)) . "</td></tr>
                    </table>";
        
        if ($homework->description) {
            $body .= "
                    <div>
                        <h4>Description:</h4>
                        <div style='background: white; padding: 15px; border-left: 4px solid #004aad;'>
                            " . nl2br(htmlspecialchars($homework->description)) . "
                        </div>
                    </div>";
        }
        
        if ($homework->hasAttachment()) {
            $body .= "
                    <div class='attachment'>
                        <h4>📎 Attachment Available</h4>
                        <p>This homework includes an attachment: <strong>{$homework->getAttachmentFileName()}</strong></p>
                        <p>Please log in to the school portal to download the attachment.</p>
                    </div>";
        }
        
        $body .= "
                    <div class='due-date'>
                        <h4>⏰ Due in {$daysUntilDue} day(s)</h4>
                        <p>Please ensure the homework is completed and submitted on time.</p>
                    </div>
                    
                    <p>You can view the complete homework details by logging into the school portal.</p>
                </div>
                
                <div class='footer'>
                    <p>This is an automated notification. Please do not reply.</p>
                    <p>For any queries, contact: {$school->phone} | {$school->email}</p>
                </div>
            </div>
        </body>
        </html>";
    }

    /**
     * Generate homework SMS message
     */
    private function generateHomeworkSmsMessage(Homework $homework, $class, $subject, $school): string
    {
        $daysUntilDue = $homework->getDaysUntilDue();
        
        return "New Homework - {$school->name}: {$homework->title} for {$class->name} - {$subject->name}. "
             . "Due in {$daysUntilDue} day(s) (" . date('d/m/Y', strtotime($homework->due_date)) . "). "
             . "Check school portal for details.";
    }

    /**
     * Generate notice email body
     */
    private function generateNoticeEmailBody(Notice $notice, $creator, $school, $recipient): string
    {
        $priorityBadge = '';
        $priorityClass = '';
        
        switch ($notice->priority) {
            case Notice::PRIORITY_HIGH:
                $priorityBadge = '<span style="background: #dc3545; color: white; padding: 5px 10px; border-radius: 3px; font-size: 12px;">HIGH PRIORITY</span>';
                $priorityClass = 'border: 2px solid #dc3545;';
                break;
            case Notice::PRIORITY_LOW:
                $priorityBadge = '<span style="background: #6c757d; color: white; padding: 5px 10px; border-radius: 3px; font-size: 12px;">LOW PRIORITY</span>';
                break;
            default:
                $priorityBadge = '<span style="background: #007bff; color: white; padding: 5px 10px; border-radius: 3px; font-size: 12px;">NORMAL</span>';
        }
        
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <title>School Notice</title>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; {$priorityClass} }
                .header { background: #004aad; color: white; padding: 20px; text-align: center; }
                .content { padding: 20px; background: #f9f9f9; }
                .footer { padding: 20px; text-align: center; font-size: 12px; color: #666; }
                .notice-title { font-size: 20px; font-weight: bold; color: #004aad; margin: 20px 0; }
                .category { background: #e9ecef; padding: 10px; border-radius: 5px; margin: 10px 0; }
                table { width: 100%; border-collapse: collapse; margin: 20px 0; }
                th, td { padding: 10px; text-align: left; border-bottom: 1px solid #ddd; }
                th { background: #f8f9fa; }
                .attachment { background: #d4edda; border: 1px solid #c3e6cb; padding: 15px; margin: 20px 0; }
                .urgent { background: #f8d7da; border: 1px solid #f5c6cb; padding: 15px; margin: 20px 0; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>{$school->name}</h1>
                    <p>School Notice</p>
                </div>
                
                <div class='content'>
                    <div style='text-align: center; margin-bottom: 20px;'>
                        {$priorityBadge}
                    </div>
                    
                    <p>Dear {$recipient['name']},</p>";
        
        if ($notice->isUrgent()) {
            $body .= "
                    <div class='urgent'>
                        <h4>🚨 URGENT NOTICE</h4>
                        <p>This is an urgent notice that requires immediate attention.</p>
                    </div>";
        }
        
        $body .= "
                    <div class='notice-title'>{$notice->title}</div>
                    
                    <div class='category'>
                        <strong>Category:</strong> " . ucfirst($notice->category) . " | 
                        <strong>Target:</strong> " . ucfirst($notice->target_audience) . "
                    </div>
                    
                    <div style='background: white; padding: 20px; border-left: 4px solid #004aad; margin: 20px 0;'>
                        {$notice->getFormattedContent()}
                    </div>
                    
                    <table>
                        <tr><th>Published By</th><td>{$creator->name}</td></tr>
                        <tr><th>Published Date</th><td>" . date('M d, Y H:i', strtotime($notice->published_at)) . "</td></tr>";
        
        if ($notice->expires_at) {
            $body .= "<tr><th>Expires On</th><td>" . date('M d, Y', strtotime($notice->expires_at)) . "</td></tr>";
        }
        
        $body .= "</table>";
        
        if ($notice->hasAttachment()) {
            $body .= "
                    <div class='attachment'>
                        <h4>📎 Attachment Available</h4>
                        <p>This notice includes an attachment: <strong>{$notice->getAttachmentFileName()}</strong></p>
                        <p>Please log in to the school portal to download the attachment.</p>
                    </div>";
        }
        
        $body .= "
                    <p>For more details, please log in to the school portal or contact the school office.</p>
                </div>
                
                <div class='footer'>
                    <p>This is an automated notification. Please do not reply.</p>
                    <p>For any queries, contact: {$school->phone} | {$school->email}</p>
                </div>
            </div>
        </body>
        </html>";
    }

    /**
     * Generate notice SMS message
     */
    private function generateNoticeSmsMessage(Notice $notice, $school): string
    {
        $urgentPrefix = $notice->isUrgent() ? 'URGENT: ' : '';
        $excerpt = strip_tags($notice->content);
        $excerpt = strlen($excerpt) > 100 ? substr($excerpt, 0, 100) . '...' : $excerpt;
        
        return "{$urgentPrefix}Notice - {$school->name}: {$notice->title}. {$excerpt} Check school portal for full details.";
    }

    /**
     * Send email using configured SMTP
     */
    private function sendEmail(string $to, string $toName, string $subject, string $body): array
    {
        // In a real implementation, use PHPMailer or similar library
        // For now, we'll simulate email sending
        
        if (empty($this->emailConfig['smtp_username'])) {
            return ['success' => false, 'message' => 'Email not configured'];
        }

        // Simulate email sending
        $headers = [
            'From: ' . $this->emailConfig['from_name'] . ' <' . $this->emailConfig['from_email'] . '>',
            'Reply-To: ' . $this->emailConfig['from_email'],
            'Content-Type: text/html; charset=UTF-8',
            'MIME-Version: 1.0'
        ];

        // In production, replace with actual email sending logic
        $success = mail($to, $subject, $body, implode("\r\n", $headers));
        
        return [
            'success' => $success,
            'message' => $success ? 'Email sent successfully' : 'Failed to send email',
            'recipient' => $to
        ];
    }

    /**
     * Send SMS using configured API
     */
    private function sendSms(string $phone, string $message): array
    {
        // In a real implementation, integrate with SMS gateway API
        // For now, we'll simulate SMS sending
        
        if (empty($this->smsConfig['api_key'])) {
            return ['success' => false, 'message' => 'SMS not configured'];
        }

        // Clean phone number
        $phone = preg_replace('/[^0-9]/', '', $phone);
        if (strlen($phone) === 10) {
            $phone = '91' . $phone; // Add country code for India
        }

        // Simulate SMS sending
        // In production, replace with actual SMS API call
        $success = true; // Simulate success
        
        return [
            'success' => $success,
            'message' => $success ? 'SMS sent successfully' : 'Failed to send SMS',
            'recipient' => $phone
        ];
    }

    /**
     * Generate receipt email body
     */
    private function generateReceiptEmailBody(Transaction $transaction, Fee $fee, Student $student, $school): string
    {
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <title>Payment Receipt</title>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #004aad; color: white; padding: 20px; text-align: center; }
                .content { padding: 20px; background: #f9f9f9; }
                .footer { padding: 20px; text-align: center; font-size: 12px; color: #666; }
                .amount { font-size: 24px; font-weight: bold; color: #28a745; }
                table { width: 100%; border-collapse: collapse; margin: 20px 0; }
                th, td { padding: 10px; text-align: left; border-bottom: 1px solid #ddd; }
                th { background: #f8f9fa; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>{$school->name}</h1>
                    <p>Payment Receipt</p>
                </div>
                
                <div class='content'>
                    <p>Dear {$student->guardian_name},</p>
                    
                    <p>We have successfully received your payment. Here are the details:</p>
                    
                    <table>
                        <tr><th>Student Name</th><td>{$student->first_name} {$student->last_name}</td></tr>
                        <tr><th>Admission Number</th><td>{$student->admission_number}</td></tr>
                        <tr><th>Fee Type</th><td>" . ucfirst($fee->fee_type) . "</td></tr>
                        <tr><th>Amount Paid</th><td class='amount'>₹" . number_format($transaction->amount, 2) . "</td></tr>
                        <tr><th>Payment Method</th><td>" . ucfirst($transaction->payment_method) . "</td></tr>
                        <tr><th>Transaction ID</th><td>{$transaction->transaction_id}</td></tr>
                        <tr><th>Payment Date</th><td>" . date('M d, Y H:i:s', strtotime($transaction->processed_at)) . "</td></tr>
                    </table>
                    
                    <p>Thank you for your payment. Please keep this receipt for your records.</p>
                </div>
                
                <div class='footer'>
                    <p>This is an automated email. Please do not reply.</p>
                    <p>For any queries, contact: {$school->phone} | {$school->email}</p>
                </div>
            </div>
        </body>
        </html>";
    }

    /**
     * Generate receipt SMS message
     */
    private function generateReceiptSmsMessage(Transaction $transaction, Fee $fee, Student $student, $school): string
    {
        return "Payment received! {$school->name} - Student: {$student->first_name} {$student->last_name}, "
             . "Amount: ₹" . number_format($transaction->amount, 2) . ", "
             . "Fee: " . ucfirst($fee->fee_type) . ", "
             . "TxnID: {$transaction->transaction_id}. Thank you!";
    }

    /**
     * Generate reminder email body
     */
    private function generateReminderEmailBody(Fee $fee, Student $student, $school): string
    {
        $penalty = $fee->calculatePenalty();
        $totalAmount = $fee->getTotalAmount();
        
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <title>Fee Payment Reminder</title>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #dc3545; color: white; padding: 20px; text-align: center; }
                .content { padding: 20px; background: #f9f9f9; }
                .footer { padding: 20px; text-align: center; font-size: 12px; color: #666; }
                .amount { font-size: 20px; font-weight: bold; color: #dc3545; }
                .warning { background: #fff3cd; border: 1px solid #ffeaa7; padding: 15px; margin: 20px 0; }
                table { width: 100%; border-collapse: collapse; margin: 20px 0; }
                th, td { padding: 10px; text-align: left; border-bottom: 1px solid #ddd; }
                th { background: #f8f9fa; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>{$school->name}</h1>
                    <p>Fee Payment Reminder</p>
                </div>
                
                <div class='content'>
                    <p>Dear {$student->guardian_name},</p>
                    
                    <p>This is a reminder that the following fee payment is " . ($fee->isOverdue() ? 'overdue' : 'due') . ":</p>
                    
                    <table>
                        <tr><th>Student Name</th><td>{$student->first_name} {$student->last_name}</td></tr>
                        <tr><th>Admission Number</th><td>{$student->admission_number}</td></tr>
                        <tr><th>Fee Type</th><td>" . ucfirst($fee->fee_type) . "</td></tr>
                        <tr><th>Original Amount</th><td>₹" . number_format($fee->amount, 2) . "</td></tr>";
        
        if ($penalty > 0) {
            $body .= "<tr><th>Penalty</th><td class='amount'>₹" . number_format($penalty, 2) . "</td></tr>";
        }
        
        $body .= "
                        <tr><th>Total Amount</th><td class='amount'>₹" . number_format($totalAmount, 2) . "</td></tr>
                        <tr><th>Due Date</th><td>" . date('M d, Y', strtotime($fee->due_date)) . "</td></tr>
                    </table>";
        
        if ($fee->isOverdue()) {
            $body .= "
                    <div class='warning'>
                        <strong>⚠️ Overdue Notice:</strong> This payment is " . $fee->getDaysOverdue() . " days overdue. 
                        Additional penalties may apply for further delays.
                    </div>";
        }
        
        $body .= "
                    <p>Please make the payment at your earliest convenience to avoid additional charges.</p>
                    
                    <p>You can pay online through our portal or visit the school office during working hours.</p>
                </div>
                
                <div class='footer'>
                    <p>This is an automated reminder. Please do not reply.</p>
                    <p>For any queries, contact: {$school->phone} | {$school->email}</p>
                </div>
            </div>
        </body>
        </html>";
    }

    /**
     * Generate reminder SMS message
     */
    private function generateReminderSmsMessage(Fee $fee, Student $student, $school): string
    {
        $status = $fee->isOverdue() ? 'OVERDUE' : 'DUE';
        $totalAmount = $fee->getTotalAmount();
        
        return "Fee {$status} - {$school->name}: {$student->first_name} {$student->last_name}, "
             . ucfirst($fee->fee_type) . " fee ₹" . number_format($totalAmount, 2) . " "
             . "due " . date('d/m/Y', strtotime($fee->due_date)) . ". Please pay soon.";
    }

    /**
     * Log notification for tracking
     */
    private function logNotification(array $data): void
    {
        $logEntry = [
            'timestamp' => date('Y-m-d H:i:s'),
            'type' => $data['type'],
            'recipient' => $data['recipient'],
            'status' => $data['status'],
            'transaction_id' => $data['transaction_id'] ?? null,
            'fee_id' => $data['fee_id'] ?? null,
            'homework_id' => $data['homework_id'] ?? null,
            'notice_id' => $data['notice_id'] ?? null
        ];

        // In production, save to database or log file
        error_log('Notification Log: ' . json_encode($logEntry));
    }
}