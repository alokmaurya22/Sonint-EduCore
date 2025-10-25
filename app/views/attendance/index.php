<?php $this->layout('layouts/app', ['title' => 'Attendance Dashboard']) ?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>Attendance Dashboard</h2>
                <div class="d-flex gap-2">
                    <input type="date" id="attendanceDate" class="form-control" value="<?= $selectedDate ?>" style="width: auto;">
                    <button class="btn btn-primary" onclick="refreshDashboard()">
                        <i class="fas fa-sync-alt"></i> Refresh
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="card border-primary">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="fas fa-users"></i> Student Attendance Summary</h5>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-6 col-md-3">
                            <div class="mb-2">
                                <h4 class="text-primary"><?= $studentSummary['total_students'] ?></h4>
                                <small class="text-muted">Total Students</small>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="mb-2">
                                <h4 class="text-success"><?= $studentSummary['present'] ?></h4>
                                <small class="text-muted">Present</small>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="mb-2">
                                <h4 class="text-danger"><?= $studentSummary['absent'] ?></h4>
                                <small class="text-muted">Absent</small>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="mb-2">
                                <h4 class="text-info"><?= $studentSummary['attendance_percentage'] ?>%</h4>
                                <small class="text-muted">Attendance %</small>
                            </div>
                        </div>
                    </div>
                    <div class="progress mt-3">
                        <div class="progress-bar bg-success" style="width: <?= $studentSummary['attendance_percentage'] ?>%"></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card border-info">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0"><i class="fas fa-chalkboard-teacher"></i> Staff Attendance Summary</h5>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-6 col-md-3">
                            <div class="mb-2">
                                <h4 class="text-primary"><?= $staffSummary['total_staff'] ?></h4>
                                <small class="text-muted">Total Staff</small>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="mb-2">
                                <h4 class="text-success"><?= $staffSummary['present'] ?></h4>
                                <small class="text-muted">Present</small>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="mb-2">
                                <h4 class="text-danger"><?= $staffSummary['absent'] ?></h4>
                                <small class="text-muted">Absent</small>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="mb-2">
                                <h4 class="text-info"><?= $staffSummary['attendance_percentage'] ?>%</h4>
                                <small class="text-muted">Attendance %</small>
                            </div>
                        </div>
                    </div>
                    <div class="progress mt-3">
                        <div class="progress-bar bg-success" style="width: <?= $staffSummary['attendance_percentage'] ?>%"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="row">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Student Attendance</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label for="classSelect" class="form-label">Select Class</label>
                        <select id="classSelect" class="form-select">
                            <option value="">Choose a class...</option>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?= $class->id ?>"><?= htmlspecialchars($class->name) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button class="btn btn-primary w-100" onclick="openStudentRegister()">
                        <i class="fas fa-clipboard-list"></i> Open Student Register
                    </button>
                </div>
            </div>
        </div>

        <?php if (in_array(auth()->user()->role, ['admin'])): ?>
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Staff Attendance</h5>
                </div>
                <div class="card-body">
                    <p class="text-muted">Mark attendance for teaching and administrative staff.</p>
                    <button class="btn btn-info w-100" onclick="openStaffRegister()">
                        <i class="fas fa-users-cog"></i> Open Staff Register
                    </button>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
function refreshDashboard() {
    const date = document.getElementById('attendanceDate').value;
    window.location.href = `/attendance?date=${date}`;
}

function openStudentRegister() {
    const classId = document.getElementById('classSelect').value;
    const date = document.getElementById('attendanceDate').value;
    
    if (!classId) {
        alert('Please select a class first');
        return;
    }
    
    window.location.href = `/attendance/student-register?class_id=${classId}&date=${date}`;
}

function openStaffRegister() {
    const date = document.getElementById('attendanceDate').value;
    window.location.href = `/attendance/staff-register?date=${date}`;
}

// Auto-refresh dashboard when date changes
document.getElementById('attendanceDate').addEventListener('change', refreshDashboard);
</script>