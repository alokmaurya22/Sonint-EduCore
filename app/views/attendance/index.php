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
    <div class="row mb-4">
        <div class="col-md-4">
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

        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">CSV Upload</h5>
                </div>
                <div class="card-body">
                    <p class="text-muted small">Upload attendance data in bulk using CSV file.</p>
                    <button class="btn btn-success w-100" onclick="showCsvUploadModal()">
                        <i class="fas fa-upload"></i> Upload CSV
                    </button>
                    <div class="mt-2">
                        <a href="#" onclick="downloadCsvTemplate()" class="text-decoration-none small">
                            <i class="fas fa-download"></i> Download Template
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <?php if (in_array(auth()->user()->role, ['admin'])): ?>
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Staff Attendance</h5>
                </div>
                <div class="card-body">
                    <p class="text-muted small">Mark attendance for teaching and administrative staff.</p>
                    <button class="btn btn-info w-100" onclick="openStaffRegister()">
                        <i class="fas fa-users-cog"></i> Open Staff Register
                    </button>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Analytics and Charts -->
    <div class="row mb-4">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Attendance Trends</h5>
                    <div class="d-flex gap-2">
                        <select id="periodSelect" class="form-select form-select-sm" style="width: auto;" onchange="loadAnalytics()">
                            <option value="week">Last 7 Days</option>
                            <option value="month">Last 30 Days</option>
                            <option value="year">Last Year</option>
                        </select>
                        <select id="analyticsClassSelect" class="form-select form-select-sm" style="width: auto;" onchange="loadAnalytics()">
                            <option value="">All Classes</option>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?= $class->id ?>"><?= htmlspecialchars($class->name) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="card-body">
                    <canvas id="attendanceTrendChart" height="100"></canvas>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Status Distribution</h5>
                </div>
                <div class="card-body">
                    <canvas id="statusDistributionChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Reports and Analytics -->
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Monthly Reports</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label for="reportMonth" class="form-label">Select Month</label>
                        <input type="month" id="reportMonth" class="form-control" value="<?= date('Y-m') ?>">
                    </div>
                    <div class="mb-3">
                        <label for="reportClassSelect" class="form-label">Class (Optional)</label>
                        <select id="reportClassSelect" class="form-select">
                            <option value="">All Classes</option>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?= $class->id ?>"><?= htmlspecialchars($class->name) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button class="btn btn-primary w-100" onclick="viewMonthlyReport()">
                        <i class="fas fa-calendar-alt"></i> View Monthly Report
                    </button>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Detailed Analytics</h5>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-6">
                            <label for="analyticsStartDate" class="form-label">Start Date</label>
                            <input type="date" id="analyticsStartDate" class="form-control" value="<?= date('Y-m-01') ?>">
                        </div>
                        <div class="col-6">
                            <label for="analyticsEndDate" class="form-label">End Date</label>
                            <input type="date" id="analyticsEndDate" class="form-control" value="<?= date('Y-m-d') ?>">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="analyticsClassSelect2" class="form-label">Class (Optional)</label>
                        <select id="analyticsClassSelect2" class="form-select">
                            <option value="">All Classes</option>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?= $class->id ?>"><?= htmlspecialchars($class->name) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button class="btn btn-info w-100" onclick="viewDetailedAnalytics()">
                        <i class="fas fa-chart-line"></i> View Analytics
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Export and Reports -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Export Reports</h5>
                    <div class="d-flex gap-2">
                        <select id="reportTypeSelect" class="form-select form-select-sm" style="width: auto;">
                            <option value="detailed">Detailed Report</option>
                            <option value="summary">Summary Report</option>
                            <option value="monthly">Monthly Calendar</option>
                        </select>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <label for="exportStartDate" class="form-label">Start Date</label>
                            <input type="date" id="exportStartDate" class="form-control" value="<?= date('Y-m-01') ?>">
                        </div>
                        <div class="col-md-3">
                            <label for="exportEndDate" class="form-label">End Date</label>
                            <input type="date" id="exportEndDate" class="form-control" value="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="col-md-3">
                            <label for="exportClassSelect" class="form-label">Class (Optional)</label>
                            <select id="exportClassSelect" class="form-select">
                                <option value="">All Classes</option>
                                <?php foreach ($classes as $class): ?>
                                    <option value="<?= $class->id ?>"><?= htmlspecialchars($class->name) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">&nbsp;</label>
                            <div class="d-flex gap-2">
                                <button class="btn btn-outline-primary" onclick="exportReport('csv')">
                                    <i class="fas fa-file-csv"></i> CSV
                                </button>
                                <button class="btn btn-outline-danger" onclick="exportReport('pdf')" disabled>
                                    <i class="fas fa-file-pdf"></i> PDF
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- CSV Upload Modal -->
<div class="modal fade" id="csvUploadModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Upload Attendance CSV</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="csvDate" class="form-label">Attendance Date</label>
                    <input type="date" id="csvDate" class="form-control" value="<?= $selectedDate ?>">
                </div>
                <div class="mb-3">
                    <label for="csvFile" class="form-label">CSV File</label>
                    <input type="file" id="csvFile" class="form-control" accept=".csv">
                    <div class="form-text">
                        File should contain columns: admission_number, status, remarks (optional)
                    </div>
                </div>
                <div class="alert alert-info">
                    <strong>CSV Format:</strong><br>
                    • Column 1: admission_number<br>
                    • Column 2: status (present, absent, leave, late)<br>
                    • Column 3: remarks (optional)
                </div>
                <div id="uploadProgress" class="d-none">
                    <div class="progress mb-2">
                        <div class="progress-bar" role="progressbar" style="width: 0%"></div>
                    </div>
                    <div id="uploadStatus"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="uploadCsv()">Upload</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
