<?php

/**
 * Smart School ERP Installation Script
 * Automated installation and setup for new deployments
 */

require_once __DIR__ . '/app/core/Autoloader.php';

use App\Core\Autoloader;
use App\Core\Database;
use App\Core\Migration;

// Initialize autoloader
$autoloader = new Autoloader();
$autoloader->register();

define('APP_ROOT', __DIR__);

class Installer
{
    private $config = [];
    private $errors = [];
    
    public function __construct()
    {
        $this->checkRequirements();
    }
    
    /**
     * Check system requirements
     */
    private function checkRequirements(): void
    {
        echo "Checking system requirements...\n";
        
        // Check PHP version
        if (version_compare(PHP_VERSION, '8.0.0', '<')) {
            $this->errors[] = "PHP 8.0 or higher is required. Current version: " . PHP_VERSION;
        } else {
            echo "✓ PHP version: " . PHP_VERSION . "\n";
        }
        
        // Check required extensions
        $required_extensions = ['pdo', 'pdo_mysql', 'mbstring', 'json', 'curl', 'gd', 'zip'];
        foreach ($required_extensions as $ext) {
            if (!extension_loaded($ext)) {
                $this->errors[] = "Required PHP extension missing: {$ext}";
            } else {
                echo "✓ Extension {$ext} loaded\n";
            }
        }
        
        // Check directory permissions
        $writable_dirs = ['public/uploads', 'database', 'app/logs'];
        foreach ($writable_dirs as $dir) {
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            if (!is_writable($dir)) {
                $this->errors[] = "Directory not writable: {$dir}";
            } else {
                echo "✓ Directory writable: {$dir}\n";
            }
        }
        
        if (!empty($this->errors)) {
            echo "\nSystem requirements check failed:\n";
            foreach ($this->errors as $error) {
                echo "✗ {$error}\n";
            }
            exit(1);
        }
        
        echo "✓ All system requirements met\n\n";
    }
    
    /**
     * Interactive configuration setup
     */
    public function configure(): void
    {
        echo "=== Smart School ERP Configuration ===\n\n";
        
        // Database configuration
        echo "Database Configuration:\n";
        $this->config['DB_HOST'] = $this->prompt('Database Host', 'localhost');
        $this->config['DB_PORT'] = $this->prompt('Database Port', '3306');
        $this->config['DB_DATABASE'] = $this->prompt('Database Name', 'educore');
        $this->config['DB_USERNAME'] = $this->prompt('Database Username', 'root');
        $this->config['DB_PASSWORD'] = $this->prompt('Database Password', '', true);
        
        // Application configuration
        echo "\nApplication Configuration:\n";
        $this->config['APP_NAME'] = $this->prompt('Application Name', 'Smart School ERP');
        $this->config['APP_URL'] = $this->prompt('Application URL', 'http://localhost');
        $this->config['APP_ENV'] = $this->prompt('Environment', 'production');
        
        // Email configuration
        echo "\nEmail Configuration:\n";
        $this->config['MAIL_HOST'] = $this->prompt('SMTP Host', 'smtp.gmail.com');
        $this->config['MAIL_PORT'] = $this->prompt('SMTP Port', '587');
        $this->config['MAIL_USERNAME'] = $this->prompt('SMTP Username', '');
        $this->config['MAIL_PASSWORD'] = $this->prompt('SMTP Password', '', true);
        $this->config['MAIL_FROM_ADDRESS'] = $this->prompt('From Email', '');
        
        // Generate security keys
        $this->config['APP_KEY'] = bin2hex(random_bytes(32));
        $this->config['JWT_SECRET'] = bin2hex(random_bytes(32));
        
        $this->saveConfiguration();
    }
    
    /**
     * Prompt user for input
     */
    private function prompt(string $question, string $default = '', bool $hidden = false): string
    {
        if ($default) {
            echo "{$question} [{$default}]: ";
        } else {
            echo "{$question}: ";
        }
        
        if ($hidden) {
            $input = $this->getHiddenInput();
        } else {
            $input = trim(fgets(STDIN));
        }
        
        return $input ?: $default;
    }
    
