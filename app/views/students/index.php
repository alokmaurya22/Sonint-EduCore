<?php
/**
 * Student List/Index View - Modernized with Components
 * Display list of students with search and filtering
 */

$showSidebar = true;
$pageTitle = 'Student Management';
$additionalCSS = ['/assets/css/components.css'];
$additionalJS = ['/assets/js/components.js'];

// Include component helpers
include_once __DIR__ . '/../components/card.php';
include_once __DIR__ . '/../components/form.php';
include_once __DIR__ . '/../components/table.php';
include_once __DIR__ . '/../components/modal.php';
?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <!-- Page Header -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1 class="h3 mb-0 text-primary">Student Management</h1>
                    <p class="text-muted mb-0">Manage student registrations and profiles</p>
                </div>
                <a href="/students/create" class="btn btn-primary">
                    <i class="fas fa-plus me-2"></i>Add New Student
                </a>
            </div>

            <!-- Flash Messages -->
            <?php if (isset($_SESSION['flash']['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?= htmlspecialchars($_SESSION['flash']['success']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php unset($_SESSION['flash']['success']); ?>
            <?php endif; ?>

            <?php if (isset($_SESSION['flash']['error'])): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?= htmlspecialchars($_SESSION['flash']['error']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php unset($_SESSION['flash']['error']); ?>
            <?php endif; ?>

            <!-- Statistics Cards -->
            <?php
            renderTableStats([
                [
                    'icon' => 'fas fa-users',
                    'value' => $statistics['total'],
                    'label' => 'Total Students',
                    'change' => null
                ],
                [
                    'icon' => 'fas fa-user-check',
                    'value' => $statistics['active'],
                    'label' => 'Active Students',
                    'change' => null
                ],
                [
                    'icon' => 'fas fa-male',
                    'value' => $statistics['male'],
                    'label' => 'Male Students',
                    'change' => null
                ],
                [
                    'icon' => 'fas fa-female',
                    'value' => $statistics['female'],
                    'label' => 'Female Students',
                    'change' => null
                ]
            ]);
            ?>

            <!-- Advanced Search and Filter Section -->
            <?php
            renderCard([
                'title' => 'Advanced Search & Filters',
                'icon' => 'fas fa-filter',
                'type' => 'modern',
                'content' => '
                    <form method="GET" action="/students" id="searchForm" class="needs-validation" novalidate>
                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <div class="form-group-modern">
                                    <label for="search" class="form-label-modern">Search Students</label>
                                    <input type="text" 
                                           class="form-control-modern" 
                                           id="search" 
                                           name="search" 
                                           value="' . htmlspecialchars($filters['search'] ?? '') . '"
                                           placeholder="Name, admission number, guardian...">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group-modern">
                                    <label for="class_id" class="form-label-modern">Class</label>
                                    <select class="form-control-modern" id="class_id" name="class_id">
                                        <option value="">All Classes</option>
                                        ' . implode('', array_map(function($class) use ($filters) {
                                            $selected = ($filters['class_id'] ?? '') == $class->id ? 'selected' : '';
                                            return '<option value="' . $class->id . '" ' . $selected . '>' . htmlspecialchars($class->name) . '</option>';
                                        }, $classes)) . '
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group-modern">
                                    <label for="status" class="form-label-modern">Status</label>
                                    <select class="form-control-modern" id="status" name="status">
                                        <option value="">All Status</option>
                                        <option value="active" ' . (($filters['status'] ?? '') === 'active' ? 'selected' : '') . '>Active</option>
                                        <option value="transferred" ' . (($filters['status'] ?? '') === 'transferred' ? 'selected' : '') . '>Transferred</option>
                                        <option value="graduated" ' . (($filters['status'] ?? '') === 'graduated' ? 'selected' : '') . '>Graduated</option>
                                        <option value="dropped" ' . (($filters['status'] ?? '') === 'dropped' ? 'selected' : '') . '>Dropped</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group-modern">
                                    <label for="gender" class="form-label-modern">Gender</label>
                                    <select class="form-control-modern" id="gender" name="gender">
                                        <option value="">All Genders</option>
                                        <option value="male" ' . (($filters['gender'] ?? '') === 'male' ? 'selected' : '') . '>Male</option>
                                        <option value="female" ' . (($filters['gender'] ?? '') === 'female' ? 'selected' : '') . '>Female</option>
                                        <option value="other" ' . (($filters['gender'] ?? '') === 'other' ? 'selected' : '') . '>Other</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group-modern">
                                    <label class="form-label-modern">&nbsp;</label>
                                    <button type="submit" class="btn btn-modern btn-primary-modern w-100">
                                        <i class="fas fa-search me-2"></i>Search
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
                '
            ]);
            ?>

            <!-- Bulk Actions Bar (Hidden by default) -->
            <div class="card shadow-sm mb-3" id="bulkActionsBar" style="display: none;">
                <div class="card-body py-2">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <span id="selectedCount">0</span> students selected
                        </div>
                        <div class="btn-group btn-group-sm">
                            <button type="button" class="btn btn-outline-info" onclick="showBulkPromoteModal()">
                                <i class="fas fa-level-up-alt me-1"></i>Promote
                            </button>
                            <button type="button" class="btn btn-outline-warning" onclick="showBulkTransferModal()">
                                <i class="fas fa-exchange-alt me-1"></i>Transfer
                            </button>
                            <button type="button" class="btn btn-outline-secondary" onclick="showBulkArchiveModal()">
                                <i class="fas fa-archive me-1"></i>Archive
                            </button>
                            <button type="button" class="btn btn-outline-primary" onclick="exportSelected()">
                                <i class="fas fa-download me-1"></i>Export
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Students Table -->
            <?php
            // Prepare table data
            $tableData = [];
            foreach ($students['data'] as $student) {
                $class = $student->class();
                $section = $student->section();
                
                $tableData[] = [
                    'id' => $student->id,
                    'photo' => $student->getPhotoUrl(),
                    'name' => $student->getFullName(),
                    'admission_number' => $student->admission_number,
                    'roll_number' => $student->roll_number,
                    'gender' => $student->gender,
                    'age' => $student->getAge(),
                    'class_name' => $class ? $class->name : 'Not Assigned',
                    'section_name' => $section ? $section->name : '',
                    'guardian_name' => $student->guardian_name,
                    'guardian_phone' => $student->guardian_phone,
                    'guardian_email' => $student->guardian_email,
                    'status' => $student->status
                ];
            }
            
            // Define table columns
            $columns = [
                ['key' => 'photo', 'title' => 'Photo', 'format' => 'image', 'sortable' => false, 'class' => 'text-center'],
                ['key' => 'name', 'title' => 'Student Details', 'sortable' => true],
                ['key' => 'class_name', 'title' => 'Class & Section', 'sortable' => true],
                ['key' => 'guardian_name', 'title' => 'Guardian', 'sortable' => true],
                ['key' => 'status', 'title' => 'Status', 'format' => 'badge', 'badge_class' => [
                    'active' => 'badge-status-active',
                    'transferred' => 'badge-status-pending',
                    'graduated' => 'badge-status-inactive',
                    'dropped' => 'badge-status-inactive'
                ], 'sortable' => true]
            ];
            
            // Define table actions
            $actions = [
                [
                    'text' => 'View',
                    'url' => '/students/{id}',
                    'icon' => 'fas fa-eye',
                    'class' => 'btn-outline-primary',
                    'title' => 'View Profile'
                ],
                [
                    'text' => 'Edit',
                    'url' => '/students/{id}/edit',
                    'icon' => 'fas fa-edit',
                    'class' => 'btn-outline-secondary',
                    'title' => 'Edit Student'
                ]
            ];
            
            if (empty($students['data'])) {
                renderCard([
                    'title' => 'Students List',
                    'icon' => 'fas fa-users',
                    'type' => 'modern',
                    'content' => '
                        <div class="text-center py-5">
                            <i class="fas fa-users fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No students found</h5>
                            <p class="text-muted">
                                ' . (!empty($filters['search']) || !empty($filters['class_id']) || !empty($filters['status']) ? 
                                    'Try adjusting your search filters or <a href="/students">view all students</a>.' :
                                    '<a href="/students/create" class="btn btn-modern btn-primary-modern">Add your first student</a>') . '
                            </p>
                        </div>
                    '
                ]);
            } else {
                renderDataTable([
                    'id' => 'studentsTable',
                    'columns' => $columns,
                    'data' => $tableData,
                    'sortable' => true,
                    'searchable' => true,
                    'exportable' => true,
                    'refreshable' => true,
                    'refresh_url' => '/students/refresh',
                    'actions' => $actions
                ]);
            }
            ?>
                                            <?php endif; ?>
                                        <?php endif; ?>

                                        <?php for ($i = $start; $i <= $end; $i++): ?>
                                            <li class="page-item <?= $i === $pagination['current_page'] ? 'active' : '' ?>">
                                                <a class="page-link" href="?page=<?= $i ?>&<?= http_build_query(array_filter($filters)) ?>">
                                                    <?= $i ?>
                                                </a>
                                            </li>
                                        <?php endfor; ?>

                                        <?php if ($end < $pagination['last_page']): ?>
                                            <?php if ($end < $pagination['last_page'] - 1): ?>
                                                <li class="page-item disabled">
                                                    <span class="page-link">...</span>
                                                </li>
                                            <?php endif; ?>
                                            <li class="page-item">
                                                <a class="page-link" href="?page=<?= $pagination['last_page'] ?>&<?= http_build_query(array_filter($filters)) ?>">
                                                    <?= $pagination['last_page'] ?>
                                                </a>
                                            </li>
                                        <?php endif; ?>

                                        <!-- Next Page -->
                                        <?php if ($pagination['current_page'] < $pagination['last_page']): ?>
                                            <li class="page-item">
                                                <a class="page-link" href="?page=<?= $pagination['current_page'] + 1 ?>&<?= http_build_query(array_filter($filters)) ?>">
                                                    <i class="fas fa-chevron-right"></i>
                                                </a>
                                            </li>
                                        <?php endif; ?>
                                    </ul>
                                </nav>
                                
                                <div class="text-center mt-2">
                                    <small class="text-muted">
                                        Showing <?= ($pagination['current_page'] - 1) * $pagination['per_page'] + 1 ?> to 
                                        <?= min($pagination['current_page'] * $pagination['per_page'], $pagination['total']) ?> 
                                        of <?= $pagination['total'] ?> students
                                    </small>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// Render Quick Actions Modal
