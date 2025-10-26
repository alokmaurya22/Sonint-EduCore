<?php
$title = 'Homework Management';
$currentPage = 'homework';
include '../app/views/layouts/header.php';
?>

<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0">Homework Management</h1>
                    <p class="text-muted">Manage homework assignments and track submissions</p>
                </div>
                <?php if (in_array($user->role, ['teacher', 'admin'])): ?>
                <div>
                    <a href="/homework/create" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Create Homework
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h4 class="mb-0"><?= $stats['total'] ?></h4>
                            <p class="mb-0">Total Homework</p>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-book fa-2x"></i>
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
                            <h4 class="mb-0"><?= $stats['upcoming'] ?></h4>
                            <p class="mb-0">Upcoming</p>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-clock fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-danger text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h4 class="mb-0"><?= $stats['overdue'] ?></h4>
                            <p class="mb-0">Overdue</p>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-exclamation-triangle fa-2x"></i>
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
                            <h4 class="mb-0"><?= $stats['this_week'] ?></h4>
                            <p class="mb-0">This Week</p>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-calendar-week fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <label for="search" class="form-label">Search</label>
                    <input type="text" class="form-control" id="search" name="search" 
                           value="<?= htmlspecialchars($filters['search']) ?>" 
                           placeholder="Search homework...">
                </div>
                <div class="col-md-2">
                    <label for="class_id" class="form-label">Class</label>
                    <select class="form-select" id="class_id" name="class_id">
                        <option value="">All Classes</option>
                        <?php foreach ($classes as $class): ?>
                        <option value="<?= $class->id ?>" <?= $filters['class_id'] == $class->id ? 'selected' : '' ?>>
                            <?= htmlspecialchars($class->name) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="subject_id" class="form-label">Subject</label>
                    <select class="form-select" id="subject_id" name="subject_id">
                        <option value="">All Subjects</option>
                        <?php foreach ($subjects as $subject): ?>
                        <option value="<?= $subject->id ?>" <?= $filters['subject_id'] == $subject->id ? 'selected' : '' ?>>
                            <?= htmlspecialchars($subject->name) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="due_date_from" class="form-label">Due From</label>
                    <input type="date" class="form-control" id="due_date_from" name="due_date_from" 
                           value="<?= htmlspecialchars($filters['due_date_from']) ?>">
                </div>
                <div class="col-md-2">
                    <label for="due_date_to" class="form-label">Due To</label>
                    <input type="date" class="form-control" id="due_date_to" name="due_date_to" 
                           value="<?= htmlspecialchars($filters['due_date_to']) ?>">
                </div>
                <div class="col-md-1">
                    <label class="form-label">&nbsp;</label>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="overdue" name="overdue" value="1" 
                               <?= $filters['overdue'] ? 'checked' : '' ?>>
                        <label class="form-check-label" for="overdue">
                            Overdue
                        </label>
                    </div>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Filter
                    </button>
                    <a href="/homework" class="btn btn-outline-secondary">
                        <i class="fas fa-times"></i> Clear
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Homework List -->
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Homework Assignments</h5>
        </div>
        <div class="card-body">
            <?php if (empty($homework)): ?>
            <div class="text-center py-4">
                <i class="fas fa-book fa-3x text-muted mb-3"></i>
                <h5 class="text-muted">No homework assignments found</h5>
                <p class="text-muted">Try adjusting your filters or create a new homework assignment.</p>
            </div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Class</th>
                            <th>Subject</th>
                            <th>Teacher</th>
                            <th>Due Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($homework as $hw): ?>
                        <?php
                        $class = $hw->class();
                        $subject = $hw->subject();
                        $teacher = $hw->teacher();
                        $isOverdue = $hw->isOverdue();
                        $daysUntilDue = $hw->getDaysUntilDue();
                        ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center">
                                    <?php if ($hw->hasAttachment()): ?>
                                    <i class="fas fa-paperclip text-primary me-2"></i>
                                    <?php endif; ?>
                                    <div>
                                        <strong><?= htmlspecialchars($hw->title) ?></strong>
                                        <?php if ($hw->description): ?>
                                        <br><small class="text-muted"><?= htmlspecialchars(substr($hw->description, 0, 100)) ?>...</small>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td><?= $class ? htmlspecialchars($class->name) : '-' ?></td>
                            <td><?= $subject ? htmlspecialchars($subject->name) : '-' ?></td>
                            <td><?= $teacher ? htmlspecialchars($teacher->name) : '-' ?></td>
                            <td>
                                <?= date('M j, Y', strtotime($hw->due_date)) ?>
                                <br>
                                <small class="text-muted">
                                    <?php if ($isOverdue): ?>
                                        <?= abs($daysUntilDue) ?> days overdue
                                    <?php elseif ($daysUntilDue == 0): ?>
                                        Due today
                                    <?php else: ?>
                                        <?= $daysUntilDue ?> days left
                                    <?php endif; ?>
                                </small>
                            </td>
                            <td>
                                <?php if ($isOverdue): ?>
                                <span class="badge bg-danger">Overdue</span>
                                <?php elseif ($daysUntilDue <= 1): ?>
                                <span class="badge bg-warning">Due Soon</span>
                                <?php else: ?>
                                <span class="badge bg-success">Active</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <a href="/homework/<?= $hw->id ?>" class="btn btn-outline-primary" title="View">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <?php if (in_array($user->role, ['admin']) || ($user->role === 'teacher' && $hw->teacher_id === $user->id)): ?>
                                    <a href="/homework/<?= $hw->id ?>/edit" class="btn btn-outline-secondary" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <button type="button" class="btn btn-outline-danger" title="Delete" 
                                            onclick="deleteHomework(<?= $hw->id ?>, '<?= htmlspecialchars($hw->title) ?>')">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($pagination['last_page'] > 1): ?>
            <nav aria-label="Homework pagination" class="mt-4">
                <ul class="pagination justify-content-center">
                    <?php if ($pagination['current_page'] > 1): ?>
                    <li class="page-item">
                        <a class="page-link" href="?page=<?= $pagination['current_page'] - 1 ?>&<?= http_build_query(array_filter($filters)) ?>">Previous</a>
                    </li>
                    <?php endif; ?>
                    
                    <?php for ($i = max(1, $pagination['current_page'] - 2); $i <= min($pagination['last_page'], $pagination['current_page'] + 2); $i++): ?>
                    <li class="page-item <?= $i === $pagination['current_page'] ? 'active' : '' ?>">
                        <a class="page-link" href="?page=<?= $i ?>&<?= http_build_query(array_filter($filters)) ?>"><?= $i ?></a>
                    </li>
                    <?php endfor; ?>
                    
                    <?php if ($pagination['current_page'] < $pagination['last_page']): ?>
                    <li class="page-item">
                        <a class="page-link" href="?page=<?= $pagination['current_page'] + 1 ?>&<?= http_build_query(array_filter($filters)) ?>">Next</a>
                    </li>
                    <?php endif; ?>
                </ul>
            </nav>
            <?php endif; ?>
            <?php endif; ?>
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
                location.reload();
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