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

            <!-- Statistics Cards -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card bg-primary text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h4 class="mb-0"><?= $statistics['total'] ?></h4>
                                    <p class="mb-0">Total Students</p>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-users fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-success text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h4 class="mb-0"><?= $statistics['active'] ?></h4>
                                    <p class="mb-0">Active Students</p>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-user-check fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-info text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h4 class="mb-0"><?= $statistics['male'] ?></h4>
                                    <p class="mb-0">Male Students</p>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-male fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-warning text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h4 class="mb-0"><?= $statistics['female'] ?></h4>
                                    <p class="mb-0">Female Students</p>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-female fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Advanced Search and Filter Section -->
            <div class="card shadow-sm mb-4">
                <div class="card-header">
                    <h6 class="mb-0">
                        <i class="fas fa-filter me-2"></i>Advanced Search & Filters
                        <button class="btn btn-sm btn-outline-secondary float-end" type="button" data-bs-toggle="collapse" data-bs-target="#advancedFilters">
                            <i class="fas fa-chevron-down"></i>
                        </button>
                    </h6>
                </div>
                <div class="card-body">
                    <form method="GET" action="/students" id="searchForm">
                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label for="search" class="form-label">Search Students</label>
                                <input type="text" 
                                       class="form-control" 
                                       id="search" 
                                       name="search" 
                                       value="<?= htmlspecialchars($filters['search'] ?? '') ?>"
                                       placeholder="Name, admission number, guardian...">
                            </div>
                            <div class="col-md-2">
                                <label for="class_id" class="form-label">Class</label>
                                <select class="form-select" id="class_id" name="class_id">
                                    <option value="">All Classes</option>
                                    <?php foreach ($classes as $class): ?>
                                        <option value="<?= $class->id ?>" 
                                                <?= ($filters['class_id'] ?? '') == $class->id ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($class->name) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label for="section_id" class="form-label">Section</label>
                                <select class="form-select" id="section_id" name="section_id">
                                    <option value="">All Sections</option>
                                    <?php foreach ($sections as $section): ?>
                                        <option value="<?= $section->id ?>" 
                                                <?= ($filters['section_id'] ?? '') == $section->id ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($section->name) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label for="status" class="form-label">Status</label>
                                <select class="form-select" id="status" name="status">
                                    <option value="">All Status</option>
                                    <option value="active" <?= ($filters['status'] ?? '') === 'active' ? 'selected' : '' ?>>Active</option>
                                    <option value="transferred" <?= ($filters['status'] ?? '') === 'transferred' ? 'selected' : '' ?>>Transferred</option>
                                    <option value="graduated" <?= ($filters['status'] ?? '') === 'graduated' ? 'selected' : '' ?>>Graduated</option>
                                    <option value="dropped" <?= ($filters['status'] ?? '') === 'dropped' ? 'selected' : '' ?>>Dropped</option>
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
                        </div>
                        
                        <!-- Advanced Filters (Collapsible) -->
                        <div class="collapse" id="advancedFilters">
                            <div class="row g-3 border-top pt-3">
                                <div class="col-md-2">
                                    <label for="gender" class="form-label">Gender</label>
                                    <select class="form-select" id="gender" name="gender">
                                        <option value="">All Genders</option>
                                        <option value="male" <?= ($filters['gender'] ?? '') === 'male' ? 'selected' : '' ?>>Male</option>
                                        <option value="female" <?= ($filters['gender'] ?? '') === 'female' ? 'selected' : '' ?>>Female</option>
                                        <option value="other" <?= ($filters['gender'] ?? '') === 'other' ? 'selected' : '' ?>>Other</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label for="admission_year" class="form-label">Admission Year</label>
                                    <select class="form-select" id="admission_year" name="admission_year">
                                        <option value="">All Years</option>
                                        <?php foreach ($admission_years as $year): ?>
                                            <option value="<?= $year ?>" 
                                                    <?= ($filters['admission_year'] ?? '') == $year ? 'selected' : '' ?>>
                                                <?= $year ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label for="sort_by" class="form-label">Sort By</label>
                                    <select class="form-select" id="sort_by" name="sort_by">
                                        <option value="first_name" <?= ($filters['sort_by'] ?? 'first_name') === 'first_name' ? 'selected' : '' ?>>First Name</option>
                                        <option value="last_name" <?= ($filters['sort_by'] ?? '') === 'last_name' ? 'selected' : '' ?>>Last Name</option>
                                        <option value="admission_number" <?= ($filters['sort_by'] ?? '') === 'admission_number' ? 'selected' : '' ?>>Admission Number</option>
                                        <option value="admission_date" <?= ($filters['sort_by'] ?? '') === 'admission_date' ? 'selected' : '' ?>>Admission Date</option>
                                        <option value="roll_number" <?= ($filters['sort_by'] ?? '') === 'roll_number' ? 'selected' : '' ?>>Roll Number</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label for="sort_order" class="form-label">Sort Order</label>
                                    <select class="form-select" id="sort_order" name="sort_order">
                                        <option value="ASC" <?= ($filters['sort_order'] ?? 'ASC') === 'ASC' ? 'selected' : '' ?>>Ascending</option>
                                        <option value="DESC" <?= ($filters['sort_order'] ?? '') === 'DESC' ? 'selected' : '' ?>>Descending</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label for="per_page" class="form-label">Per Page</label>
                                    <select class="form-select" id="per_page" name="per_page">
                                        <option value="10" <?= ($pagination['per_page'] ?? 20) == 10 ? 'selected' : '' ?>>10</option>
                                        <option value="20" <?= ($pagination['per_page'] ?? 20) == 20 ? 'selected' : '' ?>>20</option>
                                        <option value="50" <?= ($pagination['per_page'] ?? 20) == 50 ? 'selected' : '' ?>>50</option>
                                        <option value="100" <?= ($pagination['per_page'] ?? 20) == 100 ? 'selected' : '' ?>>100</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">&nbsp;</label>
                                    <div class="d-grid">
                                        <a href="/students" class="btn btn-outline-secondary">
                                            <i class="fas fa-times me-2"></i>Clear
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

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
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-users me-2"></i>Students List
                    </h5>
                    <div class="d-flex align-items-center gap-3">
                        <span class="badge bg-light text-dark">
                            Showing <?= $pagination['from'] ?? 0 ?> to <?= $pagination['to'] ?? 0 ?> of <?= $pagination['total'] ?> students
                        </span>
                        <div class="btn-group btn-group-sm">
                            <button type="button" class="btn btn-light" onclick="exportStudents('csv')" title="Export CSV">
                                <i class="fas fa-file-csv"></i>
                            </button>
                            <button type="button" class="btn btn-light" onclick="exportStudents('excel')" title="Export Excel">
                                <i class="fas fa-file-excel"></i>
                            </button>
                        </div>
                    </div>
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
                            <table class="table table-hover mb-0" id="studentsTable">
                                <thead class="table-light">
                                    <tr>
                                        <th width="40">
                                            <input type="checkbox" id="selectAll" class="form-check-input" onchange="toggleSelectAll()">
                                        </th>
                                        <th width="60">Photo</th>
                                        <th>Student Details</th>
                                        <th>Class & Section</th>
                                        <th>Guardian</th>
                                        <th>Status</th>
                                        <th width="120">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($students['data'] as $student): ?>
                                        <tr data-student-id="<?= $student->id ?>">
                                            <td>
                                                <input type="checkbox" class="form-check-input student-checkbox" 
                                                       value="<?= $student->id ?>" onchange="updateBulkActions()">
                                            </td>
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
                                                    <div class="btn-group btn-group-sm">
                                                        <button type="button" 
                                                                class="btn btn-outline-info btn-sm dropdown-toggle" 
                                                                data-bs-toggle="dropdown" 
                                                                title="Management Actions">
                                                            <i class="fas fa-cog"></i>
                                                        </button>
                                                        <ul class="dropdown-menu">
                                                            <li><a class="dropdown-item" href="#" onclick="promoteStudent(<?= $student->id ?>)">
                                                                <i class="fas fa-level-up-alt me-2"></i>Promote
                                                            </a></li>
                                                            <li><a class="dropdown-item" href="#" onclick="transferStudent(<?= $student->id ?>)">
                                                                <i class="fas fa-exchange-alt me-2"></i>Transfer
                                                            </a></li>
                                                            <li><a class="dropdown-item" href="#" onclick="archiveStudent(<?= $student->id ?>)">
                                                                <i class="fas fa-archive me-2"></i>Archive
                                                            </a></li>
                                                            <li><hr class="dropdown-divider"></li>
                                                            <li><a class="dropdown-item" href="#" onclick="showQuickActions(<?= $student->id ?>)">
                                                                <i class="fas fa-bolt me-2"></i>Quick Actions
                                                            </a></li>
                                                        </ul>
                                                    </div>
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

