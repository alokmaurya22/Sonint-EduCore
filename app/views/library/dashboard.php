<?php
$title = 'Library Dashboard';
include 'app/views/layouts/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3 mb-0">Library Dashboard</h1>
                <div class="btn-group">
                    <a href="/library/books" class="btn btn-outline-primary">
                        <i class="fas fa-book"></i> Books
                    </a>
                    <a href="/library/issue" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Issue Book
                    </a>
                </div>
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
                            <h4 class="card-title"><?= $book_stats['total_books'] ?></h4>
                            <p class="card-text">Total Books</p>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-book fa-2x"></i>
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
                            <h4 class="card-title"><?= $book_stats['available_books'] ?></h4>
                            <p class="card-text">Available Books</p>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-check-circle fa-2x"></i>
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
                            <h4 class="card-title"><?= $issue_stats['active_issues'] ?></h4>
                            <p class="card-text">Books Issued</p>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-hand-holding fa-2x"></i>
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
                            <h4 class="card-title"><?= $issue_stats['overdue_issues'] ?></h4>
                            <p class="card-text">Overdue Books</p>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-exclamation-triangle fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Recent Issues -->
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Recent Book Issues</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($recent_issues)): ?>
                        <p class="text-muted">No recent issues found.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Book</th>
                                        <th>Student</th>
                                        <th>Issue Date</th>
                                        <th>Due Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recent_issues as $issue): ?>
                                        <?php 
                                        $book = $issue->book();
                                        $student = $issue->student();
                                        ?>
                                        <tr>
                                            <td>
                                                <small><?= htmlspecialchars($book ? $book->title : 'N/A') ?></small>
                                            </td>
                                            <td>
                                                <small><?= htmlspecialchars($student ? $student->getFullName() : 'N/A') ?></small>
                                            </td>
                                            <td>
                                                <small><?= date('M j', strtotime($issue->issue_date)) ?></small>
                                            </td>
                                            <td>
                                                <small class="<?= $issue->isOverdue() ? 'text-danger' : '' ?>">
                                                    <?= date('M j', strtotime($issue->due_date)) ?>
                                                </small>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                    <div class="text-center mt-3">
                        <a href="/library/issues" class="btn btn-sm btn-outline-primary">View All Issues</a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Overdue Books -->
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Overdue Books</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($overdue_books)): ?>
                        <p class="text-muted">No overdue books found.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Book</th>
                                        <th>Student</th>
                                        <th>Due Date</th>
                                        <th>Days Overdue</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach (array_slice($overdue_books, 0, 5) as $book): ?>
                                        <tr>
                                            <td>
                                                <small><?= htmlspecialchars($book->title) ?></small>
                                            </td>
                                            <td>
                                                <small><?= htmlspecialchars($book->student_name) ?></small>
                                            </td>
                                            <td>
                                                <small class="text-danger"><?= date('M j', strtotime($book->due_date)) ?></small>
                                            </td>
                                            <td>
                                                <small class="text-danger">
                                                    <?= (int)((strtotime(date('Y-m-d')) - strtotime($book->due_date)) / (60 * 60 * 24)) ?> days
                                                </small>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                    <div class="text-center mt-3">
                        <a href="/library/overdue" class="btn btn-sm btn-outline-danger">View All Overdue</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Additional Statistics -->
    <div class="row mt-4">
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h6 class="card-title mb-0">Library Statistics</h6>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-6">
                            <h5 class="text-primary"><?= $book_stats['categories_count'] ?></h5>
                            <small class="text-muted">Categories</small>
                        </div>
                        <div class="col-6">
                            <h5 class="text-success"><?= $book_stats['utilization_rate'] ?>%</h5>
                            <small class="text-muted">Utilization</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h6 class="card-title mb-0">Reservations</h6>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-6">
                            <h5 class="text-info"><?= $reservation_stats['active_reservations'] ?></h5>
                            <small class="text-muted">Active</small>
                        </div>
                        <div class="col-6">
                            <h5 class="text-warning"><?= $reservation_stats['expired_reservations'] ?></h5>
                            <small class="text-muted">Expired</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h6 class="card-title mb-0">Fines</h6>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-6">
                            <h5 class="text-success">₹<?= number_format($issue_stats['paid_fines'], 2) ?></h5>
                            <small class="text-muted">Paid</small>
                        </div>
                        <div class="col-6">
                            <h5 class="text-danger">₹<?= number_format($issue_stats['pending_fines'], 2) ?></h5>
                            <small class="text-muted">Pending</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'app/views/layouts/footer.php'; ?>