<?php

namespace App\Services;

use App\Models\Fee;
use App\Models\Transaction;
use App\Models\Student;
use App\Services\PaymentGatewayFactory;
use App\Core\Database;
use App\Core\Container;

/**
 * Payment Service
 * Handles payment processing, receipt generation, and transaction management
 */
class PaymentService
{
    private $db;

    public function __construct(Database $db = null)
    {
        $this->db = $db ?? Container::getInstance()->resolve(Database::class);
    }

    /**
     * Process payment for a fee
     */
    public function processPayment(int $feeId, string $gateway, array $paymentData = []): array
    {
        $fee = Fee::find($feeId);
        if (!$fee) {
            return ['success' => false, 'message' => 'Fee not found'];
        }

        if ($fee->isPaid()) {
            return ['success' => false, 'message' => 'Fee already paid'];
        }

        $student = $fee->student();
        if (!$student) {
            return ['success' => false, 'message' => 'Student not found'];
        }

        try {
            // Create payment gateway instance
            $paymentGateway = PaymentGatewayFactory::createWithDefaults($gateway);

            // Prepare payment data
            $gatewayPaymentData = [
                'amount' => $fee->getTotalAmount(),
                'currency' => 'INR',
                'order_id' => 'FEE_' . $feeId . '_' . time(),
                'customer_name' => $student->first_name . ' ' . $student->last_name,
                'customer_email' => $student->guardian_email ?? 'noreply@school.com',
                'customer_phone' => $student->guardian_phone ?? '0000000000',
                'description' => ucfirst($fee->fee_type) . ' fee payment',
                'student_id' => $student->id,
                'fee_id' => $feeId,
                'school_id' => $fee->school_id,
                'callback_url' => $paymentData['callback_url'] ?? ''
            ];

            // Initiate payment
            $paymentResult = $paymentGateway->initiatePayment($gatewayPaymentData);

            if (!$paymentResult['success']) {
                return $paymentResult;
            }

            // Create transaction record
            $transaction = Transaction::create([
                'fee_id' => $feeId,
                'transaction_id' => $paymentResult['order_id'],
                'amount' => $paymentResult['amount'],
                'payment_method' => $gateway,
                'payment_status' => 'pending',
                'gateway_response' => json_encode($paymentResult),
                'school_id' => $fee->school_id
            ]);

            return [
                'success' => true,
                'transaction' => $transaction,
                'payment_data' => $paymentResult,
                'message' => 'Payment initiated successfully'
            ];

        } catch (\Exception $e) {
            return ['success' => false, 'message' => 'Payment processing failed: ' . $e->getMessage()];
        }
    }

    /**
     * Verify and complete payment
     */
    public function verifyPayment(string $transactionId, string $gateway): array
    {
        $transaction = Transaction::where('transaction_id', $transactionId)->first();
        if (!$transaction) {
            return ['success' => false, 'message' => 'Transaction not found'];
        }

        try {
            $paymentGateway = PaymentGatewayFactory::createWithDefaults($gateway);
            $verificationResult = $paymentGateway->verifyPayment($transactionId);

            if (!$verificationResult['success']) {
                return $verificationResult;
            }

            // Update transaction status
            $transaction->payment_status = $verificationResult['status'];
            $transaction->gateway_response = json_encode($verificationResult);
            $transaction->processed_at = date('Y-m-d H:i:s');
            $transaction->save();

            // If payment successful, mark fee as paid
            if ($verificationResult['status'] === 'success') {
                $fee = $transaction->fee();
                if ($fee) {
                    $fee->markAsPaid();
                    
                    // Generate receipt
                    $receiptPath = $this->generateReceipt($transaction);
                    $transaction->receipt_path = $receiptPath;
                    $transaction->save();
                }
            }

            return [
                'success' => true,
                'transaction' => $transaction,
                'verification_data' => $verificationResult,
                'message' => 'Payment verified successfully'
            ];

        } catch (\Exception $e) {
            return ['success' => false, 'message' => 'Payment verification failed: ' . $e->getMessage()];
        }
    }

