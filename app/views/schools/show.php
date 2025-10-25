<?php
/**
 * School Details View
 * Display detailed information about a school
 */
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <?php if (isset($_GET['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?= htmlspecialchars($_GET['success']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2><?= htmlspecialchars($school->name) ?></h2>
                    <p class="text-muted mb-0">School Code: <span class="badge bg-secondary"><?= htmlspecialchars($school->code) ?></span></p>
                </div>
                <div>
                    <a href="/schools/<?= $school->id ?>/edit" class="btn btn-primary">
                        <i class="fas fa-edit"></i> Edit School
                    </a>
                    <a href="/schools" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Schools
                    </a>
                </div>
            </div>

            <div class="row">
                <!-- School Information -->
                <div class="col-md-8">
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0">School Information</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <table class="table table-borderless">
                                        <tr>
                                            <td><strong>Name:</strong></td>
                                            <td><?= htmlspecialchars($school->name) ?></td>
                                        </tr>
                                        <tr>
                                            <td><strong>Code:</strong></td>
                                            <td><span class="badge bg-secondary"><?= htmlspecialchars($school->code) ?></span></td>
                                        </tr>
                                        <tr>
                                            <td><strong>Email:</strong></td>
                                            <td>
                                                <?php if ($school->email): ?>
                                                    <a href="mailto:<?= htmlspecialchars($school->email) ?>">
                                                        <?= htmlspecialchars($school->email) ?>
                                                    </a>
                                                <?php else: ?>
                                                    <span class="text-muted">Not provided</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td><strong>Phone:</strong></td>
                                            <td>
                                                <?php if ($school->phone): ?>
                                                    <a href="tel:<?= htmlspecialchars($school->phone) ?>">
                                                        <?= htmlspecialchars($school->phone) ?>
                                                    </a>
                                                <?php else: ?>
                                                    <span class="text-muted">Not provided</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    </table>
                                </div>
                                <div class="col-md-6">
                                    <table class="table table-borderless">
                                        <tr>
                                            <td><strong>Created:</strong></td>
                                            <td><?= date('F j, Y', strtotime($school->created_at)) ?></td>
                                        </tr>
                                        <tr>
                                            <td><strong>Monthly Fee:</strong></td>
                                            <td>₹<?= number_format($school->monthly_fee, 2) ?></td>
                                        </tr>
                                        <tr>
                                            <td><strong>Next Billing:</strong></td>
                                            <td><?= date('F j, Y', strtotime($school->getNextBillingDate())) ?></td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                            
                            <?php if ($school->address): ?>
                                <div class="mt-3">
                                    <strong>Address:</strong>
                                    <p class="mb-0"><?= nl2br(htmlspecialchars($school->address)) ?></p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Status & Statistics -->
                <div class="col-md-4">
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0">Status & Statistics</h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label class="form-label">Subscription Status</label>
                                <div>
                                    <?php
                                    $statusClass = match($school->subscription_status) {
                                        'active' => 'bg-success',
                                        'suspended' => 'bg-warning',
                                        'expired' => 'bg-danger',
                                        default => 'bg-secondary'
                                    };
                                    ?>
                                    <span class="badge <?= $statusClass ?> fs-6">
                                        <?= $school->getSubscriptionStatusText() ?>
                                    </span>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Setup Fee</label>
                                <div>
                                    <?php if ($school->isSetupFeePaid()): ?>
                                        <span class="badge bg-success fs-6">Paid</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning fs-6">Pending</span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <hr>

                            <div class="row text-center">
                                <div class="col-6">
                                    <div class="border-end">
                                        <h4 class="text-primary mb-0"><?= $studentCount ?></h4>
                                        <small class="text-muted">Students</small>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <h4 class="text-info mb-0"><?= $teacherCount ?></h4>
                                    <small class="text-muted">Teachers</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Actions -->
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Quick Actions</h5>
                        </div>
                        <div class="card-body">
                            <div class="d-grid gap-2">
                                <?php if ($school->subscription_status === 'active'): ?>
                                    <button class="btn btn-warning btn-sm" onclick="suspendSchool(<?= $school->id ?>)">
                                        <i class="fas fa-pause"></i> Suspend Subscription
                                    </button>
                                <?php else: ?>
                                    <button class="btn btn-success btn-sm" onclick="activateSchool(<?= $school->id ?>)">
                                        <i class="fas fa-play"></i> Activate Subscription
                                    </button>
                                <?php endif; ?>
                                
                                <?php if (!$school->isSetupFeePaid()): ?>
                                    <button class="btn btn-info btn-sm" onclick="markSetupFeePaid(<?= $school->id ?>)">
                                        <i class="fas fa-dollar-sign"></i> Mark Setup Fee Paid
                                    </button>
                                <?php endif; ?>
                                
                                <a href="/schools/<?= $school->id ?>/config" class="btn btn-outline-primary btn-sm">
                                    <i class="fas fa-cog"></i> Configuration
                                </a>
                                
                                <a href="/admin/dashboard?school_id=<?= $school->id ?>" class="btn btn-outline-secondary btn-sm">
                                    <i class="fas fa-tachometer-alt"></i> View Dashboard
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function suspendSchool(schoolId) {
    if (confirm('Are you sure you want to suspend this school subscription?')) {
        fetch(`/schools/${schoolId}/suspend`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(error => {
            alert('Error: ' + error.message);
        });
    }
}

function activateSchool(schoolId) {
    if (confirm('Are you sure you want to activate this school subscription?')) {
        fetch(`/schools/${schoolId}/activate`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(error => {
            alert('Error: ' + error.message);
        });
    }
}

function markSetupFeePaid(schoolId) {
    if (confirm('Mark setup fee as paid for this school?')) {
        fetch(`/schools/${schoolId}/mark-setup-fee-paid`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(error => {
            alert('Error: ' + error.message);
        });
    }
}
</script>