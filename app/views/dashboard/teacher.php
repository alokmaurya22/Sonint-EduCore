<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?? 'Teacher Dashboard' ?></title>
    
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
            <h1 class="h3 mb-0 text-gray-800">Teacher Dashboard</h1>
            <p class="mb-0 text-muted">Welcome back, <?= htmlspecialchars($user->username) ?></p>
        </div>
        <div class="text-muted">
            <i class="fas fa-calendar-alt"></i>
            <?= date('l, F j, Y') ?>
        </div>
    </div>

    <!-- Dashboard Widgets Row -->
    <div class="row mb-4">
        <!-- My Students Widget -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                My Students
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= $widgets['classes']['total_students'] ?>
                            </div>
                            <div class="text-xs text-muted">
                                <?= $widgets['classes']['present_today'] ?> present today
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-users fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Homework Widget -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                Homework Assignments
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= $widgets['homework']['pending_assignments'] ?>
                            </div>
                            <div class="text-xs text-muted">
                                <?= $widgets['homework']['overdue_assignments'] ?> overdue
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-tasks fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Exams Widget -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                Upcoming Exams
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= $widgets['exams']['upcoming_exams'] ?>
                            </div>
                            <div class="text-xs text-muted">
                                <?= $widgets['exams']['pending_results'] ?> results pending
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-graduation-cap fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions Widget -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body text-center">
                    <div class="text-xs font-weight-bold text-warning text-uppercase mb-2">
                        Quick Actions
                    </div>
                    <div class="btn-group-vertical w-100">
                        <a href="/attendance/student-register" class="btn btn-sm btn-outline-primary mb-1">
                            <i class="fas fa-calendar-check"></i> Mark Attendance
                        </a>
                        <a href="/homework/create" class="btn btn-sm btn-outline-success mb-1">
                            <i class="fas fa-plus"></i> Add Homework
                        </a>
                        <a href="/exams/marks-entry" class="btn btn-sm btn-outline-info">
                            <i class="fas fa-edit"></i> Enter Marks
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content Row -->
    <div class="row">
        <!-- Today's Schedule -->
        <div class="col-lg-8 mb-4">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Today's Schedule</h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>Time</th>
                                    <th>Subject</th>
                                    <th>Class</th>
                                    <th>Room</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>09:00 - 09:45</td>
                                    <td>Mathematics</td>
                                    <td>Class 10-A</td>
                                    <td>Room 101</td>
                                    <td><span class="badge bg-success">Completed</span></td>
                                </tr>
                                <tr>
                                    <td>10:00 - 10:45</td>
                                    <td>Physics</td>
                                    <td>Class 10-B</td>
                                    <td>Lab 1</td>
                                    <td><span class="badge bg-warning">In Progress</span></td>
                                </tr>
                                <tr>
                                    <td>11:00 - 11:45</td>
                                    <td>Chemistry</td>
                                    <td>Class 9-A</td>
                                    <td>Lab 2</td>
                                    <td><span class="badge bg-secondary">Upcoming</span></td>
                                </tr>
                                <tr>
                                    <td>14:00 - 14:45</td>
                                    <td>Mathematics</td>
                                    <td>Class 9-B</td>
                                    <td>Room 102</td>
                                    <td><span class="badge bg-secondary">Upcoming</span></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Recent Homework Submissions -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Recent Homework Submissions</h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>Student</th>
                                    <th>Assignment</th>
                                    <th>Subject</th>
                                    <th>Submitted</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>John Doe</td>
                                    <td>Algebra Problems</td>
                                    <td>Mathematics</td>
                                    <td>2 hours ago</td>
                                    <td><span class="badge bg-success">On Time</span></td>
                                </tr>
                                <tr>
                                    <td>Jane Smith</td>
                                    <td>Physics Lab Report</td>
                                    <td>Physics</td>
                                    <td>1 day ago</td>
                                    <td><span class="badge bg-warning">Late</span></td>
                                </tr>
                                <tr>
                                    <td>Mike Johnson</td>
                                    <td>Chemistry Equations</td>
                                    <td>Chemistry</td>
                                    <td>3 hours ago</td>
                                    <td><span class="badge bg-success">On Time</span></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="col-lg-4">
            <!-- Class Attendance Summary -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Class Attendance Summary</h6>
                </div>
                <div class="card-body">
                    <div class="chart-pie pt-4 pb-2">
                        <canvas id="classAttendanceChart"></canvas>
                    </div>
                    <div class="mt-4 text-center small">
                        <span class="mr-2">
                            <i class="fas fa-circle text-success"></i> Present
                        </span>
                        <span class="mr-2">
                            <i class="fas fa-circle text-danger"></i> Absent
                        </span>
                        <span class="mr-2">
                            <i class="fas fa-circle text-warning"></i> Late
                        </span>
                    </div>
                </div>
            </div>

            <!-- Upcoming Deadlines -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Upcoming Deadlines</h6>
                </div>
                <div class="card-body">
                    <div class="list-group list-group-flush">
                        <div class="list-group-item d-flex align-items-center">
                            <div class="mr-3">
                                <i class="fas fa-tasks text-warning"></i>
                            </div>
                            <div class="flex-grow-1">
                                <div class="small text-gray-500">Tomorrow</div>
                                <div>Grade Math Assignments</div>
                            </div>
                        </div>
                        <div class="list-group-item d-flex align-items-center">
                            <div class="mr-3">
                                <i class="fas fa-graduation-cap text-info"></i>
                            </div>
                            <div class="flex-grow-1">
                                <div class="small text-gray-500">Dec 15</div>
                                <div>Physics Unit Test</div>
                            </div>
                        </div>
                        <div class="list-group-item d-flex align-items-center">
                            <div class="mr-3">
                                <i class="fas fa-clipboard-list text-success"></i>
                            </div>
                            <div class="flex-grow-1">
                                <div class="small text-gray-500">Dec 20</div>
                                <div>Submit Progress Reports</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Stats -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Quick Stats</h6>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-6 mb-3">
                            <div class="h4 mb-0 text-primary">85%</div>
                            <div class="small text-muted">Avg Attendance</div>
                        </div>
                        <div class="col-6 mb-3">
                            <div class="h4 mb-0 text-success">92%</div>
                            <div class="small text-muted">Assignment Completion</div>
                        </div>
                        <div class="col-6">
                            <div class="h4 mb-0 text-info">78</div>
                            <div class="small text-muted">Avg Score</div>
                        </div>
                        <div class="col-6">
                            <div class="h4 mb-0 text-warning">12</div>
                            <div class="small text-muted">Pending Reviews</div>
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
    initializeClassAttendanceChart();
});

function initializeClassAttendanceChart() {
    const ctx = document.getElementById('classAttendanceChart').getContext('2d');
    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Present', 'Absent', 'Late'],
            datasets: [{
                data: [<?= $widgets['classes']['present_today'] ?>, 5, 2], // Sample data
                backgroundColor: [
                    'rgba(40, 167, 69, 0.8)',
                    'rgba(220, 53, 69, 0.8)',
                    'rgba(255, 193, 7, 0.8)'
                ],
                borderColor: [
                    'rgba(40, 167, 69, 1)',
                    'rgba(220, 53, 69, 1)',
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

.chart-pie {
    position: relative;
    height: 200px;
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
</style>
<!-- B
ootstrap 5 JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>