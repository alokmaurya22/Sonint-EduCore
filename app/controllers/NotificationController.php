<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\NotificationPreference;
use App\Models\NotificationLog;
use App\Models\Homework;
use App\Models\Notice;
use App\Services\NotificationService;

/**
 * Notification Controller
 * Handles notification preferences, logs, and manual sending
 */
class NotificationController extends Controller
{
    /**
     * Display notification preferences
     */
    public function preferences(): void
    {
        $this->requireAuth();
        $user = $this->getAuthUser();
        
        // Get current preferences
        $preferences = NotificationPreference::getPreferencesForUser($user->id);
        
        // Get available notification types
        $notificationTypes = NotificationPreference::getNotificationTypes();
        
        // Get preference summary
        $summary = NotificationPreference::getPreferenceSummary($user->id);
        
        $this->render('notifications/preferences', [
            'preferences' => $preferences,
            'notificationTypes' => $notificationTypes,
            'summary' => $summary,
            'user' => $user
        ]);
    }

    /**
     * Update notification preferences
     */
    public function updatePreferences(): void
    {
        $this->requireAuth();
        $user = $this->getAuthUser();
        
        try {
            $preferences = [];
            
            foreach (NotificationPreference::getNotificationTypes() as $type => $label) {
                $preferences[$type] = [
                    'email' => isset($_POST[$type . '_email']),
                    'sms' => isset($_POST[$type . '_sms']),
                    'push' => isset($_POST[$type . '_push'])
                ];
            }
            
            NotificationPreference::updatePreferencesForUser($user->id, $user->school_id, $preferences);
            
            $this->setFlashMessage('success', 'Notification preferences updated successfully!');
        } catch (\Exception $e) {
            error_log('Notification preferences update error: ' . $e->getMessage());
            $this->setFlashMessage('error', 'Failed to update notification preferences. Please try again.');
        }
        
        $this->redirect('/notifications/preferences');
    }

    /**
     * Display notification logs
     */
    public function logs(): void
    {
        $this->requireAuth();
        $user = $this->getAuthUser();
        
        // Get filters
        $filters = [
            'notification_type' => $_GET['type'] ?? '',
            'delivery_method' => $_GET['method'] ?? '',
            'status' => $_GET['status'] ?? '',
            'date_from' => $_GET['date_from'] ?? '',
            'date_to' => $_GET['date_to'] ?? ''
        ];
        
        // Get logs based on user role
        if (in_array($user->role, ['admin', 'teacher'])) {
            $logs = NotificationLog::getLogsForSchool($user->school_id, $filters, 100);
        } else {
            $logs = NotificationLog::getLogsForUser($user->id, 50);
        }
        
        // Get statistics
        $stats = NotificationLog::getDeliveryStats($user->school_id);
        
        $this->render('notifications/logs', [
            'logs' => $logs,
            'stats' => $stats,
            'filters' => $filters,
            'user' => $user,
            'notificationTypes' => NotificationPreference::getNotificationTypes(),
            'deliveryMethods' => NotificationLog::getDeliveryMethods(),
            'statuses' => NotificationLog::getStatuses()
        ]);
    }

    /**
     * Send test notification
     */
    public function sendTest(): void
    {
        $this->requireAuth(['admin', 'teacher']);
        $user = $this->getAuthUser();
        
        try {
            $type = $_POST['type'] ?? '';
            $method = $_POST['method'] ?? '';
            $recipient = $_POST['recipient'] ?? '';
            $message = $_POST['message'] ?? '';
            
            if (empty($type) || empty($method) || empty($recipient) || empty($message)) {
                $this->jsonResponse(['success' => false, 'message' => 'All fields are required']);
                return;
            }
            
            $notificationService = new NotificationService();
            
            $result = false;
            switch ($method) {
                case 'email':
                    $result = $notificationService->sendEmail($recipient, 'Test User', 'Test Notification', $message);
                    break;
                case 'sms':
                    $result = $notificationService->sendSms($recipient, $message);
                    break;
            }
            
            // Log the test notification
            NotificationLog::logNotification([
                'user_id' => $user->id,
                'notification_type' => $type,
                'delivery_method' => $method,
                'recipient' => $recipient,
                'subject' => 'Test Notification',
                'message' => $message,
                'status' => $result['success'] ? NotificationLog::STATUS_SENT : NotificationLog::STATUS_FAILED,
                'reference_type' => 'test',
                'school_id' => $user->school_id
            ]);
            
            $this->jsonResponse($result);
        } catch (\Exception $e) {
            error_log('Test notification error: ' . $e->getMessage());
            $this->jsonResponse(['success' => false, 'message' => 'Failed to send test notification']);
        }
    }

