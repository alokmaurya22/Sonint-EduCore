<?php
$showNavbar = false;
ob_start();
?>

<div class="auth-container">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-4">
                <div class="card auth-card shadow">
                    <div class="card-body p-4">
                        <div class="text-center mb-4">
                            <h2 class="text-primary">Reset Password</h2>
                            <p class="text-muted">Enter your new password</p>
                        </div>

                        <!-- Flash Messages -->
                        <?php if (isset($_SESSION['_flash']['error'])): ?>
                            <div class="alert alert-danger">
                                <?= htmlspecialchars($_SESSION['_flash']['error']) ?>
                                <?php unset($_SESSION['_flash']['error']); ?>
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

                        <form method="POST" action="/reset-password">
                            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                            <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
                            
                            <div class="mb-3">
                                <label for="password" class="form-label">New Password</label>
                                <input type="password" 
                                       class="form-control" 
                                       id="password" 
                                       name="password" 
                                       minlength="8"
                                       required>
                                <div class="form-text">Password must be at least 8 characters long and contain uppercase, lowercase, and numbers.</div>
                            </div>

                            <div class="mb-3">
                                <label for="password_confirmation" class="form-label">Confirm Password</label>
                                <input type="password" 
                                       class="form-control" 
                                       id="password_confirmation" 
                                       name="password_confirmation" 
                                       required>
                            </div>

                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary">Reset Password</button>
                            </div>
                        </form>

                        <div class="text-center mt-3">
                            <a href="/login" class="text-decoration-none">Back to Login</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
include __DIR__ . '/../layouts/app.php';
?>