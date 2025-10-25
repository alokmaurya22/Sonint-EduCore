<?php
/**
 * Student List/Index View
 * Display list of students with search and filtering
 */

$title = $title ?? 'Student Management';
$showNavbar = true;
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

            <!-- Search and Filter Section -->
            <div class="card shadow-sm mb-4">
                <div class="card-body">
                    <form method="GET" action="/students" class="row g-3">
                        <div class="col-md-4">
                            <label for="search" class="form-label">Search Students</label>
                            <input type="text" 
                                   class="form-control" 
                                   id="search" 
                                   name="search" 
                                   value="<?= htmlspecialchars($filters['search']) ?>"
                                   placeholder="Name or admission number">
                        </div>
                        <div class="col-md-3">
                            <label for="class_id" class="form-label">Filter by Class</label>
                            <select class="form-select" id="class_id" name="class_id">
                                <option value="">All Classes</option>
                                <?php foreach ($classes as $class): ?>
                                    <option value="<?= $class->id ?>" 
                                            <?= $filters['class_id'] == $class->id ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($class->name) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="status" class="form-label">Filter by Status</label>
                            <select class="form-select" id="status" name="status">
                                <option value="">All Status</option>
                                <option value="active" <?= $filters['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                                <option value="transferred" <?= $filters['status'] === 'transferred' ? 'selected' : '' ?>>Transferred</option>
                                <option value="graduated" <?= $filters['status'] === 'graduated' ? 'selected' : '' ?>>Graduated</option>
                                <option value="dropped" <?= $filters['status'] === 'dropped' ? 'selected' : '' ?>>Dropped</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">&nbsp;</label>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-search me-2"></i>Search
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Students Table -->
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-users me-2"></i>Students List
                    </h5>
                    <span class="badge bg-light text-dark">
                        Total: <?= $pagination['total'] ?> students
                    </span>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($students['data'])): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-users fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No students found</h5>
                            <p class="text-muted">
                                <?php if (!empty($filters['search']) || !empty($filters['class_id']) || !empty($filters['status'])): ?>
                                    Try adjusting your search filters or <a href="/students">view all students</a>.
                                <?php else: ?>
                                    <a href="/students/create" class="btn btn-primary">Add your first student</a>
                                <?php endif; ?>
                            </p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Photo</th>
                                        <th>Student Details</th>
                                        <th>Class & Section</th>
                                        <th>Guardian</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($students['data'] as $student): ?>
                                        <tr>
                                            <td>
                                                <img src="<?= htmlspecialchars($student->getPhotoUrl()) ?>" 
                                                     alt="<?= htmlspecialchars($student->getFullName()) ?>" 
                                                     class="rounded-circle" 
                                                     style="width: 40px; height: 40px; object-fit: cover;">
                                            </td>
                                            <td>
                                                <div>
                                                    <strong><?= htmlspecialchars($student->getFullName()) ?></strong>
                                                    <br>
                                                    <small class="text-muted">
                                                        <?= htmlspecialchars($student->admission_number) ?>
                                                        <?php if ($student->roll_number): ?>
                                                            | Roll: <?= $student->roll_number ?>
                                                        <?php endif; ?>
                                                    </small>
                                                    <br>
                                                    <small class="text-muted">
                                                        <?= ucfirst($student->gender) ?>, Age: <?= $student->getAge() ?>
                                                    </small>
                                                </div>
                                            </td>
                                            <td>
                                                <?php 
                                                $class = $student->class();
                                                $section = $student->section();
                                                ?>
                                                <?php if ($class): ?>
                                                    <span class="badge bg-info">
                                                        <?= htmlspecialchars($class->name) ?>
                                                        <?php if ($section): ?>
                                                            - <?= htmlspecialchars($section->name) ?>
                                                        <?php endif; ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">Not Assigned</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div>
                                                    <strong><?= htmlspecialchars($student->guardian_name) ?></strong>
                                                    <br>
                                                    <small class="text-muted">
                                                        <i class="fas fa-phone fa-xs me-1"></i>
                                                        <?= htmlspecialchars($student->guardian_phone) ?>
                                                    </small>
                                                    <?php if ($student->guardian_email): ?>
                                                        <br>
                                                        <small class="text-muted">
                                                            <i class="fas fa-envelope fa-xs me-1"></i>
                                                            <?= htmlspecialchars($student->guardian_email) ?>
                                                        </small>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?= $student->status === 'active' ? 'success' : ($student->status === 'transferred' ? 'warning' : 'secondary') ?>">
                                                    <?= ucfirst($student->status) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="/students/<?= $student->id ?>" 
                                                       class="btn btn-outline-primary btn-sm" 
                                                       title="View Profile">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    <a href="/students/<?= $student->id ?>/edit" 
                                                       class="btn btn-outline-secondary btn-sm" 
                                                       title="Edit">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <button type="button" 
                                                            class="btn btn-outline-info btn-sm" 
                                                            onclick="showQuickActions(<?= $student->id ?>)" 
                                                            title="Quick Actions">
                                                        <i class="fas fa-bolt"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        <?php if ($pagination['last_page'] > 1): ?>
                            <div class="card-footer">
                                <nav aria-label="Students pagination">
                                    <ul class="pagination pagination-sm mb-0 justify-content-center">
                                        <!-- Previous Page -->
                                        <?php if ($pagination['current_page'] > 1): ?>
                                            <li class="page-item">
                                                <a class="page-link" href="?page=<?= $pagination['current_page'] - 1 ?>&<?= http_build_query(array_filter($filters)) ?>">
                                                    <i class="fas fa-chevron-left"></i>
                                                </a>
                                            </li>
                                        <?php endif; ?>

                                        <!-- Page Numbers -->
                                        <?php
                                        $start = max(1, $pagination['current_page'] - 2);
                                        $end = min($pagination['last_page'], $pagination['current_page'] + 2);
                                        ?>

                                        <?php if ($start > 1): ?>
                                            <li class="page-item">
                                                <a class="page-link" href="?page=1&<?= http_build_query(array_filter($filters)) ?>">1</a>
                                            </li>
                                            <?php if ($start > 2): ?>
                                                <li class="page-item disabled">
                                                    <span class="page-link">...</span>
                                                </li>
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