    /**
     * Get hidden input for passwords
     */
    private function getHiddenInput(): string
    {
        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            // For Windows, just use regular input (password will be visible)
            // In production, consider using a more secure method
            echo "(Password will be visible): ";
            $input = trim(fgets(STDIN));
            return $input;
        } else {
            system('stty -echo');
            $input = trim(fgets(STDIN));
            system('stty echo');
            echo "\n";
            return $input;
        }
    }
    
    /**
     * Save configuration to .env file
     */
    private function saveConfiguration(): void
    {
        $envContent = "# Smart School ERP Configuration\n";
        $envContent .= "# Generated on " . date('Y-m-d H:i:s') . "\n\n";
        
        foreach ($this->config as $key => $value) {
            $envContent .= "{$key}={$value}\n";
        }
        
        file_put_contents('.env', $envContent);
        echo "✓ Configuration saved to .env file\n";
    }
    
    /**
     * Test database connection
     */
    public function testDatabase(): bool
    {
        echo "Testing database connection...\n";
        
        try {
            $dsn = "mysql:host={$this->config['DB_HOST']};port={$this->config['DB_PORT']}";
            $pdo = new PDO($dsn, $this->config['DB_USERNAME'], $this->config['DB_PASSWORD']);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            // Create database if it doesn't exist
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$this->config['DB_DATABASE']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            echo "✓ Database connection successful\n";
            echo "✓ Database '{$this->config['DB_DATABASE']}' created/verified\n";
            
            return true;
        } catch (PDOException $e) {
            echo "✗ Database connection failed: " . $e->getMessage() . "\n";
            return false;
        }
    }
    
    /**
     * Run database migrations
     */
    public function runMigrations(): void
    {
        echo "Running database migrations...\n";
        
        try {
            $migration = new Migration();
            $result = $migration->migrate();
            
            if (isset($result['executed']) && !empty($result['executed'])) {
                echo "✓ Successfully executed " . count($result['executed']) . " migrations\n";
            } else {
                echo "✓ Database schema is up to date\n";
            }
        } catch (Exception $e) {
            echo "✗ Migration failed: " . $e->getMessage() . "\n";
            exit(1);
        }
    }
    
    /**
     * Create sample data
     */
    public function createSampleData(): void
    {
        echo "Creating sample data...\n";
        
        try {
            // Load environment variables
            $this->loadEnvironment();
            
            $db = Database::getInstance();
            
            // Create sample school
            $schoolId = $this->createSampleSchool($db);
            
            // Create sample users
            $adminId = $this->createSampleAdmin($db, $schoolId);
            $teacherIds = $this->createSampleTeachers($db, $schoolId);
            
            // Create sample classes and sections
            $classIds = $this->createSampleClasses($db, $schoolId);
            
            // Create sample students
            $this->createSampleStudents($db, $schoolId, $classIds, $teacherIds);
            
            echo "✓ Sample data created successfully\n";
            echo "  - 1 School\n";
            echo "  - 1 Admin user\n";
            echo "  - 3 Teachers\n";
            echo "  - 10 Students\n";
            echo "  - 3 Classes with sections\n";
            
        } catch (Exception $e) {
            echo "✗ Sample data creation failed: " . $e->getMessage() . "\n";
        }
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
                }
            }
        }
    }
    
    /**
     * Create sample school
     */
    private function createSampleSchool($db): int
    {
        try {
            $stmt = $db->prepare("
                INSERT INTO schools (name, code, address, phone, email, subscription_status, setup_fee_paid) 
                VALUES (?, ?, ?, ?, ?, 'active', TRUE)
            ");
            
            $stmt->execute([
                'Demo High School',
                'DEMO001',
                '123 Education Street, Learning City, State 12345',
                '+1-555-0123',
                'admin@demohighschool.edu'
            ]);
            
            return $db->lastInsertId();
        } catch (Exception $e) {
            throw new Exception("Failed to create sample school: " . $e->getMessage());
        }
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
            'admin@demohighschool.edu',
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
            ['john.smith', 'john.smith@demohighschool.edu', 'John Smith'],
            ['mary.johnson', 'mary.johnson@demohighschool.edu', 'Mary Johnson'],
            ['david.brown', 'david.brown@demohighschool.edu', 'David Brown']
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
            ['Grade 9', 9],
            ['Grade 10', 10],
            ['Grade 11', 11]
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
                    VALUES (?, ?, 40, ?)
                ");
                $stmt->execute([$section, $classId, $schoolId]);
            }
        }
        
        return $classIds;
    }
    
    /**
     * Create sample students
     */
    private function createSampleStudents($db, int $schoolId, array $classIds, array $teacherIds): void
    {
        $students = [
            ['Alice', 'Johnson', 'female', '2008-03-15'],
            ['Bob', 'Smith', 'male', '2008-07-22'],
            ['Carol', 'Davis', 'female', '2008-11-08'],
            ['David', 'Wilson', 'male', '2008-01-30'],
            ['Emma', 'Brown', 'female', '2008-09-12'],
            ['Frank', 'Miller', 'male', '2008-05-18'],
            ['Grace', 'Taylor', 'female', '2008-12-03'],
            ['Henry', 'Anderson', 'male', '2008-04-25'],
            ['Ivy', 'Thomas', 'female', '2008-08-14'],
            ['Jack', 'Jackson', 'male', '2008-10-07']
        ];
        
        foreach ($students as $index => $student) {
            // Distribute students across classes
            $classId = $classIds[$index % count($classIds)];
            
            // Get a section for this class
            $stmt = $db->prepare("SELECT id FROM sections WHERE class_id = ? LIMIT 1");
            $stmt->execute([$classId]);
            $sectionId = $stmt->fetchColumn();
            
            // Create user account for student
            $username = strtolower($student[0] . '.' . $student[1]);
            $email = $username . '@student.demohighschool.edu';
            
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
            $admissionNumber = 'STU' . str_pad($index + 1, 4, '0', STR_PAD_LEFT);
            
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
                '+1-555-' . str_pad($index + 1000, 4, '0', STR_PAD_LEFT),
                'guardian.' . $username . '@parent.demohighschool.edu',
                ($index + 1) . ' Student Lane, Learning City, State 12345',
                date('Y-m-d'),
                $schoolId
            ]);
        }
    }
    
    /**
     * Complete installation
     */
    public function complete(): void
    {
        echo "\n=== Installation Complete ===\n";
        echo "Smart School ERP has been successfully installed!\n\n";
        echo "Default Login Credentials:\n";
        echo "Admin: admin / admin123\n";
        echo "Teacher: john.smith / teacher123\n";
        echo "Student: alice.johnson / student123\n\n";
        echo "Please change these default passwords after first login.\n";
        echo "Access your application at: {$this->config['APP_URL']}\n";
    }
}

// Main installation process
try {
    $installer = new Installer();
    
    $command = $argv[1] ?? 'install';
    
    switch ($command) {
        case 'install':
            echo "Starting Smart School ERP Installation...\n\n";
            $installer->configure();
            
            if ($installer->testDatabase()) {
                $installer->runMigrations();
                
                echo "\nCreate sample data? (y/n) [y]: ";
                $createSample = trim(fgets(STDIN)) ?: 'y';
                if (strtolower($createSample) === 'y') {
                    $installer->createSampleData();
                }
                
                $installer->complete();
            }
            break;
            
        case 'sample-data':
            $installer->createSampleData();
            break;
            
        case 'check':
            echo "System requirements check completed.\n";
            break;
            
        default:
            echo "Smart School ERP Installer\n";
            echo "Usage:\n";
            echo "  php install.php install      - Full installation\n";
            echo "  php install.php sample-data  - Create sample data only\n";
            echo "  php install.php check        - Check system requirements\n";
            break;
    }
    
} catch (Exception $e) {
    echo "Installation failed: " . $e->getMessage() . "\n";
    exit(1);
}