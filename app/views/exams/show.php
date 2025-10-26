<?php $this->layout('layouts/app', ['title' => $title]) ?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="mb-0"><?= htmlspecialchars($exam['name']) ?></h2>
                    <small class="text-muted">
                        <?= ucfirst(str_replace('_', ' ', $exam['exam_type'])) ?> | 
                        <?= date('M d, Y', strtotime($exam['start_date'])) ?> - <?= date('M d, Y', strtotime($exam['end_date'])) ?>
                    </small>
                </div>
                <div>
                    <a href="/exams" class="btn btn-secondary me-2">
                        <i class="fas fa-arrow-left"></i> Back to Exams
                    </a>
                    <?php if ($_SESSION['role'] === 'admin' || $_SESSION['role'] === 'teacher'): ?>
                        <div class="btn-group">
                            <a href="/exams/<?= $exam['id'] ?>/marks" class="btn btn-success">
                                <i class="fas fa-edit"></i> Enter Marks
                            </a>
                            <a href="/exams/<?= $exam['id'] ?>/edit" class="btn btn-warning">
                                <i class="fas fa-pencil-alt"></i> Edit
                            </a>
                            <?php if (!$exam['is_published']): ?>
                                <button type="button" class="btn btn-info" id="publish-results">
                                    <i class="fas fa-eye"></i> Publish Results
                                </button>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="row">
                <!-- Exam Statistics -->
                <div class="col-md-8">
                    <div class="card mb-4">
                        <div class="card-header">
                            <h6 class="mb-0">Exam Statistics</h6>
                        </div>
                        <div class="card-body">
                            <?php if ($analytics['success']): ?>
                                <div class="row">
                                    <div class="col-md-3">
                                        <div class="text-center">
                                            <h4 class="text-primary"><?= $analytics['statistics']['total_students'] ?></h4>
                                            <small class="text-muted">Total Students</small>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="text-center">
                                            <h4 class="text-info"><?= $analytics['statistics']['appeared_students'] ?></h4>
                                            <small class="text-muted">Appeared</small>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="text-center">
                                            <h4 class="text-success"><?= $analytics['statistics']['passed_students'] ?></h4>
                                            <small class="text-muted">Passed</small>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="text-center">
                                            <h4 class="text-danger"><?= $analytics['statistics']['failed_students'] ?></h4>
                                            <small class="text-muted">Failed</small>
                                        </div>
                                    </div>
                                </div>
                                
                                <hr>
                                
                                <div class="row">
                                    <div class="col-md-3">
                                        <div class="text-center">
                                            <h5 class="text-success"><?= $analytics['statistics']['pass_percentage'] ?>%</h5>
                                            <small class="text-muted">Pass Rate</small>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="text-center">
                                            <h5 class="text-primary"><?= $analytics['statistics']['average_percentage'] ?>%</h5>
                                            <small class="text-muted">Average</small>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="text-center">
                                            <h5 class="text-success"><?= $analytics['statistics']['highest_percentage'] ?>%</h5>
                                            <small class="text-muted">Highest</small>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="text-center">
                                            <h5 class="text-warning"><?= $analytics['statistics']['lowest_percentage'] ?>%</h5>
                                            <small class="text-muted">Lowest</small>
                                        </div>
                                    </div>
                                </div>
                            <?php else: ?>
                                <p class="text-muted">No statistics available yet. Enter marks to see exam statistics.</p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Subject-wise Analysis -->
                    <?php if ($analytics['success'] && !empty($analytics['subject_analysis'])): ?>
                        <div class="card mb-4">
                            <div class="card-header">
                                <h6 class="mb-0">Subject-wise Performance</h6>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Subject</th>
                                                <th>Students</th>
                                                <th>Average %</th>
                                                <th>Highest</th>
                                                <th>Lowest</th>
                                                <th>Performance</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($analytics['subject_analysis'] as $subject): ?>
                                                <tr>
                                                    <td><strong><?= htmlspecialchars($subject['subject_name']) ?></strong></td>
                                                    <td><?= $subject['total_students'] ?></td>
                                                    <td>
                                                        <span class="badge <?= $subject['average_percentage'] >= 60 ? 'badge-success' : ($subject['average_percentage'] >= 40 ? 'badge-warning' : 'badge-danger') ?>">
                                                            <?= $subject['average_percentage'] ?>%
                                                        </span>
                                                    </td>
                                                    <td><?= $subject['highest_marks'] ?></td>
                                                    <td><?= $subject['lowest_marks'] ?></td>
                                                    <td>
                                                        <div class="progress" style="height: 20px;">
                                                            <div class="progress-bar <?= $subject['average_percentage'] >= 60 ? 'bg-success' : ($subject['average_percentage'] >= 40 ? 'bg-warning' : 'bg-danger') ?>" 
                                                                 style="width: <?= $subject['average_percentage'] ?>%">
                                                                <?= $subject['average_percentage'] ?>%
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
                    <?php endif; ?>

                    <!-- Top Performers -->
                    <?php if ($rankings['success'] && !empty($rankings['rankings'])): ?>
                        <div class="card">
                            <div class="card-header">
                                <h6 class="mb-0">Class Rankings</h6>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Rank</th>
                                                <th>Roll No.</th>
                                                <th>Student Name</th>
                                                <th>Total Marks</th>
                                                <th>Percentage</th>
                                                <th>Grade</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach (array_slice($rankings['rankings'], 0, 20) as $ranking): ?>
                                                <tr>
                                                    <td>
                                                        <?php if ($ranking['rank'] <= 3): ?>
                                                            <span class="badge badge-<?= $ranking['rank'] == 1 ? 'warning' : ($ranking['rank'] == 2 ? 'secondary' : 'dark') ?>">
                                                                #<?= $ranking['rank'] ?>
                                                            </span>
                                                        <?php else: ?>
                                                            #<?= $ranking['rank'] ?>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><?= htmlspecialchars($ranking['roll_number'] ?? 'N/A') ?></td>
                                                    <td>
                                                        <strong><?= htmlspecialchars($ranking['student_name'] ?? 'Unknown') ?></strong>
                                                        <?php if ($ranking['rank'] <= 3): ?>
                                                            <i class="fas fa-trophy text-<?= $ranking['rank'] == 1 ? 'warning' : ($ranking['rank'] == 2 ? 'secondary' : 'dark') ?>"></i>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><?= $ranking['total_obtained'] ?>/<?= $ranking['total_max'] ?></td>
                                                    <td>
                                                        <span class="badge <?= $ranking['percentage'] >= 90 ? 'badge-success' : ($ranking['percentage'] >= 60 ? 'badge-primary' : ($ranking['percentage'] >= 40 ? 'badge-warning' : 'badge-danger')) ?>">
                                                            <?= number_format($ranking['percentage'], 1) ?>%
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <?php 
                                                        $grade = $ranking['percentage'] >= 90 ? 'A+' : 
                                                                ($ranking['percentage'] >= 80 ? 'A' : 
                                                                ($ranking['percentage'] >= 70 ? 'B+' : 
                                                                ($ranking['percentage'] >= 60 ? 'B' : 
                                                                ($ranking['percentage'] >= 50 ? 'C+' : 
                                                                ($ranking['percentage'] >= 40 ? 'C' : 
                                                                ($ranking['percentage'] >= 35 ? 'D' : 'F'))))));
                                                        ?>
                                                        <span class="badge <?= $grade === 'A+' || $grade === 'A' ? 'badge-success' : ($grade === 'B+' || $grade === 'B' ? 'badge-primary' : ($grade === 'C+' || $grade === 'C' ? 'badge-warning' : ($grade === 'D' ? 'badge-secondary' : 'badge-danger'))) ?>">
                                                            <?= $grade ?>
                                                        </span>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                
                                <?php if (count($rankings['rankings']) > 20): ?>
                                    <div class="text-center mt-3">
                                        <button type="button" class="btn btn-outline-primary" id="show-all-rankings">
                                            Show All <?= count($rankings['rankings']) ?> Students
                                        </button>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Exam Details Sidebar -->
                <div class="col-md-4">
                    <div class="card mb-4">
                        <div class="card-header">
                            <h6 class="mb-0">Exam Details</h6>
                        </div>
                        <div class="card-body">
                            <dl class="row">
                                <dt class="col-sm-5">Name:</dt>
                                <dd class="col-sm-7"><?= htmlspecialchars($exam['name']) ?></dd>
                                
                                <dt class="col-sm-5">Type:</dt>
                                <dd class="col-sm-7">
                                    <span class="badge badge-secondary">
                                        <?= ucfirst(str_replace('_', ' ', $exam['exam_type'])) ?>
                                    </span>
                                </dd>
                                
                                <dt class="col-sm-5">Start Date:</dt>
                                <dd class="col-sm-7"><?= date('M d, Y', strtotime($exam['start_date'])) ?></dd>
                                
                                <dt class="col-sm-5">End Date:</dt>
                                <dd class="col-sm-7"><?= date('M d, Y', strtotime($exam['end_date'])) ?></dd>
                                
                                <dt class="col-sm-5">Max Marks:</dt>
                                <dd class="col-sm-7"><?= $exam['max_marks'] ?></dd>
                                
                                <dt class="col-sm-5">Passing Marks:</dt>
                                <dd class="col-sm-7"><?= $exam['passing_marks'] ?></dd>
                                
                                <dt class="col-sm-5">Status:</dt>
                                <dd class="col-sm-7">
                                    <?php if ($exam['is_published']): ?>
                                        <span class="badge badge-success">Published</span>
                                    <?php else: ?>
                                        <span class="badge badge-warning">Draft</span>
                                    <?php endif; ?>
                                </dd>
                            </dl>
                        </div>
                    </div>

                    <!-- Quick Actions -->
                    <?php if ($_SESSION['role'] === 'admin' || $_SESSION['role'] === 'teacher'): ?>
                        <div class="card mb-4">
                            <div class="card-header">
                                <h6 class="mb-0">Quick Actions</h6>
                            </div>
                            <div class="card-body">
                                <div class="d-grid gap-2">
                                    <a href="/exams/<?= $exam['id'] ?>/marks" class="btn btn-success btn-sm">
                                        <i class="fas fa-edit"></i> Enter/Edit Marks
                                    </a>
                                    <button type="button" class="btn btn-info btn-sm" id="download-marksheets">
                                        <i class="fas fa-download"></i> Download Marksheets
                                    </button>
                                    <button type="button" class="btn btn-primary btn-sm" id="export-results">
                                        <i class="fas fa-file-excel"></i> Export Results
                                    </button>
                                    <?php if (!$exam['is_published']): ?>
                                        <button type="button" class="btn btn-warning btn-sm" id="publish-results-sidebar">
                                            <i class="fas fa-eye"></i> Publish Results
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Performance Chart -->
                    <div class="card">
                        <div class="card-header">
                            <h6 class="mb-0">Grade Distribution</h6>
                        </div>
                        <div class="card-body">
                            <canvas id="gradeChart" width="400" height="300"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
