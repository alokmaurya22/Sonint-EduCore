<?php
/**
 * Schools Index View
 * Display list of all schools for super admin
 */
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>School Management</h2>
                <a href="/schools/create" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Register New School
                </a>
            </div>

            <?php if (isset($_GET['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?= htmlspecialchars($_GET['success']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th>ID</th>
                                    <th>School Name</th>
                                    <th>Code</th>
                                    <th>Contact</th>
                                    <th>Subscription</th>
                                    <th>Setup Fee</th>
                                    <th>Students</th>
                                    <th>Teachers</th>
                                    <th>Created</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($schools)): ?>
                                    <tr>
                                        <td colspan="10" class="text-center py-4">
                                            <div class="text-muted">
                                                <i class="fas fa-school fa-3x mb-3"></i>
                                                <p>No schools registered yet.</p>
                                                <a href="/schools/create" class="btn btn-primary">Register First School</a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($schools as $school): ?>
                                        <tr>
                                            <td><?= $school->id ?></td>
                                            <td>
                                                <strong><?= htmlspecialchars($school->name) ?></strong>
                                                <?php if ($school->email): ?>
                                                    <br><small class="text-muted"><?= htmlspecialchars($school->email) ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-secondary"><?= htmlspecialchars($school->code) ?></span>
                                            </td>
                                            <td>
                                                <?php if ($school->phone): ?>
                                                    <i class="fas fa-phone"></i> <?= htmlspecialchars($school->phone) ?>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php
                                                $statusClass = match($school->subscription_status) {
                                                    'active' => 'bg-success',
                                                    'suspended' => 'bg-warning',
                                                    'expired' => 'bg-danger',
                                                    default => 'bg-secondary'
                                                };
                                                ?>
                                                <span class="badge <?= $statusClass ?>">
                                                    <?= $school->getSubscriptionStatusText() ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($school->isSetupFeePaid()): ?>
                                                    <span class="badge bg-success">Paid</span>
                                                <?php else: ?>
                                                    <span class="badge bg-warning">Pending</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-info"><?= $school->getStudentCount() ?></span>
                                            </td>
                                            <td>
                                                <span class="badge bg-info"><?= $school->getTeacherCount() ?></span>
                                            </td>
                                            <td>
                                                <small class="text-muted">
                                                    <?= date('M j, Y', strtotime($school->created_at)) ?>
                                                </small>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm" role="group">
                                                    <a href="/schools/<?= $school->id ?>" class="btn btn-outline-primary" title="View">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    <a href="/schools/<?= $school->id ?>/edit" class="btn btn-outline-secondary" title="Edit">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    
                                                    <?php if ($school->subscription_status === 'active'): ?>
                                                        <button class="btn btn-outline-warning" onclick="suspendSchool(<?= $school->id ?>)" title="Suspend">
                                                            <i class="fas fa-pause"></i>
                                                        </button>
                                                    <?php else: ?>
                                                        <button class="btn btn-outline-success" onclick="activateSchool(<?= $school->id ?>)" title="Activate">
                                                            <i class="fas fa-play"></i>
                                                        </button>
                                                    <?php endif; ?>
                                                    
                                                    <?php if (!$school->isSetupFeePaid()): ?>
                                                        <button class="btn btn-outline-info" onclick="markSetupFeePaid(<?= $school->id ?>)" title="Mark Setup Fee Paid">
                                                            <i class="fas fa-dollar-sign"></i>
                                                        </button>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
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