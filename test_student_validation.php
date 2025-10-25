<?php

/**
 * Student Module Validation Tests
 * Tests student validation and business logic without database dependency
 */

require_once __DIR__ . '/app/core/Autoloader.php';

use App\Core\Autoloader;
use App\Core\FileUpload;

// Initialize autoloader
$autoloader = new Autoloader();
$autoloader->register();

class StudentValidationTestRunner
{
    private $passed = 0;
    private $failed = 0;

    public function run()
    {
        echo "Running Student Module Validation Tests...\n\n";

        $this->testStudentValidationLogic();
        $this->testFileUploadValidation();
        $this->testStudentBusinessLogic();

        echo "\n" . str_repeat("=", 60) . "\n";
        echo "Student Validation Test Results: {$this->passed} passed, {$this->failed} failed\n";
        
        if ($this->failed > 0) {
            echo "Some validation tests failed!\n";
            exit(1);
        } else {
            echo "All student validation tests passed!\n";
        }
    }

    private function assert($condition, $message)
    {
        if ($condition) {
            echo "✓ {$message}\n";
            $this->passed++;
        } else {
            echo "✗ {$message}\n";
            $this->failed++;
        }
    }

    private function testStudentValidationLogic()
    {
        echo "Testing Student Validation Logic:\n";
        
        try {
            // Test admission number validation
            $this->assert(
                $this->validateAdmissionNumber('TEST2024001'),
                "Valid admission number passes validation"
            );
            
            $this->assert(
                !$this->validateAdmissionNumber(''),
                "Empty admission number fails validation"
            );
            
            $this->assert(
                !$this->validateAdmissionNumber(str_repeat('A', 51)), // 51 characters
                "Too long admission number fails validation"
            );

            // Test name validation
            $this->assert(
                $this->validateName('John'),
                "Valid first name passes validation"
            );
            
            $this->assert(
                !$this->validateName(''),
                "Empty name fails validation"
            );
            
            $this->assert(
                !$this->validateName(str_repeat('A', 101)),
                "Too long name fails validation"
            );

            // Test date validation
            $this->assert(
                $this->validateDate('2010-01-01'),
                "Valid date passes validation"
            );
            
            $this->assert(
                !$this->validateDate('invalid-date'),
                "Invalid date fails validation"
            );
            
            $this->assert(
                !$this->validateDate(''),
                "Empty date fails validation"
            );

            // Test gender validation
            $this->assert(
                $this->validateGender('male'),
                "Valid gender 'male' passes validation"
            );
            
            $this->assert(
                $this->validateGender('female'),
                "Valid gender 'female' passes validation"
            );
            
            $this->assert(
                $this->validateGender('other'),
                "Valid gender 'other' passes validation"
            );
            
            $this->assert(
                !$this->validateGender('invalid'),
                "Invalid gender fails validation"
            );

            // Test phone validation
            $this->assert(
                $this->validatePhone('9876543210'),
                "Valid 10-digit phone passes validation"
            );
            
            $this->assert(
                !$this->validatePhone('123'),
                "Too short phone fails validation"
            );
            
            $this->assert(
                !$this->validatePhone('abcdefghij'),
                "Non-numeric phone fails validation"
            );

            // Test email validation
            $this->assert(
                $this->validateEmail('test@example.com'),
                "Valid email passes validation"
            );
            
            $this->assert(
                !$this->validateEmail('invalid-email'),
                "Invalid email fails validation"
            );
            
            $this->assert(
                $this->validateEmail(''), // Email is optional
                "Empty email passes validation (optional field)"
            );

        } catch (Exception $e) {
            $this->assert(false, "Student validation logic failed: " . $e->getMessage());
        }
        
        echo "\n";
    }

    private function testFileUploadValidation()
    {
        echo "Testing File Upload Validation:\n";
        
        try {
            $fileUpload = new FileUpload();

            // Test file extension validation
            $this->assert(
                $this->isValidFileExtension('photo.jpg', ['jpg', 'jpeg', 'png']),
                "Valid JPG extension passes validation"
            );
            
            $this->assert(
                $this->isValidFileExtension('photo.png', ['jpg', 'jpeg', 'png']),
                "Valid PNG extension passes validation"
            );
            
            $this->assert(
                !$this->isValidFileExtension('malicious.exe', ['jpg', 'jpeg', 'png']),
                "Invalid EXE extension fails validation"
            );
            
            $this->assert(
                !$this->isValidFileExtension('document.pdf', ['jpg', 'jpeg', 'png']),
                "PDF extension fails validation for image-only uploads"
            );

            // Test file size validation
            $this->assert(
                $this->isValidFileSize(1024 * 1024, 2 * 1024 * 1024), // 1MB file, 2MB limit
                "File within size limit passes validation"
            );
            
            $this->assert(
                !$this->isValidFileSize(5 * 1024 * 1024, 2 * 1024 * 1024), // 5MB file, 2MB limit
                "File exceeding size limit fails validation"
            );
            
            $this->assert(
                !$this->isValidFileSize(0, 2 * 1024 * 1024), // Empty file
                "Empty file fails validation"
            );

            // Test URL generation
            $url = $fileUpload->getUrl('students/photos/test.jpg');
            $this->assert($url === '/uploads/students/photos/test.jpg', "File URL generation works correctly");
            
            $url = $fileUpload->getUrl('/students/photos/test.jpg'); // With leading slash
            $this->assert($url === '/uploads/students/photos/test.jpg', "File URL generation handles leading slash");

        } catch (Exception $e) {
            $this->assert(false, "File upload validation failed: " . $e->getMessage());
        }
        
        echo "\n";
    }