let attendanceTrendChart = null;
let statusDistributionChart = null;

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

function showCsvUploadModal() {
    const modal = new bootstrap.Modal(document.getElementById('csvUploadModal'));
    modal.show();
}

function downloadCsvTemplate() {
    const csvContent = "admission_number,status,remarks\nSTU001,present,\nSTU002,absent,Sick leave\nSTU003,late,Traffic";
    const blob = new Blob([csvContent], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'attendance_template.csv';
    a.click();
    window.URL.revokeObjectURL(url);
}

function uploadCsv() {
    const fileInput = document.getElementById('csvFile');
    const dateInput = document.getElementById('csvDate');
    
    if (!fileInput.files[0]) {
        alert('Please select a CSV file');
        return;
    }
    
    if (!dateInput.value) {
        alert('Please select a date');
        return;
    }
    
    const formData = new FormData();
    formData.append('csv_file', fileInput.files[0]);
    formData.append('date', dateInput.value);
    
    const progressDiv = document.getElementById('uploadProgress');
    const statusDiv = document.getElementById('uploadStatus');
    
    progressDiv.classList.remove('d-none');
    statusDiv.innerHTML = 'Uploading...';
    
    fetch('/attendance/upload-csv', {
        method: 'POST',
        body: formData,
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const results = data.results;
            statusDiv.innerHTML = `
                <div class="alert alert-success">
                    <strong>Upload Complete!</strong><br>
                    Total rows: ${results.total_rows}<br>
                    Successful: ${results.successful}<br>
                    Failed: ${results.failed}
                </div>
                ${results.errors.length > 0 ? `
                    <div class="alert alert-warning">
                        <strong>Errors:</strong><br>
                        ${results.errors.slice(0, 5).join('<br>')}
                        ${results.errors.length > 5 ? '<br>... and ' + (results.errors.length - 5) + ' more' : ''}
                    </div>
                ` : ''}
            `;
            
            setTimeout(() => {
                window.location.reload();
            }, 3000);
        } else {
            statusDiv.innerHTML = `<div class="alert alert-danger">${data.message}</div>`;
        }
    })
    .catch(error => {
        console.error('Error:', error);
        statusDiv.innerHTML = '<div class="alert alert-danger">Upload failed. Please try again.</div>';
    });
}

