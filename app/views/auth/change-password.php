<?php
$showNavbar = true;
ob_start();
?>

<div class="container mt-4">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h4 class="mb-0">Change Password</h4>
                </div>
                <div class="card-body">
                    <!-- Flash Messages -->
                    <?php if (isset($_SESSION['_flash']['error'])): ?>
                        <div class="alert alert-danger">
                            <?= htmlspecialchars($_SESSION['_flash']['error']) ?>
                            <?php unset($_SESSION['_flash']['error']); ?>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($_SESSION['_flash']['success'])): ?>
                        <div class="alert alert-success">
                            <?= htmlspecialchars($_SESSION['_flash']['success']) ?>
                            <?php unset($_SESSION['_flash']['success']); ?>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($_SESSION['_flash']['errors'])): ?>
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                <?php foreach ($_SESSION['_flash']['errors'] as $field => $errors): ?>
                                    <?php if (is_array($errors)): ?>
                                        <?php foreach ($errors as $error): ?>
                                            <li><?= htmlspecialchars($error) ?></li>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <li><?= htmlspecialchars($errors) ?></li>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </ul>
                            <?php unset($_SESSION['_flash']['errors']); ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="/change-password">
                        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                        
                        <div class="mb-3">
                            <label for="current_password" class="form-label">Current Password</label>
                            <input type="password" 
                                   class="form-control" 
                                   id="current_password" 
                                   name="current_password" 
                                   required>
                        </div>

                        <div class="mb-3">
                            <label for="new_password" class="form-label">New Password</label>
                            <input type="password" 
                                   class="form-control" 
                                   id="new_password" 
                                   name="new_password" 
                                   minlength="8"
                                   required>
                            <div class="form-text">Password must be at least 8 characters long and contain uppercase, lowercase, and numbers.</div>
                        </div>

                        <div class="mb-3">
                            <label for="new_password_confirmation" class="form-label">Confirm New Password</label>
                            <input type="password" 
                                   class="form-control" 
                                   id="new_password_confirmation" 
                                   name="new_password_confirmation" 
                                   required>
                        </div>

                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">Change Password</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
include __DIR__ . '/../layouts/app.php';
?>