<!-- Bulk Promote Modal -->
<div class="modal fade" id="bulkPromoteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Bulk Promote Students</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="bulkPromoteForm">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="promoteClassId" class="form-label">Promote to Class</label>
                        <select class="form-select" id="promoteClassId" name="class_id" required>
                            <option value="">Select Class</option>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?= $class->id ?>"><?= htmlspecialchars($class->name) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="promoteSectionId" class="form-label">Section (Optional)</label>
                        <select class="form-select" id="promoteSectionId" name="section_id">
                            <option value="">Select Section</option>
                        </select>
                    </div>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        <span id="promoteStudentCount">0</span> students will be promoted.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Promote Students</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Bulk Transfer Modal -->
<div class="modal fade" id="bulkTransferModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Bulk Transfer Students</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="bulkTransferForm">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="transferSchoolId" class="form-label">Transfer to School</label>
                        <select class="form-select" id="transferSchoolId" name="school_id" required>
                            <option value="">Select School</option>
                            <!-- Schools will be loaded via AJAX -->
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="transferReason" class="form-label">Reason for Transfer</label>
                        <textarea class="form-control" id="transferReason" name="reason" rows="3" placeholder="Optional reason for transfer"></textarea>
                    </div>
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <span id="transferStudentCount">0</span> students will be transferred. This action cannot be undone.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning">Transfer Students</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Bulk Archive Modal -->
<div class="modal fade" id="bulkArchiveModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Bulk Archive Students</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    Are you sure you want to archive <span id="archiveStudentCount">0</span> students? 
                    This will mark them as graduated and they will no longer appear in active student lists.
                </div>
                <p class="text-muted">Archived students can still be accessed through the "Graduated" status filter.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-warning" onclick="executeBulkArchive()">Archive Students</button>
            </div>
        </div>
    </div>
</div>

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