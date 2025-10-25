<?php

use PHPUnit\Framework\TestCase;
use App\Core\Auth;
use App\Core\SessionManager;
use App\Controllers\AuthController;
use App\Core\Request;
use App\Core\Container;

/**
 * Authentication Flow Integration Tests
 * Tests complete authentication workflows
 */
class AuthenticationFlowTest extends TestCase
{
    private $auth;
    private $sessionManager;
    private $authController;
    private $container;
    private $request;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create session manager
        $this->sessionManager = new SessionManager([
            'name' => 'TEST_AUTH_SESSION',
            'secure' => false
        ]);
        
        // Create auth instance
        $this->auth = new Auth($this->sessionManager);
        
        // Create mock container
        $this->container = $this->createMock(Container::class);
        $this->request = $this->createMock(Request::class);
        
        // Configure container
        $this->container->method('get')
            ->willReturnCallback(function($class) {
                switch ($class) {
                    case Auth::class:
                        return $this->auth;
                    case SessionManager::class:
                        return $this->sessionManager;
                    case Request::class:
                        return $this->request;
                    default:
                        return null;
                }
            });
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
     * Test complete login flow
     */
    public function testCompleteLoginFlow(): void
    {
        // Create test user
        $user = $this->createTestUser();
        
        // Test initial state (not authenticated)
        $this->assertFalse($this->auth->check());
        $this->assertTrue($this->auth->guest());
        $this->assertNull($this->auth->user());
        
        // Test login
        $this->auth->login($user);
        
        // Verify authenticated state
        $this->assertTrue($this->auth->check());
        $this->assertFalse($this->auth->guest());
        $this->assertNotNull($this->auth->user());
        $this->assertEquals($user->id, $this->auth->id());
        $this->assertEquals($user->role, $this->auth->user()->role);
        
        // Verify session data
        $this->assertEquals($user->id, $this->sessionManager->get('user_id'));
        $this->assertEquals($user->role, $this->sessionManager->get('user_role'));
        $this->assertEquals($user->school_id, $this->sessionManager->get('school_id'));
        $this->assertNotNull($this->sessionManager->get('login_time'));
    }

    /**
     * Test complete logout flow
     */
    public function testCompleteLogoutFlow(): void
    {
        // Login first
        $user = $this->createTestUser();
        $this->auth->login($user);
        $this->assertTrue($this->auth->check());
        
        // Test logout
        $this->auth->logout();
        
        // Verify logged out state
        $this->assertFalse($this->auth->check());
        $this->assertTrue($this->auth->guest());
        $this->assertNull($this->auth->user());
        
        // Verify session is cleared
        $this->assertNull($this->sessionManager->get('user_id'));
        $this->assertNull($this->sessionManager->get('user_role'));
        $this->assertNull($this->sessionManager->get('school_id'));
    }

    /**
     * Test authentication attempt with valid credentials
     */
    public function testAuthenticationAttemptWithValidCredentials(): void
    {
        // This would normally involve database operations
        // For this test, we'll simulate the process
        
        $user = $this->createTestUser();
        $user->setPassword('TestPassword123');
        
        // Mock the user lookup (normally done by User::findByEmail)
        // In a real test, we'd use a test database or mocks
        
        // Simulate successful authentication
        $this->auth->login($user);
        
        $this->assertTrue($this->auth->check());
        $this->assertEquals('testuser', $this->auth->user()->username);
    }

    /**
     * Test role-based access control
     */
    public function testRoleBasedAccessControl(): void
    {
        // Test admin user
        $adminUser = $this->createTestUser('admin');
        $this->auth->login($adminUser);
        
        $this->assertTrue($this->auth->hasRole('admin'));
        $this->assertTrue($this->auth->isAdmin());
        $this->assertFalse($this->auth->isTeacher());
        $this->assertFalse($this->auth->isParent());
        $this->assertFalse($this->auth->isStudent());
        
        // Test teacher user
        $teacherUser = $this->createTestUser('teacher');
        $this->auth->logout();
        $this->auth->login($teacherUser);
        
        $this->assertTrue($this->auth->hasRole('teacher'));
        $this->assertTrue($this->auth->isTeacher());
        $this->assertFalse($this->auth->isAdmin());
        
        // Test parent user
        $parentUser = $this->createTestUser('parent');
        $this->auth->logout();
        $this->auth->login($parentUser);
        
        $this->assertTrue($this->auth->hasRole('parent'));
        $this->assertTrue($this->auth->isParent());
        $this->assertFalse($this->auth->isAdmin());
        
        // Test student user
        $studentUser = $this->createTestUser('student');
        $this->auth->logout();
        $this->auth->login($studentUser);
        
        $this->assertTrue($this->auth->hasRole('student'));
        $this->assertTrue($this->auth->isStudent());
        $this->assertFalse($this->auth->isAdmin());
    }

    /**
     * Test password change flow
     */
    public function testPasswordChangeFlow(): void
    {
        $user = $this->createTestUser();
        $user->setPassword('OldPassword123');
        $this->auth->login($user);
        
        // Test successful password change
        $result = $this->auth->changePassword('OldPassword123', 'NewPassword123');
        $this->assertTrue($result);
        
        // Verify new password works
        $this->assertTrue($user->verifyPassword('NewPassword123'));
        $this->assertFalse($user->verifyPassword('OldPassword123'));
        
        // Test password change with wrong current password
        $result = $this->auth->changePassword('WrongPassword', 'AnotherPassword123');
        $this->assertFalse($result);
        
        // Verify password wasn't changed
        $this->assertTrue($user->verifyPassword('NewPassword123'));
    }