$(document).ready(function() {
    // Publish results
    $('#publish-results, #publish-results-sidebar').click(function() {
        if (confirm('Are you sure you want to publish the exam results? Students and parents will be able to view them.')) {
            $(this).prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Publishing...');
            
            $.post(`/exams/<?= $exam['id'] ?>/publish`)
                .done(function(response) {
                    if (response.success) {
                        showAlert('Exam results published successfully!', 'success');
                        setTimeout(function() {
                            location.reload();
                        }, 2000);
                    } else {
                        showAlert(response.message || 'Error publishing results', 'danger');
                    }
                })
                .fail(function() {
                    showAlert('Error publishing results. Please try again.', 'danger');
                })
                .always(function() {
                    $('#publish-results, #publish-results-sidebar').prop('disabled', false).html('<i class="fas fa-eye"></i> Publish Results');
                });
        }
    });

    // Download marksheets
    $('#download-marksheets').click(function() {
        window.open(`/exams/<?= $exam['id'] ?>/marksheets/download`, '_blank');
    });

    // Export results
    $('#export-results').click(function() {
        window.open(`/exams/<?= $exam['id'] ?>/export`, '_blank');
    });

    // Show all rankings
    $('#show-all-rankings').click(function() {
        // This would typically load more data via AJAX
        showAlert('Feature coming soon!', 'info');
    });

    // Grade distribution chart
    <?php if ($analytics['success'] && !empty($analytics['statistics'])): ?>
        const ctx = document.getElementById('gradeChart').getContext('2d');
        
        // Calculate grade distribution from rankings
        let gradeDistribution = {
            'A+': 0, 'A': 0, 'B+': 0, 'B': 0, 'C+': 0, 'C': 0, 'D': 0, 'F': 0
        };
        
        <?php if ($rankings['success']): ?>
            <?php foreach ($rankings['rankings'] as $ranking): ?>
                let percentage = <?= $ranking['percentage'] ?>;
                let grade = percentage >= 90 ? 'A+' : 
                           (percentage >= 80 ? 'A' : 
                           (percentage >= 70 ? 'B+' : 
                           (percentage >= 60 ? 'B' : 
                           (percentage >= 50 ? 'C+' : 
                           (percentage >= 40 ? 'C' : 
                           (percentage >= 35 ? 'D' : 'F'))))));
                gradeDistribution[grade]++;
            <?php endforeach; ?>
        <?php endif; ?>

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
                    }
                }
            }
        });
    <?php endif; ?>

    function showAlert(message, type) {
        let alertHtml = `
            <div class="alert alert-${type} alert-dismissible fade show" role="alert">
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        `;
        $('.container-fluid').prepend(alertHtml);
        
        setTimeout(function() {
            $('.alert').fadeOut();
        }, 5000);
    }
});
</script>

<style>
.progress {
    background-color: #e9ecef;
}

.badge {
    font-size: 0.75em;
}

.table td, .table th {
    vertical-align: middle;
}

dl.row dt {
    font-weight: 600;
}

.card-body .d-grid .btn {
    text-align: left;
}

.fa-trophy {
    margin-left: 0.5rem;
}
</style>