function loadAnalytics() {
    const period = document.getElementById('periodSelect').value;
    const classId = document.getElementById('analyticsClassSelect').value;
    
    const params = new URLSearchParams({ period });
    if (classId) params.append('class_id', classId);
    
    fetch(`/attendance/analytics?${params}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                updateCharts(data);
            }
        })
        .catch(error => console.error('Error loading analytics:', error));
}

function updateCharts(data) {
    // Update trend chart
    const trendCtx = document.getElementById('attendanceTrendChart').getContext('2d');
    
    if (attendanceTrendChart) {
        attendanceTrendChart.destroy();
    }
    
    attendanceTrendChart = new Chart(trendCtx, {
        type: 'line',
        data: {
            labels: data.trends.map(t => new Date(t.date).toLocaleDateString()),
            datasets: [{
                label: 'Attendance %',
                data: data.trends.map(t => t.percentage),
                borderColor: '#004aad',
                backgroundColor: 'rgba(0, 74, 173, 0.1)',
                tension: 0.4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    max: 100,
                    ticks: {
                        callback: function(value) {
                            return value + '%';
                        }
                    }
                }
            }
        }
    });
    
    // Update distribution chart
    const distCtx = document.getElementById('statusDistributionChart').getContext('2d');
    
    if (statusDistributionChart) {
        statusDistributionChart.destroy();
    }
    
    statusDistributionChart = new Chart(distCtx, {
        type: 'doughnut',
        data: {
            labels: ['Present', 'Absent', 'Leave', 'Late'],
            datasets: [{
                data: [
                    data.distribution.present.count,
                    data.distribution.absent.count,
                    data.distribution.leave.count,
                    data.distribution.late.count
                ],
                backgroundColor: ['#28a745', '#dc3545', '#ffc107', '#17a2b8']
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
}

function viewMonthlyReport() {
    const month = document.getElementById('reportMonth').value;
    const classId = document.getElementById('reportClassSelect').value;
    
    if (!month) {
        alert('Please select a month');
        return;
    }
    
    const params = new URLSearchParams({ month });
    if (classId) params.append('class_id', classId);
    
    window.location.href = `/attendance/monthly-report?${params}`;
}

function viewDetailedAnalytics() {
    const startDate = document.getElementById('analyticsStartDate').value;
    const endDate = document.getElementById('analyticsEndDate').value;
    const classId = document.getElementById('analyticsClassSelect2').value;
    
    if (!startDate || !endDate) {
        alert('Please select start and end dates');
        return;
    }
    
    const params = new URLSearchParams({
        start_date: startDate,
        end_date: endDate
    });
    
    if (classId) params.append('class_id', classId);
    
    fetch(`/attendance/detailed-analytics?${params}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showDetailedAnalyticsModal(data);
            } else {
                alert('Error loading analytics: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error loading analytics');
        });
}

