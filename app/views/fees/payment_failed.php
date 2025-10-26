<?php $this->layout('layouts/app', ['title' => 'Payment Failed']) ?>

<div class="container-fluid">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow">
                <div class="card-body text-center py-5">
                    <!-- Error Icon -->
                    <div class="mb-4">
                        <i class="fas fa-times-circle fa-5x text-danger"></i>
                    </div>
                    
                    <!-- Error Message -->
                    <h2 class="text-danger mb-3">Payment Failed!</h2>
                    <p class="lead text-muted mb-4">
                        Unfortunately, your payment could not be processed. Please try again or contact support.
                    </p>

                    <!-- Transaction Details -->
                    <div class="card bg-light mb-4">
                        <div class="card-body">
                            <h5 class="card-title text-danger mb-3">Transaction Details</h5>
                            
                            <div class="row text-left">
                                <div class="col-md-6 mb-3">
                                    <strong>Transaction ID:</strong><br>
                                    <code><?= htmlspecialchars($transaction->transaction_id) ?></code>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <strong>Attempted Amount:</strong><br>
                                    <span class="h5">₹<?= number_format($transaction->amount, 2) ?></span>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <strong>Payment Method:</strong><br>
                                    <span class="badge badge-info"><?= ucfirst($transaction->payment_method) ?></span>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <strong>Attempt Date:</strong><br>
                                    <?= date('M d, Y H:i:s', strtotime($transaction->created_at)) ?>
                                </div>
                                <div class="col-12 mb-3">
                                    <strong>Status:</strong><br>
                                    <span class="badge badge-danger">Failed</span>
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
                                    <span class="badge badge-warning">Pending</span>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Possible Reasons -->
                    <div class="alert alert-warning text-left mb-4">
                        <h6 class="alert-heading">
                            <i class="fas fa-exclamation-triangle"></i> Possible Reasons for Failure:
                        </h6>
                        <ul class="mb-0">
                            <li>Insufficient funds in your account</li>
                            <li>Network connectivity issues</li>
                            <li>Payment gateway timeout</li>
                            <li>Incorrect payment details</li>
                            <li>Bank server maintenance</li>
                        </ul>
                    </div>

                    <!-- Action Buttons -->
                    <div class="row">
                        <div class="col-md-4 mb-2">
                            <a href="/fees/<?= $fee->id ?>/payment" class="btn btn-success btn-block">
                                <i class="fas fa-redo"></i> Try Again
                            </a>
                        </div>
                        <div class="col-md-4 mb-2">
                            <a href="/fees/<?= $fee->id ?>" class="btn btn-outline-primary btn-block">
                                <i class="fas fa-eye"></i> View Fee Details
                            </a>
                        </div>
                        <div class="col-md-4 mb-2">
                            <a href="/fees" class="btn btn-outline-secondary btn-block">
                                <i class="fas fa-arrow-left"></i> Back to Fees
                            </a>
                        </div>
                    </div>

                    <!-- Support Information -->
                    <div class="mt-4">
                        <div class="card border-info">
                            <div class="card-body">
                                <h6 class="card-title text-info">
                                    <i class="fas fa-headset"></i> Need Help?
                                </h6>
                                <p class="card-text small text-muted mb-2">
                                    If you continue to experience issues, please contact our support team:
                                </p>
                                <div class="row text-center">
                                    <div class="col-md-6">
                                        <strong>Phone:</strong><br>
                                        <a href="tel:+911234567890" class="text-info">+91 12345 67890</a>
                                    </div>
                                    <div class="col-md-6">
                                        <strong>Email:</strong><br>
                                        <a href="mailto:support@school.com" class="text-info">support@school.com</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Alternative Payment Methods -->
                    <div class="mt-4">
                        <p class="text-muted small">
                            <i class="fas fa-lightbulb"></i>
                            <strong>Tip:</strong> You can also make cash payments at the school office during working hours.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Auto-redirect after 60 seconds
setTimeout(function() {
    if (confirm('Would you like to try the payment again?')) {
        window.location.href = '/fees/<?= $fee->id ?>/payment';
    }
}, 60000);
</script>