<?php $this->layout('layouts/app', ['title' => $title]) ?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="mb-0">Create New Exam</h2>
                <a href="/exams" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Exams
                </a>
            </div>

            <div class="row">
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header">
                            <h6 class="mb-0">Exam Details</h6>
                        </div>
                        <div class="card-body">
                            <?php if (isset($_SESSION['validation_errors'])): ?>
                                <div class="alert alert-danger">
                                    <h6>Please fix the following errors:</h6>
                                    <ul class="mb-0">
                                        <?php foreach ($_SESSION['validation_errors'] as $field => $error): ?>
                                            <li><?= htmlspecialchars($error) ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                                <?php unset($_SESSION['validation_errors']); ?>
                            <?php endif; ?>

                            <?php if (isset($_SESSION['exam_conflicts'])): ?>
                                <div class="alert alert-warning">
                                    <h6><i class="fas fa-exclamation-triangle"></i> Schedule Conflicts Detected:</h6>
                                    <?php foreach ($_SESSION['exam_conflicts'] as $conflict): ?>
                                        <div class="mb-2">
                                            <strong><?= htmlspecialchars($conflict['exam_name']) ?></strong><br>
                                            <small>Dates: <?= date('M d, Y', strtotime($conflict['start_date'])) ?> - <?= date('M d, Y', strtotime($conflict['end_date'])) ?></small>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <?php unset($_SESSION['exam_conflicts']); ?>
                            <?php endif; ?>

                            <form method="POST" action="/exams" id="exam-form">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="name" class="form-label">Exam Name <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" id="name" name="name" 
                                                   value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required>
                                            <div class="form-text">e.g., "Mid Term Examination 2024"</div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="exam_type" class="form-label">Exam Type <span class="text-danger">*</span></label>
                                            <select class="form-select" id="exam_type" name="exam_type" required>
                                                <option value="">Select Exam Type</option>
                                                <option value="unit_test" <?= ($_POST['exam_type'] ?? '') === 'unit_test' ? 'selected' : '' ?>>Unit Test</option>
                                                <option value="mid_term" <?= ($_POST['exam_type'] ?? '') === 'mid_term' ? 'selected' : '' ?>>Mid Term</option>
                                                <option value="final" <?= ($_POST['exam_type'] ?? '') === 'final' ? 'selected' : '' ?>>Final Exam</option>
                                                <option value="annual" <?= ($_POST['exam_type'] ?? '') === 'annual' ? 'selected' : '' ?>>Annual Exam</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="class_id" class="form-label">Class <span class="text-danger">*</span></label>
                                            <select class="form-select" id="class_id" name="class_id" required>
                                                <option value="">Select Class</option>
                                                <?php foreach ($classes as $class): ?>
                                                    <option value="<?= $class['id'] ?>" 
                                                            <?= ($_POST['class_id'] ?? '') == $class['id'] ? 'selected' : '' ?>>
                                                        <?= htmlspecialchars($class['name']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Subjects</label>
                                            <div id="subjects-list" class="form-text">
                                                Select a class to view subjects
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="start_date" class="form-label">Start Date <span class="text-danger">*</span></label>
                                            <input type="date" class="form-control" id="start_date" name="start_date" 
                                                   value="<?= htmlspecialchars($_POST['start_date'] ?? '') ?>" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="end_date" class="form-label">End Date <span class="text-danger">*</span></label>
                                            <input type="date" class="form-control" id="end_date" name="end_date" 
                                                   value="<?= htmlspecialchars($_POST['end_date'] ?? '') ?>" required>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="max_marks" class="form-label">Maximum Marks <span class="text-danger">*</span></label>
                                            <input type="number" class="form-control" id="max_marks" name="max_marks" 
                                                   value="<?= htmlspecialchars($_POST['max_marks'] ?? '100') ?>" 
                                                   min="1" max="1000" required>
                                            <div class="form-text">Maximum marks per subject</div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="passing_marks" class="form-label">Passing Marks <span class="text-danger">*</span></label>
                                            <input type="number" class="form-control" id="passing_marks" name="passing_marks" 
                                                   value="<?= htmlspecialchars($_POST['passing_marks'] ?? '35') ?>" 
                                                   min="1" required>
                                            <div class="form-text">Minimum marks required to pass</div>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-12">
                                        <div class="mb-3">
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" id="check_conflicts">
                                                <label class="form-check-label" for="check_conflicts">
                                                    Check for scheduling conflicts before creating
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="d-flex justify-content-between">
                                    <button type="button" class="btn btn-info" id="check-conflicts-btn">
                                        <i class="fas fa-search"></i> Check Conflicts
                                    </button>
                                    <div>
                                        <button type="button" class="btn btn-secondary me-2" onclick="window.location.href='/exams'">
                                            Cancel
                                        </button>
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-save"></i> Create Exam
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header">
                            <h6 class="mb-0">Exam Schedule Helper</h6>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <button type="button" class="btn btn-outline-primary btn-sm w-100" id="generate-timetable">
                                    <i class="fas fa-calendar-alt"></i> Generate Timetable
                                </button>
                            </div>
                            
                            <div id="timetable-preview" style="display: none;">
                                <h6>Suggested Timetable:</h6>
                                <div id="timetable-content"></div>
                            </div>

                            <div class="mt-3">
                                <h6>Tips:</h6>
                                <ul class="small text-muted">
                                    <li>Allow at least 1 day gap between exams</li>
                                    <li>Avoid scheduling on weekends</li>
                                    <li>Check for conflicts with other classes</li>
                                    <li>Consider subject difficulty when scheduling</li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <div class="card mt-3">
                        <div class="card-header">
                            <h6 class="mb-0">Conflict Check Results</h6>
                        </div>
                        <div class="card-body">
                            <div id="conflict-results">
                                <p class="text-muted">Click "Check Conflicts" to see if there are any scheduling conflicts.</p>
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
    // Load subjects when class is selected
    $('#class_id').change(function() {
        let classId = $(this).val();
        if (classId) {
            loadSubjects(classId);
        } else {
            $('#subjects-list').html('Select a class to view subjects');
        }
    });

    // Auto-calculate passing marks based on max marks
    $('#max_marks').on('input', function() {
        let maxMarks = parseInt($(this).val()) || 0;
        let passingMarks = Math.ceil(maxMarks * 0.35); // 35% of max marks
        $('#passing_marks').val(passingMarks);
    });

    // Set minimum end date based on start date
    $('#start_date').change(function() {
        let startDate = $(this).val();
        $('#end_date').attr('min', startDate);
        
        // If end date is before start date, update it
        if ($('#end_date').val() && $('#end_date').val() < startDate) {
            $('#end_date').val(startDate);
        }
    });

    // Check conflicts button
    $('#check-conflicts-btn').click(function() {
        checkConflicts();
    });

    // Generate timetable button
    $('#generate-timetable').click(function() {
        generateTimetable();
    });

    // Form submission with conflict check if enabled
    $('#exam-form').submit(function(e) {
        if ($('#check_conflicts').is(':checked')) {
            e.preventDefault();
            checkConflicts(true);
        }
    });

    function loadSubjects(classId) {
        $.get(`/api/classes/${classId}/subjects`)
            .done(function(response) {
                if (response.success && response.subjects) {
                    let subjectsHtml = '<div class="row">';
                    response.subjects.forEach(function(subject, index) {
                        if (index % 2 === 0 && index > 0) {
                            subjectsHtml += '</div><div class="row">';
                        }
                        subjectsHtml += `
                            <div class="col-6">
                                <span class="badge badge-secondary">${subject.name}</span>
                            </div>
                        `;
                    });
                    subjectsHtml += '</div>';
                    $('#subjects-list').html(subjectsHtml);
                } else {
                    $('#subjects-list').html('<span class="text-muted">No subjects found for this class</span>');
                }
            })
            .fail(function() {
                $('#subjects-list').html('<span class="text-danger">Error loading subjects</span>');
            });
    }

    function checkConflicts(submitAfter = false) {
        let formData = {
            class_id: $('#class_id').val(),
            start_date: $('#start_date').val(),
            end_date: $('#end_date').val()
        };

        if (!formData.class_id || !formData.start_date || !formData.end_date) {
            showAlert('Please fill in class and date fields first', 'warning');
            return;
        }

        $('#check-conflicts-btn').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Checking...');

        $.post('/exams/check-conflicts', formData)
            .done(function(response) {
                if (response.success) {
                    if (response.conflicts && response.conflicts.length > 0) {
                        let conflictsHtml = '<div class="alert alert-warning"><h6>Conflicts Found:</h6>';
                        response.conflicts.forEach(function(conflict) {
                            conflictsHtml += `
                                <div class="mb-2">
                                    <strong>${conflict.exam_name}</strong><br>
                                    <small>${conflict.start_date} to ${conflict.end_date}</small>
                                </div>
                            `;
                        });
                        conflictsHtml += '</div>';
                        $('#conflict-results').html(conflictsHtml);

                        if (submitAfter) {
                            if (confirm('Conflicts detected! Do you want to proceed anyway?')) {
                                $('#exam-form')[0].submit();
                            }
                        }
                    } else {
                        $('#conflict-results').html('<div class="alert alert-success">No conflicts found! You can proceed with creating the exam.</div>');
                        
                        if (submitAfter) {
                            $('#exam-form')[0].submit();
                        }
                    }
                }
            })
            .fail(function() {
                $('#conflict-results').html('<div class="alert alert-danger">Error checking conflicts. Please try again.</div>');
            })
            .always(function() {
                $('#check-conflicts-btn').prop('disabled', false).html('<i class="fas fa-search"></i> Check Conflicts');
            });
    }

    function generateTimetable() {
        let classId = $('#class_id').val();
        let startDate = $('#start_date').val();

        if (!classId || !startDate) {
            showAlert('Please select class and start date first', 'warning');
            return;
        }

        $('#generate-timetable').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Generating...');

        $.post('/exams/generate-timetable', {
            class_id: classId,
            start_date: startDate,
            days_gap: 1
        })
        .done(function(response) {
            if (response.success && response.timetable) {
                let timetableHtml = '<div class="table-responsive"><table class="table table-sm">';
                timetableHtml += '<thead><tr><th>Subject</th><th>Date</th></tr></thead><tbody>';
                
                response.timetable.forEach(function(item) {
                    timetableHtml += `
                        <tr>
                            <td>${item.subject_name}</td>
                            <td>${new Date(item.exam_date).toLocaleDateString()}</td>
                        </tr>
                    `;
                });
                
                timetableHtml += '</tbody></table></div>';
                $('#timetable-content').html(timetableHtml);
                $('#timetable-preview').show();

                // Update end date based on timetable
                if (response.timetable.length > 0) {
                    let lastDate = response.timetable[response.timetable.length - 1].exam_date;
                    $('#end_date').val(lastDate);
                }
            }
        })
        .fail(function() {
            showAlert('Error generating timetable', 'danger');
        })
        .always(function() {
            $('#generate-timetable').prop('disabled', false).html('<i class="fas fa-calendar-alt"></i> Generate Timetable');
        });
    }

    function showAlert(message, type) {
        let alertHtml = `
            <div class="alert alert-${type} alert-dismissible fade show" role="alert">
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        `;
        $('.card-body').first().prepend(alertHtml);
        
        setTimeout(function() {
            $('.alert').fadeOut();
        }, 5000);
    }

    // Initialize form if class is pre-selected
    if ($('#class_id').val()) {
        loadSubjects($('#class_id').val());
    }
});
</script>

<style>
.form-text {
    font-size: 0.875em;
    color: #6c757d;
}

.badge {
    margin-right: 0.25rem;
    margin-bottom: 0.25rem;
}

.alert {
    margin-bottom: 1rem;
}

.table-sm td, .table-sm th {
    padding: 0.25rem;
}
</style>