function showDetailedAnalyticsModal(data) {
    // Create and show modal with detailed analytics
    const modalHtml = `
        <div class="modal fade" id="analyticsModal" tabindex="-1">
            <div class="modal-dialog modal-xl">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Detailed Attendance Analytics</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <h6>Attendance by Day of Week</h6>
                                <canvas id="dayOfWeekChart"></canvas>
                            </div>
                            <div class="col-md-6">
                                <h6>Monthly Comparison</h6>
                                <canvas id="monthlyComparisonChart"></canvas>
                            </div>
                        </div>
                        
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <h6>Top Performers (Attendance %)</h6>
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr><th>Student</th><th>Attendance %</th></tr>
                                        </thead>
                                        <tbody id="topPerformersTable"></tbody>
                                    </table>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <h6>Low Attendance Students (&lt;75%)</h6>
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr><th>Student</th><th>Attendance %</th></tr>
                                        </thead>
                                        <tbody id="lowAttendanceTable"></tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        
                        ${data.perfect_attendance_students.length > 0 ? `
                        <div class="row">
                            <div class="col-12">
                                <h6>Perfect Attendance Students (100%)</h6>
                                <div class="d-flex flex-wrap gap-2">
                                    ${data.perfect_attendance_students.map(s => 
                                        `<span class="badge bg-success">${s.student_name}</span>`
                                    ).join('')}
                                </div>
                            </div>
                        </div>
                        ` : ''}
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    // Remove existing modal if any
    const existingModal = document.getElementById('analyticsModal');
    if (existingModal) existingModal.remove();
    
    // Add modal to page
    document.body.insertAdjacentHTML('beforeend', modalHtml);
    
    // Show modal
    const modal = new bootstrap.Modal(document.getElementById('analyticsModal'));
    modal.show();
    
    // Populate tables
    populateAnalyticsTables(data);
    
    // Create charts
    createAnalyticsCharts(data);
}

function populateAnalyticsTables(data) {
    // Top performers
    const topPerformersTable = document.getElementById('topPerformersTable');
    topPerformersTable.innerHTML = data.student_performance_ranking.slice(0, 5).map(student => 
        `<tr>
            <td>${student.student_name}</td>
            <td><span class="badge bg-success">${student.attendance_percentage}%</span></td>
        </tr>`
    ).join('');
    
    // Low attendance
    const lowAttendanceTable = document.getElementById('lowAttendanceTable');
    lowAttendanceTable.innerHTML = data.low_attendance_students.slice(0, 5).map(student => 
        `<tr>
            <td>${student.student_name}</td>
            <td><span class="badge bg-danger">${student.attendance_percentage}%</span></td>
        </tr>`
    ).join('');
}

function createAnalyticsCharts(data) {
    // Day of week chart
    const dayCtx = document.getElementById('dayOfWeekChart').getContext('2d');
    new Chart(dayCtx, {
        type: 'bar',
        data: {
            labels: Object.keys(data.attendance_by_day_of_week),
            datasets: [{
                label: 'Attendance %',
                data: Object.values(data.attendance_by_day_of_week).map(d => d.percentage),
                backgroundColor: '#004aad'
            }]
        },
        options: {
            responsive: true,
            scales: {
                y: { beginAtZero: true, max: 100 }
            }
        }
    });
    
    // Monthly comparison chart
    if (data.monthly_comparison.length > 0) {
        const monthCtx = document.getElementById('monthlyComparisonChart').getContext('2d');
        new Chart(monthCtx, {
            type: 'line',
            data: {
                labels: data.monthly_comparison.map(m => m.month),
                datasets: [{
                    label: 'Attendance %',
                    data: data.monthly_comparison.map(m => m.percentage),
                    borderColor: '#004aad',
                    backgroundColor: 'rgba(0, 74, 173, 0.1)',
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: { beginAtZero: true, max: 100 }
                }
            }
        });
    }
}

function exportReport(format) {
    const startDate = document.getElementById('exportStartDate').value;
    const endDate = document.getElementById('exportEndDate').value;
    const classId = document.getElementById('exportClassSelect').value;
    const reportType = document.getElementById('reportTypeSelect').value;
    
    if (!startDate || !endDate) {
        alert('Please select start and end dates');
        return;
    }
    
    const params = new URLSearchParams({
        format,
        report_type: reportType,
        start_date: startDate,
        end_date: endDate
    });
    
    if (classId) params.append('class_id', classId);
    
    window.open(`/attendance/export?${params}`, '_blank');
}

// Auto-refresh dashboard when date changes
document.getElementById('attendanceDate').addEventListener('change', refreshDashboard);

// Load analytics on page load
document.addEventListener('DOMContentLoaded', function() {
    loadAnalytics();
});
</script>