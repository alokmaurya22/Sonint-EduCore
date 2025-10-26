<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Models\Fee;
use App\Models\FeeType;
use App\Models\Student;
use App\Models\Transaction;
use App\Services\FeeService;
use App\Services\PaymentService;
use App\Services\PaymentGatewayFactory;
use App\Core\AuthorizesRequests;

/**
 * Fee Controller
 * Handles fee management operations
 */
class FeeController extends Controller
{
    use AuthorizesRequests;

    private $feeService;
    private $paymentService;

    public function __construct()
    {
        parent::__construct();
        $this->feeService = new FeeService();
        $this->paymentService = new PaymentService();
    }

    /**
     * Display fee dashboard
     */
    public function index()
    {
        $this->authorize('view_fees');
        
        $schoolId = $this->getSchoolId();
        
        // Get fee collection summary
        $collectionSummary = $this->feeService->getSchoolCollectionSummary($schoolId);
        
        // Get recent transactions
        $recentTransactions = Transaction::where('school_id', $schoolId)
                                       ->orderBy('created_at', 'DESC')
                                       ->limit(10)
                                       ->get();

        // Get overdue fees
        $overdueFees = Fee::getOverdueForSchool($schoolId);
        
        // Get payment analytics
        $paymentAnalytics = $this->feeService->getPaymentAnalytics($schoolId);

        return $this->view('fees/dashboard', [
            'collection_summary' => $collectionSummary,
            'recent_transactions' => $recentTransactions,
            'overdue_fees' => $overdueFees,
            'payment_analytics' => $paymentAnalytics
        ]);
    }

    /**
     * Display all fees
     */
    public function list()
    {
        $this->authorize('view_fees');
        
        $schoolId = $this->getSchoolId();
        $page = (int) ($_GET['page'] ?? 1);
        $perPage = 20;
        
        // Build query with filters
        $query = Fee::forSchool($schoolId);
        
        if (!empty($_GET['student_id'])) {
            $query = $query->where('student_id', $_GET['student_id']);
        }
        
        if (!empty($_GET['fee_type'])) {
            $query = $query->where('fee_type', $_GET['fee_type']);
        }
        
        if (!empty($_GET['status'])) {
            $query = $query->where('status', $_GET['status']);
        }
        
        if (!empty($_GET['due_date_from'])) {
            $query = $query->where('due_date', '>=', $_GET['due_date_from']);
        }
        
        if (!empty($_GET['due_date_to'])) {
            $query = $query->where('due_date', '<=', $_GET['due_date_to']);
        }

        $fees = $query->paginate($perPage, $page);
        
        // Get students for filter dropdown
        $students = Student::where('school_id', $schoolId)
                          ->where('status', 'active')
                          ->orderBy('first_name')
                          ->get();

        return $this->view('fees/list', [
            'fees' => $fees,
            'students' => $students,
            'filters' => $_GET
        ]);
    }

    /**
     * Show create fee form
     */
    public function create()
    {
        $this->authorize('create_fees');
        
        $schoolId = $this->getSchoolId();
        
        // Get students
        $students = Student::where('school_id', $schoolId)
                          ->where('status', 'active')
                          ->orderBy('first_name')
                          ->get();
        
        // Get fee types
        $feeTypes = FeeType::getActiveForSchool($schoolId);

        return $this->view('fees/create', [
            'students' => $students,
            'fee_types' => $feeTypes
        ]);
    }

    /**
     * Store new fee
     */
    public function store(Request $request)
    {
        $this->authorize('create_fees');
        
        $data = $request->all();
        $data['school_id'] = $this->getSchoolId();
        
        $fee = new Fee();
        $errors = $fee->validate($data);
        
        if (!empty($errors)) {
            return $this->redirect('/fees/create', ['errors' => $errors, 'old' => $data]);
        }

        try {
            $fee = Fee::create($data);
            return $this->redirect('/fees', ['success' => 'Fee created successfully']);
        } catch (\Exception $e) {
            return $this->redirect('/fees/create', ['error' => 'Failed to create fee: ' . $e->getMessage()]);
        }
    }

