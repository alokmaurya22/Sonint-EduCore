<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?? 'Student Dashboard' ?></title>
    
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

<div class="container-fluid">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0 text-gray-800">Student Dashboard</h1>
            <p class="mb-0 text-muted">Welcome back, <?= htmlspecialchars($student['first_name'] . ' ' . $student['last_name']) ?></p>
        </div>
        <div class="text-muted">
            <i class="fas fa-calendar-alt"></i>
            <?= date('l, F j, Y') ?>
        </div>
    </div>

    <!-- Student Info Card -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card shadow mb-4">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-md-2 text-center">
                            <?php if (!empty($student['photo_path'])): ?>
                                <img src="<?= htmlspecialchars($student['photo_path']) ?>" 
                                     alt="Student Photo" 
                                     class="img-fluid rounded-circle" 
                                     style="width: 80px; height: 80px; object-fit: cover;">
                            <?php else: ?>
                                <div class="bg-primary rounded-circle d-flex align-items-center justify-content-center" 
                                     style="width: 80px; height: 80px;">
                                    <i class="fas fa-user fa-2x text-white"></i>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-10">
                            <div class="row">
                                <div class="col-md-3">
                                    <strong>Admission No:</strong><br>
                                    <?= htmlspecialchars($student['admission_number']) ?>
                                </div>
                                <div class="col-md-3">
                                    <strong>Class:</strong><br>
                                    <?= htmlspecialchars($student['class_name'] ?? 'N/A') ?>
                                </div>
                                <div class="col-md-3">
                                    <strong>Roll No:</strong><br>
                                    <?= htmlspecialchars($student['roll_number'] ?? 'N/A') ?>
                                </div>
                                <div class="col-md-3">
                                    <strong>Status:</strong><br>
                                    <span class="badge bg-success"><?= ucfirst($student['status']) ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Dashboard Widgets Row -->
    <div class="row mb-4">
        <!-- Attendance Widget -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                My Attendance
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= $widgets['attendance']['this_month_percentage'] ?>%
                            </div>
                            <div class="text-xs text-muted">
                                <?= $widgets['attendance']['total_present'] ?> present, 
                                <?= $widgets['attendance']['total_absent'] ?> absent
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-calendar-check fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Fees Widget -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                Pending Fees
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                ₹<?= number_format($widgets['fees']['pending_amount'], 2) ?>
                            </div>
                            <div class="text-xs text-muted">
                                ₹<?= number_format($widgets['fees']['paid_this_month'], 2) ?> paid this month
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-rupee-sign fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Library Widget -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                Library Books
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= $widgets['library']['issued_books'] ?>
                            </div>
                            <div class="text-xs text-muted">
                                <?= $widgets['library']['overdue_books'] ?> overdue books
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-book fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions Widget -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body text-center">
                    <div class="text-xs font-weight-bold text-success text-uppercase mb-2">
                        Quick Actions
                    </div>
                    <div class="btn-group-vertical w-100">
                        <a href="/homework" class="btn btn-sm btn-outline-primary mb-1">
                            <i class="fas fa-tasks"></i> View Homework
                        </a>
                        <a href="/fees/payment" class="btn btn-sm btn-outline-success mb-1">
                            <i class="fas fa-credit-card"></i> Pay Fees
                        </a>
                        <a href="/library/my-books" class="btn btn-sm btn-outline-info">
                            <i class="fas fa-book"></i> My Books
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content Row -->
    <div class="row">
        <!-- Recent Homework -->
        <div class="col-lg-6 mb-4">
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-primary">Recent Homework</h6>
                    <a href="/homework" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                <div class="card-body">
                    <?php if (!empty($widgets['homework'])): ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($widgets['homework'] as $homework): ?>
                                <div class="list-group-item d-flex align-items-center">
                                    <div class="mr-3">
                                        <i class="fas fa-tasks text-primary"></i>
                                    </div>
                                    <div class="flex-grow-1">
                                        <div class="font-weight-bold"><?= htmlspecialchars($homework['title']) ?></div>
                                        <div class="small text-muted">
                                            Subject: <?= htmlspecialchars($homework['subject']) ?> | 
                                            Due: <?= date('M j, Y', strtotime($homework['due_date'])) ?>
                                        </div>
                                        <div class="small"><?= htmlspecialchars(substr($homework['description'], 0, 100)) ?>...</div>
                                    </div>
                                    <div>
                                        <?php if (strtotime($homework['due_date']) < time()): ?>
                                            <span class="badge bg-danger">Overdue</span>
                                        <?php else: ?>
                                            <span class="badge bg-success">Active</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center text-muted py-4">
                            <i class="fas fa-tasks fa-3x mb-3"></i>
                            <p>No recent homework assignments</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- My Attendance Chart -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">My Attendance Trend</h6>
                </div>
                <div class="card-body">
                    <div class="chart-area">
                        <canvas id="myAttendanceChart" width="100%" height="50"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="col-lg-6">
            <!-- Recent Exam Results -->
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-primary">Recent Exam Results</h6>
                    <a href="/exams/results" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                <div class="card-body">
                    <?php if (!empty($widgets['exam_results'])): ?>
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>Exam</th>
                                        <th>Subject</th>
                                        <th>Marks</th>
                                        <th>Grade</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($widgets['exam_results'] as $exam): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($exam['name']) ?></td>
                                            <td>Mathematics</td> <!-- Sample data -->
                                            <td>85/100</td>
                                            <td><span class="badge bg-success">A</span></td>
                                        </tr>
                                        <tr>
                                            <td></td>
                                            <td>Physics</td>
                                            <td>78/100</td>
                                            <td><span class="badge bg-info">B+</span></td>
                                        </tr>
                                        <tr>
                                            <td></td>
                                            <td>Chemistry</td>
                                            <td>92/100</td>
                                            <td><span class="badge bg-success">A+</span></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center text-muted py-4">
                            <i class="fas fa-graduation-cap fa-3x mb-3"></i>
                            <p>No recent exam results</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Academic Performance Chart -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Subject Performance</h6>
                </div>
                <div class="card-body">
                    <div class="chart-area">
                        <canvas id="performanceChart" width="100%" height="50"></canvas>
                    </div>
                </div>
            </div>

            <!-- Upcoming Events -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Upcoming Events</h6>
                </div>
                <div class="card-body">
                    <div class="list-group list-group-flush">
                        <div class="list-group-item d-flex align-items-center">
                            <div class="mr-3">
                                <i class="fas fa-graduation-cap text-info"></i>
                            </div>
                            <div class="flex-grow-1">
                                <div class="small text-gray-500">Dec 15, 2024</div>
                                <div>Mathematics Unit Test</div>
                            </div>
                        </div>
                        <div class="list-group-item d-flex align-items-center">
                            <div class="mr-3">
                                <i class="fas fa-flask text-warning"></i>
                            </div>
                            <div class="flex-grow-1">
                                <div class="small text-gray-500">Dec 18, 2024</div>
                                <div>Chemistry Lab Practical</div>
                            </div>
                        </div>
                        <div class="list-group-item d-flex align-items-center">
                            <div class="mr-3">
                                <i class="fas fa-calendar-alt text-success"></i>
                            </div>
                            <div class="flex-grow-1">
                                <div class="small text-gray-500">Dec 20, 2024</div>
                                <div>Annual Sports Day</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
