<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?? 'Analytics Dashboard' ?></title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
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
        
        .chart-container {
            position: relative;
            height: 400px;
            margin-bottom: 2rem;
        }
        
        .chart-small {
            height: 300px;
        }
        
        .stats-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 1rem;
        }
        
        .stats-card h3 {
            font-size: 2.5rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
        }
        
        .stats-card p {
            margin-bottom: 0;
            opacity: 0.9;
        }
        
        .filter-controls {
            background: white;
            padding: 1rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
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

    <div class="container-fluid py-4">
        <!-- Page Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h3 mb-0 text-gray-800">Analytics Dashboard</h1>
                <p class="mb-0 text-muted">Comprehensive school performance insights</p>
            </div>
            <div class="btn-group">
                <button class="btn btn-outline-primary" onclick="refreshAllCharts()">
                    <i class="fas fa-sync-alt"></i> Refresh
                </button>
                <div class="btn-group">
                    <button type="button" class="btn btn-outline-success dropdown-toggle" data-bs-toggle="dropdown">
                        <i class="fas fa-download"></i> Export
                    </button>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="/analytics/export?type=attendance&format=csv">Attendance CSV</a></li>
                        <li><a class="dropdown-item" href="/analytics/export?type=fees&format=csv">Fee Collection CSV</a></li>
                        <li><a class="dropdown-item" href="/analytics/export?type=performance&format=csv">Performance CSV</a></li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Real-time Stats Cards -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="stats-card">
                    <h3><?= $realTimeStats['today_attendance']['present'] ?></h3>
                    <p>Students Present Today</p>
                    <small>Out of <?= $realTimeStats['today_attendance']['total_students'] ?> total students</small>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                    <h3>₹<?= number_format($realTimeStats['this_month_collection'], 0) ?></h3>
                    <p>This Month Collection</p>
                    <small>Fee payments received</small>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                    <h3>₹<?= number_format($realTimeStats['pending_fees'], 0) ?></h3>
                    <p>Pending Fees</p>
                    <small>Outstanding payments</small>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);">
                    <h3><?= $realTimeStats['upcoming_exams'] ?></h3>
                    <p>Upcoming Exams</p>
                    <small>Next 30 days</small>
                </div>
            </div>
        </div>

        <!-- Filter Controls -->
        <div class="filter-controls">
            <div class="row align-items-center">
                <div class="col-md-3">
                    <label class="form-label">Time Period:</label>
                    <select class="form-select" id="timePeriodFilter" onchange="updateCharts()">
                        <option value="week">Last 7 Days</option>
                        <option value="month" selected>Last 30 Days</option>
                        <option value="quarter">Last 90 Days</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Chart Type:</label>
                    <select class="form-select" id="chartTypeFilter" onchange="updateChartTypes()">
                        <option value="line">Line Chart</option>
                        <option value="bar" selected>Bar Chart</option>
                        <option value="area">Area Chart</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Auto Refresh:</label>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="autoRefresh" checked>
                        <label class="form-check-label" for="autoRefresh">
                            Every 5 minutes
                        </label>
                    </div>
                </div>
                <div class="col-md-3">
                    <label class="form-label">&nbsp;</label>
                    <div>
                        <button class="btn btn-primary" onclick="generateReport()">
                            <i class="fas fa-file-alt"></i> Generate Report
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Charts Row 1 -->
        <div class="row mb-4">
            <!-- Attendance Trends -->
            <div class="col-lg-8">
                <div class="card shadow">
                    <div class="card-header py-3 d-flex justify-content-between align-items-center">
                        <h6 class="m-0 font-weight-bold text-primary">Attendance Trends</h6>
                        <div class="btn-group btn-group-sm">
                            <button class="btn btn-outline-primary" onclick="switchAttendanceView('daily')">Daily</button>
                            <button class="btn btn-outline-primary active" onclick="switchAttendanceView('weekly')">Weekly</button>
                            <button class="btn btn-outline-primary" onclick="switchAttendanceView('monthly')">Monthly</button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="attendanceTrendsChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Student Strength by Gender -->
            <div class="col-lg-4">
                <div class="card shadow">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">Student Distribution</h6>
                    </div>
                    <div class="card-body">
                        <div class="chart-container chart-small">
                            <canvas id="studentDistributionChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Charts Row 2 -->
        <div class="row mb-4">
            <!-- Fee Collection Trends -->
            <div class="col-lg-6">
                <div class="card shadow">
                    <div class="card-header py-3 d-flex justify-content-between align-items-center">
                        <h6 class="m-0 font-weight-bold text-primary">Fee Collection Trends</h6>
                        <div class="btn-group btn-group-sm">
                            <button class="btn btn-outline-success" onclick="switchFeeView('6months')">6 Months</button>
                            <button class="btn btn-outline-success active" onclick="switchFeeView('12months')">12 Months</button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="feeCollectionChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Class Strength -->
            <div class="col-lg-6">
                <div class="card shadow">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">Class-wise Student Strength</h6>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="classStrengthChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Charts Row 3 -->
        <div class="row mb-4">
            <!-- Exam Performance by Subject -->
            <div class="col-lg-8">
                <div class="card shadow">
                    <div class="card-header py-3 d-flex justify-content-between align-items-center">
                        <h6 class="m-0 font-weight-bold text-primary">Subject Performance Analysis</h6>
                        <select class="form-select form-select-sm" style="width: auto;" id="examFilter" onchange="updateExamPerformance()">
                            <option value="">All Exams</option>
                            <!-- Exam options will be populated dynamically -->
                        </select>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="subjectPerformanceChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Performance Summary -->
            <div class="col-lg-4">
                <div class="card shadow">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">Performance Summary</h6>
                    </div>
                    <div class="card-body">
                        <div class="performance-metrics">
                            <div class="metric-item mb-3">
                                <div class="d-flex justify-content-between">
                                    <span>Average Attendance</span>
                                    <strong class="text-success">85.2%</strong>
                                </div>
                                <div class="progress mt-1">
                                    <div class="progress-bar bg-success" style="width: 85.2%"></div>
                                </div>
                            </div>
                            <div class="metric-item mb-3">
                                <div class="d-flex justify-content-between">
                                    <span>Fee Collection Rate</span>
                                    <strong class="text-info">92.8%</strong>
                                </div>
                                <div class="progress mt-1">
                                    <div class="progress-bar bg-info" style="width: 92.8%"></div>
                                </div>
                            </div>
                            <div class="metric-item mb-3">
                                <div class="d-flex justify-content-between">
                                    <span>Average Performance</span>
                                    <strong class="text-warning">78.5%</strong>
                                </div>
                                <div class="progress mt-1">
                                    <div class="progress-bar bg-warning" style="width: 78.5%"></div>
                                </div>
                            </div>
                            <div class="metric-item">
                                <div class="d-flex justify-content-between">
                                    <span>Student Satisfaction</span>
                                    <strong class="text-primary">88.9%</strong>
                                </div>
                                <div class="progress mt-1">
                                    <div class="progress-bar bg-primary" style="width: 88.9%"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // Chart instances
        let charts = {};
        let autoRefreshInterval;

        // Initialize all charts when page loads
        document.addEventListener('DOMContentLoaded', function() {
            initializeAllCharts();
            setupAutoRefresh();
        });

        function initializeAllCharts() {
            initializeAttendanceChart();
            initializeStudentDistributionChart();
            initializeFeeCollectionChart();
            initializeClassStrengthChart();
            initializeSubjectPerformanceChart();
        }

        function initializeAttendanceChart() {
            const ctx = document.getElementById('attendanceTrendsChart').getContext('2d');
            
            // Use the analytics data passed from PHP
            const attendanceData = <?= json_encode($analytics['attendance_trends']) ?>;
            
            charts.attendance = new Chart(ctx, {
                type: 'line',
                data: attendanceData,
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'top',
                        },
                        title: {
                            display: true,
                            text: 'Daily Attendance Trends'
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });
        }

        function initializeStudentDistributionChart() {
            const ctx = document.getElementById('studentDistributionChart').getContext('2d');
            
            const genderData = <?= json_encode($analytics['student_strength']['gender']) ?>;
            
            charts.studentDistribution = new Chart(ctx, {
                type: 'doughnut',
                data: genderData,
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                        }
                    }
                }
            });
        }

        function initializeFeeCollectionChart() {
            const ctx = document.getElementById('feeCollectionChart').getContext('2d');
            
            const feeData = <?= json_encode($analytics['fee_collection_trends']) ?>;
            
            charts.feeCollection = new Chart(ctx, {
                type: 'line',
                data: feeData,
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'top',
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) {
                                    return '₹' + value.toLocaleString();
                                }
                            }
                        }
                    }
                }
            });
        }

        function initializeClassStrengthChart() {
            const ctx = document.getElementById('classStrengthChart').getContext('2d');
            
            const classData = <?= json_encode($analytics['student_strength']['class_strength']) ?>;
            
            charts.classStrength = new Chart(ctx, {
                type: 'bar',
                data: classData,
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });
        }

        function initializeSubjectPerformanceChart() {
            const ctx = document.getElementById('subjectPerformanceChart').getContext('2d');
            
            const performanceData = <?= json_encode($analytics['exam_performance']['subject_performance']) ?>;
            
            charts.subjectPerformance = new Chart(ctx, {
                type: 'radar',
                data: performanceData,
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        r: {
                            beginAtZero: true,
                            max: 100
                        }
                    }
                }
            });
        }

        function refreshAllCharts() {
            // Show loading indicator
            document.body.style.cursor = 'wait';
            
            // Refresh real-time stats
            fetch('/analytics/data?type=real_time_stats')
                .then(response => response.json())
                .then(data => {
                    updateStatsCards(data);
                })
                .catch(error => console.error('Error refreshing stats:', error));

            // Refresh all chart data
            setTimeout(() => {
                location.reload(); // Simple refresh for now
            }, 1000);
        }

        function updateStatsCards(stats) {
            // Update the stats cards with new data
            // This would update the real-time statistics
        }

        function setupAutoRefresh() {
            const autoRefreshCheckbox = document.getElementById('autoRefresh');
            
            if (autoRefreshCheckbox.checked) {
                autoRefreshInterval = setInterval(refreshAllCharts, 300000); // 5 minutes
            }
            
            autoRefreshCheckbox.addEventListener('change', function() {
                if (this.checked) {
                    autoRefreshInterval = setInterval(refreshAllCharts, 300000);
                } else {
                    clearInterval(autoRefreshInterval);
                }
            });
        }

        function updateCharts() {
            const period = document.getElementById('timePeriodFilter').value;
            // Update charts based on selected period
            refreshAllCharts();
        }

        function updateChartTypes() {
            const chartType = document.getElementById('chartTypeFilter').value;
            // Update chart types
            if (charts.attendance) {
                charts.attendance.config.type = chartType;
                charts.attendance.update();
            }
        }

        function generateReport() {
            // Generate comprehensive report
            window.open('/analytics/report', '_blank');
        }

        // Chart view switching functions
        function switchAttendanceView(view) {
            // Update attendance chart view
            document.querySelectorAll('[onclick*="switchAttendanceView"]').forEach(btn => {
                btn.classList.remove('active');
            });
            event.target.classList.add('active');
        }

        function switchFeeView(period) {
            // Update fee collection chart period
            document.querySelectorAll('[onclick*="switchFeeView"]').forEach(btn => {
                btn.classList.remove('active');
            });
            event.target.classList.add('active');
        }

        function updateExamPerformance() {
            const examId = document.getElementById('examFilter').value;
            // Update exam performance chart
        }
    </script>
</body>
</html>