<!-- Quick Actions Modal -->
<div class="modal fade" id="quickActionsModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Quick Actions</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="d-grid gap-2">
                    <a href="#" id="markAttendanceBtn" class="btn btn-outline-primary">
                        <i class="fas fa-check me-2"></i>Mark Attendance
                    </a>
                    <a href="#" id="collectFeesBtn" class="btn btn-outline-success">
                        <i class="fas fa-money-bill me-2"></i>Collect Fees
                    </a>
                    <a href="#" id="enterMarksBtn" class="btn btn-outline-info">
                        <i class="fas fa-graduation-cap me-2"></i>Enter Marks
                    </a>
                    <a href="#" id="generateReportBtn" class="btn btn-outline-secondary">
                        <i class="fas fa-file-alt me-2"></i>Generate Report
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Custom JavaScript -->
<script>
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

// Auto-submit search form on filter change
document.getElementById('class_id').addEventListener('change', function() {
    this.form.submit();
});

document.getElementById('status').addEventListener('change', function() {
    this.form.submit();
});

// Clear search functionality
function clearSearch() {
    window.location.href = '/students';
}

// Keyboard shortcut for adding new student
document.addEventListener('keydown', function(e) {
    if (e.ctrlKey && e.key === 'n') {
        e.preventDefault();
        window.location.href = '/students/create';
    }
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

// Table row click to view student
document.addEventListener('DOMContentLoaded', function() {
    const tableRows = document.querySelectorAll('tbody tr');
    tableRows.forEach(function(row) {
        row.style.cursor = 'pointer';
        row.addEventListener('click', function(e) {
            // Don't navigate if clicking on buttons or links
            if (e.target.closest('button') || e.target.closest('a')) {
                return;
            }
            
            // Get student ID from the view button href
            const viewBtn = row.querySelector('a[href*="/students/"]');
            if (viewBtn) {
                window.location.href = viewBtn.href;
            }
        });
    });
});

// Bulk actions (for future implementation)
function selectAllStudents() {
    const checkboxes = document.querySelectorAll('input[name="selected_students[]"]');
    const selectAll = document.getElementById('selectAll');
    
    checkboxes.forEach(function(checkbox) {
        checkbox.checked = selectAll.checked;
    });
    
    updateBulkActionsVisibility();
}

function updateBulkActionsVisibility() {
    const selectedCount = document.querySelectorAll('input[name="selected_students[]"]:checked').length;
    const bulkActions = document.getElementById('bulkActions');
    
    if (bulkActions) {
        bulkActions.style.display = selectedCount > 0 ? 'block' : 'none';
    }
}

// Export functionality
function exportStudents(format) {
    const params = new URLSearchParams(window.location.search);
    params.set('export', format);
    window.location.href = '/students/export?' + params.toString();
}
</script>

<!-- Font Awesome for icons -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">