    /**
     * Send homework notification manually
     */
    public function sendHomeworkNotification(int $homeworkId): void
    {
        $this->requireAuth(['admin', 'teacher']);
        $user = $this->getAuthUser();
        
        try {
            $homework = Homework::find($homeworkId);
            
            if (!$homework || $homework->school_id !== $user->school_id) {
                $this->jsonResponse(['success' => false, 'message' => 'Homework not found']);
                return;
            }
            
            // Check if user can send notifications for this homework
            if ($user->role === 'teacher' && $homework->teacher_id !== $user->id) {
                $this->jsonResponse(['success' => false, 'message' => 'You can only send notifications for your own homework']);
                return;
            }
            
            $methods = $_POST['methods'] ?? ['email'];
            $notificationService = new NotificationService();
            
            $results = [];
            
            if (in_array('email', $methods)) {
                $results['email'] = $notificationService->sendHomeworkNotificationEmail($homework);
            }
            
            if (in_array('sms', $methods)) {
                $results['sms'] = $notificationService->sendHomeworkNotificationSms($homework);
            }
            
            $totalSent = 0;
            $totalFailed = 0;
            
            foreach ($results as $method => $result) {
                $totalSent += $result['sent'] ?? 0;
                $totalFailed += $result['failed'] ?? 0;
            }
            
            $this->jsonResponse([
                'success' => true,
                'message' => "Notifications sent: {$totalSent} successful, {$totalFailed} failed",
                'details' => $results
            ]);
        } catch (\Exception $e) {
            error_log('Homework notification error: ' . $e->getMessage());
            $this->jsonResponse(['success' => false, 'message' => 'Failed to send homework notifications']);
        }
    }

    /**
     * Send notice notification manually
     */
    public function sendNoticeNotification(int $noticeId): void
    {
        $this->requireAuth(['admin', 'teacher']);
        $user = $this->getAuthUser();
        
        try {
            $notice = Notice::find($noticeId);
            
            if (!$notice || $notice->school_id !== $user->school_id) {
                $this->jsonResponse(['success' => false, 'message' => 'Notice not found']);
                return;
            }
            
            // Check if user can send notifications for this notice
            if ($user->role === 'teacher' && $notice->created_by !== $user->id) {
                $this->jsonResponse(['success' => false, 'message' => 'You can only send notifications for your own notices']);
                return;
            }
            
            $methods = $_POST['methods'] ?? ['email'];
            $notificationService = new NotificationService();
            
            $results = [];
            
            if (in_array('email', $methods)) {
                $results['email'] = $notificationService->sendNoticeNotificationEmail($notice);
            }
            
            if (in_array('sms', $methods)) {
                $results['sms'] = $notificationService->sendNoticeNotificationSms($notice);
            }
            
            $totalSent = 0;
            $totalFailed = 0;
            
            foreach ($results as $method => $result) {
                $totalSent += $result['sent'] ?? 0;
                $totalFailed += $result['failed'] ?? 0;
            }
            
            $this->jsonResponse([
                'success' => true,
                'message' => "Notifications sent: {$totalSent} successful, {$totalFailed} failed",
                'details' => $results
            ]);
        } catch (\Exception $e) {
            error_log('Notice notification error: ' . $e->getMessage());
            $this->jsonResponse(['success' => false, 'message' => 'Failed to send notice notifications']);
        }
    }

    /**
     * Get notification statistics for dashboard
     */
    public function getStats(): void
    {
        $this->requireAuth(['admin', 'teacher']);
        $user = $this->getAuthUser();
        
        try {
            $period = $_GET['period'] ?? '30 days';
            
            $stats = [
                'delivery_stats' => NotificationLog::getDeliveryStats($user->school_id, $period),
                'success_rates' => NotificationLog::getSuccessRateStats($user->school_id, $period),
                'daily_counts' => NotificationLog::getDailyCounts($user->school_id, 30),
                'preference_stats' => NotificationPreference::getStatistics($user->school_id)
            ];
            
            $this->jsonResponse(['success' => true, 'data' => $stats]);
        } catch (\Exception $e) {
            error_log('Notification stats error: ' . $e->getMessage());
            $this->jsonResponse(['success' => false, 'message' => 'Failed to get notification statistics']);
        }
    }

