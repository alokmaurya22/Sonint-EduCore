<?php
$title = 'Homework: ' . htmlspecialchars($homework->title);
$currentPage = 'homework';
include '../app/views/layouts/header.php';

$isOverdue = $homework->isOverdue();
$daysUntilDue = $homework->getDaysUntilDue();
?>

<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0"><?= htmlspecialchars($homework->title) ?></h1>
                    <p class="text-muted mb-0">
                        <?= $class ? htmlspecialchars($class->name) : 'Unknown Class' ?> • 
                        <?= $subject ? htmlspecialchars($subject->name) : 'Unknown Subject' ?>
                    </p>
                </div>
                <div>
                    <a href="/homework" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Homework
                    </a>
                    <?php if (in_array($user->role, ['admin']) || ($user->role === 'teacher' && $homework->teacher_id === $user->id)): ?>
                    <a href="/homework/<?= $homework->id ?>/edit" class="btn btn-primary">
                        <i class="fas fa-edit"></i> Edit
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Main Content -->
        <div class="col-lg-8">
            <!-- Homework Details -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Homework Details</h5>
                </div>
                <div class="card-body">
                    <?php if ($homework->description): ?>
                    <div class="mb-4">
                        <h6>Description:</h6>
                        <div class="border-start border-primary ps-3">
                            <?= nl2br(htmlspecialchars($homework->description)) ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if ($homework->hasAttachment()): ?>
                    <div class="mb-4">
                        <h6>Attachment:</h6>
                        <div class="d-flex align-items-center p-3 bg-light rounded">
                            <i class="fas fa-paperclip text-primary fa-2x me-3"></i>
                            <div class="flex-grow-1">
                                <strong><?= htmlspecialchars($homework->getAttachmentFileName()) ?></strong>
                                <br>
                                <small class="text-muted">Click to download</small>
                            </div>
                            <a href="/homework/<?= $homework->id ?>/download" class="btn btn-outline-primary">
                                <i class="fas fa-download"></i> Download
                            </a>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Due Date Alert -->
                    <div class="alert <?= $isOverdue ? 'alert-danger' : ($daysUntilDue <= 1 ? 'alert-warning' : 'alert-info') ?>" role="alert">
                        <div class="d-flex align-items-center">
                            <i class="fas <?= $isOverdue ? 'fa-exclamation-triangle' : 'fa-clock' ?> me-2"></i>
                            <div>
                                <strong>Due Date: <?= date('l, F j, Y', strtotime($homework->due_date)) ?></strong>
                                <br>
                                <small>
                                    <?php if ($isOverdue): ?>
                                        This homework is <?= abs($daysUntilDue) ?> day(s) overdue
                                    <?php elseif ($daysUntilDue == 0): ?>
                                        This homework is due today
                                    <?php elseif ($daysUntilDue == 1): ?>
                                        This homework is due tomorrow
                                    <?php else: ?>
                                        <?= $daysUntilDue ?> day(s) remaining
                                    <?php endif; ?>
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="col-lg-4">
            <!-- Status Card -->
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0">
                        <i class="fas fa-info-circle"></i> Information
                    </h6>
                </div>
                <div class="card-body">
                    <div class="row g-0">
                        <div class="col-4">
                            <strong>Status:</strong>
                        </div>
                        <div class="col-8">
                            <?php if ($isOverdue): ?>
                            <span class="badge bg-danger">Overdue</span>
                            <?php elseif ($daysUntilDue <= 1): ?>
                            <span class="badge bg-warning">Due Soon</span>
                            <?php else: ?>
                            <span class="badge bg-success">Active</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <hr>
                    <div class="row g-0">
                        <div class="col-4">
                            <strong>Class:</strong>
                        </div>
                        <div class="col-8">
                            <?= $class ? htmlspecialchars($class->name) : 'Unknown' ?>
                        </div>
                    </div>
                    <hr>
                    <div class="row g-0">
                        <div class="col-4">
                            <strong>Subject:</strong>
                        </div>
                        <div class="col-8">
                            <?= $subject ? htmlspecialchars($subject->name) : 'Unknown' ?>
                        </div>
                    </div>
                    <hr>
                    <div class="row g-0">
                        <div class="col-4">
                            <strong>Teacher:</strong>
                        </div>
                        <div class="col-8">
                            <?= $teacher ? htmlspecialchars($teacher->name) : 'Unknown' ?>
                        </div>
                    </div>
                    <hr>
                    <div class="row g-0">
                        <div class="col-4">
                            <strong>Created:</strong>
                        </div>
                        <div class="col-8">
                            <?= date('M j, Y', strtotime($homework->created_at)) ?>
                        </div>
                    </div>
                    <hr>
                    <div class="row g-0">
                        <div class="col-4">
                            <strong>Due Date:</strong>
                        </div>
                        <div class="col-8">
                            <?= date('M j, Y', strtotime($homework->due_date)) ?>
                        </div>
                    </div>
                    <?php if ($homework->hasAttachment()): ?>
                    <hr>
                    <div class="row g-0">
                        <div class="col-4">
                            <strong>Attachment:</strong>
                        </div>
                        <div class="col-8">
                            <i class="fas fa-paperclip text-success"></i> Yes
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Actions Card -->
            <?php if (in_array($user->role, ['admin']) || ($user->role === 'teacher' && $homework->teacher_id === $user->id)): ?>
            <div class="card mt-3">
                <div class="card-header">
                    <h6 class="mb-0">
                        <i class="fas fa-cogs"></i> Actions
                    </h6>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="/homework/<?= $homework->id ?>/edit" class="btn btn-outline-primary">
                            <i class="fas fa-edit"></i> Edit Homework
                        </a>
                        <button type="button" class="btn btn-outline-danger" 
                                onclick="deleteHomework(<?= $homework->id ?>, '<?= htmlspecialchars($homework->title) ?>')">
                            <i class="fas fa-trash"></i> Delete Homework
                        </button>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Quick Stats -->
            <div class="card mt-3">
                <div class="card-header">
                    <h6 class="mb-0">
                        <i class="fas fa-chart-bar"></i> Quick Stats
                    </h6>
                </div>
                <div class="card-body">
                    <div class="text-center">
                        <div class="row">
                            <div class="col-6">
                                <div class="border-end">
                                    <h4 class="mb-0 text-primary"><?= abs($daysUntilDue) ?></h4>
                                    <small class="text-muted">
                                        <?= $isOverdue ? 'Days Overdue' : 'Days Left' ?>
                                    </small>
                                </div>
                            </div>
                            <div class="col-6">
                                <h4 class="mb-0 text-success">
                                    <?= $homework->hasAttachment() ? '1' : '0' ?>
                                </h4>
                                <small class="text-muted">Attachments</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function deleteHomework(id, title) {
    if (confirm(`Are you sure you want to delete the homework "${title}"? This action cannot be undone.`)) {
        fetch(`/homework/${id}/delete`, {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                window.location.href = '/homework';
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred while deleting the homework.');
        });
    }
}
</script>

<?php include '../app/views/layouts/footer.php'; ?>