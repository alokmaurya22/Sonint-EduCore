<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?? 'Sonint EduCore' ?></title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link href="/assets/css/app.css" rel="stylesheet">
    <link href="/assets/css/components.css" rel="stylesheet">
    <link href="/assets/css/mobile.css" rel="stylesheet">
    <link href="/assets/css/performance.css" rel="stylesheet">
    
    <?php if (isset($additionalCSS)): ?>
        <?php foreach ($additionalCSS as $css): ?>
            <link href="<?= $css ?>" rel="stylesheet">
        <?php endforeach; ?>
    <?php endif; ?>
</head>
<body>
    <?php if (isset($showSidebar) && $showSidebar): ?>
        <!-- App Wrapper with Sidebar -->
        <div class="app-wrapper">
            <!-- Sidebar -->
            <nav class="sidebar">
                <div class="sidebar-header">
                    <a href="/" class="sidebar-brand">
                        <i class="fas fa-graduation-cap me-2"></i>
                        <span>Sonint EduCore</span>
                    </a>
                    <button class="sidebar-toggle" type="button">
                        <i class="fas fa-bars"></i>
                    </button>
                </div>
                
                <div class="sidebar-nav">
                    <?php
                    $userRole = $user->role ?? 'guest';
                    $currentPath = $_SERVER['REQUEST_URI'] ?? '/';
                    
                    // Define navigation items based on user role
                    $navItems = [];
                    
                    if ($userRole === 'admin') {
                        $navItems = [
                            ['href' => '/', 'icon' => 'fas fa-tachometer-alt', 'text' => 'Dashboard'],
                            ['href' => '/schools', 'icon' => 'fas fa-school', 'text' => 'Schools'],
                            ['href' => '/students', 'icon' => 'fas fa-user-graduate', 'text' => 'Students'],
                            ['href' => '/attendance', 'icon' => 'fas fa-calendar-check', 'text' => 'Attendance'],
                            ['href' => '/fees', 'icon' => 'fas fa-money-bill-wave', 'text' => 'Fee Management'],
                            ['href' => '/exams', 'icon' => 'fas fa-clipboard-list', 'text' => 'Examinations'],
                            ['href' => '/homework', 'icon' => 'fas fa-book-open', 'text' => 'Homework'],
                            ['href' => '/library', 'icon' => 'fas fa-book', 'text' => 'Library'],
                            ['href' => '/inventory', 'icon' => 'fas fa-boxes', 'text' => 'Inventory'],
                            ['href' => '/analytics', 'icon' => 'fas fa-chart-bar', 'text' => 'Analytics'],
                            ['href' => '/reports', 'icon' => 'fas fa-file-alt', 'text' => 'Reports']
                        ];
                    } elseif ($userRole === 'teacher') {
                        $navItems = [
                            ['href' => '/', 'icon' => 'fas fa-tachometer-alt', 'text' => 'Dashboard'],
                            ['href' => '/students', 'icon' => 'fas fa-user-graduate', 'text' => 'Students'],
                            ['href' => '/attendance', 'icon' => 'fas fa-calendar-check', 'text' => 'Attendance'],
                            ['href' => '/exams', 'icon' => 'fas fa-clipboard-list', 'text' => 'Examinations'],
                            ['href' => '/homework', 'icon' => 'fas fa-book-open', 'text' => 'Homework'],
                            ['href' => '/library', 'icon' => 'fas fa-book', 'text' => 'Library']
                        ];
                    } elseif ($userRole === 'parent') {
                        $navItems = [
                            ['href' => '/', 'icon' => 'fas fa-tachometer-alt', 'text' => 'Dashboard'],
                            ['href' => '/attendance', 'icon' => 'fas fa-calendar-check', 'text' => 'Attendance'],
                            ['href' => '/fees', 'icon' => 'fas fa-money-bill-wave', 'text' => 'Fees'],
                            ['href' => '/exams', 'icon' => 'fas fa-clipboard-list', 'text' => 'Results'],
                            ['href' => '/homework', 'icon' => 'fas fa-book-open', 'text' => 'Homework'],
                            ['href' => '/library', 'icon' => 'fas fa-book', 'text' => 'Library']
                        ];
                    } elseif ($userRole === 'student') {
                        $navItems = [
                            ['href' => '/', 'icon' => 'fas fa-tachometer-alt', 'text' => 'Dashboard'],
                            ['href' => '/attendance', 'icon' => 'fas fa-calendar-check', 'text' => 'My Attendance'],
                            ['href' => '/exams', 'icon' => 'fas fa-clipboard-list', 'text' => 'My Results'],
                            ['href' => '/homework', 'icon' => 'fas fa-book-open', 'text' => 'Homework'],
                            ['href' => '/library', 'icon' => 'fas fa-book', 'text' => 'Library']
                        ];
                    }
                    
                    foreach ($navItems as $item):
                        $isActive = ($item['href'] === '/' && $currentPath === '/') || 
                                   ($item['href'] !== '/' && strpos($currentPath, $item['href']) === 0);
                    ?>
                        <div class="nav-item">
                            <a href="<?= $item['href'] ?>" class="nav-link <?= $isActive ? 'active' : '' ?>">
                                <i class="nav-icon <?= $item['icon'] ?>"></i>
                                <span class="nav-text"><?= $item['text'] ?></span>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </nav>
            
            <!-- Main Content -->
            <div class="main-content">
                <!-- Top Navbar -->
                <div class="top-navbar">
                    <div class="navbar-left">
                        <button class="mobile-menu-toggle d-md-none" type="button">
                            <i class="fas fa-bars"></i>
                        </button>
                        <h1 class="page-title"><?= $pageTitle ?? 'Dashboard' ?></h1>
                    </div>
                    
                    <div class="navbar-right">
                        <!-- Notifications -->
                        <button class="notification-bell" type="button" data-bs-toggle="tooltip" title="Notifications">
                            <i class="fas fa-bell"></i>
                            <?php if (isset($notificationCount) && $notificationCount > 0): ?>
                                <span class="notification-badge"><?= min($notificationCount, 99) ?></span>
                            <?php endif; ?>
                        </button>
                        
                        <!-- User Dropdown -->
                        <div class="user-dropdown dropdown">
                            <img src="/assets/images/default-avatar.svg" 
                                 alt="User Avatar" 
                                 class="user-avatar" 
                                 data-bs-toggle="dropdown">
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><h6 class="dropdown-header">Welcome, <?= htmlspecialchars($user->username ?? 'User') ?></h6></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="/profile"><i class="fas fa-user me-2"></i>Profile</a></li>
                                <li><a class="dropdown-item" href="/settings"><i class="fas fa-cog me-2"></i>Settings</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <form method="POST" action="/logout" class="d-inline w-100">
                                        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?? '' ?>">
                                        <button type="submit" class="dropdown-item text-danger">
                                            <i class="fas fa-sign-out-alt me-2"></i>Logout
                                        </button>
                                    </form>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
                
                <!-- Content Area -->
                <div class="content-area">
                    <!-- Alert Container -->
                    <div class="alert-container">
                        <?php if (isset($_SESSION['flash_message'])): ?>
                            <div class="alert alert-<?= $_SESSION['flash_type'] ?? 'info' ?> alert-dismissible fade show">
                                <?= htmlspecialchars($_SESSION['flash_message']) ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                            <?php 
                            unset($_SESSION['flash_message'], $_SESSION['flash_type']); 
                            ?>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Page Content -->
                    <?= $content ?>
                </div>
            </div>
            
            <!-- Mobile Overlay -->
            <div class="mobile-overlay"></div>
        </div>
    <?php else: ?>
        <!-- Simple Layout (for login, etc.) -->
        <div class="auth-container">
            <div class="container">
                <div class="row justify-content-center">
                    <div class="col-md-6 col-lg-4">
                        <div class="auth-card">
                            <div class="text-center mb-4">
                                <h2 class="text-primary">
                                    <i class="fas fa-graduation-cap me-2"></i>
                                    Sonint EduCore
                                </h2>
                            </div>
                            
                            <!-- Alert Container -->
                            <?php if (isset($_SESSION['flash_message'])): ?>
                                <div class="alert alert-<?= $_SESSION['flash_type'] ?? 'info' ?> alert-dismissible fade show">
                                    <?= htmlspecialchars($_SESSION['flash_message']) ?>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                </div>
                                <?php 
                                unset($_SESSION['flash_message'], $_SESSION['flash_type']); 
                                ?>
                            <?php endif; ?>
                            
                            <?= $content ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JS -->
    <script src="/assets/js/browser-compatibility.js"></script>
    <script src="/assets/js/app.js"></script>
    <script src="/assets/js/components.js"></script>
    <script src="/assets/js/mobile.js"></script>
    
    <?php if (isset($additionalJS)): ?>
        <?php foreach ($additionalJS as $js): ?>
            <script src="<?= $js ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>