<?php $this->layout('layouts/app', ['title' => 'Staff Attendance Register']) ?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2>Staff Attendance Register</h2>
                    <p class="text-muted mb-0">
                        Date: <strong><?= date('d M Y', strtotime($date)) ?></strong>
                    </p>
                </div>
                <div class="d-flex gap-2">
                    <a href="/attendance" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Dashboard
                    </a>
                    <button class="btn btn-success" onclick="bulkMarkPresent()">
                        <i class="fas fa-check-double"></i> Mark All Present
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Legend -->
    <div class="row mb-3">
        <div class="col-12">
            <div class="card">
                <div class="card-body py-2">
                    <div class="d-flex flex-wrap gap-3">
                        <span class="badge bg-success">Present</span>
                        <span class="badge bg-danger">Absent</span>
                        <span class="badge bg-warning text-dark">Leave</span>
                        <span class="badge bg-info">Late</span>
                        <span class="badge bg-primary">Half Day</span>
                        <span class="badge bg-secondary">Not Marked</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Staff Attendance Register -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <?php if (empty($register)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-chalkboard-teacher fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No staff members found</h5>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>Staff Name</th>
                                        <th>Role</th>
                                        <th>Status</th>
                                        <th>Check In</th>
                                        <th>Check Out</th>
                                        <th>Remarks</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($register as $record): ?>
                                        <tr id="staff-row-<?= $record['staff']->id ?>">
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <div class="bg-primary rounded-circle me-2 d-flex align-items-center justify-content-center" 
                                                         style="width: 32px; height: 32px;">
                                                        <i class="fas fa-user text-white"></i>
                                                    </div>
                                                    <div>
                                                        <strong><?= htmlspecialchars($record['staff']->username) ?></strong>
                                                        <br>
                                                        <small class="text-muted"><?= htmlspecialchars($record['staff']->email) ?></small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?= $record['staff']->role === 'admin' ? 'danger' : 'info' ?>">
                                                    <?= ucfirst($record['staff']->role) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?= getStaffStatusColorCode($record['status']) ?>" 
                                                      id="status-badge-<?= $record['staff']->id ?>">
                                                    <?= ucfirst(str_replace('_', ' ', $record['status'])) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <input type="time" 
                                                       class="form-control form-control-sm" 
                                                       id="checkin-<?= $record['staff']->id ?>"
                                                       value="<?= $record['check_in_time'] ?: '' ?>"
                                                       style="width: 120px;">
                                            </td>
                                            <td>
                                                <input type="time" 
                                                       class="form-control form-control-sm" 
                                                       id="checkout-<?= $record['staff']->id ?>"
                                                       value="<?= $record['check_out_time'] ?: '' ?>"
                                                       style="width: 120px;">
                                            </td>
                                            <td>
                                                <input type="text" 
                                                       class="form-control form-control-sm" 
                                                       id="remarks-<?= $record['staff']->id ?>"
                                                       value="<?= htmlspecialchars($record['remarks'] ?: '') ?>"
                                                       placeholder="Optional remarks">
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm" role="group">
                                                    <button type="button" class="btn btn-outline-success" 
                                                            onclick="markStaffAttendance(<?= $record['staff']->id ?>, 'present')"
                                                            title="Present">
                                                        <i class="fas fa-check"></i>
                                                    </button>
                                                    <button type="button" class="btn btn-outline-danger" 
                                                            onclick="markStaffAttendance(<?= $record['staff']->id ?>, 'absent')"
                                                            title="Absent">
                                                        <i class="fas fa-times"></i>
                                                    </button>
                                                    <button type="button" class="btn btn-outline-warning" 
                                                            onclick="markStaffAttendance(<?= $record['staff']->id ?>, 'leave')"
                                                            title="Leave">
                                                        <i class="fas fa-calendar-times"></i>
                                                    </button>
                                                    <button type="button" class="btn btn-outline-info" 
                                                            onclick="markStaffAttendance(<?= $record['staff']->id ?>, 'late')"
                                                            title="Late">
                                                        <i class="fas fa-clock"></i>
                                                    </button>
                                                    <button type="button" class="btn btn-outline-primary" 
                                                            onclick="markStaffAttendance(<?= $record['staff']->id ?>, 'half_day')"
                                                            title="Half Day">
                                                        <i class="fas fa-adjust"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
function getStaffStatusColorCode($status) {
    $colors = [
        'present' => 'success',
        'absent' => 'danger',
        'leave' => 'warning',
        'late' => 'info',
        'half_day' => 'primary',
        'not_marked' => 'secondary'
    ];
    return $colors[$status] ?? 'secondary';
}
?>

<script>
const attendanceDate = '<?= $date ?>';

function markStaffAttendance(staffId, status) {
    const checkInTime = document.getElementById(`checkin-${staffId}`).value;
    const checkOutTime = document.getElementById(`checkout-${staffId}`).value;
    const remarks = document.getElementById(`remarks-${staffId}`).value;
    
    fetch('/attendance/mark-staff', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
            staff_id: staffId,
            date: attendanceDate,
            status: status,
            check_in_time: checkInTime,
            check_out_time: checkOutTime,
            remarks: remarks
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Update status badge
            const badge = document.getElementById(`status-badge-${staffId}`);
            badge.className = `badge bg-${getStatusColorCode(status)}`;
            badge.textContent = status.charAt(0).toUpperCase() + status.slice(1).replace('_', ' ');
            
            // Show success message
            showToast('Staff attendance marked successfully', 'success');
        } else {
            showToast(data.message || 'Error marking attendance', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('Error marking attendance', 'error');
    });
}

function bulkMarkPresent() {
    if (!confirm('Mark all staff as present?')) {
        return;
    }
    
    const rows = document.querySelectorAll('[id^="staff-row-"]');
    
    rows.forEach(row => {
        const staffId = row.id.replace('staff-row-', '');
        markStaffAttendance(parseInt(staffId), 'present');
    });
}

function getStatusColorCode(status) {
    const colors = {
        'present': 'success',
        'absent': 'danger',
        'leave': 'warning',
        'late': 'info',
        'half_day': 'primary',
        'not_marked': 'secondary'
    };
    return colors[status] || 'secondary';
}

function showToast(message, type) {
    // Simple toast notification
    const toast = document.createElement('div');
    toast.className = `alert alert-${type === 'success' ? 'success' : type === 'error' ? 'danger' : 'warning'} position-fixed`;
    toast.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
    toast.innerHTML = `
        <div class="d-flex align-items-center">
            <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'exclamation-triangle'} me-2"></i>
            ${message}
        </div>
    `;
    
    document.body.appendChild(toast);
    
    setTimeout(() => {
        toast.remove();
    }, 3000);
}
</script>