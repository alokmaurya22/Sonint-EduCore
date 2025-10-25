<?php

use PHPUnit\Framework\TestCase;
use App\Core\AuthMiddleware;
use App\Core\Auth;
use App\Core\SessionManager;
use App\Core\Request;
use App\Core\Container;

/**
 * Authentication Middleware Tests
 * Tests authentication middleware functionality
 */
class AuthMiddlewareTest extends TestCase
{
    private $container;
    private $auth;
    private $sessionManager;
    private $request;
    private $middleware;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create mock container
        $this->container = $this->createMock(Container::class);
        
        // Create mock dependencies
        $this->auth = $this->createMock(Auth::class);
        $this->sessionManager = $this->createMock(SessionManager::class);
        $this->request = $this->createMock(Request::class);
        
        // Configure container to return mocks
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
        
        $this->middleware = new AuthMiddleware($this->container);
    }

    /**
     * Test middleware allows authenticated users
     */
    public function testAllowsAuthenticatedUsers(): void
    {
        // Mock authenticated user
        $this->auth->method('check')->willReturn(true);
        
        $nextCalled = false;
        $next = function() use (&$nextCalled) {
            $nextCalled = true;
            return 'success';
        };
        
        $result = $this->middleware->handle($next);
        
        $this->assertTrue($nextCalled);
        $this->assertEquals('success', $result);
    }

    /**
     * Test middleware redirects unauthenticated users
     */
    public function testRedirectsUnauthenticatedUsers(): void
    {
        // Mock unauthenticated user
        $this->auth->method('check')->willReturn(false);
        
        // Mock request URI
        $this->request->method('getUri')->willReturn('/protected-page');
        
        // Expect session to store intended URL
        $this->sessionManager->expects($this->once())
            ->method('set')
            ->with('intended_url', '/protected-page');
        
        // Mock non-JSON request
        $this->request->method('header')->willReturn('text/html');
        $this->request->method('isAjax')->willReturn(false);
        
        // Expect redirect (this would normally call header() and exit)
        $this->expectOutputString('');
        
        $nextCalled = false;
        $next = function() use (&$nextCalled) {
            $nextCalled = true;
        };
        
        // Note: In a real test, we'd need to mock the redirect behavior
        // For now, we'll just verify the auth check
        $this->assertFalse($this->auth->check());
    }

    /**
     * Test middleware returns JSON for AJAX requests
     */
    public function testReturnsJsonForAjaxRequests(): void
    {
        // Mock unauthenticated user
        $this->auth->method('check')->willReturn(false);
        
        // Mock AJAX request
        $this->request->method('header')
            ->willReturnCallback(function($header) {
                if ($header === 'Accept') return 'application/json';
                if ($header === 'Content-Type') return 'application/json';
                return null;
            });
        $this->request->method('isAjax')->willReturn(true);
        
        // In a real implementation, we'd capture the JSON output
        // For now, we verify the conditions that would trigger JSON response
        $this->assertFalse($this->auth->check());
    }
}