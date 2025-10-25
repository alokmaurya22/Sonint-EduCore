<?php
/**
 * Student Edit Form
 * Form for editing existing student information
 */

$title = $title ?? 'Edit Student';
$showNavbar = true;
?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <!-- Page Header -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1 class="h3 mb-0 text-primary">Edit Student Profile</h1>
                    <p class="text-muted mb-0"><?= htmlspecialchars($student->getFullName()) ?> - <?= htmlspecialchars($student->admission_number) ?></p>
                </div>
                <div class="btn-group">
                    <a href="/students/<?= $student->id ?>" class="btn btn-outline-primary">
                        <i class="fas fa-eye me-2"></i>View Profile
                    </a>
                    <a href="/students" class="btn btn-outline-primary">
                        <i class="fas fa-arrow-left me-2"></i>Back to Students
                    </a>
                </div>
            </div>

            <!-- Flash Messages -->
            <?php if (isset($_SESSION['flash']['error'])): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?= htmlspecialchars($_SESSION['flash']['error']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php unset($_SESSION['flash']['error']); ?>
            <?php endif; ?>

            <?php if (isset($_SESSION['flash']['errors']) && is_array($_SESSION['flash']['errors'])): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <ul class="mb-0">
                        <?php foreach ($_SESSION['flash']['errors'] as $error): ?>
                            <li><?= htmlspecialchars($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php unset($_SESSION['flash']['errors']); ?>
            <?php endif; ?>

            <!-- Edit Form -->
            <form method="POST" action="/students/<?= $student->id ?>" enctype="multipart/form-data" id="editStudentForm" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                
                <div class="row">
                    <!-- Left Column - Basic Information -->
                    <div class="col-lg-8">
                        <div class="card shadow-sm mb-4">
                            <div class="card-header bg-primary text-white">
                                <h5 class="card-title mb-0">
                                    <i class="fas fa-user me-2"></i>Basic Information
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <!-- Admission Number -->
                                    <div class="col-md-6 mb-3">
                                        <label for="admission_number" class="form-label">
                                            Admission Number <span class="text-danger">*</span>
                                        </label>
                                        <input type="text" 
                                               class="form-control" 
                                               id="admission_number" 
                                               name="admission_number" 
                                               value="<?= htmlspecialchars($student->admission_number) ?>"
                                               required 
                                               maxlength="50">
                                    </div>

                                    <!-- Admission Date -->
                                    <div class="col-md-6 mb-3">
                                        <label for="admission_date" class="form-label">
                                            Admission Date <span class="text-danger">*</span>
                                        </label>
                                        <input type="date" 
                                               class="form-control" 
                                               id="admission_date" 
                                               name="admission_date" 
                                               value="<?= htmlspecialchars($student->admission_date) ?>"
                                               required>
                                    </div>

                                    <!-- First Name -->
                                    <div class="col-md-6 mb-3">
                                        <label for="first_name" class="form-label">
                                            First Name <span class="text-danger">*</span>
                                        </label>
                                        <input type="text" 
                                               class="form-control" 
                                               id="first_name" 
                                               name="first_name" 
                                               value="<?= htmlspecialchars($student->first_name) ?>"
                                               required 
                                               maxlength="100">
                                    </div>

                                    <!-- Last Name -->
                                    <div class="col-md-6 mb-3">
                                        <label for="last_name" class="form-label">
                                            Last Name <span class="text-danger">*</span>
                                        </label>
                                        <input type="text" 
                                               class="form-control" 
                                               id="last_name" 
                                               name="last_name" 
                                               value="<?= htmlspecialchars($student->last_name) ?>"
                                               required 
                                               maxlength="100">
                                    </div>

                                    <!-- Date of Birth -->
                                    <div class="col-md-6 mb-3">
                                        <label for="date_of_birth" class="form-label">
                                            Date of Birth <span class="text-danger">*</span>
                                        </label>
                                        <input type="date" 
                                               class="form-control" 
                                               id="date_of_birth" 
                                               name="date_of_birth" 
                                               value="<?= htmlspecialchars($student->date_of_birth) ?>"
                                               required>
                                    </div>

                                    <!-- Gender -->
                                    <div class="col-md-6 mb-3">
                                        <label for="gender" class="form-label">
                                            Gender <span class="text-danger">*</span>
                                        </label>
                                        <select class="form-select" id="gender" name="gender" required>
                                            <option value="">Select Gender</option>
                                            <option value="male" <?= $student->gender === 'male' ? 'selected' : '' ?>>Male</option>
                                            <option value="female" <?= $student->gender === 'female' ? 'selected' : '' ?>>Female</option>
                                            <option value="other" <?= $student->gender === 'other' ? 'selected' : '' ?>>Other</option>
                                        </select>
                                    </div>

                                    <!-- Class -->
                                    <div class="col-md-6 mb-3">
                                        <label for="class_id" class="form-label">Class</label>
                                        <select class="form-select" id="class_id" name="class_id">
                                            <option value="">Select Class</option>
                                            <?php foreach ($classes as $class): ?>
                                                <option value="<?= $class->id ?>" 
                                                        <?= $student->class_id == $class->id ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($class->name) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <!-- Section -->
                                    <div class="col-md-6 mb-3">
                                        <label for="section_id" class="form-label">Section</label>
                                        <select class="form-select" id="section_id" name="section_id">
                                            <option value="">Select Section</option>
                                            <!-- Sections will be loaded via AJAX based on class selection -->
                                        </select>
                                    </div>

                                    <!-- Roll Number -->
                                    <div class="col-md-6 mb-3">
                                        <label for="roll_number" class="form-label">Roll Number</label>
                                        <input type="number" 
                                               class="form-control" 
                                               id="roll_number" 
                                               name="roll_number" 
                                               value="<?= htmlspecialchars($student->roll_number) ?>"
                                               min="1" 
                                               max="999">
                                    </div>

                                    <!-- Status -->
                                    <div class="col-md-6 mb-3">
                                        <label for="status" class="form-label">Status</label>
                                        <select class="form-select" id="status" name="status">
                                            <option value="active" <?= $student->status === 'active' ? 'selected' : '' ?>>Active</option>
                                            <option value="transferred" <?= $student->status === 'transferred' ? 'selected' : '' ?>>Transferred</option>
                                            <option value="graduated" <?= $student->status === 'graduated' ? 'selected' : '' ?>>Graduated</option>
                                            <option value="dropped" <?= $student->status === 'dropped' ? 'selected' : '' ?>>Dropped</option>
                                        </select>
                                    </div>

                                    <!-- Address -->
                                    <div class="col-12 mb-3">
                                        <label for="address" class="form-label">Address</label>
                                        <textarea class="form-control" 
                                                  id="address" 
                                                  name="address" 
                                                  rows="3" 
                                                  placeholder="Enter complete address"><?= htmlspecialchars($student->address) ?></textarea>
                                    </div>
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
                                    <!-- Guardian Name -->
                                    <div class="col-md-6 mb-3">
                                        <label for="guardian_name" class="form-label">
                                            Guardian Name <span class="text-danger">*</span>
                                        </label>
                                        <input type="text" 
                                               class="form-control" 
                                               id="guardian_name" 
                                               name="guardian_name" 
                                               value="<?= htmlspecialchars($student->guardian_name) ?>"
                                               required 
                                               maxlength="200">
                                    </div>

                                    <!-- Guardian Phone -->
                                    <div class="col-md-6 mb-3">
                                        <label for="guardian_phone" class="form-label">
                                            Guardian Phone <span class="text-danger">*</span>
                                        </label>
                                        <input type="tel" 
                                               class="form-control" 
                                               id="guardian_phone" 
                                               name="guardian_phone" 
                                               value="<?= htmlspecialchars($student->guardian_phone) ?>"
                                               required 
                                               maxlength="20"
                                               pattern="[0-9+\-\s()]+">
                                    </div>

                                    <!-- Guardian Email -->
                                    <div class="col-md-6 mb-3">
                                        <label for="guardian_email" class="form-label">Guardian Email</label>
                                        <input type="email" 
                                               class="form-control" 
                                               id="guardian_email" 
                                               name="guardian_email" 
                                               value="<?= htmlspecialchars($student->guardian_email) ?>"
                                               maxlength="100">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right Column - Photo and Actions -->
                    <div class="col-lg-4">
                        <!-- Current Photo -->
                        <div class="card shadow-sm mb-4">
                            <div class="card-header bg-primary text-white">
                                <h5 class="card-title mb-0">
                                    <i class="fas fa-camera me-2"></i>Student Photo
                                </h5>
                            </div>
                            <div class="card-body text-center">
                                <div class="photo-preview mb-3">
                                    <img id="photo_preview" 
                                         src="<?= htmlspecialchars($student->getPhotoUrl()) ?>" 
                                         alt="Student Photo" 
                                         class="img-thumbnail" 
                                         style="width: 200px; height: 250px; object-fit: cover;">
                                </div>
                                
                                <div class="mb-3">
                                    <input type="file" 
                                           class="form-control" 
                                           id="photo" 
                                           name="photo" 
                                           accept="image/jpeg,image/jpg,image/png"
                                           onchange="previewPhoto(this)">
                                    <div class="form-text">
                                        Upload JPG, JPEG, or PNG. Max size: 2MB<br>
                                        Leave blank to keep current photo
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Document Upload -->
                        <div class="card shadow-sm mb-4">
                            <div class="card-header bg-primary text-white">
                                <h5 class="card-title mb-0">
                                    <i class="fas fa-file-upload me-2"></i>Additional Documents
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <label for="documents" class="form-label">Upload New Documents</label>
                                    <input type="file" 
                                           class="form-control" 
                                           id="documents" 
                                           name="documents[]" 
                                           multiple
                                           accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
                                    <div class="form-text">
                                        Upload additional documents<br>
                                        Allowed: PDF, JPG, PNG, DOC, DOCX. Max 5MB each.
                                    </div>
                                </div>

                                <div id="document_list" class="mt-3">
                                    <!-- Selected documents will be listed here -->
                                </div>
                            </div>
                        </div>

                        <!-- Form Actions -->
                        <div class="card shadow-sm">
                            <div class="card-body">
                                <div class="d-grid gap-2">
                                    <button type="submit" class="btn btn-primary btn-lg">
                                        <i class="fas fa-save me-2"></i>Update Student
                                    </button>
                                    <a href="/students/<?= $student->id ?>" class="btn btn-outline-secondary">
                                        <i class="fas fa-times me-2"></i>Cancel
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Custom JavaScript -->
<script>
// Photo preview functionality
function previewPhoto(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('photo_preview').src = e.target.result;
        };
        reader.readAsDataURL(input.files[0]);
    }
}