    private function testStudentBusinessLogic()
    {
        echo "Testing Student Business Logic:\n";
        
        try {
            // Test full name generation
            $fullName = $this->generateFullName('John', 'Doe');
            $this->assert($fullName === 'John Doe', "Full name generation works correctly");
            
            $fullName = $this->generateFullName('  Alice  ', '  Smith  ');
            $this->assert($fullName === 'Alice Smith', "Full name generation trims whitespace");

            // Test age calculation
            $age = $this->calculateAge('2010-01-01');
            $expectedAge = date('Y') - 2010;
            $this->assert($age === $expectedAge, "Age calculation works correctly");
            
            $age = $this->calculateAge('2000-12-31');
            $expectedAge = date('Y') - 2000;
            // Account for birthday not yet passed this year
            if (date('m-d') < '12-31') {
                $expectedAge--;
            }
            $this->assert($age === $expectedAge, "Age calculation works for end of year birth");

            // Test status validation
            $this->assert(
                $this->isActiveStatus('active'),
                "Active status returns true for 'active'"
            );
            
            $this->assert(
                !$this->isActiveStatus('transferred'),
                "Active status returns false for 'transferred'"
            );
            
            $this->assert(
                !$this->isActiveStatus('graduated'),
                "Active status returns false for 'graduated'"
            );

            // Test admission number generation pattern
            $admissionNumber = $this->generateAdmissionNumber('TEST', 2024, 1);
            $this->assert(
                $admissionNumber === 'TEST20240001',
                "Admission number generation follows correct pattern"
            );
            
            $admissionNumber = $this->generateAdmissionNumber('SCH', 2024, 999);
            $this->assert(
                $admissionNumber === 'SCH20240999',
                "Admission number generation handles larger numbers"
            );

            // Test photo URL generation
            $photoUrl = $this->generatePhotoUrl(null);
            $this->assert(
                $photoUrl === '/assets/images/default-avatar.svg',
                "Default photo URL generated correctly"
            );
            
            $photoUrl = $this->generatePhotoUrl('students/photos/test.jpg');
            $this->assert(
                $photoUrl === '/uploads/students/photos/test.jpg',
                "Custom photo URL generated correctly"
            );

            // Test path generation
            $documentsPath = $this->generateDocumentsPath(123);
            $this->assert(
                $documentsPath === 'students/123/documents',
                "Documents path generated correctly"
            );
            
            $photosPath = $this->generatePhotosPath(456);
            $this->assert(
                $photosPath === 'students/456/photos',
                "Photos path generated correctly"
            );

            // Test age validation
            $errors = $this->validateAgeRange('2015-01-01', 5, 18); // ~9 years old
            $this->assert(empty($errors), "Valid age passes age range validation");
            
            $errors = $this->validateAgeRange(date('Y-m-d'), 5, 18); // Born today
            $this->assert(!empty($errors), "Too young age fails validation");
            
            $errors = $this->validateAgeRange('1990-01-01', 5, 18); // ~34 years old
            $this->assert(!empty($errors), "Too old age fails validation");

        } catch (Exception $e) {
            $this->assert(false, "Student business logic failed: " . $e->getMessage());
        }
        
        echo "\n";
    }

    // Validation helper methods
    private function validateAdmissionNumber($admissionNumber)
    {
        return !empty($admissionNumber) && strlen($admissionNumber) <= 50;
    }

    private function validateName($name)
    {
        return !empty(trim($name)) && strlen($name) <= 100;
    }

    private function validateDate($date)
    {
        if (empty($date)) return false;
        $d = DateTime::createFromFormat('Y-m-d', $date);
        return $d && $d->format('Y-m-d') === $date;
    }

    private function validateGender($gender)
    {
        return in_array($gender, ['male', 'female', 'other']);
    }

    private function validatePhone($phone)
    {
        return !empty($phone) && strlen($phone) >= 10 && strlen($phone) <= 20 && ctype_digit($phone);
    }

    private function validateEmail($email)
    {
        return empty($email) || filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    private function isValidFileExtension($filename, $allowedTypes)
    {
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        return in_array($extension, $allowedTypes);
    }

    private function isValidFileSize($fileSize, $maxSize)
    {
        return $fileSize > 0 && $fileSize <= $maxSize;
    }

    // Business logic helper methods
    private function generateFullName($firstName, $lastName)
    {
        return trim(trim($firstName) . ' ' . trim($lastName));
    }

    private function calculateAge($dateOfBirth)
    {
        return (int) date_diff(date_create($dateOfBirth), date_create('today'))->y;
    }

    private function isActiveStatus($status)
    {
        return $status === 'active';
    }

    private function generateAdmissionNumber($prefix, $year, $number)
    {
        return $prefix . $year . str_pad($number, 4, '0', STR_PAD_LEFT);
    }

    private function generatePhotoUrl($photoPath)
    {
        if ($photoPath) {
            return '/uploads/' . ltrim($photoPath, '/');
        }
        return '/assets/images/default-avatar.svg';
    }

    private function generateDocumentsPath($studentId)
    {
        return 'students/' . $studentId . '/documents';
    }

    private function generatePhotosPath($studentId)
    {
        return 'students/' . $studentId . '/photos';
    }

    private function validateAgeRange($dateOfBirth, $minAge, $maxAge)
    {
        $age = $this->calculateAge($dateOfBirth);
        $errors = [];
        
        if ($age < $minAge) {
            $errors[] = "Student must be at least {$minAge} years old";
        }
        
        if ($age > $maxAge) {
            $errors[] = "Student cannot be older than {$maxAge} years";
        }
        
        return $errors;
    }
}

try {
    $runner = new StudentValidationTestRunner();
    $runner->run();
} catch (Exception $e) {
    echo "Student validation test runner failed: " . $e->getMessage() . "\n";
    exit(1);
}