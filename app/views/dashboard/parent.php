<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?? 'Parent Dashboard' ?></title>
    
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
            <h1 class="h3 mb-0 text-gray-800">Parent Dashboard</h1>
            <p class="mb-0 text-muted">Welcome back, <?= htmlspecialchars($user->username) ?></p>
        </div>
        <div class="text-muted">
            <i class="fas fa-calendar-alt"></i>
            <?= date('l, F j, Y') ?>
        </div>
    </div>

    <!-- Children Overview -->
    <?php if (!empty($children)): ?>
        <div class="row mb-4">
            <?php foreach ($children as $child): ?>
                <div class="col-lg-6 mb-4">
                    <div class="card shadow">
                        <div class="card-header py-3 d-flex justify-content-between align-items-center">
                            <h6 class="m-0 font-weight-bold text-primary">
                                <?= htmlspecialchars($child['first_name'] . ' ' . $child['last_name']) ?>
                            </h6>
                            <span class="badge bg-info">
                                Class <?= htmlspecialchars($child['class_name'] ?? 'N/A') ?>
                            </span>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <!-- Attendance -->
                                <div class="col-6 mb-3">
                                    <div class="text-center">
                                        <div class="h4 mb-0 text-success">
                                            <?= $widgets['attendance'][$child['id']]['this_month_percentage'] ?? 0 ?>%
                                        </div>
                                        <div class="small text-muted">This Month Attendance</div>
                                    </div>
                                </div>
                                
                                <!-- Pending Fees -->
                                <div class="col-6 mb-3">
                                    <div class="text-center">
                                        <div class="h4 mb-0 text-warning">
                                            ₹<?= number_format($widgets['fees'][$child['id']]['pending_amount'] ?? 0, 2) ?>
                                        </div>
                                        <div class="small text-muted">Pending Fees</div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-12">
                                    <div class="btn-group w-100" role="group">
                                        <a href="/students/<?= $child['id'] ?>" class="btn btn-outline-primary btn-sm">
                                            <i class="fas fa-user"></i> Profile
                                        </a>
                                        <a href="/attendance/student/<?= $child['id'] ?>" class="btn btn-outline-info btn-sm">
                                            <i class="fas fa-calendar-check"></i> Attendance
                                        </a>
                                        <a href="/fees/student/<?= $child['id'] ?>" class="btn btn-outline-success btn-sm">
                                            <i class="fas fa-rupee-sign"></i> Fees
                                        </a>
                                        <a href="/exams/student/<?= $child['id'] ?>" class="btn btn-outline-warning btn-sm">
                                            <i class="fas fa-graduation-cap"></i> Results
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="alert alert-info">
            <i class="fas fa-info-circle"></i>
            No children found in your account. Please contact the school administration.
        </div>
    <?php endif; ?>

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
        </div>

        <!-- Recent Notices -->
        <div class="col-lg-6 mb-4">
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-primary">School Notices</h6>
                    <a href="/notices" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                <div class="card-body">
                    <?php if (!empty($widgets['notices'])): ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($widgets['notices'] as $notice): ?>
                                <div class="list-group-item">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div class="flex-grow-1">
                                            <div class="font-weight-bold"><?= htmlspecialchars($notice['title']) ?></div>
                                            <div class="small text-muted mb-2">
                                                <?= date('M j, Y', strtotime($notice['created_at'])) ?>
                                            </div>
                                            <div class="small"><?= htmlspecialchars(substr($notice['content'], 0, 150)) ?>...</div>
                                        </div>
                                        <div class="ml-2">
                                            <?php if ($notice['priority'] === 'high'): ?>
                                                <span class="badge bg-danger">Important</span>
                                            <?php elseif ($notice['priority'] === 'medium'): ?>
                                                <span class="badge bg-warning">Medium</span>
                                            <?php else: ?>
                                                <span class="badge bg-info">Normal</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center text-muted py-4">
                            <i class="fas fa-bullhorn fa-3x mb-3"></i>
                            <p>No recent notices</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Attendance and Fee Summary Charts -->
    <?php if (!empty($children)): ?>
        <div class="row">
            <!-- Attendance Summary Chart -->
            <div class="col-lg-6 mb-4">
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">Children's Attendance Summary</h6>
                    </div>
                    <div class="card-body">
                        <div class="chart-area">
                            <canvas id="attendanceSummaryChart" width="100%" height="50"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Fee Status Chart -->
            <div class="col-lg-6 mb-4">
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">Fee Status Overview</h6>
                    </div>
                    <div class="card-body">
                        <div class="chart-pie pt-4 pb-2">
                            <canvas id="feeStatusChart"></canvas>
                        </div>
                        <div class="mt-4 text-center small">
                            <span class="mr-2">
                                <i class="fas fa-circle text-success"></i> Paid
                            </span>
                            <span class="mr-2">
                                <i class="fas fa-circle text-warning"></i> Pending
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Quick Actions -->
    <div class="row">
        <div class="col-12">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Quick Actions</h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3 col-6 mb-3">
                            <a href="/fees/payment" class="btn btn-success btn-block">
                                <i class="fas fa-credit-card"></i><br>
                                <small>Pay Fees</small>
                            </a>
                        </div>
                        <div class="col-md-3 col-6 mb-3">
                            <a href="/attendance/report" class="btn btn-info btn-block">
                                <i class="fas fa-chart-line"></i><br>
                                <small>Attendance Report</small>
                            </a>
                        </div>
                        <div class="col-md-3 col-6 mb-3">
                            <a href="/homework" class="btn btn-primary btn-block">
                                <i class="fas fa-tasks"></i><br>
                                <small>View Homework</small>
                            </a>
                        </div>
                        <div class="col-md-3 col-6 mb-3">
                            <a href="/exams/results" class="btn btn-warning btn-block">
                                <i class="fas fa-graduation-cap"></i><br>
                                <small>Exam Results</small>
                            </a>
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
    <?php if (!empty($children)): ?>
        initializeAttendanceChart();
        initializeFeeStatusChart();
    <?php endif; ?>
});

