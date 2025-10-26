<?php

namespace App\Core;

/**
 * Session Manager
 * Handles secure session management with database storage option
 */
class SessionManager
{
    private $started = false;
    private $config;

    public function __construct(array $config = [])
    {
        $this->config = array_merge([
            'name' => 'EDUCORE_SESSION',
            'lifetime' => 86400, // 24 hours
            'path' => '/',
            'domain' => '',
            'secure' => isset($_SERVER['HTTPS']),
            'httponly' => true,
            'samesite' => 'Lax'
        ], $config);

        $this->configure();
    }

    /**
     * Configure session settings
     */
    private function configure(): void
    {
        // Only configure if session is not already active
        if (session_status() === PHP_SESSION_NONE) {
            // Set session configuration first
            ini_set('session.gc_maxlifetime', $this->config['lifetime']);
            ini_set('session.cookie_lifetime', $this->config['lifetime']);
            ini_set('session.use_strict_mode', 1);
            
            // Set session name
            session_name($this->config['name']);
            
            // Configure session cookie parameters
            session_set_cookie_params([
                'lifetime' => $this->config['lifetime'],
                'path' => $this->config['path'],
                'domain' => $this->config['domain'],
                'secure' => $this->config['secure'],
                'httponly' => $this->config['httponly'],
                'samesite' => $this->config['samesite']
            ]);
        }
        ini_set('session.use_cookies', 1);
        ini_set('session.use_only_cookies', 1);
    }

    /**
     * Start the session
     */
    public function start(): bool
    {
        if ($this->started) {
            return true;
        }

        if (session_status() === PHP_SESSION_NONE) {
            $result = session_start();
            $this->started = $result;
            
            // Initialize CSRF token if not exists
            if (!isset($_SESSION['_csrf_token'])) {
                $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
            }
            
            return $result;
        }

        $this->started = true;
        return true;
    }

    /**
     * Get session value
     */
    public function get(string $key, $default = null)
    {
        $this->start();
        return $_SESSION[$key] ?? $default;
    }

    /**
     * Set session value
     */
    public function set(string $key, $value): void
    {
        $this->start();
        $_SESSION[$key] = $value;
    }

    /**
     * Check if session key exists
     */
    public function has(string $key): bool
    {
        $this->start();
        return isset($_SESSION[$key]);
    }

    /**
     * Remove session key
     */
    public function remove(string $key): void
    {
        $this->start();
        unset($_SESSION[$key]);
    }

    /**
     * Get all session data
     */
    public function all(): array
    {
        $this->start();
        return $_SESSION;
    }

    /**
     * Clear all session data
     */
    public function clear(): void
    {
        $this->start();
        $_SESSION = [];
    }

    /**
     * Regenerate session ID
     */
    public function regenerate(bool $deleteOld = true): bool
    {
        $this->start();
        return session_regenerate_id($deleteOld);
    }

    /**
     * Destroy the session
     */
    public function destroy(): bool
    {
        $this->start();
        
        // Clear session data
        $_SESSION = [];
        
        // Delete session cookie
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        
        // Destroy session
        $result = session_destroy();
        $this->started = false;
        
        return $result;
    }

    /**
     * Get session ID
     */
    public function getId(): string
    {
        $this->start();
        return session_id();
    }

    /**
     * Set session ID
     */
    public function setId(string $id): void
    {
        if ($this->started) {
            throw new \RuntimeException('Cannot set session ID after session has started');
        }
        session_id($id);
    }

    /**
     * Get CSRF token
     */
    public function getCsrfToken(): string
    {
        $this->start();
        return $_SESSION['_csrf_token'] ?? '';
    }

    /**
     * Verify CSRF token
     */
    public function verifyCsrfToken(string $token): bool
    {
        $sessionToken = $this->getCsrfToken();
        return $sessionToken && hash_equals($sessionToken, $token);
    }

    /**
     * Flash data for next request
     */
    public function flash(string $key, $value): void
    {
        $this->start();
        $_SESSION['_flash'][$key] = $value;
    }

    /**
     * Get flash data
     */
    public function getFlash(string $key, $default = null)
    {
        $this->start();
        $value = $_SESSION['_flash'][$key] ?? $default;
        unset($_SESSION['_flash'][$key]);
        return $value;
    }

    /**
     * Get all flash data
     */
    public function getAllFlash(): array
    {
        $this->start();
        $flash = $_SESSION['_flash'] ?? [];
        $_SESSION['_flash'] = [];
        return $flash;
    }

    /**
     * Keep flash data for another request
     */
    public function keepFlash(array $keys = []): void
    {
        $this->start();
        if (empty($keys)) {
            // Keep all flash data
            return;
        }
        
        foreach ($keys as $key) {
            if (isset($_SESSION['_flash'][$key])) {
                $this->flash($key, $_SESSION['_flash'][$key]);
            }
        }
    }

    /**
     * Check if session is active
     */
    public function isActive(): bool
    {
        return $this->started && session_status() === PHP_SESSION_ACTIVE;
    }

    /**
     * Get session status
     */
    public function getStatus(): int
    {
        return session_status();
    }

    /**
     * Save session data
     */
    public function save(): void
    {
        if ($this->started) {
            session_write_close();
            $this->started = false;
        }
    }
}