    /**
     * Process cash payment
     */
    public function processCashPayment(int $feeId, float $amount, int $collectedBy): array
    {
        $fee = Fee::find($feeId);
        if (!$fee) {
            return ['success' => false, 'message' => 'Fee not found'];
        }

        if ($fee->isPaid()) {
            return ['success' => false, 'message' => 'Fee already paid'];
        }

        $netAmount = $fee->getTotalAmount();
        if ($amount < $netAmount) {
            return ['success' => false, 'message' => 'Insufficient payment amount'];
        }

        try {
            // Create transaction record
            $transaction = Transaction::create([
                'fee_id' => $feeId,
                'transaction_id' => Transaction::generateTransactionId(),
                'amount' => $amount,
                'payment_method' => 'cash',
                'payment_status' => 'success',
                'processed_at' => date('Y-m-d H:i:s'),
                'gateway_response' => json_encode(['collected_by' => $collectedBy]),
                'school_id' => $fee->school_id
            ]);

            // Mark fee as paid
            $fee->markAsPaid();

            // Generate receipt
            $receiptPath = $this->generateReceipt($transaction);
            $transaction->receipt_path = $receiptPath;
            $transaction->save();

            return [
                'success' => true,
                'transaction' => $transaction,
                'receipt_path' => $receiptPath,
                'message' => 'Cash payment processed successfully'
            ];

        } catch (\Exception $e) {
            return ['success' => false, 'message' => 'Cash payment processing failed: ' . $e->getMessage()];
        }
    }

    /**
     * Generate payment receipt
     */
    public function generateReceipt(Transaction $transaction): string
    {
        $fee = $transaction->fee();
        $student = $fee ? $fee->student() : null;
        $school = $fee ? $fee->school() : null;

        if (!$fee || !$student || !$school) {
            throw new \Exception('Required data not found for receipt generation');
        }

        $receiptData = [
            'receipt_number' => 'RCP_' . $transaction->id . '_' . date('Ymd'),
            'date' => date('d/m/Y H:i:s'),
            'school' => [
                'name' => $school->name,
                'address' => $school->address,
                'phone' => $school->phone,
                'email' => $school->email
            ],
            'student' => [
                'name' => $student->first_name . ' ' . $student->last_name,
                'admission_number' => $student->admission_number,
                'class' => $student->class_id, // Would need to get class name
                'guardian_name' => $student->guardian_name
            ],
            'payment' => [
                'fee_type' => ucfirst($fee->fee_type),
                'description' => $fee->description,
                'original_amount' => $fee->amount,
                'penalty' => $fee->calculatePenalty(),
                'total_amount' => $fee->getTotalAmount(),
                'paid_amount' => $transaction->amount,
                'payment_method' => ucfirst($transaction->payment_method),
                'transaction_id' => $transaction->transaction_id,
                'payment_date' => $transaction->processed_at
            ]
        ];

        // Generate HTML receipt
        $receiptHtml = $this->generateReceiptHtml($receiptData);
        
        // Save receipt to file
        $receiptDir = 'public/uploads/receipts/' . date('Y/m');
        if (!is_dir($receiptDir)) {
            mkdir($receiptDir, 0755, true);
        }
        
        $receiptFileName = 'receipt_' . $transaction->id . '_' . time() . '.html';
        $receiptPath = $receiptDir . '/' . $receiptFileName;
        
        file_put_contents($receiptPath, $receiptHtml);

        return $receiptPath;
    }

