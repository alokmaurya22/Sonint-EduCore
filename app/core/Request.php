<?php

namespace App\Core;

use Exception;

/**
 * Request class for handling HTTP requests
 * Provides input validation, sanitization, and request information
 */
class Request
{
    private $input;
    private $files;
    private $server;
    private $headers;
    private $school;

    public function __construct()
    {
        $this->input = array_merge($_GET, $_POST);
        $this->files = $_FILES;
        $this->server = $_SERVER;
        $this->headers = $this->getAllHeaders();
        
        // Handle JSON input
        if ($this->isJson()) {
            $jsonInput = json_decode(file_get_contents('php://input'), true);
            if ($jsonInput) {
                $this->input = array_merge($this->input, $jsonInput);
            }
        }
    }

    /**
     * Get input value
     */
    public function input(string $key = null, $default = null)
    {
        if ($key === null) {
            return $this->input;
        }
        
        return $this->input[$key] ?? $default;
    }

    /**
     * Get POST data
     */
    public function post(string $key = null, $default = null)
    {
        if ($key === null) {
            return $_POST;
        }
        
        return $_POST[$key] ?? $default;
    }

    /**
     * Get GET data
     */
    public function get(string $key = null, $default = null)
    {
        if ($key === null) {
            return $_GET;
        }
        
        return $_GET[$key] ?? $default;
    }

    /**
     * Get all input
     */
    public function all(): array
    {
        return $this->input;
    }

    /**
     * Check if input exists
     */
    public function has(string $key): bool
    {
        return isset($this->input[$key]);
    }

    /**
     * Get only specified keys
     */
    public function only(array $keys): array
    {
        return array_intersect_key($this->input, array_flip($keys));
    }

    /**
     * Get all except specified keys
     */
    public function except(array $keys): array
    {
        return array_diff_key($this->input, array_flip($keys));
    }

    /**
     * Get uploaded file
     */
    public function file(string $key): ?array
    {
        return $this->files[$key] ?? null;
    }

    /**
     * Check if file was uploaded
     */
    public function hasFile(string $key): bool
    {
        return isset($this->files[$key]) && $this->files[$key]['error'] === UPLOAD_ERR_OK;
    }

    /**
     * Get request method
     */
    public function method(): string
    {
        return strtoupper($this->server['REQUEST_METHOD'] ?? 'GET');
    }

    /**
     * Check if request is POST
     */
    public function isPost(): bool
    {
        return $this->method() === 'POST';
    }

    /**
     * Check if request is GET
     */
    public function isGet(): bool
    {
        return $this->method() === 'GET';
    }

    /**
     * Check if request is AJAX
     */
    public function isAjax(): bool
    {
        return isset($this->headers['X-Requested-With']) && 
               $this->headers['X-Requested-With'] === 'XMLHttpRequest';
    }

    /**
     * Check if request expects JSON
     */
    public function expectsJson(): bool
    {
        return $this->isAjax() || 
               strpos($this->header('Accept', ''), 'application/json') !== false;
    }

    /**
     * Check if request is JSON
     */
    public function isJson(): bool
    {
        return strpos($this->header('Content-Type', ''), 'application/json') !== false;
    }

    /**
     * Get request header
     */
    public function header(string $key, $default = null)
    {
        return $this->headers[$key] ?? $default;
    }

    /**
     * Get all headers
     */
    private function getAllHeaders(): array
    {
        $headers = [];
        
        foreach ($this->server as $key => $value) {
            if (strpos($key, 'HTTP_') === 0) {
                $header = str_replace('_', '-', substr($key, 5));
                $headers[$header] = $value;
            }
        }
        
        return $headers;
    }

    /**
     * Get request URL
     */
    public function url(): string
    {
        return $this->server['REQUEST_URI'] ?? '/';
    }

    /**
     * Get request URI
     */
    public function getUri(): string
    {
        return $this->url();
    }

    /**
     * Get request method
     */
    public function getMethod(): string
    {
        return $this->method();
    }

    /**
     * Get base URL
     */
    public function getBaseUrl(): string
    {
        $protocol = isset($this->server['HTTPS']) && $this->server['HTTPS'] === 'on' ? 'https' : 'http';
        $host = $this->server['HTTP_HOST'] ?? 'localhost';
        $path = dirname($this->server['SCRIPT_NAME'] ?? '');
        
        return $protocol . '://' . $host . ($path !== '/' ? $path : '');
    }

    /**
     * Get full URL
     */
    public function fullUrl(): string
    {
        $protocol = isset($this->server['HTTPS']) && $this->server['HTTPS'] === 'on' ? 'https' : 'http';
        $host = $this->server['HTTP_HOST'] ?? 'localhost';
        $uri = $this->server['REQUEST_URI'] ?? '/';
        
        return $protocol . '://' . $host . $uri;
    }

    /**
     * Get client IP address
     */
    public function ip(): string
    {
        return $this->server['HTTP_X_FORWARDED_FOR'] ?? 
               $this->server['HTTP_CLIENT_IP'] ?? 
               $this->server['REMOTE_ADDR'] ?? 
               '0.0.0.0';
    }

    /**
     * Get user agent
     */
    public function userAgent(): string
    {
        return $this->server['HTTP_USER_AGENT'] ?? '';
    }

    /**
     * Validate input data
     */
    public function validate(array $rules): array
    {
        $validator = new Validator($this->input, $rules);
        
        if (!$validator->passes()) {
            throw new ValidationException('Validation failed', $validator->errors());
        }
        
        return $validator->validated();
    }

    /**
     * Sanitize input value
     */
    public function sanitize(string $key, string $filter = 'string')
    {
        $value = $this->input($key);
        
        if ($value === null) {
            return null;
        }
        
        switch ($filter) {
            case 'email':
                return filter_var($value, FILTER_SANITIZE_EMAIL);
            case 'int':
                return filter_var($value, FILTER_SANITIZE_NUMBER_INT);
            case 'float':
                return filter_var($value, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
            case 'url':
                return filter_var($value, FILTER_SANITIZE_URL);
            case 'string':
            default:
                return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
        }
    }

    /**
     * Get request host
     */
    public function getHost(): string
    {
        return $this->server['HTTP_HOST'] ?? 'localhost';
    }

    /**
     * Get request path
     */
    public function getPath(): string
    {
        $uri = $this->server['REQUEST_URI'] ?? '/';
        return parse_url($uri, PHP_URL_PATH) ?? '/';
    }

    /**
     * Set school context
     */
    public function setSchool($school): void
    {
        $this->school = $school;
    }

    /**
     * Get school context
     */
    public function getSchool()
    {
        return $this->school;
    }

    /**
     * Check if request has school context
     */
    public function hasSchool(): bool
    {
        return $this->school !== null;
    }
}