<?php

/**
 * Smart School ERP Setup Wizard
 * Web-based configuration interface for new installations
 */

session_start();

// Check if already configured
if (file_exists('.env') && !isset($_GET['reconfigure'])) {
    header('Location: public/index.php');
    exit;
}

$step = $_GET['step'] ?? 1;
$errors = [];
$config = $_SESSION['setup_config'] ?? [];

/**
 * Validate system requirements
 */
function checkSystemRequirements(): array
{
    $requirements = [
        'php_version' => [
            'name' => 'PHP Version (>= 8.0)',
            'status' => version_compare(PHP_VERSION, '8.0.0', '>='),
            'value' => PHP_VERSION
        ],
        'pdo' => [
            'name' => 'PDO Extension',
            'status' => extension_loaded('pdo'),
            'value' => extension_loaded('pdo') ? 'Loaded' : 'Missing'
        ],
        'pdo_mysql' => [
            'name' => 'PDO MySQL Extension',
            'status' => extension_loaded('pdo_mysql'),
            'value' => extension_loaded('pdo_mysql') ? 'Loaded' : 'Missing'
        ],
        'mbstring' => [
            'name' => 'Mbstring Extension',
            'status' => extension_loaded('mbstring'),
            'value' => extension_loaded('mbstring') ? 'Loaded' : 'Missing'
        ],
        'json' => [
            'name' => 'JSON Extension',
            'status' => extension_loaded('json'),
            'value' => extension_loaded('json') ? 'Loaded' : 'Missing'
        ],
        'curl' => [
            'name' => 'cURL Extension',
            'status' => extension_loaded('curl'),
            'value' => extension_loaded('curl') ? 'Loaded' : 'Missing'
        ],
        'gd' => [
            'name' => 'GD Extension',
            'status' => extension_loaded('gd'),
            'value' => extension_loaded('gd') ? 'Loaded' : 'Missing'
        ],
        'uploads_dir' => [
            'name' => 'Uploads Directory Writable',
            'status' => is_writable('public/uploads') || mkdir('public/uploads', 0755, true),
            'value' => is_writable('public/uploads') ? 'Writable' : 'Not Writable'
        ]
    ];
    
    return $requirements;
}

/**
 * Test database connection
 */
