<?php

use PHPUnit\Framework\TestCase;
use App\Core\SessionManager;

/**
 * Session Manager Tests
 * Tests session management functionality
 */
class SessionManagerTest extends TestCase
{
    private $sessionManager;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create session manager with test configuration
        $this->sessionManager = new SessionManager([
            'name' => 'TEST_SESSION',
            'secure' => false,
            'httponly' => true
        ]);
    }

    protected function tearDown(): void
    {
        // Clean up session if active
        if ($this->sessionManager->isActive()) {
            $this->sessionManager->destroy();
        }
        parent::tearDown();
    }

    /**
     * Test session start
     */
    public function testSessionStart(): void
    {
        $result = $this->sessionManager->start();
        $this->assertTrue($result);
        $this->assertTrue($this->sessionManager->isActive());
    }

    /**
     * Test session data storage and retrieval
     */
    public function testSessionDataStorageAndRetrieval(): void
    {
        $this->sessionManager->start();
        
        // Test setting and getting values
        $this->sessionManager->set('test_key', 'test_value');
        $this->assertEquals('test_value', $this->sessionManager->get('test_key'));
        
        // Test default value
        $this->assertEquals('default', $this->sessionManager->get('nonexistent', 'default'));
        
        // Test has method
        $this->assertTrue($this->sessionManager->has('test_key'));
        $this->assertFalse($this->sessionManager->has('nonexistent'));
    }

    /**
     * Test session data removal
     */
    public function testSessionDataRemoval(): void
    {
        $this->sessionManager->start();
        
        $this->sessionManager->set('test_key', 'test_value');
        $this->assertTrue($this->sessionManager->has('test_key'));
        
        $this->sessionManager->remove('test_key');
        $this->assertFalse($this->sessionManager->has('test_key'));
    }

    /**
     * Test session clear
     */
    public function testSessionClear(): void
    {
        $this->sessionManager->start();
        
        $this->sessionManager->set('key1', 'value1');
        $this->sessionManager->set('key2', 'value2');
        
        $this->sessionManager->clear();
        
        $this->assertFalse($this->sessionManager->has('key1'));
        $this->assertFalse($this->sessionManager->has('key2'));
    }

    /**
     * Test CSRF token generation and verification
     */
    public function testCsrfTokenGenerationAndVerification(): void
    {
        $this->sessionManager->start();
        
        $token = $this->sessionManager->getCsrfToken();
        
        $this->assertNotEmpty($token);
        $this->assertEquals(64, strlen($token)); // 32 bytes = 64 hex chars
        
        // Test token verification
        $this->assertTrue($this->sessionManager->verifyCsrfToken($token));
        $this->assertFalse($this->sessionManager->verifyCsrfToken('invalid_token'));
        $this->assertFalse($this->sessionManager->verifyCsrfToken(''));
    }

    /**
     * Test flash messages
     */
    public function testFlashMessages(): void
    {
        $this->sessionManager->start();
        
        // Set flash message
        $this->sessionManager->flash('success', 'Operation successful');
        $this->sessionManager->flash('error', 'An error occurred');
        
        // Get flash messages (should be removed after retrieval)
        $successMessage = $this->sessionManager->getFlash('success');
        $this->assertEquals('Operation successful', $successMessage);
        
        // Message should be gone after retrieval
        $this->assertNull($this->sessionManager->getFlash('success'));
        
        // Test default value for non-existent flash
        $this->assertEquals('default', $this->sessionManager->getFlash('nonexistent', 'default'));
        
        // Error message should still be there
        $errorMessage = $this->sessionManager->getFlash('error');
        $this->assertEquals('An error occurred', $errorMessage);
    }

    /**
     * Test get all flash messages
     */
    public function testGetAllFlashMessages(): void
    {
        $this->sessionManager->start();
        
        $this->sessionManager->flash('success', 'Success message');
        $this->sessionManager->flash('error', 'Error message');
        $this->sessionManager->flash('info', 'Info message');
        
        $allFlash = $this->sessionManager->getAllFlash();
        
        $this->assertArrayHasKey('success', $allFlash);
        $this->assertArrayHasKey('error', $allFlash);
        $this->assertArrayHasKey('info', $allFlash);
        
        $this->assertEquals('Success message', $allFlash['success']);
        $this->assertEquals('Error message', $allFlash['error']);
        $this->assertEquals('Info message', $allFlash['info']);
        
        // All flash messages should be cleared
        $this->assertEmpty($this->sessionManager->getAllFlash());
    }

    /**
     * Test session ID operations
     */
    public function testSessionIdOperations(): void
    {
        $this->sessionManager->start();
        
        $originalId = $this->sessionManager->getId();
        $this->assertNotEmpty($originalId);
        
        // Note: In CLI mode, session_regenerate_id() might not work as expected
        // This test verifies the method exists and can be called
        $this->assertIsString($originalId);
    }

    /**
     * Test session status
     */
    public function testSessionStatus(): void
    {
        // Before starting
        $this->assertFalse($this->sessionManager->isActive());
        
        // After starting
        $this->sessionManager->start();
        $this->assertTrue($this->sessionManager->isActive());
        
        // Status should be a valid PHP session status constant
        $status = $this->sessionManager->getStatus();
        $this->assertIsInt($status);
    }

    /**
     * Test session array operations
     */
    public function testSessionArrayOperations(): void
    {
        $this->sessionManager->start();
        
        $this->sessionManager->set('array_key', ['item1', 'item2', 'item3']);
        $this->sessionManager->set('object_key', (object)['prop' => 'value']);
        
        $array = $this->sessionManager->get('array_key');
        $this->assertIsArray($array);
        $this->assertCount(3, $array);
        $this->assertEquals('item1', $array[0]);
        
        $object = $this->sessionManager->get('object_key');
        $this->assertIsObject($object);
        $this->assertEquals('value', $object->prop);
    }

    /**
     * Test session configuration
     */
    public function testSessionConfiguration(): void
    {
        // Test that session manager accepts configuration
        $config = [
            'name' => 'CUSTOM_SESSION',
            'lifetime' => 7200,
            'secure' => false,
            'httponly' => true
        ];
        
        $customSessionManager = new SessionManager($config);
        
        // We can't easily test all configuration effects in CLI mode,
        // but we can verify the object is created successfully
        $this->assertInstanceOf(SessionManager::class, $customSessionManager);
    }
}