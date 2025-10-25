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
                            <h2 class="text-primary">Sonint EduCore</h2>
                            <p class="text-muted">Smart School ERP System</p>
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

                        <form method="POST" action="/login">
                            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                            
                            <div class="mb-3">
                                <label for="identifier" class="form-label">Email or Username</label>
                                <input type="text" 
                                       class="form-control" 
                                       id="identifier" 
                                       name="identifier" 
                                       value="<?= htmlspecialchars($_SESSION['_flash']['old_input']['identifier'] ?? '') ?>"
                                       required>
                            </div>

                            <div class="mb-3">
                                <label for="password" class="form-label">Password</label>
                                <input type="password" 
                                       class="form-control" 
                                       id="password" 
                                       name="password" 
                                       required>
                            </div>

                            <div class="mb-3 form-check">
                                <input type="checkbox" 
                                       class="form-check-input" 
                                       id="remember" 
                                       name="remember" 
                                       value="1">
                                <label class="form-check-label" for="remember">
                                    Remember me
                                </label>
                            </div>

                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary">Login</button>
                            </div>
                        </form>

                        <div class="text-center mt-3">
                            <a href="/forgot-password" class="text-decoration-none">Forgot your password?</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
unset($_SESSION['_flash']['old_input']);
include __DIR__ . '/../layouts/app.php';
?>