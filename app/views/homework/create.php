<?php
$title = 'Create Homework';
$currentPage = 'homework';
include '../app/views/layouts/header.php';
?>

<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0">Create Homework Assignment</h1>
                    <p class="text-muted">Create a new homework assignment for students</p>
                </div>
                <div>
                    <a href="/homework" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Homework
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Create Form -->
    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Homework Details</h5>
                </div>
                <div class="card-body">
                    <form action="/homework/store" method="POST" enctype="multipart/form-data" id="homeworkForm">
                        <div class="row">
                            <div class="col-md-12 mb-3">
                                <label for="title" class="form-label">Title <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="title" name="title" required 
                                       placeholder="Enter homework title">
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="class_id" class="form-label">Class <span class="text-danger">*</span></label>
                                <select class="form-select" id="class_id" name="class_id" required>
                                    <option value="">Select Class</option>
                                    <?php foreach ($classes as $class): ?>
                                    <option value="<?= $class->id ?>"><?= htmlspecialchars($class->name) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="subject_id" class="form-label">Subject <span class="text-danger">*</span></label>
                                <select class="form-select" id="subject_id" name="subject_id" required>
                                    <option value="">Select Subject</option>
                                    <?php foreach ($subjects as $subject): ?>
                                    <option value="<?= $subject->id ?>"><?= htmlspecialchars($subject->name) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="due_date" class="form-label">Due Date <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="due_date" name="due_date" required 
                                       min="<?= date('Y-m-d', strtotime('+1 day')) ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="attachment" class="form-label">Attachment</label>
                                <input type="file" class="form-control" id="attachment" name="attachment" 
                                       accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.gif">
                                <div class="form-text">
                                    Supported formats: PDF, Word documents, Images (max 10MB)
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="6" 
                                      placeholder="Enter homework description and instructions..."></textarea>
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="/homework" class="btn btn-outline-secondary">Cancel</a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Create Homework
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <!-- Guidelines Card -->
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0">
                        <i class="fas fa-lightbulb text-warning"></i> Guidelines
                    </h6>
                </div>
                <div class="card-body">
                    <ul class="list-unstyled mb-0">
                        <li class="mb-2">
                            <i class="fas fa-check text-success me-2"></i>
                            Use clear and descriptive titles
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-check text-success me-2"></i>
                            Provide detailed instructions in description
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-check text-success me-2"></i>
                            Set realistic due dates
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-check text-success me-2"></i>
                            Attach reference materials if needed
                        </li>
                        <li class="mb-0">
                            <i class="fas fa-check text-success me-2"></i>
                            Review before submitting
                        </li>
                    </ul>
                </div>
            </div>

            <!-- File Upload Info -->
            <div class="card mt-3">
                <div class="card-header">
                    <h6 class="mb-0">
                        <i class="fas fa-file text-info"></i> File Upload Info
                    </h6>
                </div>
                <div class="card-body">
                    <p class="mb-2"><strong>Supported Formats:</strong></p>
                    <ul class="list-unstyled mb-3">
                        <li><i class="fas fa-file-pdf text-danger me-2"></i> PDF Documents</li>
                        <li><i class="fas fa-file-word text-primary me-2"></i> Word Documents</li>
                        <li><i class="fas fa-file-image text-success me-2"></i> Images (JPG, PNG, GIF)</li>
                    </ul>
                    <p class="mb-0"><strong>Maximum file size:</strong> 10MB</p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('homeworkForm').addEventListener('submit', function(e) {
    const fileInput = document.getElementById('attachment');
    const file = fileInput.files[0];
    
    if (file) {
        // Check file size (10MB = 10 * 1024 * 1024 bytes)
        const maxSize = 10 * 1024 * 1024;
        if (file.size > maxSize) {
            e.preventDefault();
            alert('File size must be less than 10MB. Please choose a smaller file.');
            return;
        }
        
        // Check file type
        const allowedTypes = [
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'image/jpeg',
            'image/png',
            'image/gif'
        ];
        
        if (!allowedTypes.includes(file.type)) {
            e.preventDefault();
            alert('Please select a valid file type (PDF, Word document, or image).');
            return;
        }
    }
    
    // Show loading state
    const submitBtn = this.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creating...';
    submitBtn.disabled = true;
    
    // Re-enable button after 10 seconds as fallback
    setTimeout(() => {
        submitBtn.innerHTML = originalText;
        submitBtn.disabled = false;
    }, 10000);
});

// Filter subjects based on selected class
document.getElementById('class_id').addEventListener('change', function() {
    const classId = this.value;
    const subjectSelect = document.getElementById('subject_id');
    
    // Reset subject dropdown
    subjectSelect.innerHTML = '<option value="">Select Subject</option>';
    
    if (classId) {
        // In a real implementation, you would fetch subjects via AJAX
        // For now, we'll show all subjects
        <?php foreach ($subjects as $subject): ?>
        const option<?= $subject->id ?> = document.createElement('option');
        option<?= $subject->id ?>.value = '<?= $subject->id ?>';
        option<?= $subject->id ?>.textContent = '<?= htmlspecialchars($subject->name) ?>';
        subjectSelect.appendChild(option<?= $subject->id ?>);
        <?php endforeach; ?>
    }
});
</script>

<?php include '../app/views/layouts/footer.php'; ?>