renderModal([
    'id' => 'quickActionsModal',
    'title' => 'Quick Actions',
    'content' => '
        <div class="d-grid gap-2">
            <a href="#" id="markAttendanceBtn" class="btn btn-modern btn-outline-modern">
                <i class="fas fa-check me-2"></i>Mark Attendance
            </a>
            <a href="#" id="collectFeesBtn" class="btn btn-modern btn-success-modern">
                <i class="fas fa-money-bill me-2"></i>Collect Fees
            </a>
            <a href="#" id="enterMarksBtn" class="btn btn-modern btn-outline-modern">
                <i class="fas fa-graduation-cap me-2"></i>Enter Marks
            </a>
            <a href="#" id="generateReportBtn" class="btn btn-modern btn-outline-modern">
                <i class="fas fa-file-alt me-2"></i>Generate Report
            </a>
        </div>
    '
]);

// Render Bulk Promote Modal
renderFormModal([
    'id' => 'bulkPromoteModal',
    'title' => 'Bulk Promote Students',
    'form_action' => '/students/bulk-promote',
    'fields' => [
        [
            'type' => 'select',
            'name' => 'class_id',
            'label' => 'Promote to Class',
            'required' => true,
            'placeholder' => 'Select Class',
            'options' => array_column($classes, 'name', 'id')
        ],
        [
            'type' => 'select',
            'name' => 'section_id',
            'label' => 'Section (Optional)',
            'placeholder' => 'Select Section',
            'options' => []
        ]
    ],
    'submit_text' => 'Promote Students',
    'cancel_text' => 'Cancel'
]);

