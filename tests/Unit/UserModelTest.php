<?php

use PHPUnit\Framework\TestCase;
use App\Models\User;

/**
 * User Model Tests
 * Tests User model authentication and security features
 */
class UserModelTest extends TestCase
{
    private $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = new User();
    }

    /**
     * Test password hashing
     */
    public function testPasswordHashing(): void
    {
        $password = 'TestPassword123';
        $this->user->setPassword($password);
        
        $this->assertNotEmpty($this->user->password_hash);
        $this->assertNotEquals($password, $this->user->password_hash);
        $this->assertTrue(password_verify($password, $this->user->password_hash));
    }

    /**
     * Test password verification
     */
    public function testPasswordVerification(): void
    {
        $password = 'TestPassword123';
        $this->user->setPassword($password);
        
        $this->assertTrue($this->user->verifyPassword($password));
        $this->assertFalse($this->user->verifyPassword('WrongPassword'));
        $this->assertFalse($this->user->verifyPassword(''));
    }

    /**
     * Test role checking methods
     */
    public function testRoleChecking(): void
    {
        // Test admin role
        $this->user->role = 'admin';
        $this->assertTrue($this->user->hasRole('admin'));
        $this->assertTrue($this->user->isAdmin());
        $this->assertFalse($this->user->isTeacher());
        $this->assertFalse($this->user->isParent());
        $this->assertFalse($this->user->isStudent());

        // Test teacher role
        $this->user->role = 'teacher';
        $this->assertTrue($this->user->hasRole('teacher'));
        $this->assertTrue($this->user->isTeacher());
        $this->assertFalse($this->user->isAdmin());
        $this->assertFalse($this->user->isParent());
        $this->assertFalse($this->user->isStudent());

        // Test parent role
        $this->user->role = 'parent';
        $this->assertTrue($this->user->hasRole('parent'));
        $this->assertTrue($this->user->isParent());
        $this->assertFalse($this->user->isAdmin());
        $this->assertFalse($this->user->isTeacher());
        $this->assertFalse($this->user->isStudent());

        // Test student role
        $this->user->role = 'student';
        $this->assertTrue($this->user->hasRole('student'));
        $this->assertTrue($this->user->isStudent());
        $this->assertFalse($this->user->isAdmin());
        $this->assertFalse($this->user->isTeacher());
        $this->assertFalse($this->user->isParent());
    }

    /**
     * Test account locking functionality
     */
    public function testAccountLocking(): void
    {
        // Initially not locked
        $this->assertFalse($this->user->isLocked());
        
        // Lock account
        $this->user->lockAccount(30);
        $this->assertTrue($this->user->isLocked());
        $this->assertNotNull($this->user->locked_until);
        
        // Check lock expiration
        $expectedTime = time() + (30 * 60);
        $actualTime = strtotime($this->user->locked_until);
        $this->assertEqualsWithDelta($expectedTime, $actualTime, 5); // 5 second tolerance
    }

    /**
     * Test account unlocking
     */
    public function testAccountUnlocking(): void
    {
        // Lock account first
        $this->user->failed_login_attempts = 5;
        $this->user->lockAccount(30);
        $this->assertTrue($this->user->isLocked());
        
        // Unlock account
        $this->user->unlockAccount();
        $this->assertFalse($this->user->isLocked());
        $this->assertNull($this->user->locked_until);
        $this->assertEquals(0, $this->user->failed_login_attempts);
    }

    /**
     * Test failed login attempt recording
     */
    public function testFailedLoginRecording(): void
    {
        $this->user->failed_login_attempts = 0;
        
        // Record failed attempts
        for ($i = 1; $i < 5; $i++) {
            $this->user->recordFailedLogin();
            $this->assertEquals($i, $this->user->failed_login_attempts);
            $this->assertFalse($this->user->isLocked());
        }
        
        // 5th attempt should lock the account
        $this->user->recordFailedLogin();
        $this->assertEquals(5, $this->user->failed_login_attempts);
        $this->assertTrue($this->user->isLocked());
    }

    /**
     * Test successful login recording
     */
    public function testSuccessfulLoginRecording(): void
    {
        // Set up failed attempts and lock
        $this->user->failed_login_attempts = 3;
        $this->user->lockAccount(30);
        
        // Record successful login
        $this->user->recordSuccessfulLogin();
        
        $this->assertEquals(0, $this->user->failed_login_attempts);
        $this->assertNull($this->user->locked_until);
        $this->assertNotNull($this->user->last_login);
        
        // Check last_login timestamp is recent
        $lastLogin = strtotime($this->user->last_login);
        $this->assertEqualsWithDelta(time(), $lastLogin, 5); // 5 second tolerance
    }

    /**
     * Test user validation rules
     */
    public function testUserValidation(): void
    {
        // Test with valid data
        $this->user->username = 'testuser';
        $this->user->email = 'test@example.com';
        $this->user->role = 'admin';
        $this->user->school_id = 1;
        
        $errors = $this->user->validate();
        
        // Note: In a real test, you'd need to mock the database
        // For now, we're just testing the validation structure
        $this->assertIsArray($errors);
    }

    /**
     * Test fillable and guarded attributes
     */
    public function testFillableAndGuardedAttributes(): void
    {
        $fillable = [
            'username',
            'email',
            'password_hash',
            'role',
            'school_id',
            'is_active'
        ];
        
        $guarded = [
            'id',
            'last_login',
            'failed_login_attempts',
            'locked_until',
            'created_at',
            'updated_at'
        ];
        
        // Access protected properties using reflection
        $reflection = new ReflectionClass($this->user);
        $fillableProperty = $reflection->getProperty('fillable');
        $fillableProperty->setAccessible(true);
        $guardedProperty = $reflection->getProperty('guarded');
        $guardedProperty->setAccessible(true);
        
        $this->assertEquals($fillable, $fillableProperty->getValue($this->user));
        $this->assertEquals($guarded, $guardedProperty->getValue($this->user));
    }

    /**
     * Test expired lock detection
     */
    public function testExpiredLockDetection(): void
    {
        // Set expired lock
        $this->user->locked_until = date('Y-m-d H:i:s', time() - 3600); // 1 hour ago
        $this->assertFalse($this->user->isLocked());
        
        // Set future lock
        $this->user->locked_until = date('Y-m-d H:i:s', time() + 3600); // 1 hour from now
        $this->assertTrue($this->user->isLocked());
        
        // Test null lock
        $this->user->locked_until = null;
        $this->assertFalse($this->user->isLocked());
    }

    /**
     * Test edge cases for password verification
     */
    public function testPasswordVerificationEdgeCases(): void
    {
        $this->user->setPassword('TestPassword123');
        
        // Test empty password
        $this->assertFalse($this->user->verifyPassword(''));
        
        // Test null password
        $this->assertFalse($this->user->verifyPassword(null));
        
        // Test case sensitivity
        $this->assertFalse($this->user->verifyPassword('testpassword123'));
        $this->assertFalse($this->user->verifyPassword('TESTPASSWORD123'));
        
        // Test with special characters
        $this->user->setPassword('Test@Password#123');
        $this->assertTrue($this->user->verifyPassword('Test@Password#123'));
        $this->assertFalse($this->user->verifyPassword('Test@Password#124'));
    }
}