// Initialize charts when page loads
document.addEventListener('DOMContentLoaded', function() {
    initializeAttendanceChart();
    initializePerformanceChart();
});

function initializeAttendanceChart() {
    const ctx = document.getElementById('myAttendanceChart').getContext('2d');
    
    // Sample data for last 30 days
    const labels = [];
    const attendanceData = [];
    
    for (let i = 29; i >= 0; i--) {
        const date = new Date();
        date.setDate(date.getDate() - i);
        labels.push(date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' }));
        
        // Sample attendance data (1 for present, 0 for absent)
        attendanceData.push(Math.random() > 0.2 ? 1 : 0);
    }
    
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'Attendance',
                data: attendanceData,
                backgroundColor: 'rgba(0, 74, 173, 0.1)',
                borderColor: 'rgba(0, 74, 173, 1)',
                borderWidth: 2,
                fill: true,
                tension: 0.4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    max: 1,
                    ticks: {
                        callback: function(value) {
                            return value === 1 ? 'Present' : 'Absent';
                        }
                    }
                }
            },
            plugins: {
                legend: {
                    display: false
                }
            }
        }
    });
}

function initializePerformanceChart() {
    const ctx = document.getElementById('performanceChart').getContext('2d');
    
    new Chart(ctx, {
        type: 'radar',
        data: {
            labels: ['Mathematics', 'Physics', 'Chemistry', 'Biology', 'English', 'History'],
            datasets: [{
                label: 'My Performance',
                data: [85, 78, 92, 88, 76, 82],
                backgroundColor: 'rgba(0, 74, 173, 0.2)',
                borderColor: 'rgba(0, 74, 173, 1)',
                borderWidth: 2,
                pointBackgroundColor: 'rgba(0, 74, 173, 1)',
                pointBorderColor: '#fff',
                pointHoverBackgroundColor: '#fff',
                pointHoverBorderColor: 'rgba(0, 74, 173, 1)'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                r: {
                    beginAtZero: true,
                    max: 100
                }
            },
            plugins: {
                legend: {
                    display: false
                }
            }
        }
    });
}
</script>

<style>
.border-left-primary {
    border-left: 0.25rem solid #004aad !important;
}

.border-left-success {
    border-left: 0.25rem solid #28a745 !important;
}

.border-left-info {
    border-left: 0.25rem solid #17a2b8 !important;
}

.border-left-warning {
    border-left: 0.25rem solid #ffc107 !important;
}

.chart-area {
    position: relative;
    height: 300px;
}

.btn-group-vertical .btn {
    border-radius: 0.25rem !important;
    margin-bottom: 0.25rem;
}

.table th {
    border-top: none;
    font-weight: 600;
    font-size: 0.875rem;
}

.badge {
    font-size: 0.75rem;
}

.list-group-item {
    border-left: none;
    border-right: none;
}

.list-group-item:first-child {
    border-top: none;
}

.list-group-item:last-child {
    border-bottom: none;
}
</style><!-- 
Bootstrap 5 JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>