// Render Bulk Transfer Modal
renderFormModal([
    'id' => 'bulkTransferModal',
    'title' => 'Bulk Transfer Students',
    'form_action' => '/students/bulk-transfer',
    'fields' => [
        [
            'type' => 'select',
            'name' => 'school_id',
            'label' => 'Transfer to School',
            'required' => true,
            'placeholder' => 'Select School',
            'options' => []
        ],
        [
            'type' => 'textarea',
            'name' => 'reason',
            'label' => 'Reason for Transfer',
            'placeholder' => 'Optional reason for transfer'
        ]
    ],
    'submit_text' => 'Transfer Students',
    'cancel_text' => 'Cancel'
]);

// Render Bulk Archive Confirmation Modal
renderConfirmModal([
    'id' => 'bulkArchiveModal',
    'title' => 'Bulk Archive Students',
    'message' => 'Are you sure you want to archive the selected students? This will mark them as graduated and they will no longer appear in active student lists.',
    'confirm_text' => 'Archive Students',
    'cancel_text' => 'Cancel',
    'confirm_class' => 'btn-warning-modern'
]);

// Render modal scripts
renderModalScript();
?>

<!-- Custom JavaScript -->
<script>
// Global variables
let selectedStudents = [];

// Show quick actions modal
function showQuickActions(studentId) {
    // Update modal links with student ID
    document.getElementById('markAttendanceBtn').href = `/attendance/mark?student_id=${studentId}`;
    document.getElementById('collectFeesBtn').href = `/fees/collect?student_id=${studentId}`;
    document.getElementById('enterMarksBtn').href = `/exams/marks?student_id=${studentId}`;
    document.getElementById('generateReportBtn').href = `/reports/student/${studentId}`;
    
    // Show modal
    const modal = new bootstrap.Modal(document.getElementById('quickActionsModal'));
    modal.show();
}

