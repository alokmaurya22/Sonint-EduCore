<?php $this->layout('layouts/app', ['title' => $title]) ?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="mb-0"><?= htmlspecialchars($exam['name']) ?></h2>
                    <small class="text-muted">Marks Entry</small>
                </div>
                <a href="/exams/<?= $exam['id'] ?>" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Exam
                </a>
            </div>

            <div class="row">
                <div class="col-md-3">
                    <div class="card">
                        <div class="card-header">
                            <h6 class="mb-0">Subjects</h6>
                        </div>
                        <div class="list-group list-group-flush">
                            <?php foreach ($subjects as $subject): ?>
                                <a href="#" class="list-group-item list-group-item-action subject-tab" 
                                   data-subject-id="<?= $subject['id'] ?>" 
                                   data-subject-name="<?= htmlspecialchars($subject['name']) ?>">
                                    <?= htmlspecialchars($subject['name']) ?>
                                    <span class="badge badge-secondary float-right marks-status" id="status-<?= $subject['id'] ?>">
                                        Not Started
                                    </span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <div class="col-md-9">
                    <div class="card">
                        <div class="card-header">
                            <div class="d-flex justify-content-between align-items-center">
                                <h6 class="mb-0">
                                    Marks Entry - <span id="current-subject">Select a subject</span>
                                </h6>
                                <div>
                                    <button type="button" class="btn btn-sm btn-success" id="save-marks" disabled>
                                        <i class="fas fa-save"></i> Save Marks
                                    </button>
                                    <button type="button" class="btn btn-sm btn-info" id="auto-calculate" disabled>
                                        <i class="fas fa-calculator"></i> Auto Calculate Grades
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="card-body">
                            <div id="marks-entry-form" style="display: none;">
                                <form id="marks-form">
                                    <input type="hidden" id="current-subject-id" name="subject_id">
                                    
                                    <div class="row mb-3">
                                        <div class="col-md-6">
                                            <label class="form-label">Maximum Marks for this Subject</label>
                                            <input type="number" class="form-control" id="subject-max-marks" 
                                                   value="<?= $exam['max_marks'] ?>" min="1" max="1000">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Passing Marks</label>
                                            <input type="number" class="form-control" id="subject-passing-marks" 
                                                   value="<?= $exam['passing_marks'] ?>" min="1" readonly>
                                        </div>
                                    </div>

                                    <div class="table-responsive">
                                        <table class="table table-bordered table-hover">
                                            <thead class="table-light">
                                                <tr>
                                                    <th width="5%">#</th>
                                                    <th width="15%">Roll No.</th>
                                                    <th width="30%">Student Name</th>
                                                    <th width="15%">Marks Obtained</th>
                                                    <th width="15%">Max Marks</th>
                                                    <th width="10%">Percentage</th>
                                                    <th width="10%">Grade</th>
                                                </tr>
                                            </thead>
                                            <tbody id="students-marks-table">
                                                <?php $index = 1; ?>
                                                <?php foreach ($students as $student): ?>
                                                    <tr data-student-id="<?= $student['id'] ?>">
                                                        <td><?= $index++ ?></td>
                                                        <td><?= htmlspecialchars($student['roll_number']) ?></td>
                                                        <td>
                                                            <strong><?= htmlspecialchars($student['first_name'] . ' ' . $student['last_name']) ?></strong>
                                                            <br><small class="text-muted"><?= htmlspecialchars($student['admission_number']) ?></small>
                                                        </td>
                                                        <td>
                                                            <input type="number" class="form-control marks-obtained" 
                                                                   name="marks[<?= $student['id'] ?>][obtained]" 
                                                                   min="0" step="0.5" data-student-id="<?= $student['id'] ?>">
                                                        </td>
                                                        <td>
                                                            <input type="number" class="form-control max-marks" 
                                                                   name="marks[<?= $student['id'] ?>][max]" 
                                                                   value="<?= $exam['max_marks'] ?>" 
                                                                   min="1" data-student-id="<?= $student['id'] ?>">
                                                        </td>
                                                        <td>
                                                            <span class="percentage" data-student-id="<?= $student['id'] ?>">-</span>%
                                                        </td>
                                                        <td>
                                                            <span class="badge grade" data-student-id="<?= $student['id'] ?>">-</span>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>

                                    <div class="row mt-3">
                                        <div class="col-md-12">
                                            <div class="alert alert-info">
                                                <h6>Grading Scale:</h6>
                                                <div class="row">
                                                    <div class="col-md-2"><strong>A+:</strong> 90-100%</div>
                                                    <div class="col-md-2"><strong>A:</strong> 80-89%</div>
                                                    <div class="col-md-2"><strong>B+:</strong> 70-79%</div>
                                                    <div class="col-md-2"><strong>B:</strong> 60-69%</div>
                                                    <div class="col-md-2"><strong>C+:</strong> 50-59%</div>
                                                    <div class="col-md-2"><strong>C:</strong> 40-49%</div>
                                                </div>
                                                <div class="row mt-1">
                                                    <div class="col-md-2"><strong>D:</strong> 35-39%</div>
                                                    <div class="col-md-2"><strong>F:</strong> Below 35%</div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </form>
                            </div>

                            <div id="no-subject-selected" class="text-center py-5">
                                <i class="fas fa-clipboard-list fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">Select a subject to start entering marks</h5>
                                <p class="text-muted">Choose a subject from the left panel to begin marks entry.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    let currentSubjectId = null;
    let examId = <?= $exam['id'] ?>;
    
    // Subject tab click handler
    $('.subject-tab').click(function(e) {
        e.preventDefault();
        
        // Remove active class from all tabs
        $('.subject-tab').removeClass('active');
        $(this).addClass('active');
        
        currentSubjectId = $(this).data('subject-id');
        let subjectName = $(this).data('subject-name');
        
        $('#current-subject').text(subjectName);
        $('#current-subject-id').val(currentSubjectId);
        
        // Show marks entry form
        $('#no-subject-selected').hide();
        $('#marks-entry-form').show();
        $('#save-marks, #auto-calculate').prop('disabled', false);
        
        // Load existing marks for this subject
        loadExistingMarks(currentSubjectId);
    });
    
    // Load existing marks
    function loadExistingMarks(subjectId) {
        $.get(`/exams/${examId}/marks/${subjectId}`)
            .done(function(response) {
                if (response.success && response.marks) {
                    Object.keys(response.marks).forEach(function(studentId) {
                        let marks = response.marks[studentId];
                        $(`input[name="marks[${studentId}][obtained]"]`).val(marks.obtained);
                        $(`input[name="marks[${studentId}][max]"]`).val(marks.max);
                        
                        // Update percentage and grade
                        updateStudentCalculations(studentId);
                    });
                    
                    updateSubjectStatus(subjectId, 'Completed');
                } else {
                    // Clear all inputs for new subject
                    $('.marks-obtained').val('');
                    $('.percentage').text('-');
                    $('.grade').text('-').removeClass().addClass('badge grade');
                }
            })
            .fail(function() {
                showAlert('Error loading existing marks', 'danger');
            });
    }
    
    // Auto calculate grades and percentages
    $('#auto-calculate').click(function() {
        $('.marks-obtained').each(function() {
            let studentId = $(this).data('student-id');
            updateStudentCalculations(studentId);
        });
    });
    
    // Real-time calculation on input change
    $(document).on('input', '.marks-obtained, .max-marks', function() {
        let studentId = $(this).data('student-id');
        updateStudentCalculations(studentId);
    });
    
    // Update subject max marks for all students
    $('#subject-max-marks').on('input', function() {
        let maxMarks = $(this).val();
        $('.max-marks').val(maxMarks);
        
        // Recalculate all percentages and grades
        $('.marks-obtained').each(function() {
            let studentId = $(this).data('student-id');
            updateStudentCalculations(studentId);
        });
    });
    
    // Update student calculations
    function updateStudentCalculations(studentId) {
        let obtained = parseFloat($(`input[name="marks[${studentId}][obtained]"]`).val()) || 0;
        let max = parseFloat($(`input[name="marks[${studentId}][max]"]`).val()) || 0;
        
        if (max > 0) {
            let percentage = (obtained / max) * 100;
            let grade = calculateGrade(percentage);
            
            $(`.percentage[data-student-id="${studentId}"]`).text(percentage.toFixed(1));
            
            let gradeElement = $(`.grade[data-student-id="${studentId}"]`);
            gradeElement.text(grade).removeClass().addClass(`badge grade ${getGradeClass(grade)}`);
        }
    }
    
    // Calculate grade based on percentage
    function calculateGrade(percentage) {
        if (percentage >= 90) return 'A+';
        if (percentage >= 80) return 'A';
        if (percentage >= 70) return 'B+';
        if (percentage >= 60) return 'B';
        if (percentage >= 50) return 'C+';
        if (percentage >= 40) return 'C';
        if (percentage >= 35) return 'D';
        return 'F';
    }
    
    // Get Bootstrap class for grade
    function getGradeClass(grade) {
        switch(grade) {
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
    
    // Save marks
    $('#save-marks').click(function() {
        if (!currentSubjectId) {
            showAlert('Please select a subject first', 'warning');
            return;
        }
        
        let formData = $('#marks-form').serialize();
        
        $(this).prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Saving...');
        
        $.post(`/exams/${examId}/marks`, formData)
            .done(function(response) {
                if (response.success) {
                    showAlert('Marks saved successfully!', 'success');
                    updateSubjectStatus(currentSubjectId, 'Completed');
                } else {
                    showAlert(response.message || 'Error saving marks', 'danger');
                }
            })
            .fail(function() {
                showAlert('Error saving marks. Please try again.', 'danger');
            })
            .always(function() {
                $('#save-marks').prop('disabled', false).html('<i class="fas fa-save"></i> Save Marks');
            });
    });
    
    // Update subject status
    function updateSubjectStatus(subjectId, status) {
        let statusClass = status === 'Completed' ? 'badge-success' : 'badge-secondary';
        $(`#status-${subjectId}`).text(status).removeClass().addClass(`badge ${statusClass} float-right marks-status`);
    }
    
    // Show alert
    function showAlert(message, type) {
        let alertHtml = `
            <div class="alert alert-${type} alert-dismissible fade show" role="alert">
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        `;
        
        $('.card-body').prepend(alertHtml);
        
        // Auto dismiss after 5 seconds
        setTimeout(function() {
            $('.alert').fadeOut();
        }, 5000);
    }
});
</script>

<style>
.subject-tab.active {
    background-color: #007bff;
    color: white;
}

.marks-obtained:focus,
.max-marks:focus {
    border-color: #007bff;
    box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
}

.table td {
    vertical-align: middle;
}

.badge.grade {
    min-width: 30px;
}

.alert {
    margin-bottom: 1rem;
}

.list-group-item {
    cursor: pointer;
}

.list-group-item:hover {
    background-color: #f8f9fa;
}
</style>