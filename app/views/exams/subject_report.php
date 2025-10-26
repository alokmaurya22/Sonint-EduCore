<?php $this->layout('layouts/app', ['title' => $title]) ?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="mb-0">Subject Performance Report</h2>
                    <small class="text-muted">
                        <?= htmlspecialchars($report['subject']['name']) ?> - <?= htmlspecialchars($report['exam']['name']) ?>
                    </small>
                </div>
                <div>
                    <a href="/exams/<?= $report['exam']['id'] ?>" class="btn btn-secondary me-2">
                        <i class="fas fa-arrow-left"></i> Back to Exam
                    </a>
                    <button type="button" class="btn btn-primary" onclick="window.print()">
                        <i class="fas fa-print"></i> Print Report
                    </button>
                </div>
            </div>

            <!-- Report Header -->
            <div class="card mb-4">
                <div class="card-header">
                    <h6 class="mb-0">Report Summary</h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="text-center">
                                <h4 class="text-primary"><?= $report['statistics']['total_students'] ?></h4>
                                <small class="text-muted">Total Students</small>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-center">
                                <h4 class="text-success"><?= $report['statistics']['passed_students'] ?></h4>
                                <small class="text-muted">Passed</small>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-center">
                                <h4 class="text-danger"><?= $report['statistics']['failed_students'] ?></h4>
                                <small class="text-muted">Failed</small>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-center">
                                <h4 class="text-info"><?= $report['statistics']['pass_percentage'] ?>%</h4>
                                <small class="text-muted">Pass Rate</small>
                            </div>
                        </div>
                    </div>
                    
                    <hr>
                    
                    <div class="row">
                        <div class="col-md-4">
                            <div class="text-center">
                                <h5 class="text-primary"><?= $report['statistics']['average_percentage'] ?>%</h5>
                                <small class="text-muted">Class Average</small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="text-center">
                                <h5 class="text-success"><?= $report['statistics']['highest_marks'] ?></h5>
                                <small class="text-muted">Highest Marks</small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="text-center">
                                <h5 class="text-warning"><?= $report['statistics']['lowest_marks'] ?></h5>
                                <small class="text-muted">Lowest Marks</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Performance Chart -->
            <div class="row mb-4">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h6 class="mb-0">Grade Distribution</h6>
                        </div>
                        <div class="card-body">
                            <canvas id="gradeChart" width="400" height="300"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h6 class="mb-0">Performance Analysis</h6>
                        </div>
                        <div class="card-body">
                            <div class="progress mb-3">
                                <div class="progress-bar bg-success" style="width: <?= $report['statistics']['pass_percentage'] ?>%">
                                    Pass Rate: <?= $report['statistics']['pass_percentage'] ?>%
                                </div>
                            </div>
                            
                            <div class="progress mb-3">
                                <div class="progress-bar bg-primary" style="width: <?= $report['statistics']['average_percentage'] ?>%">
                                    Average: <?= $report['statistics']['average_percentage'] ?>%
                                </div>
                            </div>
                            
                            <div class="row mt-3">
                                <div class="col-6">
                                    <div class="text-center p-2 bg-light rounded">
                                        <strong>Excellence</strong><br>
                                        <span class="text-success">
                                            <?= count(array_filter($report['students'], function($s) { return $s['percentage'] >= 90; })) ?> students (90%+)
                                        </span>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="text-center p-2 bg-light rounded">
                                        <strong>Need Improvement</strong><br>
                                        <span class="text-danger">
                                            <?= count(array_filter($report['students'], function($s) { return $s['percentage'] < 40; })) ?> students (<40%)
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Detailed Results -->
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0">Student-wise Performance</h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Rank</th>
                                    <th>Roll No.</th>
                                    <th>Student Name</th>
                                    <th>Marks Obtained</th>
                                    <th>Max Marks</th>
                                    <th>Percentage</th>
                                    <th>Grade</th>
                                    <th>Status</th>
                                    <th>Performance</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($report['students'] as $student): ?>
                                    <tr>
                                        <td>
                                            <?php if ($student['rank'] <= 3): ?>
                                                <span class="badge badge-<?= $student['rank'] == 1 ? 'warning' : ($student['rank'] == 2 ? 'secondary' : 'dark') ?>">
                                                    #<?= $student['rank'] ?>
                                                </span>
                                            <?php else: ?>
                                                #<?= $student['rank'] ?>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= htmlspecialchars($student['student']['roll_number'] ?? 'N/A') ?></td>
                                        <td>
                                            <strong><?= htmlspecialchars($student['student']['first_name'] . ' ' . $student['student']['last_name']) ?></strong>
                                            <?php if ($student['rank'] <= 3): ?>
                                                <i class="fas fa-trophy text-<?= $student['rank'] == 1 ? 'warning' : ($student['rank'] == 2 ? 'secondary' : 'dark') ?>"></i>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= $student['marks_obtained'] ?></td>
                                        <td><?= $student['max_marks'] ?></td>
                                        <td>
                                            <span class="badge <?= $student['percentage'] >= 90 ? 'badge-success' : ($student['percentage'] >= 60 ? 'badge-primary' : ($student['percentage'] >= 40 ? 'badge-warning' : 'badge-danger')) ?>">
                                                <?= number_format($student['percentage'], 1) ?>%
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge <?= $this->getGradeBadgeClass($student['grade']) ?>">
                                                <?= $student['grade'] ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="<?= $student['status'] === 'Pass' ? 'text-success' : 'text-danger' ?>">
                                                <strong><?= $student['status'] ?></strong>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="progress" style="height: 20px;">
                                                <div class="progress-bar <?= $student['percentage'] >= 60 ? 'bg-success' : ($student['percentage'] >= 40 ? 'bg-warning' : 'bg-danger') ?>" 
                                                     style="width: <?= $student['percentage'] ?>%">
                                                    <?= number_format($student['percentage'], 1) ?>%
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Report Footer -->
            <div class="text-center mt-4 mb-4">
                <small class="text-muted">
                    Report generated on: <?= date('d-m-Y H:i:s', strtotime($report['generated_at'])) ?>
                </small>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
