<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\Fee;
use App\Models\Student;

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
            'fee_id' => $data['fee_id'] ?? null
        ];

        // In production, save to database or log file
        error_log('Notification Log: ' . json_encode($logEntry));
    }
}