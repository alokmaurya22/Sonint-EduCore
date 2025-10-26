<?php $this->layout('layouts/app', ['title' => 'Fee Payment']) ?>

<div class="container-fluid">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0 text-gray-800">Fee Payment</h1>
        <a href="/fees/<?= $fee->id ?>" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to Fee Details
        </a>
    </div>

    <div class="row">
        <!-- Fee Details -->
        <div class="col-lg-6 mb-4">
            <div class="card shadow">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Fee Details</h6>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-sm-4"><strong>Student:</strong></div>
                        <div class="col-sm-8"><?= htmlspecialchars($student->first_name . ' ' . $student->last_name) ?></div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-sm-4"><strong>Admission No:</strong></div>
                        <div class="col-sm-8"><?= htmlspecialchars($student->admission_number) ?></div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-sm-4"><strong>Fee Type:</strong></div>
                        <div class="col-sm-8">
                            <span class="badge badge-info"><?= ucfirst($fee->fee_type) ?></span>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-sm-4"><strong>Description:</strong></div>
                        <div class="col-sm-8"><?= htmlspecialchars($fee->description ?? 'N/A') ?></div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-sm-4"><strong>Due Date:</strong></div>
                        <div class="col-sm-8">
                            <?= date('M d, Y', strtotime($fee->due_date)) ?>
                            <?php if ($fee->isOverdue()): ?>
                                <span class="badge badge-danger ml-2">Overdue</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <hr>
                    
                    <!-- Amount Breakdown -->
                    <div class="row mb-2">
                        <div class="col-sm-6"><strong>Original Amount:</strong></div>
                        <div class="col-sm-6 text-right">₹<?= number_format($fee->amount, 2) ?></div>
                    </div>
                    
                    <?php if ($fee->calculatePenalty() > 0): ?>
                    <div class="row mb-2">
                        <div class="col-sm-6"><strong>Penalty (<?= $fee->getDaysOverdue() ?> days):</strong></div>
                        <div class="col-sm-6 text-right text-danger">₹<?= number_format($fee->calculatePenalty(), 2) ?></div>
                    </div>
                    <?php endif; ?>
                    
                    <div class="row mb-3">
                        <div class="col-sm-6"><strong>Total Amount:</strong></div>
                        <div class="col-sm-6 text-right">
                            <h5 class="text-primary">₹<?= number_format($net_amount, 2) ?></h5>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Payment Form -->
        <div class="col-lg-6 mb-4">
            <div class="card shadow">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Payment Options</h6>
                </div>
                <div class="card-body">
                    <form id="paymentForm">
                        <input type="hidden" name="fee_id" value="<?= $fee->id ?>">
                        <input type="hidden" name="amount" value="<?= $net_amount ?>">
                        
                        <!-- Payment Method Selection -->
                        <div class="form-group">
                            <label class="form-label"><strong>Select Payment Method:</strong></label>
                            
                            <!-- Cash Payment -->
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="radio" name="payment_method" id="cash" value="cash" checked>
                                <label class="form-check-label" for="cash">
                                    <i class="fas fa-money-bill-wave text-success"></i>
                                    Cash Payment
                                </label>
                            </div>
                            
                            <!-- Online Payment Options -->
                            <?php foreach ($available_gateways as $gateway => $info): ?>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="radio" name="payment_method" id="<?= $gateway ?>" value="<?= $gateway ?>">
                                <label class="form-check-label" for="<?= $gateway ?>">
                                    <i class="fas fa-credit-card text-primary"></i>
                                    <?= $info['name'] ?>
                                    <small class="text-muted d-block"><?= $info['description'] ?></small>
                                </label>
                            </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Cash Payment Fields -->
                        <div id="cashFields" class="payment-fields">
                            <div class="form-group">
                                <label for="cash_amount">Amount Received</label>
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text">₹</span>
                                    </div>
                                    <input type="number" class="form-control" id="cash_amount" name="cash_amount" 
                                           value="<?= $net_amount ?>" min="<?= $net_amount ?>" step="0.01">
                                </div>
                            </div>
                        </div>

                        <!-- Online Payment Fields -->
                        <div id="onlineFields" class="payment-fields" style="display: none;">
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle"></i>
                                You will be redirected to the payment gateway to complete the transaction.
                            </div>
                        </div>

                        <!-- Notification Options -->
                        <div class="form-group">
                            <label class="form-label"><strong>Send Receipt:</strong></label>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="send_email" id="send_email" checked>
                                <label class="form-check-label" for="send_email">
                                    Email to <?= htmlspecialchars($student->guardian_email ?? 'Guardian') ?>
                                </label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="send_sms" id="send_sms" checked>
                                <label class="form-check-label" for="send_sms">
                                    SMS to <?= htmlspecialchars($student->guardian_phone ?? 'Guardian') ?>
                                </label>
                            </div>
                        </div>

                        <!-- Submit Button -->
                        <div class="form-group">
                            <button type="submit" class="btn btn-primary btn-block" id="submitBtn">
                                <i class="fas fa-credit-card"></i>
                                Process Payment
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Payment Processing Modal -->
<div class="modal fade" id="processingModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-body text-center py-4">
                <div class="spinner-border text-primary mb-3" role="status">
                    <span class="sr-only">Loading...</span>
                </div>
                <h5>Processing Payment...</h5>
                <p class="text-muted">Please wait while we process your payment.</p>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const paymentForm = document.getElementById('paymentForm');
    const paymentMethods = document.querySelectorAll('input[name="payment_method"]');
    const cashFields = document.getElementById('cashFields');
    const onlineFields = document.getElementById('onlineFields');
    const submitBtn = document.getElementById('submitBtn');

    // Handle payment method change
    paymentMethods.forEach(method => {
        method.addEventListener('change', function() {
            if (this.value === 'cash') {
                cashFields.style.display = 'block';
                onlineFields.style.display = 'none';
                submitBtn.innerHTML = '<i class="fas fa-money-bill-wave"></i> Process Cash Payment';
            } else {
                cashFields.style.display = 'none';
                onlineFields.style.display = 'block';
                submitBtn.innerHTML = '<i class="fas fa-credit-card"></i> Proceed to Payment Gateway';
            }
        });
    });

    // Handle form submission
    paymentForm.addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        const paymentMethod = formData.get('payment_method');
        
        // Show processing modal
        $('#processingModal').modal('show');
        
        // Disable submit button
        submitBtn.disabled = true;
        
        fetch('/fees/<?= $fee->id ?>/process-payment', {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json())
        .then(data => {
            $('#processingModal').modal('hide');
            
            if (data.success) {
                if (paymentMethod === 'cash') {
                    // Cash payment completed
                    alert('Payment processed successfully!');
                    window.location.href = '/fees/payment-success/' + data.transaction.transaction_id;
                } else {
                    // Redirect to payment gateway
                    if (data.payment_data.payment_url) {
                        window.location.href = data.payment_data.payment_url;
                    } else {
                        alert('Payment initiated. Please complete the payment.');
                    }
                }
            } else {
                alert('Payment failed: ' + data.message);
                submitBtn.disabled = false;
            }
        })
        .catch(error => {
            $('#processingModal').modal('hide');
            console.error('Error:', error);
            alert('An error occurred while processing payment');
            submitBtn.disabled = false;
        });
    });
});
</script>