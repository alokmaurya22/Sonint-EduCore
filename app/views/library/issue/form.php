<?php
$title = 'Issue Book';
include 'app/views/layouts/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3 mb-0">Issue Book</h1>
                <a href="/library" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Library
                </a>
            </div>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Book Issue Form</h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="/library/issue" id="issueForm">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="book_id" class="form-label">Select Book <span class="text-danger">*</span></label>
                                    <?php if ($book): ?>
                                        <input type="hidden" name="book_id" value="<?= $book->id ?>">
                                        <div class="form-control-plaintext">
                                            <strong><?= htmlspecialchars($book->title) ?></strong><br>
                                            <small class="text-muted">
                                                by <?= htmlspecialchars($book->author) ?> | 
                                                Available: <?= $book->available_copies ?>/<?= $book->total_copies ?>
                                            </small>
                                        </div>
                                    <?php else: ?>
                                        <select class="form-select" id="book_id" name="book_id" required>
                                            <option value="">Choose a book...</option>
                                            <?php foreach ($available_books as $availableBook): ?>
                                                <option value="<?= $availableBook->id ?>" 
                                                        data-author="<?= htmlspecialchars($availableBook->author) ?>"
                                                        data-available="<?= $availableBook->available_copies ?>"
                                                        data-total="<?= $availableBook->total_copies ?>">
                                                    <?= htmlspecialchars($availableBook->title) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="form-text" id="bookInfo"></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="student_id" class="form-label">Select Student <span class="text-danger">*</span></label>
                                    <select class="form-select" id="student_id" name="student_id" required>
                                        <option value="">Choose a student...</option>
                                        <?php foreach ($students as $student): ?>
                                            <option value="<?= $student->id ?>" 
                                                    data-admission="<?= htmlspecialchars($student->admission_number) ?>"
                                                    data-class="<?= htmlspecialchars($student->class() ? $student->class()->name : '') ?>">
                                                <?= htmlspecialchars($student->getFullName()) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="form-text" id="studentInfo"></div>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="issue_days" class="form-label">Issue Period (Days)</label>
                                    <input type="number" class="form-control" id="issue_days" name="issue_days" 
                                           value="<?= $library_settings->default_issue_days ?>" min="1" max="365" required>
                                    <div class="form-text">
                                        Default: <?= $library_settings->default_issue_days ?> days
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="due_date" class="form-label">Due Date</label>
                                    <input type="date" class="form-control" id="due_date" readonly>
                                    <div class="form-text">Calculated automatically based on issue period</div>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="notes" class="form-label">Notes (Optional)</label>
                            <textarea class="form-control" id="notes" name="notes" rows="3" 
                                      placeholder="Any additional notes about this issue..."></textarea>
                        </div>

                        <!-- Library Settings Info -->
                        <div class="alert alert-info">
                            <h6 class="alert-heading">Library Settings</h6>
                            <ul class="mb-0">
                                <li>Maximum books per student: <?= $library_settings->max_books_per_student ?></li>
                                <li>Fine per day: ₹<?= number_format($library_settings->fine_per_day, 2) ?></li>
                                <li>Maximum fine: ₹<?= number_format($library_settings->max_fine_amount, 2) ?></li>
                                <?php if ($library_settings->allow_renewals): ?>
                                    <li>Renewals allowed: Up to <?= $library_settings->max_renewals ?> times</li>
                                <?php endif; ?>
                            </ul>
                        </div>

                        <div class="d-flex justify-content-between">
                            <a href="/library" class="btn btn-secondary">Cancel</a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-hand-holding"></i> Issue Book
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
    const bookSelect = document.getElementById('book_id');
    const studentSelect = document.getElementById('student_id');
    const issueDaysInput = document.getElementById('issue_days');
    const dueDateInput = document.getElementById('due_date');
    const bookInfo = document.getElementById('bookInfo');
    const studentInfo = document.getElementById('studentInfo');

    // Update book info when book is selected
    if (bookSelect) {
        bookSelect.addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            if (selectedOption.value) {
                const author = selectedOption.dataset.author;
                const available = selectedOption.dataset.available;
                const total = selectedOption.dataset.total;
                bookInfo.innerHTML = `by ${author} | Available: ${available}/${total} copies`;
            } else {
                bookInfo.innerHTML = '';
            }
        });
    }

    // Update student info when student is selected
    studentSelect.addEventListener('change', function() {
        const selectedOption = this.options[this.selectedIndex];
        if (selectedOption.value) {
            const admission = selectedOption.dataset.admission;
            const className = selectedOption.dataset.class;
            studentInfo.innerHTML = `Admission: ${admission}${className ? ' | Class: ' + className : ''}`;
        } else {
            studentInfo.innerHTML = '';
        }
    });

    // Calculate due date when issue days change
    function calculateDueDate() {
        const days = parseInt(issueDaysInput.value) || 0;
        if (days > 0) {
            const issueDate = new Date();
            const dueDate = new Date(issueDate.getTime() + (days * 24 * 60 * 60 * 1000));
            dueDateInput.value = dueDate.toISOString().split('T')[0];
        } else {
            dueDateInput.value = '';
        }
    }

    issueDaysInput.addEventListener('input', calculateDueDate);
    
    // Calculate initial due date
    calculateDueDate();

    // Form validation
    document.getElementById('issueForm').addEventListener('submit', function(e) {
        const bookId = document.getElementById('book_id').value;
        const studentId = document.getElementById('student_id').value;
        const issueDays = parseInt(document.getElementById('issue_days').value);

        if (!bookId) {
            alert('Please select a book');
            e.preventDefault();
            return;
        }

        if (!studentId) {
            alert('Please select a student');
            e.preventDefault();
            return;
        }

        if (!issueDays || issueDays < 1) {
            alert('Please enter a valid issue period');
            e.preventDefault();
            return;
        }

        // Confirm issue
        if (!confirm('Are you sure you want to issue this book?')) {
            e.preventDefault();
        }
    });
});
</script>

<?php include 'app/views/layouts/footer.php'; ?>