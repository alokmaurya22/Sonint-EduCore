<?php
$title = 'Notification Preferences';
$currentPage = 'notifications';
include '../app/views/layouts/header.php';
?>

<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0">Notification Preferences</h1>
                    <p class="text-muted">Manage how you receive notifications from the school</p>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Preferences Form -->
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-bell"></i> Notification Settings
                    </h5>
                </div>
                <div class="card-body">
                    <form action="/notifications/preferences/update" method="POST" id="preferencesForm">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Notification Type</th>
                                        <th class="text-center">
                                            <i class="fas fa-envelope text-primary"></i>
                                            <br><small>Email</small>
                                        </th>
                                        <th class="text-center">
                                            <i class="fas fa-sms text-success"></i>
                                            <br><small>SMS</small>
                                        </th>
                                        <th class="text-center">
                                            <i class="fas fa-mobile-alt text-info"></i>
                                            <br><small>Push</small>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($notificationTypes as $type => $label): ?>
                                    <?php $typePrefs = $preferences[$type] ?? ['email' => true, 'sms' => true, 'push' => true]; ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="me-3">
                                                    <?php
                                                    $icon = match($type) {
                                                        'homework' => 'fas fa-book text-primary',
                                                        'notice' => 'fas fa-bullhorn text-warning',
                                                        'fee' => 'fas fa-money-bill text-success',
                                                        'exam' => 'fas fa-graduation-cap text-info',
                                                        'attendance' => 'fas fa-calendar-check text-secondary',
                                                        default => 'fas fa-bell text-muted'
                                                    };
                                                    ?>
                                                    <i class="<?= $icon ?>"></i>
                                                </div>
                                                <div>
                                                    <strong><?= htmlspecialchars($label) ?></strong>
                                                    <br>
                                                    <small class="text-muted">
                                                        <?php
                                                        $description = match($type) {
                                                            'homework' => 'New homework assignments and due date reminders',
                                                            'notice' => 'School announcements and important notices',
                                                            'fee' => 'Fee payment reminders and receipts',
                                                            'exam' => 'Exam schedules and result notifications',
                                                            'attendance' => 'Daily attendance updates and alerts',
                                                            default => 'General notifications'
                                                        };
                                                        echo htmlspecialchars($description);
                                                        ?>
                                                    </small>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            <div class="form-check form-switch d-flex justify-content-center">
                                                <input class="form-check-input" type="checkbox" 
                                                       id="<?= $type ?>_email" name="<?= $type ?>_email"
                                                       <?= $typePrefs['email'] ? 'checked' : '' ?>>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            <div class="form-check form-switch d-flex justify-content-center">
                                                <input class="form-check-input" type="checkbox" 
                                                       id="<?= $type ?>_sms" name="<?= $type ?>_sms"
                                                       <?= $typePrefs['sms'] ? 'checked' : '' ?>>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            <div class="form-check form-switch d-flex justify-content-center">
                                                <input class="form-check-input" type="checkbox" 
                                                       id="<?= $type ?>_push" name="<?= $type ?>_push"
                                                       <?= $typePrefs['push'] ? 'checked' : '' ?>>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mt-4">
                            <div>
                                <button type="button" class="btn btn-outline-secondary" onclick="toggleAll(true)">
                                    <i class="fas fa-check-square"></i> Enable All
                                </button>
                                <button type="button" class="btn btn-outline-secondary" onclick="toggleAll(false)">
                                    <i class="fas fa-square"></i> Disable All
                                </button>
                            </div>
                            <div>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Save Preferences
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Summary and Info -->
        <div class="col-lg-4">
            <!-- Current Summary -->
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0">
                        <i class="fas fa-chart-pie"></i> Current Settings
                    </h6>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-4">
                            <div class="border-end">
                                <h4 class="mb-0 text-primary"><?= $summary['email_enabled'] ?></h4>
                                <small class="text-muted">Email</small>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="border-end">
                                <h4 class="mb-0 text-success"><?= $summary['sms_enabled'] ?></h4>
                                <small class="text-muted">SMS</small>
                            </div>
                        </div>
                        <div class="col-4">
                            <h4 class="mb-0 text-info"><?= $summary['push_enabled'] ?></h4>
                            <small class="text-muted">Push</small>
                        </div>
                    </div>
                    <hr>
                    <div class="text-center">
                        <small class="text-muted">
                            Out of <?= $summary['total_types'] ?> notification types
                        </small>
                    </div>
                </div>
            </div>

            <!-- Information -->
            <div class="card mt-3">
                <div class="card-header">
                    <h6 class="mb-0">
                        <i class="fas fa-info-circle"></i> Information
                    </h6>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <h6><i class="fas fa-envelope text-primary me-2"></i>Email Notifications</h6>
                        <p class="small text-muted mb-0">
                            Detailed notifications sent to your registered email address. 
                            Includes attachments and full content.
                        </p>
                    </div>
                    <hr>
                    <div class="mb-3">
                        <h6><i class="fas fa-sms text-success me-2"></i>SMS Notifications</h6>
                        <p class="small text-muted mb-0">
                            Quick alerts sent to your mobile number. 
                            Contains essential information only.
                        </p>
                    </div>
                    <hr>
                    <div class="mb-0">
                        <h6><i class="fas fa-mobile-alt text-info me-2"></i>Push Notifications</h6>
                        <p class="small text-muted mb-0">
                            Instant notifications through the school app. 
                            Requires app installation and permission.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="card mt-3">
                <div class="card-header">
                    <h6 class="mb-0">
                        <i class="fas fa-tools"></i> Quick Actions
                    </h6>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="/notifications/logs" class="btn btn-outline-primary btn-sm">
                            <i class="fas fa-history"></i> View Notification History
                        </a>
                        <?php if (in_array($user->role, ['admin', 'teacher'])): ?>
                        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#testNotificationModal">
                            <i class="fas fa-paper-plane"></i> Send Test Notification
                        </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Tips -->
            <div class="card mt-3">
                <div class="card-header">
                    <h6 class="mb-0">
                        <i class="fas fa-lightbulb text-warning"></i> Tips
                    </h6>
                </div>
                <div class="card-body">
                    <ul class="list-unstyled mb-0">
                        <li class="mb-2">
                            <i class="fas fa-check text-success me-2"></i>
                            <small>Enable email for detailed information</small>
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-check text-success me-2"></i>
                            <small>Use SMS for urgent notifications</small>
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-check text-success me-2"></i>
                            <small>Push notifications are instant</small>
                        </li>
                        <li class="mb-0">
                            <i class="fas fa-check text-success me-2"></i>
                            <small>You can change these anytime</small>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if (in_array($user->role, ['admin', 'teacher'])): ?>