function initializeAttendanceChart() {
    const ctx = document.getElementById('attendanceSummaryChart').getContext('2d');
    
    const childrenNames = [<?php foreach ($children as $child): ?>'<?= htmlspecialchars($child['first_name']) ?>',<?php endforeach; ?>];
    const attendanceData = [<?php foreach ($children as $child): ?><?= $widgets['attendance'][$child['id']]['this_month_percentage'] ?? 0 ?>,<?php endforeach; ?>];
    
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: childrenNames,
            datasets: [{
                label: 'Attendance %',
                data: attendanceData,
                backgroundColor: 'rgba(0, 74, 173, 0.8)',
                borderColor: 'rgba(0, 74, 173, 1)',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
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

function initializeFeeStatusChart() {
    const ctx = document.getElementById('feeStatusChart').getContext('2d');
    
    let totalPending = 0;
    let totalPaid = 0;
    
    <?php foreach ($children as $child): ?>
        totalPending += <?= $widgets['fees'][$child['id']]['pending_amount'] ?? 0 ?>;
        totalPaid += 5000; // Sample paid amount
    <?php endforeach; ?>
    
    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Paid', 'Pending'],
            datasets: [{
                data: [totalPaid, totalPending],
                backgroundColor: [
                    'rgba(40, 167, 69, 0.8)',
                    'rgba(255, 193, 7, 0.8)'
                ],
                borderColor: [
                    'rgba(40, 167, 69, 1)',
                    'rgba(255, 193, 7, 1)'
                ],
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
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
.chart-area {
    position: relative;
    height: 300px;
}

.chart-pie {
    position: relative;
    height: 200px;
}

.btn-block {
    display: block;
    width: 100%;
    text-align: center;
    padding: 0.75rem;
    font-size: 0.875rem;
}

.btn-block i {
    font-size: 1.5rem;
    margin-bottom: 0.5rem;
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