// Bulk selection functions
function toggleSelectAll() {
    const selectAll = document.getElementById('selectAll');
    const checkboxes = document.querySelectorAll('.student-checkbox');
    
    checkboxes.forEach(function(checkbox) {
        checkbox.checked = selectAll.checked;
    });
    
    updateBulkActions();
}

function updateBulkActions() {
    const checkboxes = document.querySelectorAll('.student-checkbox:checked');
    const selectedCount = checkboxes.length;
    const bulkActionsBar = document.getElementById('bulkActionsBar');
    const selectedCountSpan = document.getElementById('selectedCount');
    
    selectedStudents = Array.from(checkboxes).map(cb => parseInt(cb.value));
    
    if (selectedCount > 0) {
        bulkActionsBar.style.display = 'block';
        selectedCountSpan.textContent = selectedCount;
    } else {
        bulkActionsBar.style.display = 'none';
    }
    
    // Update select all checkbox state
    const allCheckboxes = document.querySelectorAll('.student-checkbox');
    const selectAll = document.getElementById('selectAll');
    selectAll.indeterminate = selectedCount > 0 && selectedCount < allCheckboxes.length;
    selectAll.checked = selectedCount === allCheckboxes.length;
}

// Bulk action modals
function showBulkPromoteModal() {
    document.getElementById('promoteStudentCount').textContent = selectedStudents.length;
    const modal = new bootstrap.Modal(document.getElementById('bulkPromoteModal'));
    modal.show();
}

function showBulkTransferModal() {
    document.getElementById('transferStudentCount').textContent = selectedStudents.length;
    // Load schools list (you would implement this via AJAX)
    const modal = new bootstrap.Modal(document.getElementById('bulkTransferModal'));
    modal.show();
}

function showBulkArchiveModal() {
    document.getElementById('archiveStudentCount').textContent = selectedStudents.length;
    const modal = new bootstrap.Modal(document.getElementById('bulkArchiveModal'));
    modal.show();
}

// Individual student actions
function promoteStudent(studentId) {
    selectedStudents = [studentId];
    showBulkPromoteModal();
}

function transferStudent(studentId) {
    selectedStudents = [studentId];
    showBulkTransferModal();
}

function archiveStudent(studentId) {
    selectedStudents = [studentId];
    showBulkArchiveModal();
}

// Execute bulk actions
function executeBulkPromote() {
    const formData = new FormData(document.getElementById('bulkPromoteForm'));
    formData.append('student_ids', JSON.stringify(selectedStudents));
    
    fetch('/students/bulk-promote', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showAlert('success', data.message);
            location.reload();
        } else {
            showAlert('error', data.message);
        }
    })
    .catch(error => {
        showAlert('error', 'An error occurred during promotion');
    });
}

function executeBulkTransfer() {
    const formData = new FormData(document.getElementById('bulkTransferForm'));
    formData.append('student_ids', JSON.stringify(selectedStudents));
    
    fetch('/students/bulk-transfer', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showAlert('success', data.message);
            location.reload();
        } else {
            showAlert('error', data.message);
        }
    })
    .catch(error => {
        showAlert('error', 'An error occurred during transfer');
    });
}

