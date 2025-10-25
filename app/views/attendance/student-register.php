<?php $this->layout('layouts/app', ['title' => 'Student Attendance Register']) ?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2>Student Attendance Register</h2>
                    <p class="text-muted mb-0">
                        Class: <strong><?= htmlspecialchars($class->name) ?></strong> | 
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
                    <button class="btn btn-primary" onclick="saveAllAttendance()">
                        <i class="fas fa-save"></i> Save All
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
                        <span class="badge bg-secondary">Not Marked</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Attendance Register -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <?php if (empty($register)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-users fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No students found in this class</h5>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>Roll No.</th>
                                        <th>Student Name</th>
                                        <th>Status</th>
                                        <th>Remarks</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($register as $index => $record): ?>
                                        <tr id="student-row-<?= $record['student']->id ?>">
                                            <td>
                                                <strong><?= $record['student']->roll_number ?: ($index + 1) ?></strong>
                                            </td>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <?php if ($record['student']->photo_path): ?>
                                                        <img src="/uploads/<?= $record['student']->photo_path ?>" 
                                                             alt="Photo" class="rounded-circle me-2" 
                                                             style="width: 32px; height: 32px; object-fit: cover;">
                                                    <?php else: ?>
                                                        <div class="bg-secondary rounded-circle me-2 d-flex align-items-center justify-content-center" 
                                                             style="width: 32px; height: 32px;">
                                                            <i class="fas fa-user text-white"></i>
                                                        </div>
                                                    <?php endif; ?>
                                                    <div>
                                                        <strong><?= htmlspecialchars($record['student']->first_name . ' ' . $record['student']->last_name) ?></strong>
                                                        <br>
                                                        <small class="text-muted"><?= htmlspecialchars($record['student']->admission_number) ?></small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?= $record['color_code'] ?>" id="status-badge-<?= $record['student']->id ?>">
                                                    <?= ucfirst(str_replace('_', ' ', $record['status'])) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <input type="text" 
                                                       class="form-control form-control-sm" 
                                                       id="remarks-<?= $record['student']->id ?>"
                                                       value="<?= htmlspecialchars($record['remarks'] ?: '') ?>"
                                                       placeholder="Optional remarks">
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm" role="group">
                                                    <button type="button" class="btn btn-outline-success" 
                                                            onclick="markAttendance(<?= $record['student']->id ?>, 'present')">
                                                        <i class="fas fa-check"></i>
                                                    </button>
                                                    <button type="button" class="btn btn-outline-danger" 
                                                            onclick="markAttendance(<?= $record['student']->id ?>, 'absent')">
                                                        <i class="fas fa-times"></i>
                                                    </button>
                                                    <button type="button" class="btn btn-outline-warning" 
                                                            onclick="markAttendance(<?= $record['student']->id ?>, 'leave')">
                                                        <i class="fas fa-calendar-times"></i>
                                                    </button>
                                                    <button type="button" class="btn btn-outline-info" 
                                                            onclick="markAttendance(<?= $record['student']->id ?>, 'late')">
                                                        <i class="fas fa-clock"></i>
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

<script>
const attendanceDate = '<?= $date ?>';
const classId = <?= $class->id ?>;

function markAttendance(studentId, status) {
    const remarks = document.getElementById(`remarks-${studentId}`).value;
    
    fetch('/attendance/mark-student', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
            student_id: studentId,
            date: attendanceDate,
            status: status,
            remarks: remarks
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Update status badge
            const badge = document.getElementById(`status-badge-${studentId}`);
            badge.className = `badge bg-${data.color_code}`;
            badge.textContent = status.charAt(0).toUpperCase() + status.slice(1);
            
            // Show success message
            showToast('Attendance marked successfully', 'success');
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
    if (!confirm('Mark all students as present?')) {
        return;
    }
    
    const attendanceData = [];
    const rows = document.querySelectorAll('[id^="student-row-"]');
    
    rows.forEach(row => {
        const studentId = row.id.replace('student-row-', '');
        const remarks = document.getElementById(`remarks-${studentId}`).value;
        
        attendanceData.push({
            student_id: parseInt(studentId),
            status: 'present',
            remarks: remarks
        });
    });
    
    bulkMarkAttendance(attendanceData);
}

function saveAllAttendance() {
    const attendanceData = [];
    const rows = document.querySelectorAll('[id^="student-row-"]');
    
    rows.forEach(row => {
        const studentId = row.id.replace('student-row-', '');
        const badge = document.getElementById(`status-badge-${studentId}`);
        const status = badge.textContent.toLowerCase();
        const remarks = document.getElementById(`remarks-${studentId}`).value;
        
        if (status !== 'not marked') {
            attendanceData.push({
                student_id: parseInt(studentId),
                status: status,
                remarks: remarks
            });
        }
    });
    
    if (attendanceData.length === 0) {
        showToast('No attendance data to save', 'warning');
        return;
    }
    
    bulkMarkAttendance(attendanceData);
}

function bulkMarkAttendance(attendanceData) {
    fetch('/attendance/bulk-mark-student', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
            attendance_data: attendanceData,
            date: attendanceDate
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast(data.message, 'success');
            // Refresh the page to show updated data
            setTimeout(() => {
                window.location.reload();
            }, 1500);
        } else {
            showToast(data.message || 'Error saving attendance', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('Error saving attendance', 'error');
    });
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