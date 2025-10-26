<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?? 'Reports Dashboard' ?></title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    
    <!-- Custom CSS -->
    <style>
        :root {
            --primary-color: #004aad;
            --secondary-color: #f8f9fa;
        }
        
        .navbar-brand {
            color: var(--primary-color) !important;
            font-weight: bold;
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .btn-primary:hover {
            background-color: #003d91;
            border-color: #003d91;
        }
        
        .text-primary {
            color: var(--primary-color) !important;
        }
        
        .bg-primary {
            background-color: var(--primary-color) !important;
        }
        
        .report-card {
            transition: transform 0.2s, box-shadow 0.2s;
            border: none;
            border-radius: 15px;
            overflow: hidden;
        }
        
        .report-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        }
        
        .report-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
        }
        
        .quick-export-btn {
            position: absolute;
            top: 15px;
            right: 15px;
        }
        
        .gradient-bg-1 { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .gradient-bg-2 { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); }
        .gradient-bg-3 { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); }
        .gradient-bg-4 { background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); }
        .gradient-bg-5 { background: linear-gradient(135deg, #fa709a 0%, #fee140 100%); }
        .gradient-bg-6 { background: linear-gradient(135deg, #a8edea 0%, #fed6e3 100%); }
    </style>
</head>
<body>
    <?php if (isset($showNavbar) && $showNavbar): ?>
    <nav class="navbar navbar-expand-lg navbar-light bg-light">
        <div class="container">
            <a class="navbar-brand" href="/">Sonint EduCore</a>
            
            <div class="navbar-nav ms-auto">
                <?php if (isset($user) && $user): ?>
                    <span class="navbar-text me-3">Welcome, <?= htmlspecialchars($user->username) ?></span>
                    <form method="POST" action="/logout" class="d-inline">
                        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?? '' ?>">
                        <button type="submit" class="btn btn-outline-primary btn-sm">Logout</button>
                    </form>
                <?php else: ?>
                    <a class="nav-link" href="/login">Login</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>
    <?php endif; ?>

    <div class="container-fluid py-4">
        <!-- Page Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h3 mb-0 text-gray-800">Reports Dashboard</h1>
                <p class="mb-0 text-muted">Generate and export comprehensive school reports</p>
            </div>
            <div class="btn-group">
                <a href="/reports/comprehensive" class="btn btn-primary">
                    <i class="fas fa-file-alt"></i> Comprehensive Report
                </a>
                <a href="/reports/schedule" class="btn btn-outline-primary">
                    <i class="fas fa-clock"></i> Schedule Reports
                </a>
            </div>
        </div>

        <!-- Quick Export Section -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card shadow">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">Quick Export</h6>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3 mb-2">
                                <button class="btn btn-outline-success w-100" onclick="quickExport('attendance', 'csv')">
                                    <i class="fas fa-calendar-check"></i> Attendance CSV
                                </button>
                            </div>
                            <div class="col-md-3 mb-2">
                                <button class="btn btn-outline-info w-100" onclick="quickExport('fees', 'csv')">
                                    <i class="fas fa-rupee-sign"></i> Fee Collection CSV
                                </button>
                            </div>
                            <div class="col-md-3 mb-2">
                                <button class="btn btn-outline-warning w-100" onclick="quickExport('students', 'csv')">
                                    <i class="fas fa-users"></i> Student Profiles CSV
                                </button>
                            </div>
                            <div class="col-md-3 mb-2">
                                <button class="btn btn-outline-secondary w-100" onclick="quickExport('library', 'csv')">
                                    <i class="fas fa-book"></i> Library Report CSV
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Report Cards -->
        <div class="row">
            <!-- Attendance Report -->
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="card report-card shadow gradient-bg-1 text-white position-relative">
                    <div class="quick-export-btn">
                        <div class="dropdown">
                            <button class="btn btn-light btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                <i class="fas fa-download"></i>
                            </button>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="#" onclick="quickExport('attendance', 'csv')">Export CSV</a></li>
                                <li><a class="dropdown-item" href="#" onclick="quickExport('attendance', 'pdf')">Export PDF</a></li>
                            </ul>
                        </div>
                    </div>
                    <div class="card-body text-center">
                        <div class="report-icon">
                            <i class="fas fa-calendar-check"></i>
                        </div>
                        <h5 class="card-title">Attendance Report</h5>
                        <p class="card-text">Generate detailed attendance reports with statistics and trends</p>
                        <a href="/reports/attendance" class="btn btn-light">
                            <i class="fas fa-chart-line"></i> Generate Report
                        </a>
                    </div>
                </div>
            </div>

            <!-- Fee Collection Report -->
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="card report-card shadow gradient-bg-2 text-white position-relative">
                    <div class="quick-export-btn">
                        <div class="dropdown">
                            <button class="btn btn-light btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                <i class="fas fa-download"></i>
                            </button>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="#" onclick="quickExport('fees', 'csv')">Export CSV</a></li>
                                <li><a class="dropdown-item" href="#" onclick="quickExport('fees', 'pdf')">Export PDF</a></li>
                            </ul>
                        </div>
                    </div>
                    <div class="card-body text-center">
                        <div class="report-icon">
                            <i class="fas fa-rupee-sign"></i>
                        </div>
                        <h5 class="card-title">Fee Collection Report</h5>
                        <p class="card-text">Track fee payments, pending amounts, and collection trends</p>
                        <a href="/reports/fee-collection" class="btn btn-light">
                            <i class="fas fa-chart-bar"></i> Generate Report
                        </a>
                    </div>
                </div>
            </div>

            <!-- Exam Performance Report -->
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="card report-card shadow gradient-bg-3 text-white position-relative">
                    <div class="quick-export-btn">
                        <div class="dropdown">
                            <button class="btn btn-light btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                <i class="fas fa-download"></i>
                            </button>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="#" onclick="quickExport('exams', 'csv')">Export CSV</a></li>
                                <li><a class="dropdown-item" href="#" onclick="quickExport('exams', 'pdf')">Export PDF</a></li>
                            </ul>
                        </div>
                    </div>
                    <div class="card-body text-center">
                        <div class="report-icon">
                            <i class="fas fa-graduation-cap"></i>
                        </div>
                        <h5 class="card-title">Exam Performance Report</h5>
                        <p class="card-text">Analyze student performance, grades, and subject-wise results</p>
                        <a href="/reports/exam-performance" class="btn btn-light">
                            <i class="fas fa-chart-pie"></i> Generate Report
                        </a>
                    </div>
                </div>
            </div>

            <!-- Student Profile Report -->
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="card report-card shadow gradient-bg-4 text-white position-relative">
                    <div class="quick-export-btn">
                        <div class="dropdown">
                            <button class="btn btn-light btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                <i class="fas fa-download"></i>
                            </button>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="#" onclick="quickExport('students', 'csv')">Export CSV</a></li>
                                <li><a class="dropdown-item" href="#" onclick="quickExport('students', 'pdf')">Export PDF</a></li>
                            </ul>
                        </div>
                    </div>
                    <div class="card-body text-center">
                        <div class="report-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <h5 class="card-title">Student Profile Report</h5>
                        <p class="card-text">Comprehensive student information and demographic analysis</p>
                        <a href="/reports/student-profile" class="btn btn-light">
                            <i class="fas fa-user-friends"></i> Generate Report
                        </a>
                    </div>
                </div>
            </div>

            <!-- Library Report -->
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="card report-card shadow gradient-bg-5 text-white position-relative">
                    <div class="quick-export-btn">
                        <div class="dropdown">
                            <button class="btn btn-light btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                <i class="fas fa-download"></i>
                            </button>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="#" onclick="quickExport('library', 'csv')">Export CSV</a></li>
                                <li><a class="dropdown-item" href="#" onclick="quickExport('library', 'pdf')">Export PDF</a></li>
                            </ul>
                        </div>
                    </div>
                    <div class="card-body text-center">
                        <div class="report-icon">
                            <i class="fas fa-book"></i>
                        </div>
                        <h5 class="card-title">Library Report</h5>
                        <p class="card-text">Book issues, returns, overdue items, and library statistics</p>
                        <a href="/reports/library" class="btn btn-light">
                            <i class="fas fa-book-open"></i> Generate Report
                        </a>
                    </div>
                </div>
            </div>

            <!-- Custom Report Builder -->
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="card report-card shadow gradient-bg-6 text-dark position-relative">
                    <div class="card-body text-center">
                        <div class="report-icon text-primary">
                            <i class="fas fa-tools"></i>
                        </div>
                        <h5 class="card-title">Custom Report Builder</h5>
                        <p class="card-text">Build custom reports with specific filters and data points</p>
                        <button class="btn btn-primary" onclick="openCustomReportBuilder()">
                            <i class="fas fa-cogs"></i> Build Custom Report
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Reports -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card shadow">
                    <div class="card-header py-3 d-flex justify-content-between align-items-center">
                        <h6 class="m-0 font-weight-bold text-primary">Recent Reports</h6>
                        <button class="btn btn-sm btn-outline-primary" onclick="refreshRecentReports()">
                            <i class="fas fa-sync-alt"></i> Refresh
                        </button>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>Report Type</th>
                                        <th>Generated</th>
                                        <th>Period</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="recentReportsTable">
                                    <tr>
                                        <td>Attendance Report</td>
                                        <td>2024-01-15 10:30 AM</td>
                                        <td>Jan 1-15, 2024</td>
                                        <td><span class="badge bg-success">Completed</span></td>
                                        <td>
                                            <button class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-download"></i> Download
                                            </button>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>Fee Collection Report</td>
                                        <td>2024-01-14 03:45 PM</td>
                                        <td>Dec 2023</td>
                                        <td><span class="badge bg-success">Completed</span></td>
                                        <td>
                                            <button class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-download"></i> Download
                                            </button>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>Student Profile Report</td>
                                        <td>2024-01-13 09:15 AM</td>
                                        <td>All Active Students</td>
                                        <td><span class="badge bg-warning">Processing</span></td>
                                        <td>
                                            <button class="btn btn-sm btn-outline-secondary" disabled>
                                                <i class="fas fa-spinner fa-spin"></i> Processing
                                            </button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Custom Report Builder Modal -->
    <div class="modal fade" id="customReportModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Custom Report Builder</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="customReportForm">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Report Type</label>
                                <select class="form-select" name="report_type" required>
                                    <option value="">Select Report Type</option>
                                    <option value="attendance">Attendance</option>
                                    <option value="fees">Fee Collection</option>
                                    <option value="exams">Exam Performance</option>
                                    <option value="students">Student Profiles</option>
                                    <option value="library">Library</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Export Format</label>
                                <select class="form-select" name="format" required>
                                    <option value="html">HTML (View Online)</option>
                                    <option value="pdf">PDF</option>
                                    <option value="csv">CSV</option>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Start Date</label>
                                <input type="date" class="form-control" name="start_date" value="<?= date('Y-m-01') ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">End Date</label>
                                <input type="date" class="form-control" name="end_date" value="<?= date('Y-m-t') ?>">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Additional Filters</label>
                            <div id="additionalFilters">
                                <!-- Dynamic filters will be added here based on report type -->
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" onclick="generateCustomReport()">
                        <i class="fas fa-cogs"></i> Generate Report
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        function quickExport(type, format) {
            // Show loading indicator
            const button = event.target.closest('button');
            const originalContent = button.innerHTML;
            button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Exporting...';
            button.disabled = true;

            // Create download link
            const url = `/reports/quick-export?type=${type}&format=${format}`;
            
            if (format === 'csv') {
                // For CSV, trigger download
                const link = document.createElement('a');
                link.href = url;
                link.download = `${type}_report_${new Date().toISOString().split('T')[0]}.csv`;
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
            } else {
                // For other formats, open in new window
                window.open(url, '_blank');
            }

            // Reset button
            setTimeout(() => {
                button.innerHTML = originalContent;
                button.disabled = false;
            }, 2000);
        }

        function openCustomReportBuilder() {
            const modal = new bootstrap.Modal(document.getElementById('customReportModal'));
            modal.show();
        }

        function generateCustomReport() {
            const form = document.getElementById('customReportForm');
            const formData = new FormData(form);
            
            // Validate form
            if (!form.checkValidity()) {
                form.reportValidity();
                return;
            }

            // Build URL with parameters
            const params = new URLSearchParams();
            for (let [key, value] of formData.entries()) {
                params.append(key, value);
            }

            const reportType = formData.get('report_type');
            const format = formData.get('format');
            
            let url = '';
            switch (reportType) {
                case 'attendance':
                    url = '/reports/attendance';
                    break;
                case 'fees':
                    url = '/reports/fee-collection';
                    break;
                case 'exams':
                    url = '/reports/exam-performance';
                    break;
                case 'students':
                    url = '/reports/student-profile';
                    break;
                case 'library':
                    url = '/reports/library';
                    break;
            }

            // Submit form to generate report
            const hiddenForm = document.createElement('form');
            hiddenForm.method = 'POST';
            hiddenForm.action = url;
            hiddenForm.target = format === 'html' ? '_blank' : '_self';

            for (let [key, value] of formData.entries()) {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = key;
                input.value = value;
                hiddenForm.appendChild(input);
            }

            document.body.appendChild(hiddenForm);
            hiddenForm.submit();
            document.body.removeChild(hiddenForm);

            // Close modal
            const modal = bootstrap.Modal.getInstance(document.getElementById('customReportModal'));
            modal.hide();
        }

        function refreshRecentReports() {
            // Refresh recent reports table
            const button = event.target.closest('button');
            const originalContent = button.innerHTML;
            button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Refreshing...';
            button.disabled = true;

            // Simulate refresh (in real implementation, this would fetch from server)
            setTimeout(() => {
                button.innerHTML = originalContent;
                button.disabled = false;
            }, 1000);
        }

        // Update additional filters based on report type
        document.querySelector('select[name="report_type"]').addEventListener('change', function() {
            const filtersContainer = document.getElementById('additionalFilters');
            filtersContainer.innerHTML = '';

            switch (this.value) {
                case 'attendance':
                    filtersContainer.innerHTML = `
                        <div class="row">
                            <div class="col-md-6">
                                <label class="form-label">Class</label>
                                <select class="form-select" name="class_id">
                                    <option value="">All Classes</option>
                                    <option value="1">Class 1</option>
                                    <option value="2">Class 2</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Student</label>
                                <select class="form-select" name="student_id">
                                    <option value="">All Students</option>
                                </select>
                            </div>
                        </div>
                    `;
                    break;
                case 'fees':
                    filtersContainer.innerHTML = `
                        <div class="row">
                            <div class="col-md-6">
                                <label class="form-label">Fee Type</label>
                                <select class="form-select" name="fee_type">
                                    <option value="">All Types</option>
                                    <option value="tuition">Tuition</option>
                                    <option value="exam">Exam</option>
                                    <option value="transport">Transport</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Status</label>
                                <select class="form-select" name="status">
                                    <option value="">All Status</option>
                                    <option value="paid">Paid</option>
                                    <option value="pending">Pending</option>
                                    <option value="overdue">Overdue</option>
                                </select>
                            </div>
                        </div>
                    `;
                    break;
            }
        });
    </script>
</body>
</html>