function testDatabaseConnection($config): array
{
    try {
        $dsn = "mysql:host={$config['db_host']};port={$config['db_port']}";
        $pdo = new PDO($dsn, $config['db_username'], $config['db_password']);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Test database creation
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$config['db_database']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        
        return ['success' => true, 'message' => 'Database connection successful'];
    } catch (PDOException $e) {
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    switch ($step) {
        case 2: // Database configuration
            $config['db_host'] = $_POST['db_host'] ?? 'localhost';
            $config['db_port'] = $_POST['db_port'] ?? '3306';
            $config['db_database'] = $_POST['db_database'] ?? 'educore';
            $config['db_username'] = $_POST['db_username'] ?? 'root';
            $config['db_password'] = $_POST['db_password'] ?? '';
            
            // Test connection
            $dbTest = testDatabaseConnection($config);
            if ($dbTest['success']) {
                $_SESSION['setup_config'] = $config;
                header('Location: ?step=3');
                exit;
            } else {
                $errors[] = 'Database connection failed: ' . $dbTest['message'];
            }
            break;
            
        case 3: // Application configuration
            $config = array_merge($config, [
                'app_name' => $_POST['app_name'] ?? 'Smart School ERP',
                'app_url' => $_POST['app_url'] ?? 'http://localhost',
                'app_env' => $_POST['app_env'] ?? 'production',
                'mail_host' => $_POST['mail_host'] ?? 'smtp.gmail.com',
                'mail_port' => $_POST['mail_port'] ?? '587',
                'mail_username' => $_POST['mail_username'] ?? '',
                'mail_password' => $_POST['mail_password'] ?? '',
                'mail_from_address' => $_POST['mail_from_address'] ?? ''
            ]);
            
            $_SESSION['setup_config'] = $config;
            header('Location: ?step=4');
            exit;
            break;
    }
}

$config = $_SESSION['setup_config'] ?? [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart School ERP - Setup Wizard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .setup-container { max-width: 800px; margin: 50px auto; }
        .step-indicator { margin-bottom: 30px; }
        .step-indicator .step { display: inline-block; width: 40px; height: 40px; line-height: 40px; text-align: center; border-radius: 50%; margin-right: 10px; }
        .step.active { background-color: #004aad; color: white; }
        .step.completed { background-color: #28a745; color: white; }
        .step.pending { background-color: #e9ecef; color: #6c757d; }
        .requirement.success { color: #28a745; }
        .requirement.error { color: #dc3545; }
    </style>
</head>
<body class="bg-light">
    <div class="container">
        <div class="setup-container">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h3 class="mb-0">Smart School ERP Setup Wizard</h3>
                </div>
                <div class="card-body">
                    <!-- Step Indicator -->
                    <div class="step-indicator text-center">
                        <span class="step <?= $step >= 1 ? ($step > 1 ? 'completed' : 'active') : 'pending' ?>">1</span>
                        <span class="step <?= $step >= 2 ? ($step > 2 ? 'completed' : 'active') : 'pending' ?>">2</span>
                        <span class="step <?= $step >= 3 ? ($step > 3 ? 'completed' : 'active') : 'pending' ?>">3</span>
                        <span class="step <?= $step >= 4 ? 'active' : 'pending' ?>">4</span>
                    </div>        
            
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                <?php foreach ($errors as $error): ?>
                                    <li><?= htmlspecialchars($error) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <?php if ($step == 1): ?>
                        <!-- Step 1: System Requirements -->
                        <h4>System Requirements Check</h4>
                        <p>Please ensure your system meets the following requirements:</p>
                        
                        <?php $requirements = checkSystemRequirements(); ?>
                        <?php $allPassed = true; ?>
                        
                        <div class="list-group">
                            <?php foreach ($requirements as $req): ?>
                                <div class="list-group-item d-flex justify-content-between align-items-center">
                                    <span><?= $req['name'] ?></span>
                                    <span class="requirement <?= $req['status'] ? 'success' : 'error' ?>">
                                        <?= $req['value'] ?>
                                        <?php if ($req['status']): ?>
                                            <i class="fas fa-check-circle"></i>
                                        <?php else: ?>
                                            <i class="fas fa-times-circle"></i>
                                            <?php $allPassed = false; ?>
                                        <?php endif; ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <div class="mt-4">
                            <?php if ($allPassed): ?>
                                <a href="?step=2" class="btn btn-primary">Continue to Database Setup</a>
                            <?php else: ?>
                                <div class="alert alert-warning">
                                    Please fix the failed requirements before continuing.
                                </div>
                                <button onclick="location.reload()" class="btn btn-secondary">Recheck Requirements</button>
                            <?php endif; ?>
                        </div>

                    <?php elseif ($step == 2): ?>
                        <!-- Step 2: Database Configuration -->
                        <h4>Database Configuration</h4>
                        <p>Configure your database connection settings:</p>
                        
                        <form method="POST">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="db_host" class="form-label">Database Host</label>
                                        <input type="text" class="form-control" id="db_host" name="db_host" 
                                               value="<?= htmlspecialchars($config['db_host'] ?? 'localhost') ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="db_port" class="form-label">Database Port</label>
                                        <input type="number" class="form-control" id="db_port" name="db_port" 
                                               value="<?= htmlspecialchars($config['db_port'] ?? '3306') ?>" required>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="db_database" class="form-label">Database Name</label>
                                <input type="text" class="form-control" id="db_database" name="db_database" 
                                       value="<?= htmlspecialchars($config['db_database'] ?? 'educore') ?>" required>
                                <div class="form-text">Database will be created if it doesn't exist.</div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="db_username" class="form-label">Database Username</label>
                                        <input type="text" class="form-control" id="db_username" name="db_username" 
                                               value="<?= htmlspecialchars($config['db_username'] ?? 'root') ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="db_password" class="form-label">Database Password</label>
                                        <input type="password" class="form-control" id="db_password" name="db_password" 
                                               value="<?= htmlspecialchars($config['db_password'] ?? '') ?>">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="d-flex justify-content-between">
                                <a href="?step=1" class="btn btn-secondary">Back</a>
                                <button type="submit" class="btn btn-primary">Test Connection & Continue</button>
                            </div>
                        </form>        
            <?php elseif ($step == 3): ?>
                        <!-- Step 3: Application Configuration -->
                        <h4>Application Configuration</h4>
                        <p>Configure your application settings:</p>
                        
                        <form method="POST">
                            <div class="mb-4">
                                <h5>General Settings</h5>
                                <div class="mb-3">
                                    <label for="app_name" class="form-label">Application Name</label>
                                    <input type="text" class="form-control" id="app_name" name="app_name" 
                                           value="<?= htmlspecialchars($config['app_name'] ?? 'Smart School ERP') ?>" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="app_url" class="form-label">Application URL</label>
                                    <input type="url" class="form-control" id="app_url" name="app_url" 
                                           value="<?= htmlspecialchars($config['app_url'] ?? 'http://localhost') ?>" required>
                                    <div class="form-text">The base URL where your application will be accessible.</div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="app_env" class="form-label">Environment</label>
                                    <select class="form-select" id="app_env" name="app_env" required>
                                        <option value="production" <?= ($config['app_env'] ?? 'production') === 'production' ? 'selected' : '' ?>>Production</option>
                                        <option value="development" <?= ($config['app_env'] ?? '') === 'development' ? 'selected' : '' ?>>Development</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="mb-4">
                                <h5>Email Configuration</h5>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="mail_host" class="form-label">SMTP Host</label>
                                            <input type="text" class="form-control" id="mail_host" name="mail_host" 
                                                   value="<?= htmlspecialchars($config['mail_host'] ?? 'smtp.gmail.com') ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="mail_port" class="form-label">SMTP Port</label>
                                            <input type="number" class="form-control" id="mail_port" name="mail_port" 
                                                   value="<?= htmlspecialchars($config['mail_port'] ?? '587') ?>">
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="mail_username" class="form-label">SMTP Username</label>
                                    <input type="email" class="form-control" id="mail_username" name="mail_username" 
                                           value="<?= htmlspecialchars($config['mail_username'] ?? '') ?>">
                                </div>
                                
                                <div class="mb-3">
                                    <label for="mail_password" class="form-label">SMTP Password</label>
                                    <input type="password" class="form-control" id="mail_password" name="mail_password" 
                                           value="<?= htmlspecialchars($config['mail_password'] ?? '') ?>">
                                </div>
                                
                                <div class="mb-3">
                                    <label for="mail_from_address" class="form-label">From Email Address</label>
                                    <input type="email" class="form-control" id="mail_from_address" name="mail_from_address" 
                                           value="<?= htmlspecialchars($config['mail_from_address'] ?? '') ?>">
                                </div>
                            </div>
                            
                            <div class="d-flex justify-content-between">
                                <a href="?step=2" class="btn btn-secondary">Back</a>
                                <button type="submit" class="btn btn-primary">Continue</button>
                            </div>
                        </form>   
                 <?php elseif ($step == 4): ?>
                        <!-- Step 4: Installation Complete -->
                        <h4>Complete Installation</h4>
                        <p>Review your configuration and complete the installation:</p>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <h6>Database Settings</h6>
                                <ul class="list-unstyled">
                                    <li><strong>Host:</strong> <?= htmlspecialchars($config['db_host']) ?></li>
                                    <li><strong>Database:</strong> <?= htmlspecialchars($config['db_database']) ?></li>
                                    <li><strong>Username:</strong> <?= htmlspecialchars($config['db_username']) ?></li>
                                </ul>
                            </div>
                            <div class="col-md-6">
                                <h6>Application Settings</h6>
                                <ul class="list-unstyled">
                                    <li><strong>Name:</strong> <?= htmlspecialchars($config['app_name']) ?></li>
                                    <li><strong>URL:</strong> <?= htmlspecialchars($config['app_url']) ?></li>
                                    <li><strong>Environment:</strong> <?= htmlspecialchars($config['app_env']) ?></li>
                                </ul>
                            </div>
                        </div>
                        
                        <?php if (isset($_GET['install'])): ?>
                            <?php
                            // Perform installation
                            try {
                                // Generate security keys
                                $config['app_key'] = bin2hex(random_bytes(32));
                                $config['jwt_secret'] = bin2hex(random_bytes(32));
                                
                                // Save configuration
                                $envContent = "# Smart School ERP Configuration\n";
                                $envContent .= "# Generated on " . date('Y-m-d H:i:s') . "\n\n";
                                
                                $envMapping = [
                                    'DB_HOST' => 'db_host',
                                    'DB_PORT' => 'db_port',
                                    'DB_DATABASE' => 'db_database',
                                    'DB_USERNAME' => 'db_username',
                                    'DB_PASSWORD' => 'db_password',
                                    'APP_NAME' => 'app_name',
                                    'APP_URL' => 'app_url',
                                    'APP_ENV' => 'app_env',
                                    'APP_KEY' => 'app_key',
                                    'JWT_SECRET' => 'jwt_secret',
                                    'MAIL_HOST' => 'mail_host',
                                    'MAIL_PORT' => 'mail_port',
                                    'MAIL_USERNAME' => 'mail_username',
                                    'MAIL_PASSWORD' => 'mail_password',
                                    'MAIL_FROM_ADDRESS' => 'mail_from_address'
                                ];
                                
                                foreach ($envMapping as $envKey => $configKey) {
                                    $value = $config[$configKey] ?? '';
                                    $envContent .= "{$envKey}={$value}\n";
                                }
                                
                                file_put_contents('.env', $envContent);
                                
                                // Run installation command
                                $output = [];
                                $returnCode = 0;
                                exec('php install.php install 2>&1', $output, $returnCode);
                                
                                if ($returnCode === 0) {
                                    // Clear session
                                    unset($_SESSION['setup_config']);
                                    
                                    echo '<div class="alert alert-success">';
                                    echo '<h5>Installation Successful!</h5>';
                                    echo '<p>Smart School ERP has been successfully installed.</p>';
                                    echo '<h6>Default Login Credentials:</h6>';
                                    echo '<ul>';
                                    echo '<li><strong>Admin:</strong> admin / admin123</li>';
                                    echo '<li><strong>Teacher:</strong> john.smith / teacher123</li>';
                                    echo '<li><strong>Student:</strong> alice.johnson / student123</li>';
                                    echo '</ul>';
                                    echo '<p class="text-warning"><small>Please change these default passwords after first login.</small></p>';
                                    echo '</div>';
                                    
                                    echo '<div class="text-center">';
                                    echo '<a href="public/index.php" class="btn btn-success btn-lg">Access Your Application</a>';
                                    echo '</div>';
                                } else {
                                    echo '<div class="alert alert-danger">';
                                    echo '<h5>Installation Failed</h5>';
                                    echo '<pre>' . implode("\n", $output) . '</pre>';
                                    echo '</div>';
                                }
                            } catch (Exception $e) {
                                echo '<div class="alert alert-danger">';
                                echo '<h5>Installation Error</h5>';
                                echo '<p>' . htmlspecialchars($e->getMessage()) . '</p>';
                                echo '</div>';
                            }
                            ?>
                        <?php else: ?>
                            <div class="alert alert-info">
                                <h6>Ready to Install</h6>
                                <p>Click the button below to create the database tables and sample data.</p>
                            </div>
                            
                            <div class="d-flex justify-content-between">
                                <a href="?step=3" class="btn btn-secondary">Back</a>
                                <a href="?step=4&install=1" class="btn btn-success">Install Now</a>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>