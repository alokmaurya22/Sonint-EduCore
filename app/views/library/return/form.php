<?php
$title = 'Return Book';
include 'app/views/layouts/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3 mb-0">Return Book</h1>
                <a href="/library/issues" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Issues
                </a>
            </div>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Book Return Form</h5>
                </div>
                <div class="card-body">
                    <!-- Issue Details -->
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <h6>Book Details</h6>
                            <div class="card bg-light">
                                <div class="card-body py-2">
                                    <h6 class="card-title mb-1"><?= htmlspecialchars($book->title) ?></h6>
                                    <p class="card-text mb-1">
                                        <small class="text-muted">
                                            by <?= htmlspecialchars($book->author) ?><br>
                                            <?php if ($book->isbn): ?>
                                                ISBN: <?= htmlspecialchars($book->isbn) ?><br>
                                            <?php endif; ?>
                                            Category: <?= htmlspecialchars($book->category) ?>
                                        </small>
                                    </p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <h6>Student Details</h6>
                            <div class="card bg-light">
                                <div class="card-body py-2">
                                    <h6 class="card-title mb-1"><?= htmlspecialchars($student->getFullName()) ?></h6>
                                    <p class="card-text mb-1">
                                        <small class="text-muted">
                                            Admission: <?= htmlspecialchars($student->admission_number) ?><br>
                                            <?php if ($student->class()): ?>
                                                Class: <?= htmlspecialchars($student->class()->name) ?><br>
                                            <?php endif; ?>
                                            Guardian: <?= htmlspecialchars($student->guardian_name) ?>
                                        </small>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Issue Information -->
                    <div class="row mb-4">
                        <div class="col-md-12">
                            <h6>Issue Information</h6>
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered">
                                    <tr>
                                        <th width="25%">Issue Date</th>
                                        <td><?= date('F j, Y', strtotime($issue->issue_date)) ?></td>
                                        <th width="25%">Due Date</th>
                                        <td class="<?= $issue->isOverdue() ? 'text-danger fw-bold' : '' ?>">
                                            <?= date('F j, Y', strtotime($issue->due_date)) ?>
                                            <?php if ($issue->isOverdue()): ?>
                                                <span class="badge bg-danger ms-2">OVERDUE</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th>Days Issued</th>
                                        <td><?= (int)((strtotime(date('Y-m-d')) - strtotime($issue->issue_date)) / (60 * 60 * 24)) ?> days</td>
                                        <th>Condition on Issue</th>
                                        <td>
                                            <span class="badge bg-<?= $issue->condition_on_issue === 'excellent' ? 'success' : ($issue->condition_on_issue === 'good' ? 'primary' : 'warning') ?>">
                                                <?= ucfirst($issue->condition_on_issue) ?>
                                            </span>
                                        </td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Fine Calculation -->
                    <?php if ($fine > 0): ?>
                        <div class="alert alert-warning">
                            <h6 class="alert-heading">
                                <i class="fas fa-exclamation-triangle"></i> Fine Calculation
                            </h6>
                            <div class="row">
                                <div class="col-md-6">
                                    <p class="mb-1">Days Overdue: <strong><?= $issue->getDaysOverdue() ?> days</strong></p>
                                    <p class="mb-1">Fine per Day: <strong>₹<?= number_format($fine / $issue->getDaysOverdue(), 2) ?></strong></p>
                                </div>
                                <div class="col-md-6">
                                    <p class="mb-1">Total Fine: <strong class="text-danger">₹<?= number_format($fine, 2) ?></strong></p>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle"></i> No fine applicable - Book returned on time!
                        </div>
                    <?php endif; ?>

                    <!-- Return Form -->
                    <form method="POST" action="/library/return" id="returnForm">
                        <input type="hidden" name="issue_id" value="<?= $issue->id ?>">

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="condition" class="form-label">Book Condition on Return <span class="text-danger">*</span></label>
                                    <select class="form-select" id="condition" name="condition" required>
                                        <option value="">Select condition...</option>
                                        <option value="excellent">Excellent</option>
                                        <option value="good" selected>Good</option>
                                        <option value="fair">Fair</option>
                                        <option value="poor">Poor</option>
                                        <option value="damaged">Damaged</option>
                                        <option value="lost">Lost</option>
                                    </select>
                                    <div class="form-text">
                                        Select the current condition of the book being returned
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <?php if ($fine > 0): ?>
                                    <div class="mb-3">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="waive_fine" name="waive_fine" value="1">
                                            <label class="form-check-label" for="waive_fine">
                                                Waive Fine (₹<?= number_format($fine, 2) ?>)
                                            </label>
                                        </div>
                                        <div class="form-text">
                                            Check this box to waive the overdue fine for this return
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="notes" class="form-label">Return Notes (Optional)</label>
                            <textarea class="form-control" id="notes" name="notes" rows="3" 
                                      placeholder="Any notes about the book condition or return process..."></textarea>
                        </div>

                        <!-- Condition Warning -->
                        <div id="conditionWarning" class="alert alert-danger d-none">
                            <i class="fas fa-exclamation-triangle"></i>
                            <strong>Warning:</strong> Selecting "Damaged" or "Lost" will reduce the total available copies of this book.
                        </div>

                        <div class="d-flex justify-content-between">
                            <a href="/library/issues" class="btn btn-secondary">Cancel</a>
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-undo"></i> Return Book
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const conditionSelect = document.getElementById('condition');
    const conditionWarning = document.getElementById('conditionWarning');
    const returnForm = document.getElementById('returnForm');

    // Show warning for damaged/lost conditions
    conditionSelect.addEventListener('change', function() {
        if (this.value === 'damaged' || this.value === 'lost') {
            conditionWarning.classList.remove('d-none');
        } else {
            conditionWarning.classList.add('d-none');
        }
    });

    // Form validation and confirmation
    returnForm.addEventListener('submit', function(e) {
        const condition = conditionSelect.value;
        
        if (!condition) {
            alert('Please select the book condition');
            e.preventDefault();
            return;
        }

        let confirmMessage = 'Are you sure you want to return this book?';
        
        if (condition === 'damaged' || condition === 'lost') {
            confirmMessage = `Are you sure you want to mark this book as ${condition}? This will reduce the total available copies.`;
        }

        <?php if ($fine > 0): ?>
            const waiveFine = document.getElementById('waive_fine').checked;
            if (!waiveFine) {
                confirmMessage += `\n\nA fine of ₹<?= number_format($fine, 2) ?> will be applied to the student.`;
            } else {
                confirmMessage += `\n\nThe fine of ₹<?= number_format($fine, 2) ?> will be waived.`;
            }
        <?php endif; ?>

        if (!confirm(confirmMessage)) {
            e.preventDefault();
        }
    });
});
</script>

<?php include 'app/views/layouts/footer.php'; ?>