function executeBulkArchive() {
    const formData = new FormData();
    formData.append('student_ids', JSON.stringify(selectedStudents));
    
    fetch('/students/bulk-archive', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showAlert('success', data.message);
            location.reload();
        } else {
            showAlert('error', data.message);
        }
    })
    .catch(error => {
        showAlert('error', 'An error occurred during archiving');
    });
}

// Export functionality
function exportStudents(format) {
    const params = new URLSearchParams(window.location.search);
    params.set('format', format);
    window.location.href = '/students/export?' + params.toString();
}

function exportSelected() {
    if (selectedStudents.length === 0) {
        showAlert('warning', 'Please select students to export');
        return;
    }
    
    const params = new URLSearchParams(window.location.search);
    params.set('format', 'csv');
    params.set('student_ids', selectedStudents.join(','));
    window.location.href = '/students/export?' + params.toString();
}

// Form submissions
document.getElementById('bulkPromoteForm').addEventListener('submit', function(e) {
    e.preventDefault();
    executeBulkPromote();
});

document.getElementById('bulkTransferForm').addEventListener('submit', function(e) {
    e.preventDefault();
    executeBulkTransfer();
});

// Load sections when class changes
document.getElementById('promoteClassId').addEventListener('change', function() {
    const classId = this.value;
    const sectionSelect = document.getElementById('promoteSectionId');
    
    if (classId) {
        fetch(`/students/sections-by-class/${classId}`)
        .then(response => response.json())
        .then(data => {
            sectionSelect.innerHTML = '<option value="">Select Section</option>';
            if (data.success) {
                data.sections.forEach(section => {
                    sectionSelect.innerHTML += `<option value="${section.id}">${section.name}</option>`;
                });
            }
        });
    } else {
        sectionSelect.innerHTML = '<option value="">Select Section</option>';
    }
});

// Auto-submit search form on filter change
document.getElementById('class_id').addEventListener('change', function() {
    this.form.submit();
});

document.getElementById('section_id').addEventListener('change', function() {
    this.form.submit();
});

document.getElementById('status').addEventListener('change', function() {
    this.form.submit();
});

document.getElementById('gender').addEventListener('change', function() {
    this.form.submit();
});

document.getElementById('admission_year').addEventListener('change', function() {
    this.form.submit();
});

document.getElementById('sort_by').addEventListener('change', function() {
    this.form.submit();
});

document.getElementById('sort_order').addEventListener('change', function() {
    this.form.submit();
});

document.getElementById('per_page').addEventListener('change', function() {
    this.form.submit();
});

// Search input debouncing
let searchTimeout;
document.getElementById('search').addEventListener('input', function() {
    clearTimeout(searchTimeout);
    const form = this.form;
    
    searchTimeout = setTimeout(function() {
        form.submit();
    }, 500);
});

// Table row click to view student (excluding checkboxes and action buttons)
document.addEventListener('DOMContentLoaded', function() {
    const tableRows = document.querySelectorAll('#studentsTable tbody tr');
    tableRows.forEach(function(row) {
        row.addEventListener('click', function(e) {
            // Don't navigate if clicking on checkboxes, buttons, or links
            if (e.target.closest('input[type="checkbox"]') || 
                e.target.closest('button') || 
                e.target.closest('a') ||
                e.target.closest('.dropdown-menu')) {
                return;
            }
            
            // Get student ID from data attribute
            const studentId = row.dataset.studentId;
            if (studentId) {
                window.location.href = `/students/${studentId}`;
            }
        });
    });
});

// Keyboard shortcuts
document.addEventListener('keydown', function(e) {
    if (e.ctrlKey && e.key === 'n') {
        e.preventDefault();
        window.location.href = '/students/create';
    }
    
    if (e.ctrlKey && e.key === 'a') {
        e.preventDefault();
        document.getElementById('selectAll').click();
    }
});

// Utility function to show alerts
function showAlert(type, message) {
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type} alert-dismissible fade show`;
    alertDiv.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    const container = document.querySelector('.container-fluid');
    container.insertBefore(alertDiv, container.firstChild);
    
    // Auto-dismiss after 5 seconds
    setTimeout(() => {
        alertDiv.remove();
    }, 5000);
}

// Initialize bulk actions on page load
document.addEventListener('DOMContentLoaded', function() {
    updateBulkActions();
});
</script>

<!-- Font Awesome for icons -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">