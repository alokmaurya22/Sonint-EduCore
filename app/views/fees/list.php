<?php $this->layout('layouts/app', ['title' => 'Fee Management']) ?>

<div class="container-fluid">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0 text-gray-800">Fee Management</h1>
        <div>
            <a href="/fees/create" class="btn btn-primary">
                <i class="fas fa-plus"></i> Create Fee
            </a>
            <a href="/fees/create-bulk" class="btn btn-info">
                <i class="fas fa-layer-group"></i> Bulk Create
            </a>
        </div>
    </div>

    <!-- Filters -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Filters</h6>
        </div>
        <div class="card-body">
            <form method="GET" action="/fees">
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <label for="student_id">Student</label>
                        <select name="student_id" id="student_id" class="form-control">
                            <option value="">All Students</option>
                            <?php foreach ($students as $student): ?>
                                <option value="<?= $student->id ?>" <?= ($filters['student_id'] ?? '') == $student->id ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($student->first_name . ' ' . $student->last_name) ?>
                                    (<?= htmlspecialchars($student->admission_number) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-2 mb-3">
                        <label for="fee_type">Fee Type</label>
                        <select name="fee_type" id="fee_type" class="form-control">
                            <option value="">All Types</option>
                            <option value="tuition" <?= ($filters['fee_type'] ?? '') == 'tuition' ? 'selected' : '' ?>>Tuition</option>
                            <option value="exam" <?= ($filters['fee_type'] ?? '') == 'exam' ? 'selected' : '' ?>>Exam</option>
                            <option value="transport" <?= ($filters['fee_type'] ?? '') == 'transport' ? 'selected' : '' ?>>Transport</option>
                            <option value="library" <?= ($filters['fee_type'] ?? '') == 'library' ? 'selected' : '' ?>>Library</option>
                            <option value="other" <?= ($filters['fee_type'] ?? '') == 'other' ? 'selected' : '' ?>>Other</option>
                        </select>
                    </div>
                    
                    <div class="col-md-2 mb-3">
                        <label for="status">Status</label>
                        <select name="status" id="status" class="form-control">
                            <option value="">All Status</option>
                            <option value="pending" <?= ($filters['status'] ?? '') == 'pending' ? 'selected' : '' ?>>Pending</option>
                            <option value="paid" <?= ($filters['status'] ?? '') == 'paid' ? 'selected' : '' ?>>Paid</option>
                            <option value="overdue" <?= ($filters['status'] ?? '') == 'overdue' ? 'selected' : '' ?>>Overdue</option>
                            <option value="waived" <?= ($filters['status'] ?? '') == 'waived' ? 'selected' : '' ?>>Waived</option>
                        </select>
                    </div>
                    
                    <div class="col-md-2 mb-3">
                        <label for="due_date_from">Due Date From</label>
                        <input type="date" name="due_date_from" id="due_date_from" class="form-control" 
                               value="<?= htmlspecialchars($filters['due_date_from'] ?? '') ?>">
                    </div>
                    
                    <div class="col-md-2 mb-3">
                        <label for="due_date_to">Due Date To</label>
                        <input type="date" name="due_date_to" id="due_date_to" class="form-control" 
                               value="<?= htmlspecialchars($filters['due_date_to'] ?? '') ?>">
                    </div>
                    
                    <div class="col-md-1 mb-3 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary btn-block">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Fees Table -->
    <div class="card shadow">
        <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold text-primary">
                Fees List 
                <span class="badge badge-secondary"><?= $fees['total'] ?? 0 ?> total</span>
            </h6>
            <div>
                <button class="btn btn-sm btn-outline-primary" onclick="exportFees()">
                    <i class="fas fa-download"></i> Export
                </button>
            </div>
        </div>
        <div class="card-body">
            <?php if (empty($fees['data'])): ?>
                <div class="text-center py-4">
                    <i class="fas fa-receipt fa-3x text-muted mb-3"></i>
                    <p class="text-muted">No fees found matching your criteria.</p>
                    <a href="/fees/create" class="btn btn-primary">Create First Fee</a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Fee Type</th>
                                <th>Amount</th>
                                <th>Due Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($fees['data'] as $fee): ?>
                                <?php $student = $fee->student(); ?>
                                <tr>
                                    <td>
                                        <?php if ($student): ?>
                                            <div>
                                                <strong><?= htmlspecialchars($student->first_name . ' ' . $student->last_name) ?></strong>
                                                <br>
                                                <small class="text-muted"><?= htmlspecialchars($student->admission_number) ?></small>
                                            </div>
                                        <?php else: ?>
                                            <span class="text-muted">Unknown Student</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge badge-info"><?= ucfirst($fee->fee_type) ?></span>
                                    </td>
                                    <td>
                                        <div>
                                            ₹<?= number_format($fee->amount, 2) ?>
                                            <?php if ($fee->calculatePenalty() > 0): ?>
                                                <br>
                                                <small class="text-danger">
                                                    +₹<?= number_format($fee->calculatePenalty(), 2) ?> penalty
                                                </small>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <?= date('M d, Y', strtotime($fee->due_date)) ?>
                                        <?php if ($fee->isOverdue()): ?>
                                            <br>
                                            <small class="text-danger">
                                                <?= $fee->getDaysOverdue() ?> days overdue
                                            </small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php
                                        $statusClass = match($fee->status) {
                                            'paid' => 'badge-success',
                                            'pending' => 'badge-warning',
                                            'overdue' => 'badge-danger',
                                            'waived' => 'badge-secondary',
                                            default => 'badge-secondary'
                                        };
                                        ?>
                                        <span class="badge <?= $statusClass ?>">
                                            <?= ucfirst($fee->status) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <a href="/fees/<?= $fee->id ?>" class="btn btn-sm btn-outline-primary" title="View Details">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <?php if (!$fee->isPaid()): ?>
                                                <a href="/fees/<?= $fee->id ?>/payment" class="btn btn-sm btn-success" title="Collect Payment">
                                                    <i class="fas fa-credit-card"></i>
                                                </a>
                                            <?php endif; ?>
                                            <div class="btn-group" role="group">
                                                <button type="button" class="btn btn-sm btn-outline-secondary dropdown-toggle" 
                                                        data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                                    <i class="fas fa-ellipsis-v"></i>
                                                </button>
                                                <div class="dropdown-menu">
                                                    <a class="dropdown-item" href="/fees/<?= $fee->id ?>/edit">
                                                        <i class="fas fa-edit"></i> Edit
                                                    </a>
                                                    <?php if (!$fee->isPaid()): ?>
                                                        <a class="dropdown-item" href="#" onclick="waiveFee(<?= $fee->id ?>)">
                                                            <i class="fas fa-times"></i> Waive Fee
                                                        </a>
                                                    <?php endif; ?>
                                                    <div class="dropdown-divider"></div>
                                                    <a class="dropdown-item text-danger" href="#" onclick="deleteFee(<?= $fee->id ?>)">
                                                        <i class="fas fa-trash"></i> Delete
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($fees['last_page'] > 1): ?>
                <nav aria-label="Fees pagination">
                    <ul class="pagination justify-content-center">
                        <?php if ($fees['current_page'] > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?= $fees['current_page'] - 1 ?>&<?= http_build_query($filters) ?>">Previous</a>
                            </li>
                        <?php endif; ?>
                        
                        <?php for ($i = max(1, $fees['current_page'] - 2); $i <= min($fees['last_page'], $fees['current_page'] + 2); $i++): ?>
                            <li class="page-item <?= $i == $fees['current_page'] ? 'active' : '' ?>">
                                <a class="page-link" href="?page=<?= $i ?>&<?= http_build_query($filters) ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>
                        
                        <?php if ($fees['current_page'] < $fees['last_page']): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?= $fees['current_page'] + 1 ?>&<?= http_build_query($filters) ?>">Next</a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function exportFees() {
    const params = new URLSearchParams(window.location.search);
    params.set('export', 'csv');
    window.location.href = '/fees/export?' + params.toString();
}

function waiveFee(feeId) {
    if (confirm('Are you sure you want to waive this fee? This action cannot be undone.')) {
        fetch(`/fees/${feeId}/waive`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Fee waived successfully');
                location.reload();
            } else {
                alert('Failed to waive fee: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred');
        });
    }
}

function deleteFee(feeId) {
    if (confirm('Are you sure you want to delete this fee? This action cannot be undone.')) {
        fetch(`/fees/${feeId}`, {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Fee deleted successfully');
                location.reload();
            } else {
                alert('Failed to delete fee: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred');
        });
    }
}
</script>