// Document list display
document.getElementById('documents').addEventListener('change', function() {
    const fileList = document.getElementById('document_list');
    fileList.innerHTML = '';
    
    if (this.files.length > 0) {
        const listGroup = document.createElement('div');
        listGroup.className = 'list-group list-group-flush';
        
        Array.from(this.files).forEach(function(file) {
            const item = document.createElement('div');
            item.className = 'list-group-item d-flex justify-content-between align-items-center py-2';
            item.innerHTML = `
                <div>
                    <i class="fas fa-file me-2"></i>
                    <small>${file.name}</small>
                </div>
                <small class="text-muted">${(file.size / 1024 / 1024).toFixed(2)} MB</small>
            `;
            listGroup.appendChild(item);
        });
        
        fileList.appendChild(listGroup);
    }
});

// Load sections based on class selection
document.getElementById('class_id').addEventListener('change', function() {
    const classId = this.value;
    const sectionSelect = document.getElementById('section_id');
    
    // Clear existing options
    sectionSelect.innerHTML = '<option value="">Select Section</option>';
    
    if (classId) {
        // In a real implementation, this would be an AJAX call to load sections
        // For now, we'll just show a placeholder
        sectionSelect.innerHTML += '<option value="">Loading sections...</option>';
        
        // TODO: Implement AJAX call to load sections for the selected class
        // fetch(`/api/classes/${classId}/sections`)
        //     .then(response => response.json())
        //     .then(data => {
        //         sectionSelect.innerHTML = '<option value="">Select Section</option>';
        //         data.sections.forEach(section => {
        //             const selected = section.id == <?= $student->section_id ?? 'null' ?> ? 'selected' : '';
        //             sectionSelect.innerHTML += `<option value="${section.id}" ${selected}>${section.name}</option>`;
        //         });
        //     });
    }
});

