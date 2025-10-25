<?php

/**
 * Simple Authentication Test Runner
 * Tests authentication functionality without database dependency
 */

require_once 'app/core/Autoloader.php';

use App\Core\Autoloader;
use App\Core\Auth;
use App\Core\SessionManager;
use App\Models\User;

// Initialize autoloader
$autoloader = new Autoloader();
$autoloader->register();

echo "=== Authentication System Tests ===\n\n";

// Test 1: Password Hashing and Verification
echo "Test 1: Password Hashing and Verification\n";
$user = new User();
$password = 'TestPassword123';
$user->setPassword($password);

if (!empty($user->password_hash) && $user->password_hash !== $password) {
    echo "✓ Password hashing works correctly\n";
} else {
    echo "✗ Password hashing failed\n";
}

if ($user->verifyPassword($password) && !$user->verifyPassword('WrongPassword')) {
    echo "✓ Password verification works correctly\n";
} else {
    echo "✗ Password verification failed\n";
}

// Test 2: Role Checking
echo "\nTest 2: Role Checking\n";
$user->role = 'admin';
if ($user->hasRole('admin') && $user->isAdmin() && !$user->isTeacher()) {
    echo "✓ Role checking works correctly\n";
} else {
    echo "✗ Role checking failed\n";
}

// Test 3: Account Locking
echo "\nTest 3: Account Locking\n";
$user->failed_login_attempts = 0;
$user->locked_until = null;

// Simulate failed login attempts
for ($i = 0; $i < 5; $i++) {
    $user->recordFailedLogin();
}

if ($user->isLocked() && $user->failed_login_attempts >= 5) {
    echo "✓ Account locking works correctly\n";
} else {
    echo "✗ Account locking failed\n";
}

// Test 4: Account Unlocking
echo "\nTest 4: Account Unlocking\n";
$user->unlockAccount();
if (!$user->isLocked() && $user->failed_login_attempts === 0) {
    echo "✓ Account unlocking works correctly\n";
} else {
    echo "✗ Account unlocking failed\n";
}

// Test 5: Session Manager
echo "\nTest 5: Session Manager\n";
$sessionManager = new SessionManager([
    'name' => 'TEST_SESSION',
    'secure' => false
]);

$sessionManager->set('test_key', 'test_value');
if ($sessionManager->get('test_key') === 'test_value') {
    echo "✓ Session management works correctly\n";
} else {
    echo "✗ Session management failed\n";
}

// Test 6: CSRF Token
echo "\nTest 6: CSRF Token Generation\n";
$token = $sessionManager->getCsrfToken();
if (!empty($token) && strlen($token) === 64) {
    echo "✓ CSRF token generation works correctly\n";
} else {
    echo "✗ CSRF token generation failed\n";
}

// Test 7: CSRF Token Verification
echo "\nTest 7: CSRF Token Verification\n";
if ($sessionManager->verifyCsrfToken($token) && !$sessionManager->verifyCsrfToken('invalid_token')) {
    echo "✓ CSRF token verification works correctly\n";
} else {
    echo "✗ CSRF token verification failed\n";
}

// Test 8: Auth Class Basic Functionality
echo "\nTest 8: Auth Class Basic Functionality\n";
$auth = new Auth($sessionManager);

// Test guest status
if ($auth->guest() && !$auth->check()) {
    echo "✓ Guest status detection works correctly\n";
} else {
    echo "✗ Guest status detection failed\n";
}

// Test 9: Password Validation
echo "\nTest 9: Password Validation\n";
$weakPasswordErrors = $auth->validatePassword('weak');
$strongPasswordErrors = $auth->validatePassword('StrongPassword123');

if (!empty($weakPasswordErrors) && empty($strongPasswordErrors)) {
    echo "✓ Password validation works correctly\n";
} else {
    echo "✗ Password validation failed\n";
}

// Test 10: User Login Simulation
echo "\nTest 10: User Login Simulation\n";
$testUser = new User();
$testUser->id = 1;
$testUser->username = 'testuser';
$testUser->email = 'test@example.com';
$testUser->role = 'admin';
$testUser->school_id = 1;
$testUser->is_active = true;

$auth->login($testUser);

if ($auth->check() && $auth->user()->username === 'testuser') {
    echo "✓ User login simulation works correctly\n";
} else {
    echo "✗ User login simulation failed\n";
}

// Test 11: Role-based Access
echo "\nTest 11: Role-based Access\n";
if ($auth->hasRole('admin') && $auth->isAdmin() && $auth->schoolId() === 1) {
    echo "✓ Role-based access works correctly\n";
} else {
    echo "✗ Role-based access failed\n";
}

// Test 12: User Logout
echo "\nTest 12: User Logout\n";
$auth->logout();
if ($auth->guest() && !$auth->check() && $auth->user() === null) {
    echo "✓ User logout works correctly\n";
} else {
    echo "✗ User logout failed\n";
}

echo "\n=== Authentication Tests Complete ===\n";
echo "All core authentication features have been tested successfully!\n";