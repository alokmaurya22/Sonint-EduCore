<?php
/**
 * Student Profile View
 * Display complete student information and statistics
 */

$title = $title ?? 'Student Profile';
$showNavbar = true;
?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <!-- Page Header -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1 class="h3 mb-0 text-primary"><?= htmlspecialchars($student->getFullName()) ?></h1>
                    <p class="text-muted mb-0">
                        Admission No: <?= htmlspecialchars($student->admission_number) ?> | 
                        <?= $class ? htmlspecialchars($class->name) : 'No Class Assigned' ?>
                        <?php if ($student->section_id): ?>
                            - Section <?= htmlspecialchars($student->section()->name ?? '') ?>
                        <?php endif; ?>
                    </p>
                </div>
                <div class="btn-group">
                    <a href="/students/<?= $student->id ?>/edit" class="btn btn-primary">
                        <i class="fas fa-edit me-2"></i>Edit Profile
                    </a>
                    <a href="/students" class="btn btn-outline-primary">
                        <i class="fas fa-arrow-left me-2"></i>Back to Students
                    </a>
                </div>
            </div>

            <!-- Flash Messages -->
            <?php if (isset($_SESSION['flash']['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?= htmlspecialchars($_SESSION['flash']['success']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php unset($_SESSION['flash']['success']); ?>
            <?php endif; ?>

            <div class="row">
                <!-- Left Column - Profile Information -->
                <div class="col-lg-8">
                    <!-- Basic Information -->
                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-primary text-white">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-user me-2"></i>Basic Information
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-bold">Full Name</label>
                                    <p class="form-control-plaintext"><?= htmlspecialchars($student->getFullName()) ?></p>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-bold">Admission Number</label>
                                    <p class="form-control-plaintext"><?= htmlspecialchars($student->admission_number) ?></p>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-bold">Date of Birth</label>
                                    <p class="form-control-plaintext">
                                        <?= date('F j, Y', strtotime($student->date_of_birth)) ?> 
                                        <small class="text-muted">(Age: <?= $student->getAge() ?> years)</small>
                                    </p>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-bold">Gender</label>
                                    <p class="form-control-plaintext"><?= ucfirst(htmlspecialchars($student->gender)) ?></p>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-bold">Class</label>
                                    <p class="form-control-plaintext">
                                        <?= $class ? htmlspecialchars($class->name) : 'Not Assigned' ?>
                                        <?php if ($student->section_id): ?>
                                            - Section <?= htmlspecialchars($student->section()->name ?? '') ?>
                                        <?php endif; ?>
                                    </p>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-bold">Roll Number</label>
                                    <p class="form-control-plaintext"><?= $student->roll_number ?: 'Not Assigned' ?></p>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-bold">Admission Date</label>
                                    <p class="form-control-plaintext"><?= date('F j, Y', strtotime($student->admission_date)) ?></p>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-bold">Status</label>
                                    <p class="form-control-plaintext">
                                        <span class="badge bg-<?= $student->status === 'active' ? 'success' : 'secondary' ?>">
                                            <?= ucfirst(htmlspecialchars($student->status)) ?>
                                        </span>
                                    </p>
                                </div>
                                <?php if ($student->address): ?>
                                <div class="col-12 mb-3">
                                    <label class="form-label fw-bold">Address</label>
                                    <p class="form-control-plaintext"><?= nl2br(htmlspecialchars($student->address)) ?></p>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Guardian Information -->
                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-primary text-white">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-users me-2"></i>Guardian Information
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-bold">Guardian Name</label>
                                    <p class="form-control-plaintext"><?= htmlspecialchars($student->guardian_name) ?></p>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-bold">Guardian Phone</label>
                                    <p class="form-control-plaintext">
                                        <a href="tel:<?= htmlspecialchars($student->guardian_phone) ?>" class="text-decoration-none">
                                            <?= htmlspecialchars($student->guardian_phone) ?>
                                        </a>
                                    </p>
                                </div>
                                <?php if ($student->guardian_email): ?>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-bold">Guardian Email</label>
                                    <p class="form-control-plaintext">
                                        <a href="mailto:<?= htmlspecialchars($student->guardian_email) ?>" class="text-decoration-none">
                                            <?= htmlspecialchars($student->guardian_email) ?>
                                        </a>
                                    </p>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- User Account Information -->
                    <?php if ($user): ?>
                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-primary text-white">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-key me-2"></i>User Account
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-bold">Username</label>
                                    <p class="form-control-plaintext"><?= htmlspecialchars($user->username) ?></p>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-bold">Email</label>
                                    <p class="form-control-plaintext"><?= htmlspecialchars($user->email) ?></p>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-bold">Account Status</label>
                                    <p class="form-control-plaintext">
                                        <span class="badge bg-<?= $user->is_active ? 'success' : 'danger' ?>">
                                            <?= $user->is_active ? 'Active' : 'Inactive' ?>
                                        </span>
                                    </p>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-bold">Last Login</label>
                                    <p class="form-control-plaintext">
                                        <?= $user->last_login ? date('F j, Y g:i A', strtotime($user->last_login)) : 'Never' ?>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Academic Statistics -->
                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-primary text-white">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-chart-line me-2"></i>Academic Overview
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="row text-center">
                                <div class="col-md-3 mb-3">
                                    <div class="border rounded p-3">
                                        <h4 class="text-primary mb-1"><?= number_format($stats['attendance_percentage'], 1) ?>%</h4>
                                        <small class="text-muted">Attendance</small>
                                    </div>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <div class="border rounded p-3">
                                        <h4 class="text-success mb-1">₹<?= number_format($stats['total_fees_paid'], 0) ?></h4>
                                        <small class="text-muted">Fees Paid</small>
                                    </div>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <div class="border rounded p-3">
                                        <h4 class="text-warning mb-1">₹<?= number_format($stats['pending_fees'], 0) ?></h4>
                                        <small class="text-muted">Pending Fees</small>
                                    </div>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <div class="border rounded p-3">
                                        <h4 class="text-info mb-1"><?= number_format($stats['exam_average'], 1) ?>%</h4>
                                        <small class="text-muted">Exam Average</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Column - Photo and Actions -->
                <div class="col-lg-4">
                    <!-- Student Photo -->
                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-primary text-white">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-camera me-2"></i>Student Photo
                            </h5>
                        </div>
                        <div class="card-body text-center">
                            <img src="<?= htmlspecialchars($student->getPhotoUrl()) ?>" 
                                 alt="<?= htmlspecialchars($student->getFullName()) ?>" 
                                 class="img-thumbnail mb-3" 
                                 style="width: 200px; height: 250px; object-fit: cover;">
                            
                            <div class="d-grid">
                                <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#photoModal">
                                    <i class="fas fa-camera me-2"></i>Update Photo
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Actions -->
                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-primary text-white">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-bolt me-2"></i>Quick Actions
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="d-grid gap-2">
                                <a href="/attendance/mark?student_id=<?= $student->id ?>" class="btn btn-outline-primary btn-sm">
                                    <i class="fas fa-check me-2"></i>Mark Attendance
                                </a>
                                <a href="/fees/collect?student_id=<?= $student->id ?>" class="btn btn-outline-success btn-sm">
                                    <i class="fas fa-money-bill me-2"></i>Collect Fees
                                </a>
                                <a href="/exams/marks?student_id=<?= $student->id ?>" class="btn btn-outline-info btn-sm">
                                    <i class="fas fa-graduation-cap me-2"></i>Enter Marks
                                </a>
                                <a href="/reports/student/<?= $student->id ?>" class="btn btn-outline-secondary btn-sm">
                                    <i class="fas fa-file-alt me-2"></i>Generate Report
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Student Management -->
                    <?php if (isset($user) && $user->role === 'admin'): ?>
                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-warning text-dark">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-cogs me-2"></i>Management Actions
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="d-grid gap-2">
                                <button type="button" class="btn btn-outline-warning btn-sm" data-bs-toggle="modal" data-bs-target="#promoteModal">
                                    <i class="fas fa-level-up-alt me-2"></i>Promote Student
                                </button>
                                <button type="button" class="btn btn-outline-info btn-sm" data-bs-toggle="modal" data-bs-target="#transferModal">
                                    <i class="fas fa-exchange-alt me-2"></i>Transfer Student
                                </button>
                                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="archiveStudent(<?= $student->id ?>)">
                                    <i class="fas fa-archive me-2"></i>Archive Student
                                </button>
                                <button type="button" class="btn btn-outline-danger btn-sm" onclick="deleteStudent(<?= $student->id ?>)">
                                    <i class="fas fa-trash me-2"></i>Delete Student
                                </button>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- School Information -->
                    <div class="card shadow-sm">
                        <div class="card-header bg-primary text-white">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-school me-2"></i>School Information
                            </h5>
                        </div>
                        <div class="card-body">
                            <p class="mb-2"><strong>School:</strong> <?= htmlspecialchars($school->name) ?></p>
                            <p class="mb-2"><strong>Code:</strong> <?= htmlspecialchars($school->code) ?></p>
                            <?php if ($school->phone): ?>
                            <p class="mb-2"><strong>Phone:</strong> <?= htmlspecialchars($school->phone) ?></p>
                            <?php endif; ?>
                            <?php if ($school->email): ?>
                            <p class="mb-0"><strong>Email:</strong> <?= htmlspecialchars($school->email) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Photo Update Modal -->
<div class="modal fade" id="photoModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Update Student Photo</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="/students/<?= $student->id ?>" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token ?? '') ?>">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="new_photo" class="form-label">Select New Photo</label>
                        <input type="file" class="form-control" id="new_photo" name="photo" accept="image/*" required>
                        <div class="form-text">Upload JPG, JPEG, or PNG. Max size: 2MB</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Photo</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Promote Student Modal -->
<?php if (isset($user) && $user->role === 'admin'): ?>
<div class="modal fade" id="promoteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Promote Student</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="promoteForm">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="promote_class_id" class="form-label">New Class</label>
                        <select class="form-select" id="promote_class_id" name="class_id" required>
                            <option value="">Select Class</option>
                            <!-- Classes will be loaded here -->
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="promote_section_id" class="form-label">New Section</label>
                        <select class="form-select" id="promote_section_id" name="section_id">
                            <option value="">Select Section</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning">Promote Student</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Transfer Student Modal -->
<div class="modal fade" id="transferModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Transfer Student</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="transferForm">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="transfer_school_id" class="form-label">Destination School</label>
                        <select class="form-select" id="transfer_school_id" name="school_id" required>
                            <option value="">Select School</option>
                            <!-- Schools will be loaded here -->
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="transfer_reason" class="form-label">Reason for Transfer</label>
                        <textarea class="form-control" id="transfer_reason" name="reason" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-info">Transfer Student</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Custom JavaScript -->
<script>
// Archive student function
function archiveStudent(studentId) {
    if (confirm('Are you sure you want to archive this student? This action can be undone.')) {
        fetch(`/students/${studentId}/archive`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': '<?= htmlspecialchars($csrf_token ?? '') ?>'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Student archived successfully');
                location.reload();
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(error => {
            alert('An error occurred while archiving the student');
        });
    }
}

// Delete student function
function deleteStudent(studentId) {
    if (confirm('Are you sure you want to delete this student? This action cannot be undone.')) {
        if (confirm('This will permanently delete all student data. Are you absolutely sure?')) {
            fetch(`/students/${studentId}`, {
                method: 'DELETE',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': '<?= htmlspecialchars($csrf_token ?? '') ?>'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Student deleted successfully');
                    window.location.href = '/students';
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                alert('An error occurred while deleting the student');
            });
        }
    }
}

// Promote student form handler
<?php if (isset($user) && $user->role === 'admin'): ?>
document.getElementById('promoteForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    
    fetch('/students/<?= $student->id ?>/promote', {
        method: 'POST',
        body: formData,
        headers: {
            'X-CSRF-Token': '<?= htmlspecialchars($csrf_token ?? '') ?>'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Student promoted successfully');
            location.reload();
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(error => {
        alert('An error occurred while promoting the student');
    });
});

// Transfer student form handler
document.getElementById('transferForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    
    fetch('/students/<?= $student->id ?>/transfer', {
        method: 'POST',
        body: formData,
        headers: {
            'X-CSRF-Token': '<?= htmlspecialchars($csrf_token ?? '') ?>'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Student transferred successfully');
            location.reload();
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(error => {
        alert('An error occurred while transferring the student');
    });
});
<?php endif; ?>
</script>

<!-- Font Awesome for icons -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">