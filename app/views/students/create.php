<?php
/**
 * Student Registration Form
 * Responsive form for adding new students with photo and document upload
 */

$title = $title ?? 'Add New Student';
$showNavbar = true;
?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <!-- Page Header -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1 class="h3 mb-0 text-primary">Add New Student</h1>
                    <p class="text-muted mb-0">Register a new student with complete profile information</p>
                </div>
                <a href="/students" class="btn btn-outline-primary">
                    <i class="fas fa-arrow-left me-2"></i>Back to Students
                </a>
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

            <!-- Registration Form -->
            <form method="POST" action="/students" enctype="multipart/form-data" id="studentForm" novalidate>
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
                                               value="<?= htmlspecialchars($_SESSION['flash']['old_input']['admission_number'] ?? '') ?>"
                                               placeholder="Leave blank to auto-generate"
                                               maxlength="50">
                                        <div class="form-text">Leave blank to auto-generate based on school code and year</div>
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
                                               value="<?= htmlspecialchars($_SESSION['flash']['old_input']['admission_date'] ?? date('Y-m-d')) ?>"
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
                                               value="<?= htmlspecialchars($_SESSION['flash']['old_input']['first_name'] ?? '') ?>"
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
                                               value="<?= htmlspecialchars($_SESSION['flash']['old_input']['last_name'] ?? '') ?>"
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
                                               value="<?= htmlspecialchars($_SESSION['flash']['old_input']['date_of_birth'] ?? '') ?>"
                                               required>
                                    </div>

                                    <!-- Gender -->
                                    <div class="col-md-6 mb-3">
                                        <label for="gender" class="form-label">
                                            Gender <span class="text-danger">*</span>
                                        </label>
                                        <select class="form-select" id="gender" name="gender" required>
                                            <option value="">Select Gender</option>
                                            <option value="male" <?= ($_SESSION['flash']['old_input']['gender'] ?? '') === 'male' ? 'selected' : '' ?>>Male</option>
                                            <option value="female" <?= ($_SESSION['flash']['old_input']['gender'] ?? '') === 'female' ? 'selected' : '' ?>>Female</option>
                                            <option value="other" <?= ($_SESSION['flash']['old_input']['gender'] ?? '') === 'other' ? 'selected' : '' ?>>Other</option>
                                        </select>
                                    </div>

                                    <!-- Class -->
                                    <div class="col-md-6 mb-3">
                                        <label for="class_id" class="form-label">Class</label>
                                        <select class="form-select" id="class_id" name="class_id">
                                            <option value="">Select Class</option>
                                            <?php foreach ($classes as $class): ?>
                                                <option value="<?= $class->id ?>" 
                                                        <?= ($_SESSION['flash']['old_input']['class_id'] ?? '') == $class->id ? 'selected' : '' ?>>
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

                                    <!-- Address -->
                                    <div class="col-12 mb-3">
                                        <label for="address" class="form-label">Address</label>
                                        <textarea class="form-control" 
                                                  id="address" 
                                                  name="address" 
                                                  rows="3" 
                                                  placeholder="Enter complete address"><?= htmlspecialchars($_SESSION['flash']['old_input']['address'] ?? '') ?></textarea>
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
                                               value="<?= htmlspecialchars($_SESSION['flash']['old_input']['guardian_name'] ?? '') ?>"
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
                                               value="<?= htmlspecialchars($_SESSION['flash']['old_input']['guardian_phone'] ?? '') ?>"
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
                                               value="<?= htmlspecialchars($_SESSION['flash']['old_input']['guardian_email'] ?? '') ?>"
                                               maxlength="100">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- User Account Creation -->
                        <div class="card shadow-sm mb-4">
                            <div class="card-header bg-primary text-white">
                                <h5 class="card-title mb-0">
                                    <i class="fas fa-key me-2"></i>User Account (Optional)
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="form-check mb-3">
                                    <input class="form-check-input" 
                                           type="checkbox" 
                                           id="create_user_account" 
                                           name="create_user_account" 
                                           value="1"
                                           <?= ($_SESSION['flash']['old_input']['create_user_account'] ?? '') ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="create_user_account">
                                        Create login account for student
                                    </label>
                                </div>

                                <div id="user_account_fields" style="display: none;">
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="student_email" class="form-label">Student Email</label>
                                            <input type="email" 
                                                   class="form-control" 
                                                   id="student_email" 
                                                   name="student_email" 
                                                   value="<?= htmlspecialchars($_SESSION['flash']['old_input']['student_email'] ?? '') ?>">
                                            <div class="form-text">Leave blank to use guardian email</div>
                                        </div>

                                        <div class="col-md-6 mb-3">
                                            <label for="student_password" class="form-label">Password</label>
                                            <input type="password" 
                                                   class="form-control" 
                                                   id="student_password" 
                                                   name="student_password" 
                                                   placeholder="Leave blank for default password">
                                            <div class="form-text">Default: student123</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right Column - Photo and Documents -->
                    <div class="col-lg-4">
                        <!-- Photo Upload -->
                        <div class="card shadow-sm mb-4">
                            <div class="card-header bg-primary text-white">
                                <h5 class="card-title mb-0">
                                    <i class="fas fa-camera me-2"></i>Student Photo
                                </h5>
                            </div>
                            <div class="card-body text-center">
                                <div class="photo-preview mb-3">
                                    <img id="photo_preview" 
                                         src="/assets/images/default-avatar.svg" 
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
                                        Recommended: 300x400 pixels
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Document Upload -->
                        <div class="card shadow-sm mb-4">
                            <div class="card-header bg-primary text-white">
                                <h5 class="card-title mb-0">
                                    <i class="fas fa-file-upload me-2"></i>Documents
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <label for="documents" class="form-label">Upload Documents</label>
                                    <input type="file" 
                                           class="form-control" 
                                           id="documents" 
                                           name="documents[]" 
                                           multiple
                                           accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
                                    <div class="form-text">
                                        Upload birth certificate, previous school records, etc.<br>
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
                                        <i class="fas fa-save me-2"></i>Register Student
                                    </button>
                                    <a href="/students" class="btn btn-outline-secondary">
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

// User account fields toggle
document.getElementById('create_user_account').addEventListener('change', function() {
    const fields = document.getElementById('user_account_fields');
    fields.style.display = this.checked ? 'block' : 'none';
});

// Initialize user account fields visibility
document.addEventListener('DOMContentLoaded', function() {
    const checkbox = document.getElementById('create_user_account');
    const fields = document.getElementById('user_account_fields');
    fields.style.display = checkbox.checked ? 'block' : 'none';
});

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
        //             sectionSelect.innerHTML += `<option value="${section.id}">${section.name}</option>`;
        //         });
        //     });
    }
});

// Form validation
document.getElementById('studentForm').addEventListener('submit', function(e) {
    const requiredFields = ['first_name', 'last_name', 'date_of_birth', 'gender', 'guardian_name', 'guardian_phone', 'admission_date'];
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
</script>

<!-- Font Awesome for icons -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

<?php
// Clear old input after displaying
unset($_SESSION['flash']['old_input']);
?>