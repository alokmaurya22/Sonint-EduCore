<?php
$title = 'My Homework';
$currentPage = 'homework';
include '../app/views/layouts/header.php';
?>

<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0">
                        <?= $user->role === 'student' ? 'My Homework' : 'Children\'s Homework' ?>
                    </h1>
                    <p class="text-muted">View assigned homework and track due dates</p>
                </div>
            </div>
        </div>
    </div>

    <?php if (empty($homework)): ?>
    <!-- No Homework Message -->
    <div class="card">
        <div class="card-body text-center py-5">
            <i class="fas fa-book fa-4x text-muted mb-3"></i>
            <h4 class="text-muted">No Homework Assigned</h4>
            <p class="text-muted">
                <?= $user->role === 'student' ? 'You don\'t have any homework assignments at the moment.' : 'Your children don\'t have any homework assignments at the moment.' ?>
            </p>
        </div>
    </div>
    <?php else: ?>
    
    <!-- Homework Categories -->
    <div class="row mb-4">
        <div class="col-12">
            <ul class="nav nav-pills" id="homeworkTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="all-tab" data-bs-toggle="pill" data-bs-target="#all" 
                            type="button" role="tab" aria-controls="all" aria-selected="true">
                        All Homework
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="upcoming-tab" data-bs-toggle="pill" data-bs-target="#upcoming" 
                            type="button" role="tab" aria-controls="upcoming" aria-selected="false">
                        Upcoming
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="overdue-tab" data-bs-toggle="pill" data-bs-target="#overdue" 
                            type="button" role="tab" aria-controls="overdue" aria-selected="false">
                        Overdue
                    </button>
                </li>
            </ul>
        </div>
    </div>

    <!-- Homework Content -->
    <div class="tab-content" id="homeworkTabContent">
        <!-- All Homework -->
        <div class="tab-pane fade show active" id="all" role="tabpanel" aria-labelledby="all-tab">
            <div class="row">
                <?php foreach ($homework as $hw): ?>
                <?php
                $class = $hw->class();
                $subject = $hw->subject();
                $teacher = $hw->teacher();
                $isOverdue = $hw->isOverdue();
                $daysUntilDue = $hw->getDaysUntilDue();
                ?>
                <div class="col-lg-6 col-xl-4 mb-4">
                    <div class="card h-100 <?= $isOverdue ? 'border-danger' : ($daysUntilDue <= 1 ? 'border-warning' : '') ?>">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h6 class="mb-0"><?= htmlspecialchars($hw->title) ?></h6>
                            <?php if ($isOverdue): ?>
                            <span class="badge bg-danger">Overdue</span>
                            <?php elseif ($daysUntilDue <= 1): ?>
                            <span class="badge bg-warning">Due Soon</span>
                            <?php else: ?>
                            <span class="badge bg-success">Active</span>
                            <?php endif; ?>
                        </div>
                        <div class="card-body">
                            <div class="mb-2">
                                <small class="text-muted">
                                    <i class="fas fa-graduation-cap me-1"></i>
                                    <?= $class ? htmlspecialchars($class->name) : 'Unknown Class' ?>
                                </small>
                                <br>
                                <small class="text-muted">
                                    <i class="fas fa-book me-1"></i>
                                    <?= $subject ? htmlspecialchars($subject->name) : 'Unknown Subject' ?>
                                </small>
                                <br>
                                <small class="text-muted">
                                    <i class="fas fa-user me-1"></i>
                                    <?= $teacher ? htmlspecialchars($teacher->name) : 'Unknown Teacher' ?>
                                </small>
                                <?php if ($user->role === 'parent' && isset($hw->student_name)): ?>
                                <br>
                                <small class="text-primary">
                                    <i class="fas fa-child me-1"></i>
                                    <?= htmlspecialchars($hw->student_name) ?>
                                </small>
                                <?php endif; ?>
                            </div>
                            
                            <?php if ($hw->description): ?>
                            <p class="card-text">
                                <?= htmlspecialchars(substr($hw->description, 0, 100)) ?>
                                <?= strlen($hw->description) > 100 ? '...' : '' ?>
                            </p>
                            <?php endif; ?>
                            
                            <div class="d-flex justify-content-between align-items-center">
                                <small class="text-muted">
                                    <i class="fas fa-calendar me-1"></i>
                                    Due: <?= date('M j, Y', strtotime($hw->due_date)) ?>
                                </small>
                                <?php if ($hw->hasAttachment()): ?>
                                <i class="fas fa-paperclip text-primary" title="Has attachment"></i>
                                <?php endif; ?>
                            </div>
                            
                            <div class="mt-2">
                                <small class="<?= $isOverdue ? 'text-danger' : ($daysUntilDue <= 1 ? 'text-warning' : 'text-success') ?>">
                                    <?php if ($isOverdue): ?>
                                        <i class="fas fa-exclamation-triangle me-1"></i>
                                        <?= abs($daysUntilDue) ?> day(s) overdue
                                    <?php elseif ($daysUntilDue == 0): ?>
                                        <i class="fas fa-clock me-1"></i>
                                        Due today
                                    <?php elseif ($daysUntilDue == 1): ?>
                                        <i class="fas fa-clock me-1"></i>
                                        Due tomorrow
                                    <?php else: ?>
                                        <i class="fas fa-clock me-1"></i>
                                        <?= $daysUntilDue ?> day(s) left
                                    <?php endif; ?>
                                </small>
                            </div>
                        </div>
                        <div class="card-footer">
                            <div class="d-flex justify-content-between">
                                <a href="/homework/<?= $hw->id ?>" class="btn btn-outline-primary btn-sm">
                                    <i class="fas fa-eye"></i> View Details
                                </a>
                                <?php if ($hw->hasAttachment()): ?>
                                <a href="/homework/<?= $hw->id ?>/download" class="btn btn-outline-success btn-sm">
                                    <i class="fas fa-download"></i> Download
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Upcoming Homework -->
        <div class="tab-pane fade" id="upcoming" role="tabpanel" aria-labelledby="upcoming-tab">
            <div class="row">
                <?php 
                $upcomingHomework = array_filter($homework, function($hw) {
                    return !$hw->isOverdue() && $hw->getDaysUntilDue() >= 0;
                });
                ?>
                <?php if (empty($upcomingHomework)): ?>
                <div class="col-12">
                    <div class="card">
                        <div class="card-body text-center py-4">
                            <i class="fas fa-calendar-check fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No Upcoming Homework</h5>
                            <p class="text-muted">All homework assignments are either completed or overdue.</p>
                        </div>
                    </div>
                </div>
                <?php else: ?>
                <?php foreach ($upcomingHomework as $hw): ?>
                <?php
                $class = $hw->class();
                $subject = $hw->subject();
                $teacher = $hw->teacher();
                $daysUntilDue = $hw->getDaysUntilDue();
                ?>
                <div class="col-lg-6 col-xl-4 mb-4">
                    <div class="card h-100 <?= $daysUntilDue <= 1 ? 'border-warning' : '' ?>">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h6 class="mb-0"><?= htmlspecialchars($hw->title) ?></h6>
                            <span class="badge <?= $daysUntilDue <= 1 ? 'bg-warning' : 'bg-success' ?>">
                                <?= $daysUntilDue <= 1 ? 'Due Soon' : 'Active' ?>
                            </span>
                        </div>
                        <div class="card-body">
                            <div class="mb-2">
                                <small class="text-muted">
                                    <i class="fas fa-graduation-cap me-1"></i>
                                    <?= $class ? htmlspecialchars($class->name) : 'Unknown Class' ?>
                                </small>
                                <br>
                                <small class="text-muted">
                                    <i class="fas fa-book me-1"></i>
                                    <?= $subject ? htmlspecialchars($subject->name) : 'Unknown Subject' ?>
                                </small>
                                <?php if ($user->role === 'parent' && isset($hw->student_name)): ?>
                                <br>
                                <small class="text-primary">
                                    <i class="fas fa-child me-1"></i>
                                    <?= htmlspecialchars($hw->student_name) ?>
                                </small>
                                <?php endif; ?>
                            </div>
                            
                            <div class="d-flex justify-content-between align-items-center">
                                <small class="text-muted">
                                    <i class="fas fa-calendar me-1"></i>
                                    Due: <?= date('M j, Y', strtotime($hw->due_date)) ?>
                                </small>
                                <?php if ($hw->hasAttachment()): ?>
                                <i class="fas fa-paperclip text-primary" title="Has attachment"></i>
                                <?php endif; ?>
                            </div>
                            
                            <div class="mt-2">
                                <small class="<?= $daysUntilDue <= 1 ? 'text-warning' : 'text-success' ?>">
                                    <i class="fas fa-clock me-1"></i>
                                    <?php if ($daysUntilDue == 0): ?>
                                        Due today
                                    <?php elseif ($daysUntilDue == 1): ?>
                                        Due tomorrow
                                    <?php else: ?>
                                        <?= $daysUntilDue ?> day(s) left
                                    <?php endif; ?>
                                </small>
                            </div>
                        </div>
                        <div class="card-footer">
                            <div class="d-flex justify-content-between">
                                <a href="/homework/<?= $hw->id ?>" class="btn btn-outline-primary btn-sm">
                                    <i class="fas fa-eye"></i> View Details
                                </a>
                                <?php if ($hw->hasAttachment()): ?>
                                <a href="/homework/<?= $hw->id ?>/download" class="btn btn-outline-success btn-sm">
                                    <i class="fas fa-download"></i> Download
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Overdue Homework -->
        <div class="tab-pane fade" id="overdue" role="tabpanel" aria-labelledby="overdue-tab">
            <div class="row">
                <?php 
                $overdueHomework = array_filter($homework, function($hw) {
                    return $hw->isOverdue();
                });
                ?>
                <?php if (empty($overdueHomework)): ?>
                <div class="col-12">
                    <div class="card">
                        <div class="card-body text-center py-4">
                            <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                            <h5 class="text-success">No Overdue Homework</h5>
                            <p class="text-muted">Great job! You're up to date with all assignments.</p>
                        </div>
                    </div>
                </div>
                <?php else: ?>
                <?php foreach ($overdueHomework as $hw): ?>
                <?php
                $class = $hw->class();
                $subject = $hw->subject();
                $teacher = $hw->teacher();
                $daysUntilDue = $hw->getDaysUntilDue();
                ?>
                <div class="col-lg-6 col-xl-4 mb-4">
                    <div class="card h-100 border-danger">
                        <div class="card-header d-flex justify-content-between align-items-center bg-danger text-white">
                            <h6 class="mb-0"><?= htmlspecialchars($hw->title) ?></h6>
                            <span class="badge bg-light text-danger">Overdue</span>
                        </div>
                        <div class="card-body">
                            <div class="mb-2">
                                <small class="text-muted">
                                    <i class="fas fa-graduation-cap me-1"></i>
                                    <?= $class ? htmlspecialchars($class->name) : 'Unknown Class' ?>
                                </small>
                                <br>
                                <small class="text-muted">
                                    <i class="fas fa-book me-1"></i>
                                    <?= $subject ? htmlspecialchars($subject->name) : 'Unknown Subject' ?>
                                </small>
                                <?php if ($user->role === 'parent' && isset($hw->student_name)): ?>
                                <br>
                                <small class="text-primary">
                                    <i class="fas fa-child me-1"></i>
                                    <?= htmlspecialchars($hw->student_name) ?>
                                </small>
                                <?php endif; ?>
                            </div>
                            
                            <div class="d-flex justify-content-between align-items-center">
                                <small class="text-muted">
                                    <i class="fas fa-calendar me-1"></i>
                                    Due: <?= date('M j, Y', strtotime($hw->due_date)) ?>
                                </small>
                                <?php if ($hw->hasAttachment()): ?>
                                <i class="fas fa-paperclip text-primary" title="Has attachment"></i>
                                <?php endif; ?>
                            </div>
                            
                            <div class="mt-2">
                                <small class="text-danger">
                                    <i class="fas fa-exclamation-triangle me-1"></i>
                                    <?= abs($daysUntilDue) ?> day(s) overdue
                                </small>
                            </div>
                        </div>
                        <div class="card-footer">
                            <div class="d-flex justify-content-between">
                                <a href="/homework/<?= $hw->id ?>" class="btn btn-outline-primary btn-sm">
                                    <i class="fas fa-eye"></i> View Details
                                </a>
                                <?php if ($hw->hasAttachment()): ?>
                                <a href="/homework/<?= $hw->id ?>/download" class="btn btn-outline-success btn-sm">
                                    <i class="fas fa-download"></i> Download
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
// Update tab badges with counts
document.addEventListener('DOMContentLoaded', function() {
    const allHomework = <?= json_encode($homework) ?>;
    
    const upcomingCount = allHomework.filter(hw => {
        const dueDate = new Date(hw.due_date);
        const today = new Date();
        return dueDate >= today;
    }).length;
    
    const overdueCount = allHomework.filter(hw => {
        const dueDate = new Date(hw.due_date);
        const today = new Date();
        return dueDate < today;
    }).length;
    
    // Update tab text with counts
    document.getElementById('all-tab').innerHTML = `All Homework <span class="badge bg-secondary ms-1">${allHomework.length}</span>`;
    document.getElementById('upcoming-tab').innerHTML = `Upcoming <span class="badge bg-success ms-1">${upcomingCount}</span>`;
    document.getElementById('overdue-tab').innerHTML = `Overdue <span class="badge bg-danger ms-1">${overdueCount}</span>`;
});
</script>

<?php include '../app/views/layouts/footer.php'; ?>