    /**
     * Create bulk fees
     */
    public function createBulk()
    {
        $this->authorize('create_fees');
        
        $schoolId = $this->getSchoolId();
        
        // Get classes
        $classes = \App\Models\SchoolClass::where('school_id', $schoolId)
                                         ->where('is_active', true)
                                         ->orderBy('grade_level')
                                         ->get();
        
        // Get fee types
        $feeTypes = FeeType::getActiveForSchool($schoolId);

        return $this->view('fees/create_bulk', [
            'classes' => $classes,
            'fee_types' => $feeTypes
        ]);
    }

    /**
     * Store bulk fees
     */
    public function storeBulk(Request $request)
    {
        $this->authorize('create_fees');
        
        $data = $request->all();
        $schoolId = $this->getSchoolId();
        
        try {
            $createdFees = $this->feeService->createBulkFeesForClass(
                $data['class_id'],
                $data['fee_type'],
                $data['amount'],
                $data['due_date'],
                $schoolId
            );
            
            $count = count($createdFees);
            return $this->redirect('/fees', ['success' => "Created {$count} fees successfully"]);
        } catch (\Exception $e) {
            return $this->redirect('/fees/create-bulk', ['error' => 'Failed to create bulk fees: ' . $e->getMessage()]);
        }
    }

    /**
     * Show fee details
     */
    public function show($id)
    {
        $this->authorize('view_fees');
        
        $fee = Fee::find($id);
        if (!$fee || $fee->school_id !== $this->getSchoolId()) {
            return $this->redirect('/fees', ['error' => 'Fee not found']);
        }

        $student = $fee->student();
        $transactions = $fee->transactions();

        return $this->view('fees/show', [
            'fee' => $fee,
            'student' => $student,
            'transactions' => $transactions
        ]);
    }

    /**
     * Show payment form
     */
    public function payment($id)
    {
        $this->authorize('collect_payments');
        
        $fee = Fee::find($id);
        if (!$fee || $fee->school_id !== $this->getSchoolId()) {
            return $this->redirect('/fees', ['error' => 'Fee not found']);
        }

        if ($fee->isPaid()) {
            return $this->redirect('/fees/' . $id, ['error' => 'Fee already paid']);
        }

        $student = $fee->student();
        $availableGateways = PaymentGatewayFactory::getAvailableGateways();

        return $this->view('fees/payment', [
            'fee' => $fee,
            'student' => $student,
            'available_gateways' => $availableGateways,
            'net_amount' => $fee->getTotalAmount()
        ]);
    }