$(document).ready(function() {
    // Grade distribution chart
    const ctx = document.getElementById('gradeChart').getContext('2d');
    
    // Calculate grade distribution
    let gradeDistribution = {
        'A+': 0, 'A': 0, 'B+': 0, 'B': 0, 'C+': 0, 'C': 0, 'D': 0, 'F': 0
    };
    
    <?php foreach ($report['students'] as $student): ?>
        let grade = '<?= $student['grade'] ?>';
        if (gradeDistribution.hasOwnProperty(grade)) {
            gradeDistribution[grade]++;
        }
    <?php endforeach; ?>

    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: Object.keys(gradeDistribution),
            datasets: [{
                data: Object.values(gradeDistribution),
                backgroundColor: [
                    '#28a745', // A+ - Green
                    '#20c997', // A - Teal
                    '#007bff', // B+ - Blue
                    '#6f42c1', // B - Purple
                    '#fd7e14', // C+ - Orange
                    '#ffc107', // C - Yellow
                    '#6c757d', // D - Gray
                    '#dc3545'  // F - Red
                ]
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'bottom'
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            let total = context.dataset.data.reduce((a, b) => a + b, 0);
                            let percentage = ((context.parsed / total) * 100).toFixed(1);
                            return context.label + ': ' + context.parsed + ' (' + percentage + '%)';
                        }
                    }
                }
            }
        }
    });
});
</script>

<style>
@media print {
    .btn, .card-header {
        display: none !important;
    }
    
    .card {
        border: none !important;
        box-shadow: none !important;
    }
    
    .table {
        font-size: 12px;
    }
}

.progress {
    background-color: #e9ecef;
}

.badge {
    font-size: 0.75em;
}

.table td, .table th {
    vertical-align: middle;
}

.fa-trophy {
    margin-left: 0.5rem;
}

.bg-light {
    background-color: #f8f9fa !important;
}
</style>

<?php
// Helper function to get badge class for grades
function getGradeBadgeClass($grade) {
    switch($grade) {
        case 'A+':
        case 'A': return 'badge-success';
        case 'B+':
        case 'B': return 'badge-primary';
        case 'C+':
        case 'C': return 'badge-warning';
        case 'D': return 'badge-secondary';
        case 'F': return 'badge-danger';
        default: return 'badge-secondary';
    }
}

// Make the function available to the view
$this->getGradeBadgeClass = 'getGradeBadgeClass';
?>