<?php
$showNavbar = true;
ob_start();
?>

<div class="container mt-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h4 class="mb-0">User Profile</h4>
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

                    <div class="row">
                        <div class="col-md-6">
                            <h5>Profile Information</h5>
                            <form method="POST" action="/profile">
                                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                
                                <div class="mb-3">
                                    <label for="username" class="form-label">Username</label>
                                    <input type="text" 
                                           class="form-control" 
                                           id="username" 
                                           name="username" 
                                           value="<?= htmlspecialchars($user->username) ?>"
                                           required>
                                </div>

                                <div class="mb-3">
                                    <label for="email" class="form-label">Email</label>
                                    <input type="email" 
                                           class="form-control" 
                                           id="email" 
                                           name="email" 
                                           value="<?= htmlspecialchars($user->email) ?>"
                                           required>
                                </div>

                                <button type="submit" class="btn btn-primary">Update Profile</button>
                            </form>
                        </div>
                        
                        <div class="col-md-6">
                            <h5>Account Information</h5>
                            <table class="table table-borderless">
                                <tr>
                                    <td><strong>Role:</strong></td>
                                    <td><?= ucfirst(htmlspecialchars($user->role)) ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Account Status:</strong></td>
                                    <td>
                                        <?php if ($user->is_active): ?>
                                            <span class="badge bg-success">Active</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Last Login:</strong></td>
                                    <td><?= $user->last_login ? date('M j, Y g:i A', strtotime($user->last_login)) : 'Never' ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Member Since:</strong></td>
                                    <td><?= date('M j, Y', strtotime($user->created_at)) ?></td>
                                </tr>
                            </table>
                            
                            <div class="mt-3">
                                <a href="/change-password" class="btn btn-outline-primary">Change Password</a>
                            </div>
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