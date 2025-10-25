<?php

use PHPUnit\Framework\TestCase;
use App\Core\Auth;
use App\Core\SessionManager;
use App\Models\User;

/**
 * Authentication System Tests
 * Tests user authentication, session management, and security features
 */
class AuthTest extends TestCase
{
    private $auth;
    private $sessionManager;
    private $testUser;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create test session manager
        $this->sessionManager = new SessionManager([
            'name' => 'TEST_SESSION',
            'secure' => false
        ]);
        
        // Create auth instance
        $this->auth = new Auth($this->sessionManager);
        
        // Create test user data
        $this->testUser = new User();
        $this->testUser->id = 1;
        $this->testUser->username = 'testuser';
        $this->testUser->email = 'test@example.com';
        $this->testUser->role = 'admin';
        $this->testUser->school_id = 1;
        $this->testUser->is_active = true;
        $this->testUser->failed_login_attempts = 0;
        $this->testUser->locked_until = null;
        $this->testUser->setPassword('TestPassword123');
    }

    protected function tearDown(): void
    {
        // Clean up session
        if ($this->sessionManager->isActive()) {
            $this->sessionManager->destroy();
        }
        parent::tearDown();
    }

    /**
     * Test password hashing and verification
     */
    public function testPasswordHashingAndVerification(): void
    {
        $password = 'TestPassword123';
        $user = new User();
        
        // Test password hashing
        $user->setPassword($password);
        $this->assertNotEmpty($user->password_hash);
        $this->assertNotEquals($password, $user->password_hash);
        
        // Test password verification
        $this->assertTrue($user->verifyPassword($password));
        $this->assertFalse($user->verifyPassword('WrongPassword'));
    }

    /**
     * Test user authentication with valid credentials
     */
    public function testSuccessfulAuthentication(): void
    {
        // Mock User::findByEmail to return our test user
        $this->mockUserFind();
        
        $result = $this->auth->attempt('test@example.com', 'TestPassword123');
        
        $this->assertTrue($result);
        $this->assertTrue($this->auth->check());
        $this->assertNotNull($this->auth->user());
        $this->assertEquals('testuser', $this->auth->user()->username);
    }

    /**
     * Test authentication with invalid credentials
     */
    public function testFailedAuthentication(): void
    {
        // Mock User::findByEmail to return our test user
        $this->mockUserFind();
        
        $result = $this->auth->attempt('test@example.com', 'WrongPassword');
        
        $this->assertFalse($result);
        $this->assertFalse($this->auth->check());
        $this->assertNull($this->auth->user());
    }

    /**
     * Test authentication with non-existent user
     */
    public function testAuthenticationWithNonExistentUser(): void
    {
        $result = $this->auth->attempt('nonexistent@example.com', 'password');
        
        $this->assertFalse($result);
        $this->assertFalse($this->auth->check());
    }

    /**
     * Test account lockout after failed attempts
     */
    public function testAccountLockout(): void
    {
        $user = new User();
        $user->failed_login_attempts = 0;
        
        // Record multiple failed attempts
        for ($i = 0; $i < 5; $i++) {
            $user->recordFailedLogin();
        }
        
        $this->assertTrue($user->isLocked());
        $this->assertEquals(5, $user->failed_login_attempts);
        $this->assertNotNull($user->locked_until);
    }

    /**
     * Test account unlock
     */
    public function testAccountUnlock(): void
    {
        $user = new User();
        $user->failed_login_attempts = 5;
        $user->locked_until = date('Y-m-d H:i:s', time() + 1800); // 30 minutes
        
        $this->assertTrue($user->isLocked());
        
        $user->unlockAccount();
        
        $this->assertFalse($user->isLocked());
        $this->assertEquals(0, $user->failed_login_attempts);
        $this->assertNull($user->locked_until);
    }

    /**
     * Test successful login recording
     */
    public function testSuccessfulLoginRecording(): void
    {
        $user = new User();
        $user->failed_login_attempts = 3;
        $user->locked_until = date('Y-m-d H:i:s', time() + 1800);
        
        $user->recordSuccessfulLogin();
        
        $this->assertEquals(0, $user->failed_login_attempts);
        $this->assertNull($user->locked_until);
        $this->assertNotNull($user->last_login);
    }

    /**
     * Test user logout
     */
    public function testUserLogout(): void
    {
        // Login first
        $this->auth->login($this->testUser);
        $this->assertTrue($this->auth->check());
        
        // Logout
        $this->auth->logout();
        $this->assertFalse($this->auth->check());
        $this->assertNull($this->auth->user());
    }

    /**
     * Test role checking methods
     */
    public function testRoleChecking(): void
    {
        $this->auth->login($this->testUser);
        
        $this->assertTrue($this->auth->hasRole('admin'));
        $this->assertTrue($this->auth->isAdmin());
        $this->assertFalse($this->auth->isTeacher());
        $this->assertFalse($this->auth->isParent());
        $this->assertFalse($this->auth->isStudent());
    }

    /**
     * Test password validation
     */
    public function testPasswordValidation(): void
    {
        // Test weak password
        $errors = $this->auth->validatePassword('weak');
        $this->assertNotEmpty($errors);
        $this->assertContains('Password must be at least 8 characters long', $errors);
        
        // Test password without uppercase
        $errors = $this->auth->validatePassword('password123');
        $this->assertContains('Password must contain at least one uppercase letter', $errors);
        
        // Test password without lowercase
        $errors = $this->auth->validatePassword('PASSWORD123');
        $this->assertContains('Password must contain at least one lowercase letter', $errors);
        
        // Test password without numbers
        $errors = $this->auth->validatePassword('Password');
        $this->assertContains('Password must contain at least one number', $errors);
        
        // Test strong password
        $errors = $this->auth->validatePassword('StrongPassword123');
        $this->assertEmpty($errors);
    }

    /**
     * Test password change functionality
     */
    public function testPasswordChange(): void
    {
        $this->auth->login($this->testUser);
        
        // Test with correct current password
        $result = $this->auth->changePassword('TestPassword123', 'NewPassword123');
        $this->assertTrue($result);
        
        // Verify new password works
        $this->assertTrue($this->testUser->verifyPassword('NewPassword123'));
        $this->assertFalse($this->testUser->verifyPassword('TestPassword123'));
    }

    /**
     * Test password change with wrong current password
     */
    public function testPasswordChangeWithWrongCurrentPassword(): void
    {
        $this->auth->login($this->testUser);
        
        $result = $this->auth->changePassword('WrongPassword', 'NewPassword123');
        $this->assertFalse($result);
        
        // Verify original password still works
        $this->assertTrue($this->testUser->verifyPassword('TestPassword123'));
    }

    /**
     * Test password reset token generation
     */
    public function testPasswordResetTokenGeneration(): void
    {
        // Mock User::findByEmail
        $this->mockUserFind();
        
        $token = $this->auth->generatePasswordResetToken('test@example.com');
        
        $this->assertNotNull($token);
        $this->assertNotEmpty($token);
        $this->assertEquals(64, strlen($token)); // 32 bytes = 64 hex chars
    }

    /**
     * Test password reset with valid token
     */
    public function testPasswordResetWithValidToken(): void
    {
        // Set up user with reset token
        $token = bin2hex(random_bytes(32));
        $hashedToken = hash('sha256', $token);
        
        $this->testUser->password_reset_token = $hashedToken;
        $this->testUser->password_reset_expires = date('Y-m-d H:i:s', time() + 3600);
        
        // Mock User::where to return our test user
        $this->mockUserWhere();
        
        $result = $this->auth->resetPassword($token, 'NewPassword123');
        
        $this->assertTrue($result);
        $this->assertTrue($this->testUser->verifyPassword('NewPassword123'));
        $this->assertNull($this->testUser->password_reset_token);
        $this->assertNull($this->testUser->password_reset_expires);
    }

    /**
     * Test password reset with expired token
     */
    public function testPasswordResetWithExpiredToken(): void
    {
        $token = bin2hex(random_bytes(32));
        $hashedToken = hash('sha256', $token);
        
        $this->testUser->password_reset_token = $hashedToken;
        $this->testUser->password_reset_expires = date('Y-m-d H:i:s', time() - 3600); // Expired
        
        $result = $this->auth->resetPassword($token, 'NewPassword123');
        
        $this->assertFalse($result);
    }

    /**
     * Test session management
     */
    public function testSessionManagement(): void
    {
        $this->auth->login($this->testUser);
        
        // Check session data
        $this->assertEquals(1, $this->sessionManager->get('user_id'));
        $this->assertEquals('admin', $this->sessionManager->get('user_role'));
        $this->assertEquals(1, $this->sessionManager->get('school_id'));
        $this->assertNotNull($this->sessionManager->get('login_time'));
    }

    /**
     * Test guest status
     */
    public function testGuestStatus(): void
    {
        $this->assertTrue($this->auth->guest());
        $this->assertFalse($this->auth->check());
        
        $this->auth->login($this->testUser);
        
        $this->assertFalse($this->auth->guest());
        $this->assertTrue($this->auth->check());
    }

    /**
     * Mock User::findByEmail method
     */
    private function mockUserFind(): void
    {
        // In a real test environment, you would use proper mocking
        // For this example, we'll assume the User model has been modified
        // to support dependency injection or test doubles
    }

    /**
     * Mock User::where method
     */
    private function mockUserWhere(): void
    {
        // In a real test environment, you would use proper mocking
        // For this example, we'll assume the User model has been modified
        // to support dependency injection or test doubles
    }
}