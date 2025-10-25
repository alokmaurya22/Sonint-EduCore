<?php
/**
 * School Inactive Error Page
 * Displayed when school subscription is not active
 */
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>School Account Inactive - Sonint EduCore</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #004aad 0%, #0066cc 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .error-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            padding: 3rem;
            text-align: center;
            max-width: 500px;
            width: 90%;
        }
        .error-icon {
            font-size: 4rem;
            margin-bottom: 1.5rem;
        }
        .status-suspended { color: #ffc107; }
        .status-expired { color: #dc3545; }
        .status-inactive { color: #6c757d; }
    </style>
</head>
<body>
    <div class="error-container">
        <div class="error-icon">
            <?php
            $iconClass = match($school->subscription_status) {
                'suspended' => 'fas fa-pause-circle status-suspended',
                'expired' => 'fas fa-times-circle status-expired',
                default => 'fas fa-exclamation-circle status-inactive'
            };
            ?>
            <i class="<?= $iconClass ?>"></i>
        </div>
        
        <h2 class="mb-3">School Account Inactive</h2>
        
        <div class="alert alert-warning" role="alert">
            <strong><?= htmlspecialchars($school->name) ?></strong>
            <br>
            <small class="text-muted">School Code: <?= htmlspecialchars($school->code) ?></small>
        </div>
        
        <p class="lead mb-4"><?= htmlspecialchars($message) ?></p>
        
        <div class="mb-4">
            <h6>Current Status:</h6>
            <?php
            $statusClass = match($school->subscription_status) {
                'suspended' => 'bg-warning',
                'expired' => 'bg-danger',
                default => 'bg-secondary'
            };
            ?>
            <span class="badge <?= $statusClass ?> fs-6">
                <?= ucfirst($school->subscription_status) ?>
            </span>
        </div>
        
        <div class="d-grid gap-2">
            <a href="mailto:support@soninteducore.com" class="btn btn-primary">
                <i class="fas fa-envelope"></i> Contact Support
            </a>
            <a href="tel:+911234567890" class="btn btn-outline-primary">
                <i class="fas fa-phone"></i> Call Support
            </a>
            <a href="/" class="btn btn-outline-secondary">
                <i class="fas fa-home"></i> Go to Homepage
            </a>
        </div>
        
        <hr class="my-4">
        
        <div class="text-muted">
            <small>
                <strong>Need Help?</strong><br>
                Email: support@soninteducore.com<br>
                Phone: +91 123 456 7890<br>
                Hours: Mon-Fri 9:00 AM - 6:00 PM IST
            </small>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>