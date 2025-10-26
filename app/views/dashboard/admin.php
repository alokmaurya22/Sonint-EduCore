<?php
$showSidebar = true;
$pageTitle = 'Admin Dashboard';
$additionalCSS = ['/assets/css/dashboard.css'];
$additionalJS = ['https://cdn.jsdelivr.net/npm/chart.js', '/assets/js/dashboard.js'];
?>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <p class="mb-0 text-muted">Welcome back, <?= htmlspecialchars($user->username) ?></p>
    </div>
    <div class="text-muted">
        <i class="fas fa-calendar-alt"></i>
        <?= date('l, F j, Y') ?>
    </div>
</div>

    <!-- Dashboard Widgets Row 1 -->
    <div class="row mb-4">
        <!-- Students Widget -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Total Students
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= $widgets['students']['total'] ?>
                            </div>
                            <div class="text-xs text-muted">
                                <?= $widgets['students']['new_this_month'] ?> new this month
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-users fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Fee Collection Widget -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                Total Collection
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                ₹<?= number_format($widgets['fees']['total_collected'], 2) ?>
                            </div>
                            <div class="text-xs text-muted">
                                ₹<?= number_format($widgets['fees']['this_month_collection'], 2) ?> this month
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-rupee-sign fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Attendance Widget -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                Today's Attendance
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= $widgets['attendance']['average_attendance'] ?>%
                            </div>
                            <div class="text-xs text-muted">
                                <?= $widgets['attendance']['today_present'] ?> present, 
                                <?= $widgets['attendance']['today_absent'] ?> absent
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-calendar-check fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Library Widget -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                Library Books
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= $widgets['library']['total_books'] ?>
                            </div>
                            <div class="text-xs text-muted">
                                <?= $widgets['library']['issued_books'] ?> issued, 
                                <?= $widgets['library']['overdue_books'] ?> overdue
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-book fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Row -->
    <div class="row mb-4">
        <!-- Attendance Trend Chart -->
        <div class="col-xl-8 col-lg-7">
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                    <h6 class="m-0 font-weight-bold text-primary">Attendance Trends (Last 30 Days)</h6>
                    <div class="dropdown no-arrow">
                        <a class="dropdown-toggle" href="#" role="button" id="dropdownMenuLink"
                            data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                            <i class="fas fa-ellipsis-v fa-sm fa-fw text-gray-400"></i>
                        </a>
                        <div class="dropdown-menu dropdown-menu-right shadow animated--fade-in"
                            aria-labelledby="dropdownMenuLink">
                            <div class="dropdown-header">Chart Options:</div>
                            <a class="dropdown-item" href="#" onclick="refreshChart('attendance')">Refresh</a>
                            <a class="dropdown-item" href="/attendance/analytics">View Details</a>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="chart-area">
                        <canvas id="attendanceChart" width="100%" height="40"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Student Strength Pie Chart -->
        <div class="col-xl-4 col-lg-5">
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                    <h6 class="m-0 font-weight-bold text-primary">Student Strength by Gender</h6>
                </div>
                <div class="card-body">
                    <div class="chart-pie pt-4 pb-2">
                        <canvas id="studentStrengthChart"></canvas>
                    </div>
                    <div class="mt-4 text-center small">
                        <span class="mr-2">
                            <i class="fas fa-circle text-primary"></i> Male (<?= $widgets['students']['by_gender']['male'] ?>)
                        </span>
                        <span class="mr-2">
                            <i class="fas fa-circle text-danger"></i> Female (<?= $widgets['students']['by_gender']['female'] ?>)
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Fee Collection Chart -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Fee Collection Trends (Last 12 Months)</h6>
                </div>
                <div class="card-body">
                    <div class="chart-area">
                        <canvas id="feeCollectionChart" width="100%" height="30"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Activities and Quick Actions -->
    <div class="row">
        <!-- Recent Activities -->
        <div class="col-lg-6 mb-4">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Recent Activities</h6>
                </div>
                <div class="card-body">
                    <?php if (empty($widgets['recent_activities'])): ?>
                        <div class="text-center text-muted py-4">
                            <i class="fas fa-inbox fa-3x mb-3"></i>
                            <p>No recent activities</p>
                        </div>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($widgets['recent_activities'] as $activity): ?>
                                <div class="list-group-item d-flex align-items-center">
                                    <div class="mr-3">
                                        <i class="<?= $activity['icon'] ?> text-<?= $activity['color'] ?>"></i>
                                    </div>
                                    <div class="flex-grow-1">
                                        <div class="small text-gray-500"><?= date('M j, Y', strtotime($activity['date'])) ?></div>
                                        <div><?= htmlspecialchars($activity['message']) ?></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="col-lg-6 mb-4">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Quick Actions</h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-6 mb-3">
                            <a href="/students/create" class="btn btn-primary btn-block">
                                <i class="fas fa-user-plus"></i><br>
                                <small>Add Student</small>
                            </a>
                        </div>
                        <div class="col-6 mb-3">
                            <a href="/attendance/student-register" class="btn btn-info btn-block">
                                <i class="fas fa-calendar-check"></i><br>
                                <small>Mark Attendance</small>
                            </a>
                        </div>
                        <div class="col-6 mb-3">
                            <a href="/fees/create" class="btn btn-success btn-block">
                                <i class="fas fa-rupee-sign"></i><br>
                                <small>Create Fee</small>
                            </a>
                        </div>
                        <div class="col-6 mb-3">
                            <a href="/exams/create" class="btn btn-warning btn-block">
                                <i class="fas fa-graduation-cap"></i><br>
                                <small>Create Exam</small>
                            </a>
                        </div>
                        <div class="col-6 mb-3">
                            <a href="/library/books" class="btn btn-secondary btn-block">
                                <i class="fas fa-book"></i><br>
                                <small>Manage Library</small>
                            </a>
                        </div>
                        <div class="col-6 mb-3">
                            <a href="/homework/create" class="btn btn-dark btn-block">
                                <i class="fas fa-tasks"></i><br>
                                <small>Add Homework</small>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>