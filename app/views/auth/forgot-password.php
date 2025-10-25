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
                            <h2 class="text-primary">Forgot Password</h2>
                            <p class="text-muted">Enter your email to reset your password</p>
                        </div>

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

                        <form method="POST" action="/forgot-password">
                            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                            
                            <div class="mb-3">
                                <label for="email" class="form-label">Email Address</label>
                                <input type="email" 
                                       class="form-control" 
                                       id="email" 
                                       name="email" 
                                       required>
                            </div>

                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary">Send Reset Link</button>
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