    /**
     * Retry failed notifications
     */
    public function retryFailed(): void
    {
        $this->requireAuth(['admin']);
        $user = $this->getAuthUser();
        
        try {
            $failedNotifications = NotificationLog::getFailedNotifications($user->school_id, 50);
            
            if (empty($failedNotifications)) {
                $this->jsonResponse(['success' => true, 'message' => 'No failed notifications to retry']);
                return;
            }
            
            $notificationService = new NotificationService();
            $retried = 0;
            $successful = 0;
            
            foreach ($failedNotifications as $log) {
                $retried++;
                
                $result = false;
                switch ($log->delivery_method) {
                    case 'email':
                        $result = $notificationService->sendEmail(
                            $log->recipient,
                            'User',
                            $log->subject ?: 'Notification',
                            $log->message
                        );
                        break;
                    case 'sms':
                        $result = $notificationService->sendSms($log->recipient, $log->message);
                        break;
                }
                
                if ($result && $result['success']) {
                    $log->markAsSent();
                    $successful++;
                } else {
                    $log->markAsFailed($result['message'] ?? 'Retry failed');
                }
            }
            
            $this->jsonResponse([
                'success' => true,
                'message' => "Retried {$retried} notifications, {$successful} successful"
            ]);
        } catch (\Exception $e) {
            error_log('Retry notifications error: ' . $e->getMessage());
            $this->jsonResponse(['success' => false, 'message' => 'Failed to retry notifications']);
        }
    }

    /**
     * Clean up old notification logs
     */
    public function cleanup(): void
    {
        $this->requireAuth(['admin']);
        $user = $this->getAuthUser();
        
        try {
            $daysToKeep = (int) ($_POST['days'] ?? 90);
            
            if ($daysToKeep < 30) {
                $this->jsonResponse(['success' => false, 'message' => 'Must keep at least 30 days of logs']);
                return;
            }
            
            $deletedCount = NotificationLog::cleanupOldLogs($user->school_id, $daysToKeep);
            
            $this->jsonResponse([
                'success' => true,
                'message' => "Cleaned up {$deletedCount} old notification logs"
            ]);
        } catch (\Exception $e) {
            error_log('Notification cleanup error: ' . $e->getMessage());
            $this->jsonResponse(['success' => false, 'message' => 'Failed to clean up notification logs']);
        }
    }

    /**
     * Export notification logs
     */
    public function exportLogs(): void
    {
        $this->requireAuth(['admin', 'teacher']);
        $user = $this->getAuthUser();
        
        try {
            $filters = [
                'notification_type' => $_GET['type'] ?? '',
                'delivery_method' => $_GET['method'] ?? '',
                'status' => $_GET['status'] ?? '',
                'date_from' => $_GET['date_from'] ?? '',
                'date_to' => $_GET['date_to'] ?? ''
            ];
            
            $logs = NotificationLog::getLogsForSchool($user->school_id, $filters, 1000);
            
            // Prepare CSV data
            $csvData = [];
            $csvData[] = [
                'Date',
                'Type',
                'Method',
                'Recipient',
                'Subject',
                'Status',
                'Error Message'
            ];
            
            foreach ($logs as $log) {
                $csvData[] = [
                    date('Y-m-d H:i:s', strtotime($log->created_at)),
                    ucfirst($log->notification_type),
                    ucfirst($log->delivery_method),
                    $log->recipient,
                    $log->subject ?: '-',
                    ucfirst($log->status),
                    $log->error_message ?: '-'
                ];
            }
            
            // Set headers for CSV download
            $filename = 'notification_logs_' . date('Y-m-d') . '.csv';
            header('Content-Type: text/csv');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            
            // Output CSV
            $output = fopen('php://output', 'w');
            foreach ($csvData as $row) {
                fputcsv($output, $row);
            }
            fclose($output);
            exit;
        } catch (\Exception $e) {
            error_log('Export logs error: ' . $e->getMessage());
            $this->setFlashMessage('error', 'Failed to export notification logs');
            $this->redirect('/notifications/logs');
        }
    }
}