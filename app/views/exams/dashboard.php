<?php $this->layout('layouts/app', ['title' => $title]) ?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="mb-0">Exam Management</h2>
                <?php if ($userRole === 'admin' || $userRole === 'teacher'): ?>
                    <a href="/exams/create" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Create New Exam
                    </a>
                <?php endif; ?>
            </div>

            <?php if (empty($examsByClass)): ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i>
                    No exams scheduled yet. <a href="/exams/create">Create your first exam</a>.
                </div>
            <?php else: ?>
                <?php foreach ($examsByClass as $classData): ?>
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-graduation-cap"></i>
                                Class: <?= htmlspecialchars($classData['class']['name']) ?>
                            </h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($classData['exams'])): ?>
                                <p class="text-muted">No exams scheduled for this class.</p>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Exam Name</th>
                                                <th>Type</th>
                                                <th>Date Range</th>
                                                <th>Max Marks</th>
                                                <th>Status</th>
                                                <th>Statistics</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($classData['exams'] as $exam): ?>
                                                <tr>
                                                    <td>
                                                        <strong><?= htmlspecialchars($exam['name']) ?></strong>
                                                    </td>
                                                    <td>
                                                        <span class="badge badge-secondary">
                                                            <?= ucfirst(str_replace('_', ' ', $exam['exam_type'])) ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <?= date('M d, Y', strtotime($exam['start_date'])) ?> - 
                                                        <?= date('M d, Y', strtotime($exam['end_date'])) ?>
                                                    </td>
                                                    <td><?= $exam['max_marks'] ?></td>
                                                    <td>
                                                        <?php if ($exam['is_published']): ?>
                                                            <span class="badge badge-success">Published</span>
                                                        <?php elseif ($exam['is_active']): ?>
                                                            <span class="badge badge-warning">Active</span>
                                                        <?php else: ?>
                                                            <span class="badge badge-secondary">Scheduled</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <small class="text-muted">
                                                            <?= $exam['statistics']['appeared_students'] ?>/<?= $exam['statistics']['total_students'] ?> students<br>
                                                            <?= $exam['statistics']['pass_percentage'] ?>% pass rate
                                                        </small>
                                                    </td>
                                                    <td>
                                                        <div class="btn-group btn-group-sm">
                                                            <a href="/exams/<?= $exam['id'] ?>" class="btn btn-outline-primary" title="View Details">
                                                                <i class="fas fa-eye"></i>
                                                            </a>
                                                            <?php if ($userRole === 'admin' || $userRole === 'teacher'): ?>
                                                                <a href="/exams/<?= $exam['id'] ?>/marks" class="btn btn-outline-success" title="Enter Marks">
                                                                    <i class="fas fa-edit"></i>
                                                                </a>
                                                                <a href="/exams/<?= $exam['id'] ?>/edit" class="btn btn-outline-warning" title="Edit">
                                                                    <i class="fas fa-pencil-alt"></i>
                                                                </a>
                                                            <?php endif; ?>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
.badge {
    font-size: 0.75em;
}

.table td {
    vertical-align: middle;
}

.btn-group-sm .btn {
    padding: 0.25rem 0.5rem;
}
</style>