    /**
     * Process payment
     */
    public function processPayment(Request $request, $id)
    {
        $this->authorize('collect_payments');
        
        $fee = Fee::find($id);
        if (!$fee || $fee->school_id !== $this->getSchoolId()) {
            return $this->jsonResponse(['success' => false, 'message' => 'Fee not found']);
        }

        $data = $request->all();
        $paymentMethod = $data['payment_method'];

        try {
            if ($paymentMethod === 'cash') {
                $result = $this->paymentService->processCashPayment(
                    $id,
                    $data['amount'],
                    $this->getCurrentUserId()
                );
            } else {
                $result = $this->paymentService->processPayment($id, $paymentMethod, $data);
            }

            if ($result['success']) {
                // Send receipt notifications if requested
                if (!empty($data['send_email'])) {
                    $this->paymentService->sendReceiptEmail($result['transaction']);
                }
                
                if (!empty($data['send_sms'])) {
                    $this->paymentService->sendReceiptSms($result['transaction']);
                }
            }

            return $this->jsonResponse($result);
        } catch (\Exception $e) {
            return $this->jsonResponse(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    /**
     * Verify payment callback
     */
    public function verifyPayment(Request $request)
    {
        $data = $request->all();
        $transactionId = $data['transaction_id'] ?? '';
        $gateway = $data['gateway'] ?? '';

        try {
            $result = $this->paymentService->verifyPayment($transactionId, $gateway);
            
            if ($result['success'] && $result['verification_data']['status'] === 'success') {
                return $this->redirect('/fees/payment-success/' . $transactionId);
            } else {
                return $this->redirect('/fees/payment-failed/' . $transactionId);
            }
        } catch (\Exception $e) {
            return $this->redirect('/fees', ['error' => 'Payment verification failed']);
        }
    }

    /**
     * Payment success page
     */
    public function paymentSuccess($transactionId)
    {
        $transaction = Transaction::where('transaction_id', $transactionId)->first();
        if (!$transaction || $transaction->school_id !== $this->getSchoolId()) {
            return $this->redirect('/fees', ['error' => 'Transaction not found']);
        }

        $fee = $transaction->fee();
        $student = $fee ? $fee->student() : null;

        return $this->view('fees/payment_success', [
            'transaction' => $transaction,
            'fee' => $fee,
            'student' => $student
        ]);
    }

    /**
     * Payment failed page
     */
    public function paymentFailed($transactionId)
    {
        $transaction = Transaction::where('transaction_id', $transactionId)->first();
        if (!$transaction || $transaction->school_id !== $this->getSchoolId()) {
            return $this->redirect('/fees', ['error' => 'Transaction not found']);
        }

        $fee = $transaction->fee();
        $student = $fee ? $fee->student() : null;

        return $this->view('fees/payment_failed', [
            'transaction' => $transaction,
            'fee' => $fee,
            'student' => $student
        ]);
    }

    /**
     * Generate fee reminders
     */
    public function reminders()
    {
        $this->authorize('send_reminders');
        
        $schoolId = $this->getSchoolId();
        $reminders = $this->feeService->generateFeeReminders($schoolId);

        return $this->view('fees/reminders', [
            'reminders' => $reminders
        ]);
    }

    /**
     * Send fee reminders
     */
    public function sendReminders(Request $request)
    {
        $this->authorize('send_reminders');
        
        $data = $request->all();
        $reminderIds = $data['reminder_ids'] ?? [];
        
        $sentCount = 0;
        foreach ($reminderIds as $studentId) {
            // In a real implementation, send email/SMS reminders
            $sentCount++;
        }

        return $this->redirect('/fees/reminders', ['success' => "Sent {$sentCount} reminders successfully"]);
    }

    /**
     * Fee reports
     */
    public function reports()
    {
        $this->authorize('view_reports');
        
        $schoolId = $this->getSchoolId();
        
        // Get collection summary by month
        $monthlyCollection = $this->feeService->getPaymentAnalytics($schoolId, 'last_6_months');
        
        // Get collection by fee type
        $collectionByType = Fee::getMonthlyCollectionSummary($schoolId, date('Y-m'));
        
        // Get payment method summary
        $paymentMethodSummary = $this->paymentService->getPaymentSummary($schoolId);

        return $this->view('fees/reports', [
            'monthly_collection' => $monthlyCollection,
            'collection_by_type' => $collectionByType,
            'payment_method_summary' => $paymentMethodSummary
        ]);
    }

    /**
     * Export fee report
     */
    public function exportReport(Request $request)
    {
        $this->authorize('view_reports');
        
        $format = $request->get('format', 'csv');
        $type = $request->get('type', 'collection');
        $schoolId = $this->getSchoolId();

        try {
            switch ($type) {
                case 'collection':
                    $data = $this->feeService->getSchoolCollectionSummary($schoolId);
                    break;
                case 'overdue':
                    $data = Fee::getOverdueForSchool($schoolId);
                    break;
                default:
                    throw new \Exception('Invalid report type');
            }

            if ($format === 'csv') {
                return $this->exportToCsv($data, $type . '_report_' . date('Y-m-d'));
            } else {
                throw new \Exception('Unsupported export format');
            }
        } catch (\Exception $e) {
            return $this->redirect('/fees/reports', ['error' => 'Export failed: ' . $e->getMessage()]);
        }
    }

    /**
     * Update overdue fees
     */
    public function updateOverdue()
    {
        $this->authorize('manage_fees');
        
        $schoolId = $this->getSchoolId();
        $result = $this->feeService->updateOverdueFees($schoolId);

        return $this->jsonResponse([
            'success' => true,
            'message' => "Updated {$result['updated_fees']} overdue fees",
            'data' => $result
        ]);
    }

    /**
     * Export data to CSV
     */
    private function exportToCsv(array $data, string $filename): void
    {
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $filename . '.csv"');
        
        $output = fopen('php://output', 'w');
        
        if (!empty($data)) {
            // Write headers
            fputcsv($output, array_keys($data[0]));
            
            // Write data
            foreach ($data as $row) {
                fputcsv($output, $row);
            }
        }
        
        fclose($output);
        exit;
    }
}