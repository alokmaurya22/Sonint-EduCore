<?php
/**
 * School Registration Form
 * Create new school in the multi-tenant system
 */
?>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h4 class="mb-0">Register New School</h4>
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

                    <form method="POST" action="/schools">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="name" class="form-label">School Name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="name" name="name" 
                                           value="<?= htmlspecialchars($old['name'] ?? '') ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="code" class="form-label">School Code</label>
                                    <input type="text" class="form-control" id="code" name="code" 
                                           value="<?= htmlspecialchars($old['code'] ?? '') ?>"
                                           placeholder="Leave blank to auto-generate">
                                    <div class="form-text">Unique identifier for the school (auto-generated if empty)</div>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="email" class="form-label">School Email</label>
                                    <input type="email" class="form-control" id="email" name="email" 
                                           value="<?= htmlspecialchars($old['email'] ?? '') ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="phone" class="form-label">Phone Number</label>
                                    <input type="tel" class="form-control" id="phone" name="phone" 
                                           value="<?= htmlspecialchars($old['phone'] ?? '') ?>">
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="address" class="form-label">Address</label>
                            <textarea class="form-control" id="address" name="address" rows="3"><?= htmlspecialchars($old['address'] ?? '') ?></textarea>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="monthly_fee" class="form-label">Monthly Fee (₹)</label>
                                    <input type="number" class="form-control" id="monthly_fee" name="monthly_fee" 
                                           value="<?= htmlspecialchars($old['monthly_fee'] ?? '500') ?>" 
                                           min="0" step="0.01">
                                    <div class="form-text">Monthly subscription fee for the school</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="subscription_status" class="form-label">Initial Status</label>
                                    <select class="form-select" id="subscription_status" name="subscription_status">
                                        <option value="active" <?= ($old['subscription_status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
                                        <option value="suspended" <?= ($old['subscription_status'] ?? '') === 'suspended' ? 'selected' : '' ?>>Suspended</option>
                                        <option value="expired" <?= ($old['subscription_status'] ?? '') === 'expired' ? 'selected' : '' ?>>Expired</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <hr>
                        <h5>Default Admin Account</h5>
                        <p class="text-muted">A default admin account will be created for this school.</p>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="admin_email" class="form-label">Admin Email</label>
                                    <input type="email" class="form-control" id="admin_email" name="admin_email" 
                                           value="<?= htmlspecialchars($old['admin_email'] ?? $old['email'] ?? '') ?>">
                                    <div class="form-text">Will use school email if not provided</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="admin_password" class="form-label">Admin Password</label>
                                    <input type="password" class="form-control" id="admin_password" name="admin_password" 
                                           value="<?= htmlspecialchars($old['admin_password'] ?? 'admin123') ?>">
                                    <div class="form-text">Default: admin123</div>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="setup_fee_paid" name="setup_fee_paid" value="1"
                                       <?= !empty($old['setup_fee_paid']) ? 'checked' : '' ?>>
                                <label class="form-check-label" for="setup_fee_paid">
                                    Setup fee has been paid
                                </label>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between">
                            <a href="/schools" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Back to Schools
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Register School
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Auto-generate school code from name
document.getElementById('name').addEventListener('input', function() {
    const codeField = document.getElementById('code');
    if (!codeField.value) {
        const name = this.value;
        const code = name.replace(/[^A-Za-z0-9]/g, '').substring(0, 6).toUpperCase();
        codeField.value = code;
    }
});

// Auto-fill admin email from school email
document.getElementById('email').addEventListener('input', function() {
    const adminEmailField = document.getElementById('admin_email');
    if (!adminEmailField.value) {
        adminEmailField.value = this.value;
    }
});
</script>