<?php

/**
 * Production Configuration Script
 * Optimizes the application for production deployment
 */

require_once __DIR__ . '/app/core/Autoloader.php';

use App\Core\Autoloader;
use App\Core\Database;

// Initialize autoloader
$autoloader = new Autoloader();
$autoloader->register();

define('APP_ROOT', __DIR__);

class ProductionConfig
{
    private $config = [];
    
    public function __construct()
    {
        $this->loadEnvironment();
    }
    
    /**
     * Load environment variables
     */
    private function loadEnvironment(): void
    {
        if (file_exists('.env')) {
            $lines = file('.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                if (strpos($line, '=') !== false && strpos($line, '#') !== 0) {
                    list($key, $value) = explode('=', $line, 2);
                    $_ENV[trim($key)] = trim($value);
                    $this->config[trim($key)] = trim($value);
                }
            }
        }
    }
    
    /**
     * Optimize for production
     */
    public function optimizeForProduction(): void
    {
        echo "Optimizing application for production...\n\n";
        
        $this->updateEnvironmentConfig();
        $this->optimizePhpConfig();
        $this->createHtaccessFiles();
        $this->optimizeAssets();
        $this->setupLogRotation();
        $this->createBackupScript();
        $this->setupCronJobs();
        
        echo "✓ Production optimization completed!\n";
    }
    
    /**
     * Update environment configuration for production
     */
    private function updateEnvironmentConfig(): void
    {
        echo "Updating environment configuration...\n";
        
        // Production environment settings
        $productionSettings = [
            'APP_ENV' => 'production',
            'APP_DEBUG' => 'false',
            'LOG_LEVEL' => '3', // ERROR level
            'PERFORMANCE_MONITORING' => 'true',
            'ERROR_TRACKING' => 'true',
            'CACHE_ENABLED' => 'true',
            'SESSION_SECURE' => 'true',
            'SESSION_HTTPONLY' => 'true',
            'SESSION_SAMESITE' => 'Strict'
        ];
        
        // Update .env file
        $envContent = file_get_contents('.env');
        
        foreach ($productionSettings as $key => $value) {
            if (strpos($envContent, $key . '=') !== false) {
                $envContent = preg_replace("/^{$key}=.*/m", "{$key}={$value}", $envContent);
            } else {
                $envContent .= "\n{$key}={$value}";
            }
        }
        
        file_put_contents('.env', $envContent);
        echo "  ✓ Environment configuration updated\n";
    }
    
    /**
     * Create optimized PHP configuration
     */
    private function optimizePhpConfig(): void
    {
        echo "Creating PHP optimization settings...\n";
        
        $phpIniContent = "; Smart School ERP Production PHP Settings\n";
        $phpIniContent .= "; Place this in your php.ini or create a .user.ini file\n\n";
        
        $phpIniContent .= "; Performance Settings\n";
        $phpIniContent .= "memory_limit = 256M\n";
        $phpIniContent .= "max_execution_time = 60\n";
        $phpIniContent .= "max_input_time = 60\n";
        $phpIniContent .= "post_max_size = 20M\n";
        $phpIniContent .= "upload_max_filesize = 10M\n";
        $phpIniContent .= "max_file_uploads = 20\n\n";
        
        $phpIniContent .= "; OPcache Settings\n";
        $phpIniContent .= "opcache.enable = 1\n";
        $phpIniContent .= "opcache.memory_consumption = 128\n";
        $phpIniContent .= "opcache.interned_strings_buffer = 8\n";
        $phpIniContent .= "opcache.max_accelerated_files = 4000\n";
        $phpIniContent .= "opcache.revalidate_freq = 60\n";
        $phpIniContent .= "opcache.fast_shutdown = 1\n";
        $phpIniContent .= "opcache.enable_cli = 1\n\n";
        
        $phpIniContent .= "; Security Settings\n";
        $phpIniContent .= "expose_php = Off\n";
        $phpIniContent .= "display_errors = Off\n";
        $phpIniContent .= "display_startup_errors = Off\n";
        $phpIniContent .= "log_errors = On\n";
        $phpIniContent .= "error_reporting = E_ALL & ~E_DEPRECATED & ~E_STRICT\n";
        $phpIniContent .= "session.cookie_httponly = 1\n";
        $phpIniContent .= "session.cookie_secure = 1\n";
        $phpIniContent .= "session.use_strict_mode = 1\n\n";
        
        file_put_contents('production-php.ini', $phpIniContent);
        echo "  ✓ PHP configuration file created (production-php.ini)\n";
    }
    
    /**
     * Create .htaccess files for security
     */
    private function createHtaccessFiles(): void
    {
        echo "Creating security .htaccess files...\n";
        
        // Main .htaccess for public directory
        $publicHtaccess = "# Smart School ERP - Production .htaccess\n\n";
        $publicHtaccess .= "# Enable rewrite engine\n";
        $publicHtaccess .= "RewriteEngine On\n\n";
        
        $publicHtaccess .= "# Force HTTPS\n";
        $publicHtaccess .= "RewriteCond %{HTTPS} off\n";
        $publicHtaccess .= "RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]\n\n";
        
        $publicHtaccess .= "# Route all requests to index.php\n";
        $publicHtaccess .= "RewriteCond %{REQUEST_FILENAME} !-f\n";
        $publicHtaccess .= "RewriteCond %{REQUEST_FILENAME} !-d\n";
        $publicHtaccess .= "RewriteRule ^(.*)$ index.php [QSA,L]\n\n";
        
        $publicHtaccess .= "# Security headers\n";
        $publicHtaccess .= "Header always set X-Content-Type-Options nosniff\n";
        $publicHtaccess .= "Header always set X-Frame-Options DENY\n";
        $publicHtaccess .= "Header always set X-XSS-Protection \"1; mode=block\"\n";
        $publicHtaccess .= "Header always set Strict-Transport-Security \"max-age=31536000; includeSubDomains\"\n";
        $publicHtaccess .= "Header always set Referrer-Policy \"strict-origin-when-cross-origin\"\n\n";
        
        $publicHtaccess .= "# Disable server signature\n";
        $publicHtaccess .= "ServerSignature Off\n\n";
        
        $publicHtaccess .= "# Prevent access to sensitive files\n";
        $publicHtaccess .= "<Files ~ \"\\.(env|log|ini|conf|sql|bak)$\">\n";
        $publicHtaccess .= "    Order allow,deny\n";
        $publicHtaccess .= "    Deny from all\n";
        $publicHtaccess .= "</Files>\n\n";
        
        $publicHtaccess .= "# Enable compression\n";
        $publicHtaccess .= "<IfModule mod_deflate.c>\n";
        $publicHtaccess .= "    AddOutputFilterByType DEFLATE text/plain\n";
        $publicHtaccess .= "    AddOutputFilterByType DEFLATE text/html\n";
        $publicHtaccess .= "    AddOutputFilterByType DEFLATE text/xml\n";
        $publicHtaccess .= "    AddOutputFilterByType DEFLATE text/css\n";
        $publicHtaccess .= "    AddOutputFilterByType DEFLATE application/xml\n";
        $publicHtaccess .= "    AddOutputFilterByType DEFLATE application/xhtml+xml\n";
        $publicHtaccess .= "    AddOutputFilterByType DEFLATE application/rss+xml\n";
        $publicHtaccess .= "    AddOutputFilterByType DEFLATE application/javascript\n";
        $publicHtaccess .= "    AddOutputFilterByType DEFLATE application/x-javascript\n";
        $publicHtaccess .= "</IfModule>\n\n";
        
        $publicHtaccess .= "# Browser caching\n";
        $publicHtaccess .= "<IfModule mod_expires.c>\n";
        $publicHtaccess .= "    ExpiresActive on\n";
        $publicHtaccess .= "    ExpiresByType text/css \"access plus 1 year\"\n";
        $publicHtaccess .= "    ExpiresByType application/javascript \"access plus 1 year\"\n";
        $publicHtaccess .= "    ExpiresByType image/png \"access plus 1 year\"\n";
        $publicHtaccess .= "    ExpiresByType image/jpg \"access plus 1 year\"\n";
        $publicHtaccess .= "    ExpiresByType image/jpeg \"access plus 1 year\"\n";
        $publicHtaccess .= "    ExpiresByType image/gif \"access plus 1 year\"\n";
        $publicHtaccess .= "    ExpiresByType image/svg+xml \"access plus 1 year\"\n";
        $publicHtaccess .= "</IfModule>\n";
        
        file_put_contents('public/.htaccess', $publicHtaccess);
        
        // Root directory .htaccess to deny access
        $rootHtaccess = "# Deny access to root directory\n";
        $rootHtaccess .= "Order deny,allow\n";
        $rootHtaccess .= "Deny from all\n";
        
        file_put_contents('.htaccess', $rootHtaccess);
        
        echo "  ✓ Security .htaccess files created\n";
    }    

    /**
     * Optimize static assets
     */
    private function optimizeAssets(): void
    {
        echo "Optimizing static assets...\n";
        
        // Create minified CSS
        $this->minifyCSS();
        
        // Create minified JavaScript
        $this->minifyJS();
        
        echo "  ✓ Static assets optimized\n";
    }
    
    /**
     * Minify CSS files
     */
    private function minifyCSS(): void
    {
        $cssFiles = glob('public/assets/css/*.css');
        $minifiedCSS = '';
        
        foreach ($cssFiles as $file) {
            if (strpos($file, '.min.css') === false) {
                $css = file_get_contents($file);
                // Basic CSS minification
                $css = preg_replace('/\s+/', ' ', $css);
                $css = preg_replace('/\/\*.*?\*\//', '', $css);
                $css = str_replace(['; ', ' {', '{ ', ' }', '} ', ': ', ', '], [';', '{', '{', '}', '}', ':', ','], $css);
                $minifiedCSS .= $css;
            }
        }
        
        if (!empty($minifiedCSS)) {
            file_put_contents('public/assets/css/app.min.css', $minifiedCSS);
        }
    }
    
    /**
     * Minify JavaScript files
     */
    private function minifyJS(): void
    {
        $jsFiles = glob('public/assets/js/*.js');
        $minifiedJS = '';
        
        foreach ($jsFiles as $file) {
            if (strpos($file, '.min.js') === false) {
                $js = file_get_contents($file);
                // Basic JS minification (remove comments and extra whitespace)
                $js = preg_replace('/\/\*.*?\*\//', '', $js);
                $js = preg_replace('/\/\/.*$/', '', $js);
                $js = preg_replace('/\s+/', ' ', $js);
                $minifiedJS .= $js . ';';
            }
        }
        
        if (!empty($minifiedJS)) {
            file_put_contents('public/assets/js/app.min.js', $minifiedJS);
        }
    }
    
    /**
     * Setup log rotation
     */
    private function setupLogRotation(): void
    {
        echo "Setting up log rotation...\n";
        
        $logrotateConfig = "# Smart School ERP Log Rotation\n";
        $logrotateConfig .= "# Add this to your logrotate configuration\n\n";
        $logrotateConfig .= APP_ROOT . "/app/logs/*.log {\n";
        $logrotateConfig .= "    daily\n";
        $logrotateConfig .= "    missingok\n";
        $logrotateConfig .= "    rotate 30\n";
        $logrotateConfig .= "    compress\n";
        $logrotateConfig .= "    delaycompress\n";
        $logrotateConfig .= "    notifempty\n";
        $logrotateConfig .= "    create 644 www-data www-data\n";
        $logrotateConfig .= "}\n";
        
        file_put_contents('logrotate.conf', $logrotateConfig);
        echo "  ✓ Log rotation configuration created (logrotate.conf)\n";
    }
    
    /**
     * Create backup script
     */
    private function createBackupScript(): void
    {
        echo "Creating backup script...\n";
        
        $backupScript = "#!/bin/bash\n\n";
        $backupScript .= "# Smart School ERP Backup Script\n";
        $backupScript .= "# Run this script daily to backup database and files\n\n";
        
        $backupScript .= "# Configuration\n";
        $backupScript .= "DB_HOST=\"{$this->config['DB_HOST']}\"\n";
        $backupScript .= "DB_NAME=\"{$this->config['DB_DATABASE']}\"\n";
        $backupScript .= "DB_USER=\"{$this->config['DB_USERNAME']}\"\n";
        $backupScript .= "DB_PASS=\"{$this->config['DB_PASSWORD']}\"\n";
        $backupScript .= "BACKUP_DIR=\"/var/backups/smart-school-erp\"\n";
        $backupScript .= "APP_DIR=\"" . APP_ROOT . "\"\n";
        $backupScript .= "DATE=\$(date +%Y%m%d_%H%M%S)\n\n";
        
        $backupScript .= "# Create backup directory\n";
        $backupScript .= "mkdir -p \$BACKUP_DIR\n\n";
        
        $backupScript .= "# Database backup\n";
        $backupScript .= "echo \"Creating database backup...\"\n";
        $backupScript .= "mysqldump -h\$DB_HOST -u\$DB_USER -p\$DB_PASS \$DB_NAME > \$BACKUP_DIR/database_\$DATE.sql\n";
        $backupScript .= "gzip \$BACKUP_DIR/database_\$DATE.sql\n\n";
        
        $backupScript .= "# Files backup\n";
        $backupScript .= "echo \"Creating files backup...\"\n";
        $backupScript .= "tar -czf \$BACKUP_DIR/files_\$DATE.tar.gz -C \$APP_DIR public/uploads .env\n\n";
        
        $backupScript .= "# Clean old backups (keep 7 days)\n";
        $backupScript .= "echo \"Cleaning old backups...\"\n";
        $backupScript .= "find \$BACKUP_DIR -name \"*.sql.gz\" -mtime +7 -delete\n";
        $backupScript .= "find \$BACKUP_DIR -name \"*.tar.gz\" -mtime +7 -delete\n\n";
        
        $backupScript .= "echo \"Backup completed: \$DATE\"\n";
        
        file_put_contents('backup.sh', $backupScript);
        chmod('backup.sh', 0755);
        echo "  ✓ Backup script created (backup.sh)\n";
    }
    
    /**
     * Setup cron jobs
     */
    private function setupCronJobs(): void
    {
        echo "Creating cron job configuration...\n";
        
        $cronJobs = "# Smart School ERP Cron Jobs\n";
        $cronJobs .= "# Add these to your crontab with: crontab -e\n\n";
        
        $cronJobs .= "# Daily backup at 2 AM\n";
        $cronJobs .= "0 2 * * * " . APP_ROOT . "/backup.sh >> " . APP_ROOT . "/app/logs/backup.log 2>&1\n\n";
        
        $cronJobs .= "# Clean old logs and metrics at 3 AM\n";
        $cronJobs .= "0 3 * * * php " . APP_ROOT . "/maintenance.php cleanup >> " . APP_ROOT . "/app/logs/maintenance.log 2>&1\n\n";
        
        $cronJobs .= "# Send pending notifications every 5 minutes\n";
        $cronJobs .= "*/5 * * * * php " . APP_ROOT . "/maintenance.php notifications >> " . APP_ROOT . "/app/logs/notifications.log 2>&1\n\n";
        
        $cronJobs .= "# Generate daily reports at 6 AM\n";
        $cronJobs .= "0 6 * * * php " . APP_ROOT . "/maintenance.php reports >> " . APP_ROOT . "/app/logs/reports.log 2>&1\n\n";
        
        file_put_contents('crontab.txt', $cronJobs);
        echo "  ✓ Cron job configuration created (crontab.txt)\n";
    }
    
    /**
     * Create maintenance script
     */
    public function createMaintenanceScript(): void
    {
        echo "Creating maintenance script...\n";
        
        $maintenanceScript = "<?php\n\n";
        $maintenanceScript .= "/**\n";
        $maintenanceScript .= " * Maintenance Script\n";
        $maintenanceScript .= " * Handles routine maintenance tasks\n";
        $maintenanceScript .= " */\n\n";
        
        $maintenanceScript .= "require_once __DIR__ . '/app/core/Autoloader.php';\n\n";
        $maintenanceScript .= "use App\\Core\\Autoloader;\n";
        $maintenanceScript .= "use App\\Core\\Logger;\n";
        $maintenanceScript .= "use App\\Core\\AuditTrail;\n";
        $maintenanceScript .= "use App\\Core\\PerformanceMonitor;\n";
        $maintenanceScript .= "use App\\Core\\ErrorTracker;\n\n";
        
        $maintenanceScript .= "// Initialize autoloader\n";
        $maintenanceScript .= "\$autoloader = new Autoloader();\n";
        $maintenanceScript .= "\$autoloader->register();\n\n";
        
        $maintenanceScript .= "define('APP_ROOT', __DIR__);\n\n";
        
        $maintenanceScript .= "// Load environment variables\n";
        $maintenanceScript .= "if (file_exists('.env')) {\n";
        $maintenanceScript .= "    \$lines = file('.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);\n";
        $maintenanceScript .= "    foreach (\$lines as \$line) {\n";
        $maintenanceScript .= "        if (strpos(\$line, '=') !== false && strpos(\$line, '#') !== 0) {\n";
        $maintenanceScript .= "            list(\$key, \$value) = explode('=', \$line, 2);\n";
        $maintenanceScript .= "            \$_ENV[trim(\$key)] = trim(\$value);\n";
        $maintenanceScript .= "        }\n";
        $maintenanceScript .= "    }\n";
        $maintenanceScript .= "}\n\n";
        
        $maintenanceScript .= "\$task = \$argv[1] ?? 'help';\n\n";
        
        $maintenanceScript .= "switch (\$task) {\n";
        $maintenanceScript .= "    case 'cleanup':\n";
        $maintenanceScript .= "        echo \"Running cleanup tasks...\\n\";\n";
        $maintenanceScript .= "        Logger::cleanOldLogs(30);\n";
        $maintenanceScript .= "        AuditTrail::cleanOldLogs(365);\n";
        $maintenanceScript .= "        PerformanceMonitor::cleanOldMetrics(30);\n";
        $maintenanceScript .= "        ErrorTracker::cleanOldErrors(90);\n";
        $maintenanceScript .= "        echo \"Cleanup completed.\\n\";\n";
        $maintenanceScript .= "        break;\n\n";
        
        $maintenanceScript .= "    case 'notifications':\n";
        $maintenanceScript .= "        echo \"Processing pending notifications...\\n\";\n";
        $maintenanceScript .= "        // Add notification processing logic here\n";
        $maintenanceScript .= "        echo \"Notifications processed.\\n\";\n";
        $maintenanceScript .= "        break;\n\n";
        
        $maintenanceScript .= "    case 'reports':\n";
        $maintenanceScript .= "        echo \"Generating daily reports...\\n\";\n";
        $maintenanceScript .= "        // Add report generation logic here\n";
        $maintenanceScript .= "        echo \"Reports generated.\\n\";\n";
        $maintenanceScript .= "        break;\n\n";
        
        $maintenanceScript .= "    case 'help':\n";
        $maintenanceScript .= "    default:\n";
        $maintenanceScript .= "        echo \"Smart School ERP Maintenance Script\\n\";\n";
        $maintenanceScript .= "        echo \"Usage: php maintenance.php [task]\\n\\n\";\n";
        $maintenanceScript .= "        echo \"Available tasks:\\n\";\n";
        $maintenanceScript .= "        echo \"  cleanup      - Clean old logs and metrics\\n\";\n";
        $maintenanceScript .= "        echo \"  notifications - Process pending notifications\\n\";\n";
        $maintenanceScript .= "        echo \"  reports      - Generate daily reports\\n\";\n";
        $maintenanceScript .= "        break;\n";
        $maintenanceScript .= "}\n";
        
        file_put_contents('maintenance.php', $maintenanceScript);
        echo "  ✓ Maintenance script created (maintenance.php)\n";
    }
    
    /**
     * Create sample data with 10 students, 3 teachers, 1 admin
     */
    public function createSampleData(): void
    {
        echo "Creating enhanced sample data...\n";
        
        try {
            $db = Database::getInstance();
            
            // Create sample school
            $schoolId = $this->createSampleSchool($db);
            
            // Create sample users
            $adminId = $this->createSampleAdmin($db, $schoolId);
            $teacherIds = $this->createSampleTeachers($db, $schoolId);
            
            // Create sample classes and sections
            $classIds = $this->createSampleClasses($db, $schoolId);
            
            // Create sample students
            $studentIds = $this->createSampleStudents($db, $schoolId, $classIds);
            
            // Create sample subjects
            $this->createSampleSubjects($db, $schoolId, $classIds, $teacherIds);
            
            // Create sample attendance data
            $this->createSampleAttendance($db, $schoolId, $studentIds);
            
            // Create sample fee data
            $this->createSampleFees($db, $schoolId, $studentIds);
            
            echo "  ✓ Enhanced sample data created successfully\n";
            echo "    - 1 School\n";
            echo "    - 1 Admin user\n";
            echo "    - 3 Teachers\n";
            echo "    - 10 Students\n";
            echo "    - 3 Classes with sections\n";
            echo "    - Sample subjects, attendance, and fee data\n";
            
        } catch (Exception $e) {
            echo "  ✗ Sample data creation failed: " . $e->getMessage() . "\n";
        }
    }  
  
    /**
     * Create sample school
     */
    private function createSampleSchool($db): int
    {
        $stmt = $db->prepare("
            INSERT INTO schools (name, code, address, phone, email, subscription_status, setup_fee_paid) 
            VALUES (?, ?, ?, ?, ?, 'active', TRUE)
        ");
        
        $stmt->execute([
            'Greenwood High School',
            'GHS001',
            '456 Education Avenue, Knowledge City, State 54321',
            '+1-555-0199',
            'admin@greenwoodhigh.edu'
        ]);
        
        return $db->lastInsertId();
    }
    
    /**
     * Create sample admin user
     */
    private function createSampleAdmin($db, int $schoolId): int
    {
        $stmt = $db->prepare("
            INSERT INTO users (username, email, password_hash, role, school_id, is_active) 
            VALUES (?, ?, ?, 'admin', ?, TRUE)
        ");
        
        $stmt->execute([
            'admin',
            'admin@greenwoodhigh.edu',
            password_hash('admin123', PASSWORD_DEFAULT),
            $schoolId
        ]);
        
        return $db->lastInsertId();
    }
    
    /**
     * Create sample teachers
     */
    private function createSampleTeachers($db, int $schoolId): array
    {
        $teachers = [
            ['sarah.wilson', 'sarah.wilson@greenwoodhigh.edu', 'Sarah Wilson'],
            ['michael.davis', 'michael.davis@greenwoodhigh.edu', 'Michael Davis'],
            ['jennifer.clark', 'jennifer.clark@greenwoodhigh.edu', 'Jennifer Clark']
        ];
        
        $teacherIds = [];
        
        foreach ($teachers as $teacher) {
            $stmt = $db->prepare("
                INSERT INTO users (username, email, password_hash, role, school_id, is_active) 
                VALUES (?, ?, ?, 'teacher', ?, TRUE)
            ");
            
            $stmt->execute([
                $teacher[0],
                $teacher[1],
                password_hash('teacher123', PASSWORD_DEFAULT),
                $schoolId
            ]);
            
            $teacherIds[] = $db->lastInsertId();
        }
        
        return $teacherIds;
    }
    
    /**
     * Create sample classes
     */
    private function createSampleClasses($db, int $schoolId): array
    {
        $classes = [
            ['Grade 8', 8],
            ['Grade 9', 9],
            ['Grade 10', 10]
        ];
        
        $classIds = [];
        
        foreach ($classes as $class) {
            $stmt = $db->prepare("
                INSERT INTO classes (name, grade_level, school_id, is_active) 
                VALUES (?, ?, ?, TRUE)
            ");
            
            $stmt->execute([$class[0], $class[1], $schoolId]);
            $classId = $db->lastInsertId();
            $classIds[] = $classId;
            
            // Create sections for each class
            $sections = ['A', 'B'];
            foreach ($sections as $section) {
                $stmt = $db->prepare("
                    INSERT INTO sections (name, class_id, capacity, school_id) 
                    VALUES (?, ?, 35, ?)
                ");
                $stmt->execute([$section, $classId, $schoolId]);
            }
        }
        
        return $classIds;
    }
    
    /**
     * Create sample students
     */
    private function createSampleStudents($db, int $schoolId, array $classIds): array
    {
        $students = [
            ['Emma', 'Thompson', 'female', '2009-03-15'],
            ['Liam', 'Johnson', 'male', '2009-07-22'],
            ['Olivia', 'Williams', 'female', '2009-11-08'],
            ['Noah', 'Brown', 'male', '2009-01-30'],
            ['Ava', 'Jones', 'female', '2009-09-12'],
            ['William', 'Garcia', 'male', '2009-05-18'],
            ['Sophia', 'Miller', 'female', '2009-12-03'],
            ['James', 'Davis', 'male', '2009-04-25'],
            ['Isabella', 'Rodriguez', 'female', '2009-08-14'],
            ['Benjamin', 'Martinez', 'male', '2009-10-07']
        ];
        
        $studentIds = [];
        
        foreach ($students as $index => $student) {
            // Distribute students across classes
            $classId = $classIds[$index % count($classIds)];
            
            // Get a section for this class
            $stmt = $db->prepare("SELECT id FROM sections WHERE class_id = ? LIMIT 1");
            $stmt->execute([$classId]);
            $sectionId = $stmt->fetchColumn();
            
            // Create user account for student
            $username = strtolower($student[0] . '.' . $student[1]);
            $email = $username . '@student.greenwoodhigh.edu';
            
            $stmt = $db->prepare("
                INSERT INTO users (username, email, password_hash, role, school_id, is_active) 
                VALUES (?, ?, ?, 'student', ?, TRUE)
            ");
            
            $stmt->execute([
                $username,
                $email,
                password_hash('student123', PASSWORD_DEFAULT),
                $schoolId
            ]);
            
            $userId = $db->lastInsertId();
            
            // Create student record
            $admissionNumber = 'GHS' . str_pad($index + 1, 4, '0', STR_PAD_LEFT);
            
            $stmt = $db->prepare("
                INSERT INTO students (
                    user_id, admission_number, first_name, last_name, date_of_birth, 
                    gender, class_id, section_id, roll_number, guardian_name, 
                    guardian_phone, guardian_email, address, admission_date, 
                    status, school_id
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active', ?)
            ");
            
            $stmt->execute([
                $userId,
                $admissionNumber,
                $student[0],
                $student[1],
                $student[2],
                $student[3],
                $classId,
                $sectionId,
                $index + 1,
                'Guardian of ' . $student[0] . ' ' . $student[1],
                '+1-555-' . str_pad($index + 2000, 4, '0', STR_PAD_LEFT),
                'guardian.' . $username . '@parent.greenwoodhigh.edu',
                ($index + 100) . ' Student Street, Knowledge City, State 54321',
                date('Y-m-d'),
                $schoolId
            ]);
            
            $studentIds[] = $db->lastInsertId();
        }
        
        return $studentIds;
    }
    
    /**
     * Create sample subjects
     */
    private function createSampleSubjects($db, int $schoolId, array $classIds, array $teacherIds): void
    {
        $subjects = [
            ['Mathematics', 'MATH'],
            ['English', 'ENG'],
            ['Science', 'SCI'],
            ['History', 'HIST'],
            ['Geography', 'GEO']
        ];
        
        foreach ($classIds as $classId) {
            foreach ($subjects as $index => $subject) {
                $teacherId = $teacherIds[$index % count($teacherIds)];
                
                $stmt = $db->prepare("
                    INSERT INTO subjects (name, code, class_id, teacher_id, school_id, is_active) 
                    VALUES (?, ?, ?, ?, ?, TRUE)
                ");
                
                $stmt->execute([
                    $subject[0],
                    $subject[1],
                    $classId,
                    $teacherId,
                    $schoolId
                ]);
            }
        }
    }
    
    /**
     * Create sample attendance data
     */
    private function createSampleAttendance($db, int $schoolId, array $studentIds): void
    {
        $statuses = ['present', 'absent', 'leave'];
        $startDate = date('Y-m-d', strtotime('-30 days'));
        
        for ($i = 0; $i < 30; $i++) {
            $date = date('Y-m-d', strtotime($startDate . " +{$i} days"));
            
            // Skip weekends
            if (date('N', strtotime($date)) >= 6) {
                continue;
            }
            
            foreach ($studentIds as $studentId) {
                // 85% attendance rate
                $status = (rand(1, 100) <= 85) ? 'present' : $statuses[array_rand($statuses)];
                
                $stmt = $db->prepare("
                    INSERT INTO attendance (student_id, attendance_date, status, marked_by, school_id) 
                    VALUES (?, ?, ?, 1, ?)
                ");
                
                $stmt->execute([$studentId, $date, $status, $schoolId]);
            }
        }
    }
    
    /**
     * Create sample fee data
     */
    private function createSampleFees($db, int $schoolId, array $studentIds): void
    {
        $feeTypes = ['tuition', 'exam', 'transport', 'library'];
        $amounts = [500.00, 100.00, 150.00, 50.00];
        
        foreach ($studentIds as $studentId) {
            foreach ($feeTypes as $index => $feeType) {
                $stmt = $db->prepare("
                    INSERT INTO fees (student_id, fee_type, amount, due_date, status, school_id) 
                    VALUES (?, ?, ?, ?, 'pending', ?)
                ");
                
                $dueDate = date('Y-m-d', strtotime('+' . (($index + 1) * 30) . ' days'));
                
                $stmt->execute([
                    $studentId,
                    $feeType,
                    $amounts[$index],
                    $dueDate,
                    $schoolId
                ]);
            }
        }
    }
}

// Main execution
try {
    $config = new ProductionConfig();
    
    $command = $argv[1] ?? 'help';
    
    switch ($command) {
        case 'optimize':
            $config->optimizeForProduction();
            $config->createMaintenanceScript();
            break;
            
        case 'sample-data':
            $config->createSampleData();
            break;
            
        case 'all':
            $config->optimizeForProduction();
            $config->createMaintenanceScript();
            $config->createSampleData();
            break;
            
        case 'help':
        default:
            echo "Smart School ERP Production Configuration\n";
            echo "Usage: php production-config.php [command]\n\n";
            echo "Commands:\n";
            echo "  optimize     - Optimize application for production\n";
            echo "  sample-data  - Create sample data\n";
            echo "  all          - Run optimization and create sample data\n";
            echo "  help         - Show this help message\n";
            break;
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}