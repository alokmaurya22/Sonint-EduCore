<?php $this->layout('layouts/app', ['title' => 'Payment Successful']) ?>

<div class="container-fluid">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow">
                <div class="card-body text-center py-5">
                    <!-- Success Icon -->
                    <div class="mb-4">
                        <i class="fas fa-check-circle fa-5x text-success"></i>
                    </div>
                    
                    <!-- Success Message -->
                    <h2 class="text-success mb-3">Payment Successful!</h2>
                    <p class="lead text-muted mb-4">
                        Your payment has been processed successfully. A receipt has been generated for your records.
                    </p>

                    <!-- Transaction Details -->
                    <div class="card bg-light mb-4">
                        <div class="card-body">
                            <h5 class="card-title text-primary mb-3">Transaction Details</h5>
                            
                            <div class="row text-left">
                                <div class="col-md-6 mb-3">
                                    <strong>Transaction ID:</strong><br>
                                    <code><?= htmlspecialchars($transaction->transaction_id) ?></code>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <strong>Amount Paid:</strong><br>
                                    <span class="h5 text-success">₹<?= number_format($transaction->amount, 2) ?></span>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <strong>Payment Method:</strong><br>
                                    <span class="badge badge-info"><?= ucfirst($transaction->payment_method) ?></span>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <strong>Payment Date:</strong><br>
                                    <?= date('M d, Y H:i:s', strtotime($transaction->processed_at)) ?>
                                </div>
                            </div>

                            <?php if ($student): ?>
                            <hr>
                            <div class="row text-left">
                                <div class="col-md-6 mb-3">
                                    <strong>Student Name:</strong><br>
                                    <?= htmlspecialchars($student->first_name . ' ' . $student->last_name) ?>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <strong>Admission Number:</strong><br>
                                    <?= htmlspecialchars($student->admission_number) ?>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <strong>Fee Type:</strong><br>
                                    <span class="badge badge-secondary"><?= ucfirst($fee->fee_type) ?></span>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <strong>Fee Status:</strong><br>
                                    <span class="badge badge-success">Paid</span>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="row">
                        <div class="col-md-4 mb-2">
                            <?php if ($transaction->receipt_path): ?>
                                <a href="/<?= $transaction->receipt_path ?>" target="_blank" class="btn btn-outline-primary btn-block">
                                    <i class="fas fa-receipt"></i> View Receipt
                                </a>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-4 mb-2">
                            <button onclick="printReceipt()" class="btn btn-outline-secondary btn-block">
                                <i class="fas fa-print"></i> Print Receipt
                            </button>
                        </div>
                        <div class="col-md-4 mb-2">
                            <a href="/fees" class="btn btn-primary btn-block">
                                <i class="fas fa-arrow-left"></i> Back to Fees
                            </a>
                        </div>
                    </div>

                    <!-- Additional Actions -->
                    <div class="mt-4">
                        <p class="text-muted small">
                            <i class="fas fa-info-circle"></i>
                            A receipt has been sent to the registered email and phone number.
                            If you have any questions, please contact the school office.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function printReceipt() {
    <?php if ($transaction->receipt_path): ?>
        const receiptWindow = window.open('/<?= $transaction->receipt_path ?>', '_blank');
        receiptWindow.onload = function() {
            receiptWindow.print();
        };
    <?php else: ?>
        alert('Receipt not available for printing');
    <?php endif; ?>
}

// Auto-redirect after 30 seconds
setTimeout(function() {
    if (confirm('Would you like to return to the fees page?')) {
        window.location.href = '/fees';
    }
}, 30000);
</script>