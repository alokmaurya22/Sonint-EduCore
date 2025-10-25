<?php
/**
 * School Edit Form
 * Edit existing school information
 */
?>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h4 class="mb-0">Edit School: <?= htmlspecialchars($school->name) ?></h4>
                </div>
                <div class="card-body">
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                <?php foreach ($errors as $error): ?>
                                    <li><?= htmlspecialchars($error) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="/schools/<?= $school->id ?>">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                        <input type="hidden" name="_method" value="PUT">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="name" class="form-label">School Name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="name" name="name" 
                                           value="<?= htmlspecialchars($school->name) ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="code" class="form-label">School Code <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="code" name="code" 
                                           value="<?= htmlspecialchars($school->code) ?>" required>
                                    <div class="form-text">Unique identifier for the school</div>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="email" class="form-label">School Email</label>
                                    <input type="email" class="form-control" id="email" name="email" 
                                           value="<?= htmlspecialchars($school->email ?? '') ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="phone" class="form-label">Phone Number</label>
                                    <input type="tel" class="form-control" id="phone" name="phone" 
                                           value="<?= htmlspecialchars($school->phone ?? '') ?>">
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="address" class="form-label">Address</label>
                            <textarea class="form-control" id="address" name="address" rows="3"><?= htmlspecialchars($school->address ?? '') ?></textarea>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="monthly_fee" class="form-label">Monthly Fee (₹)</label>
                                    <input type="number" class="form-control" id="monthly_fee" name="monthly_fee" 
                                           value="<?= htmlspecialchars($school->monthly_fee) ?>" 
                                           min="0" step="0.01">
                                    <div class="form-text">Monthly subscription fee for the school</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="subscription_status" class="form-label">Subscription Status</label>
                                    <select class="form-select" id="subscription_status" name="subscription_status">
                                        <option value="active" <?= $school->subscription_status === 'active' ? 'selected' : '' ?>>Active</option>
                                        <option value="suspended" <?= $school->subscription_status === 'suspended' ? 'selected' : '' ?>>Suspended</option>
                                        <option value="expired" <?= $school->subscription_status === 'expired' ? 'selected' : '' ?>>Expired</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="setup_fee_paid" name="setup_fee_paid" value="1"
                                       <?= $school->setup_fee_paid ? 'checked' : '' ?>>
                                <label class="form-check-label" for="setup_fee_paid">
                                    Setup fee has been paid
                                </label>
                            </div>
                        </div>

                        <div class="alert alert-info">
                            <h6>School Information</h6>
                            <ul class="mb-0">
                                <li><strong>Created:</strong> <?= date('F j, Y', strtotime($school->created_at)) ?></li>
                                <li><strong>Students:</strong> <?= $school->getStudentCount() ?></li>
                                <li><strong>Teachers:</strong> <?= $school->getTeacherCount() ?></li>
                                <li><strong>Next Billing:</strong> <?= date('F j, Y', strtotime($school->getNextBillingDate())) ?></li>
                            </ul>
                        </div>

                        <div class="d-flex justify-content-between">
                            <a href="/schools/<?= $school->id ?>" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Back to School
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Update School
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>