// Initialize sections on page load
document.addEventListener('DOMContentLoaded', function() {
    const classId = document.getElementById('class_id').value;
    if (classId) {
        // Trigger change event to load sections
        document.getElementById('class_id').dispatchEvent(new Event('change'));
    }
});

// Form validation
document.getElementById('editStudentForm').addEventListener('submit', function(e) {
    const requiredFields = ['admission_number', 'first_name', 'last_name', 'date_of_birth', 'gender', 'guardian_name', 'guardian_phone', 'admission_date'];
    let isValid = true;
    
    requiredFields.forEach(function(fieldName) {
        const field = document.getElementById(fieldName);
        if (!field.value.trim()) {
            field.classList.add('is-invalid');
            isValid = false;
        } else {
            field.classList.remove('is-invalid');
        }
    });
    
    if (!isValid) {
        e.preventDefault();
        alert('Please fill in all required fields.');
    }
});

// Age calculation and validation
document.getElementById('date_of_birth').addEventListener('change', function() {
    const birthDate = new Date(this.value);
    const today = new Date();
    const age = Math.floor((today - birthDate) / (365.25 * 24 * 60 * 60 * 1000));
    
    if (age < 3 || age > 25) {
        this.classList.add('is-invalid');
        alert('Student age should be between 3 and 25 years.');
    } else {
        this.classList.remove('is-invalid');
    }
});

// Admission number uniqueness check (debounced)
let admissionNumberTimeout;
document.getElementById('admission_number').addEventListener('input', function() {
    const admissionNumber = this.value.trim();
    const field = this;
    
    clearTimeout(admissionNumberTimeout);
    
    if (admissionNumber && admissionNumber !== '<?= htmlspecialchars($student->admission_number) ?>') {
        admissionNumberTimeout = setTimeout(function() {
            // TODO: Implement AJAX call to check admission number uniqueness
            // fetch(`/api/students/check-admission-number?number=${encodeURIComponent(admissionNumber)}`)
            //     .then(response => response.json())
            //     .then(data => {
            //         if (data.exists) {
            //             field.classList.add('is-invalid');
            //             // Show error message
            //         } else {
            //             field.classList.remove('is-invalid');
            //         }
            //     });
        }, 500);
    }
});
</script>

<!-- Font Awesome for icons -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">