<!-- Test Notification Modal -->
<div class="modal fade" id="testNotificationModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Send Test Notification</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="testNotificationForm">
                    <div class="mb-3">
                        <label for="testType" class="form-label">Notification Type</label>
                        <select class="form-select" id="testType" name="type" required>
                            <?php foreach ($notificationTypes as $type => $label): ?>
                            <option value="<?= $type ?>"><?= htmlspecialchars($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="testMethod" class="form-label">Delivery Method</label>
                        <select class="form-select" id="testMethod" name="method" required>
                            <option value="email">Email</option>
                            <option value="sms">SMS</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="testRecipient" class="form-label">Recipient</label>
                        <input type="text" class="form-control" id="testRecipient" name="recipient" 
                               placeholder="Email address or phone number" required>
                    </div>
                    <div class="mb-3">
                        <label for="testMessage" class="form-label">Message</label>
                        <textarea class="form-control" id="testMessage" name="message" rows="3" 
                                  placeholder="Test notification message" required></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="sendTestNotification()">
                    <i class="fas fa-paper-plane"></i> Send Test
                </button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
function toggleAll(enable) {
    const checkboxes = document.querySelectorAll('#preferencesForm input[type="checkbox"]');
    checkboxes.forEach(checkbox => {
        checkbox.checked = enable;
    });
}

<?php if (in_array($user->role, ['admin', 'teacher'])): ?>
function sendTestNotification() {
    const form = document.getElementById('testNotificationForm');
    const formData = new FormData(form);
    
    const button = event.target;
    const originalText = button.innerHTML;
    button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
    button.disabled = true;
    
    fetch('/notifications/test', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Test notification sent successfully!');
            bootstrap.Modal.getInstance(document.getElementById('testNotificationModal')).hide();
            form.reset();
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('An error occurred while sending the test notification.');
    })
    .finally(() => {
        button.innerHTML = originalText;
        button.disabled = false;
    });
}
<?php endif; ?>

// Update recipient placeholder based on method
document.getElementById('testMethod')?.addEventListener('change', function() {
    const recipientInput = document.getElementById('testRecipient');
    if (this.value === 'email') {
        recipientInput.placeholder = 'Email address';
        recipientInput.type = 'email';
    } else {
        recipientInput.placeholder = 'Phone number';
        recipientInput.type = 'tel';
    }
});
</script>

<?php include '../app/views/layouts/footer.php'; ?>