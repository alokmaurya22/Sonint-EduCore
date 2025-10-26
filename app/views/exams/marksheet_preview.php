<?php $this->layout('layouts/app', ['title' => $title]) ?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="mb-0">Marksheet Preview</h2>
                <div>
                    <a href="/exams/<?= $marksheet['exam']['id'] ?>" class="btn btn-secondary me-2">
                        <i class="fas fa-arrow-left"></i> Back to Exam
                    </a>
                    <a href="/exams/<?= $marksheet['exam']['id'] ?>/marksheet/<?= $marksheet['student']['id'] ?>/download" 
                       class="btn btn-primary" target="_blank">
                        <i class="fas fa-download"></i> Download HTML
                    </a>
                </div>
            </div>

            <div class="card">
                <div class="card-body p-0">
                    <!-- Marksheet Content -->
                    <div class="marksheet-container" style="background: white; padding: 40px;">
                        <div class="marksheet" style="max-width: 800px; margin: 0 auto; border: 2px solid #004aad; padding: 30px;">
                            <!-- Header -->
                            <div class="header text-center" style="border-bottom: 2px solid #004aad; padding-bottom: 20px; margin-bottom: 30px;">
                                <h1 style="color: #004aad; margin-bottom: 10px; font-size: 28px;">
                                    <?= htmlspecialchars($marksheet['school']['name'] ?? 'School Name') ?>
                                </h1>
                                <h3 style="color: #666; margin-bottom: 10px;">
                                    MARKSHEET - <?= htmlspecialchars($marksheet['exam']['name']) ?>
                                </h3>
                                <p style="margin: 0; color: #666;">
                                    Academic Session: <?= date('Y', strtotime($marksheet['exam']['start_date'])) ?>
                                </p>
                            </div>

                            <!-- Student Information -->
                            <div class="student-info row mb-4">
                                <div class="col-md-8">
                                    <table class="table table-borderless">
                                        <tr>
                                            <td width="30%"><strong>Student Name:</strong></td>
                                            <td><?= htmlspecialchars($marksheet['student']['first_name'] . ' ' . $marksheet['student']['last_name']) ?></td>
                                        </tr>
                                        <tr>
                                            <td><strong>Admission No:</strong></td>
                                            <td><?= htmlspecialchars($marksheet['student']['admission_number']) ?></td>
                                        </tr>
                                        <tr>
                                            <td><strong>Roll Number:</strong></td>
                                            <td><?= htmlspecialchars($marksheet['student']['roll_number'] ?? 'N/A') ?></td>
                                        </tr>
                                        <tr>
                                            <td><strong>Class:</strong></td>
                                            <td>Class <?= htmlspecialchars($marksheet['student']['class_id']) ?></td>
                                        </tr>
                                        <tr>
                                            <td><strong>Date of Birth:</strong></td>
                                            <td><?= date('d-m-Y', strtotime($marksheet['student']['date_of_birth'])) ?></td>
                                        </tr>
                                    </table>
                                </div>
                                <div class="col-md-4 text-center">
                                    <div class="student-photo" style="width: 120px; height: 150px; border: 2px solid #ddd; margin: 0 auto; display: flex; align-items: center; justify-content: center; background-color: #f8f9fa;">
                                        <?php if (!empty($marksheet['student']['photo_path'])): ?>
                                            <img src="<?= htmlspecialchars($marksheet['student']['photo_path']) ?>" 
                                                 style="max-width: 100%; max-height: 100%;" alt="Student Photo">
                                        <?php else: ?>
                                            <span class="text-muted">No Photo</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <!-- Marks Table -->
                            <div class="marks-section mb-4">
                                <table class="table table-bordered">
                                    <thead style="background-color: #004aad; color: white;">
                                        <tr>
                                            <th>Subject</th>
                                            <th>Max Marks</th>
                                            <th>Marks Obtained</th>
                                            <th>Percentage</th>
                                            <th>Grade</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($marksheet['subjects'] as $subject): ?>
                                            <tr>
                                                <td><strong><?= htmlspecialchars($subject['name']) ?></strong></td>
                                                <td class="text-center"><?= $subject['max_marks'] ?></td>
                                                <td class="text-center"><?= $subject['marks_obtained'] ?></td>
                                                <td class="text-center"><?= number_format($subject['percentage'], 1) ?>%</td>
                                                <td class="text-center">
                                                    <span class="badge <?= $this->getGradeBadgeClass($subject['grade']) ?>">
                                                        <?= $subject['grade'] ?>
                                                    </span>
                                                </td>
                                                <td class="text-center">
                                                    <span class="<?= $subject['status'] === 'Pass' ? 'text-success' : 'text-danger' ?>">
                                                        <strong><?= $subject['status'] ?></strong>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                        
                                        <!-- Total Row -->
                                        <tr style="background-color: #e9ecef; font-weight: bold;">
                                            <td><strong>TOTAL</strong></td>
                                            <td class="text-center"><?= $marksheet['performance']['total_max'] ?></td>
                                            <td class="text-center"><?= $marksheet['performance']['total_obtained'] ?></td>
                                            <td class="text-center"><?= number_format($marksheet['performance']['percentage'], 1) ?>%</td>
                                            <td class="text-center">
                                                <span class="badge <?= $this->getGradeBadgeClass($marksheet['performance']['overall_grade']) ?>">
                                                    <?= $marksheet['performance']['overall_grade'] ?>
                                                </span>
                                            </td>
                                            <td class="text-center">
                                                <span class="<?= $marksheet['overall_status'] === 'PASS' ? 'text-success' : 'text-danger' ?>">
                                                    <strong><?= $marksheet['overall_status'] ?></strong>
                                                </span>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <!-- Summary Section -->
                            <div class="summary row mb-4">
                                <div class="col-md-4">
                                    <div class="summary-box text-center p-3" style="border: 1px solid #ddd; background-color: #f8f9fa;">
                                        <h5>Class Rank</h5>
                                        <div style="font-size: 32px; color: #004aad; font-weight: bold;">
                                            <?= $marksheet['rank'] ?? 'N/A' ?>
                                        </div>
                                        <small class="text-muted">out of <?= $marksheet['total_students'] ?> students</small>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="summary-box text-center p-3" style="border: 1px solid #ddd; background-color: #f8f9fa;">
                                        <h5>Overall Grade</h5>
                                        <div style="font-size: 32px; font-weight: bold;">
                                            <span class="badge <?= $this->getGradeBadgeClass($marksheet['performance']['overall_grade']) ?>" style="font-size: 24px;">
                                                <?= $marksheet['performance']['overall_grade'] ?>
                                            </span>
                                        </div>
                                        <small class="text-muted">GPA: <?= $marksheet['gpa'] ?>/4.0</small>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="summary-box text-center p-3" style="border: 1px solid #ddd; background-color: #f8f9fa;">
                                        <h5>Result</h5>
                                        <div style="font-size: 32px; font-weight: bold;">
                                            <span class="<?= $marksheet['overall_status'] === 'PASS' ? 'text-success' : 'text-danger' ?>">
                                                <?= $marksheet['overall_status'] ?>
                                            </span>
                                        </div>
                                        <small class="text-muted"><?= number_format($marksheet['performance']['percentage'], 1) ?>% Overall</small>
                                    </div>
                                </div>
                            </div>

                            <!-- Signature Section -->
                            <div class="signature-section row mt-5">
                                <div class="col-md-6 text-center">
                                    <div style="border-top: 1px solid #000; margin-top: 60px; padding-top: 10px;">
                                        <strong>Class Teacher</strong>
                                    </div>
                                </div>
                                <div class="col-md-6 text-center">
                                    <div style="border-top: 1px solid #000; margin-top: 60px; padding-top: 10px;">
                                        <strong>Principal</strong>
                                    </div>
                                </div>
                            </div>

                            <!-- Footer -->
                            <div class="footer text-center mt-4" style="font-size: 12px; color: #666; border-top: 1px solid #ddd; padding-top: 20px;">
                                <p>Generated on: <?= date('d-m-Y H:i:s', strtotime($marksheet['generated_at'])) ?></p>
                                <p>This is a computer-generated marksheet and does not require a signature.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
@media print {
    .btn, .card-header, .navbar, .sidebar {
        display: none !important;
    }
    
    .marksheet-container {
        padding: 0 !important;
    }
    
    .marksheet {
        border: 2px solid #000 !important;
        page-break-inside: avoid;
    }
}

.table-borderless td {
    border: none !important;
    padding: 0.5rem 0.75rem;
}

.summary-box {
    border-radius: 5px;
}

.badge {
    font-size: 0.9em;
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