    /**
     * Generate receipt HTML
     */
    private function generateReceiptHtml(array $data): string
    {
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <title>Payment Receipt</title>
            <style>
                body { font-family: Arial, sans-serif; margin: 20px; }
                .receipt { max-width: 600px; margin: 0 auto; border: 1px solid #ddd; padding: 20px; }
                .header { text-align: center; border-bottom: 2px solid #004aad; padding-bottom: 10px; margin-bottom: 20px; }
                .school-name { color: #004aad; font-size: 24px; font-weight: bold; }
                .receipt-title { font-size: 18px; margin: 10px 0; }
                .section { margin: 15px 0; }
                .section-title { font-weight: bold; color: #004aad; border-bottom: 1px solid #eee; padding-bottom: 5px; }
                .info-row { display: flex; justify-content: space-between; margin: 5px 0; }
                .amount { font-weight: bold; color: #28a745; }
                .footer { text-align: center; margin-top: 30px; font-size: 12px; color: #666; }
            </style>
        </head>
        <body>
            <div class='receipt'>
                <div class='header'>
                    <div class='school-name'>{$data['school']['name']}</div>
                    <div>{$data['school']['address']}</div>
                    <div>Phone: {$data['school']['phone']} | Email: {$data['school']['email']}</div>
                    <div class='receipt-title'>PAYMENT RECEIPT</div>
                </div>
                
                <div class='section'>
                    <div class='info-row'>
                        <span>Receipt Number:</span>
                        <span><strong>{$data['receipt_number']}</strong></span>
                    </div>
                    <div class='info-row'>
                        <span>Date:</span>
                        <span>{$data['date']}</span>
                    </div>
                </div>
                
                <div class='section'>
                    <div class='section-title'>Student Information</div>
                    <div class='info-row'>
                        <span>Name:</span>
                        <span>{$data['student']['name']}</span>
                    </div>
                    <div class='info-row'>
                        <span>Admission Number:</span>
                        <span>{$data['student']['admission_number']}</span>
                    </div>
                    <div class='info-row'>
                        <span>Guardian:</span>
                        <span>{$data['student']['guardian_name']}</span>
                    </div>
                </div>
                
                <div class='section'>
                    <div class='section-title'>Payment Details</div>
                    <div class='info-row'>
                        <span>Fee Type:</span>
                        <span>{$data['payment']['fee_type']}</span>
                    </div>
                    <div class='info-row'>
                        <span>Description:</span>
                        <span>{$data['payment']['description']}</span>
                    </div>
                    <div class='info-row'>
                        <span>Original Amount:</span>
                        <span>₹{$data['payment']['original_amount']}</span>
                    </div>
                    <div class='info-row'>
                        <span>Penalty:</span>
                        <span>₹{$data['payment']['penalty']}</span>
                    </div>
                    <div class='info-row'>
                        <span>Total Amount:</span>
                        <span class='amount'>₹{$data['payment']['total_amount']}</span>
                    </div>
                    <div class='info-row'>
                        <span>Payment Method:</span>
                        <span>{$data['payment']['payment_method']}</span>
                    </div>
                    <div class='info-row'>
                        <span>Transaction ID:</span>
                        <span>{$data['payment']['transaction_id']}</span>
                    </div>
                </div>
                
                <div class='footer'>
                    <p>This is a computer generated receipt and does not require signature.</p>
                    <p>For any queries, please contact the school office.</p>
                </div>
            </div>
        </body>
        </html>";
    }

    /**
     * Send receipt via email
     */
    public function sendReceiptEmail(Transaction $transaction): array
    {
        $fee = $transaction->fee();
        $student = $fee ? $fee->student() : null;

        if (!$student || !$student->guardian_email) {
            return ['success' => false, 'message' => 'Guardian email not found'];
        }

        // In a real implementation, you would use a proper email service
        // For now, we'll just return success
        return [
            'success' => true,
            'message' => 'Receipt sent to ' . $student->guardian_email,
            'email' => $student->guardian_email
        ];
    }

    /**
     * Send receipt via SMS
     */
    public function sendReceiptSms(Transaction $transaction): array
    {
        $fee = $transaction->fee();
        $student = $fee ? $fee->student() : null;

        if (!$student || !$student->guardian_phone) {
            return ['success' => false, 'message' => 'Guardian phone not found'];
        }

        $message = "Payment received! Amount: ₹{$transaction->amount}, "
                 . "Fee: {$fee->fee_type}, Student: {$student->first_name} {$student->last_name}, "
                 . "Receipt: {$transaction->receipt_path}";

        // In a real implementation, you would use an SMS service
        // For now, we'll just return success
        return [
            'success' => true,
            'message' => 'Receipt SMS sent to ' . $student->guardian_phone,
            'phone' => $student->guardian_phone
        ];
    }

    /**
     * Get payment summary for a school
     */
    public function getPaymentSummary(int $schoolId, string $period = 'current_month'): array
    {
        $dateCondition = $this->getDateCondition($period);
        
        $sql = "SELECT 
                    COUNT(*) as total_transactions,
                    SUM(CASE WHEN payment_status = 'success' THEN 1 ELSE 0 END) as successful_transactions,
                    SUM(CASE WHEN payment_status = 'success' THEN amount ELSE 0 END) as total_revenue,
                    payment_method,
                    COUNT(*) as method_count
                FROM transactions 
                WHERE school_id = ? {$dateCondition}
                GROUP BY payment_method";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$schoolId]);
        
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Get date condition for SQL queries
     */
    private function getDateCondition(string $period): string
    {
        switch ($period) {
            case 'current_month':
                return "AND DATE_FORMAT(created_at, '%Y-%m') = DATE_FORMAT(NOW(), '%Y-%m')";
            case 'last_month':
                return "AND DATE_FORMAT(created_at, '%Y-%m') = DATE_FORMAT(DATE_SUB(NOW(), INTERVAL 1 MONTH), '%Y-%m')";
            case 'current_year':
                return "AND YEAR(created_at) = YEAR(NOW())";
            default:
                return "";
        }
    }
}