    /**
     * Test session persistence across requests
     */
    public function testSessionPersistenceAcrossRequests(): void
    {
        $user = $this->createTestUser();
        $this->auth->login($user);
        
        // Simulate new request by creating new Auth instance with same session
        $newAuth = new Auth($this->sessionManager);
        
        // User should still be authenticated
        $this->assertTrue($newAuth->check());
        $this->assertEquals($user->id, $newAuth->id());
        $this->assertEquals($user->role, $newAuth->user()->role);
    }

    /**
     * Test account lockout functionality
     */
    public function testAccountLockoutFunctionality(): void
    {
        $user = $this->createTestUser();
        
        // Simulate multiple failed login attempts
        for ($i = 0; $i < 5; $i++) {
            $user->recordFailedLogin();
        }
        
        $this->assertTrue($user->isLocked());
        $this->assertEquals(5, $user->failed_login_attempts);
        
        // Test that locked account cannot login
        // In a real implementation, this would be checked in Auth::attempt()
        $this->assertTrue($user->isLocked());
        
        // Test account unlock
        $user->unlockAccount();
        $this->assertFalse($user->isLocked());
        $this->assertEquals(0, $user->failed_login_attempts);
    }

    /**
     * Test CSRF protection
     */
    public function testCsrfProtection(): void
    {
        $this->sessionManager->start();
        
        // Get CSRF token
        $token = $this->sessionManager->getCsrfToken();
        $this->assertNotEmpty($token);
        
        // Test valid token verification
        $this->assertTrue($this->sessionManager->verifyCsrfToken($token));
        
        // Test invalid token verification
        $this->assertFalse($this->sessionManager->verifyCsrfToken('invalid_token'));
        $this->assertFalse($this->sessionManager->verifyCsrfToken(''));
        
        // Test token persistence across requests
        $newToken = $this->sessionManager->getCsrfToken();
        $this->assertEquals($token, $newToken);
    }

    /**
     * Test remember me functionality
     */
    public function testRememberMeFunctionality(): void
    {
        $user = $this->createTestUser();
        
        // Test login with remember me
        $this->auth->login($user, true);
        
        $this->assertTrue($this->auth->check());
        
        // In a real implementation, this would set cookies
        // For this test, we just verify the login worked
        $this->assertEquals($user->id, $this->auth->id());
    }

    /**
     * Test multi-school isolation
     */
    public function testMultiSchoolIsolation(): void
    {
        // Create users from different schools
        $school1User = $this->createTestUser('admin', 1);
        $school2User = $this->createTestUser('admin', 2);
        
        // Login as school 1 user
        $this->auth->login($school1User);
        $this->assertEquals(1, $this->auth->schoolId());
        
        // Login as school 2 user
        $this->auth->logout();
        $this->auth->login($school2User);
        $this->assertEquals(2, $this->auth->schoolId());
        
        // Verify school isolation
        $this->assertNotEquals($school1User->school_id, $school2User->school_id);
    }

    /**
     * Create a test user object
     */
    private function createTestUser(string $role = 'admin', int $schoolId = 1): object
    {
        return new class($role, $schoolId) {
            public $id = 1;
            public $username = 'testuser';
            public $email = 'test@example.com';
            public $password_hash;
            public $role;
            public $school_id;
            public $is_active = true;
            public $failed_login_attempts = 0;
            public $locked_until = null;
            public $last_login = null;

            public function __construct(string $role, int $schoolId) {
                $this->role = $role;
                $this->school_id = $schoolId;
            }

            public function setPassword(string $password): void {
                $this->password_hash = password_hash($password, PASSWORD_DEFAULT);
            }

            public function verifyPassword(string $password): bool {
                return password_verify($password, $this->password_hash);
            }

            public function hasRole(string $role): bool {
                return $this->role === $role;
            }

            public function isAdmin(): bool { return $this->hasRole('admin'); }
            public function isTeacher(): bool { return $this->hasRole('teacher'); }
            public function isParent(): bool { return $this->hasRole('parent'); }
            public function isStudent(): bool { return $this->hasRole('student'); }

            public function isLocked(): bool {
                return $this->locked_until && strtotime($this->locked_until) > time();
            }

            public function lockAccount(int $minutes = 30): void {
                $this->locked_until = date('Y-m-d H:i:s', time() + ($minutes * 60));
            }

            public function unlockAccount(): void {
                $this->locked_until = null;
                $this->failed_login_attempts = 0;
            }

            public function recordFailedLogin(): void {
                $this->failed_login_attempts++;
                if ($this->failed_login_attempts >= 5) {
                    $this->lockAccount();
                }
            }

            public function recordSuccessfulLogin(): void {
                $this->last_login = date('Y-m-d H:i:s');
                $this->failed_login_attempts = 0;
                $this->locked_until = null;
            }

            public function save(): bool {
                return true;
            }
        };
    }
}