<?php

namespace App\Core;

use Exception;

/**
 * View class for rendering templates
 * Provides template rendering with data binding and layout support
 */
class View
{
    private $viewPath;
    private $layoutPath;
    private $data = [];
    private $sections = [];
    private $currentSection = null;

    public function __construct(string $viewPath = null)
    {
        $this->viewPath = $viewPath ?? __DIR__ . '/../views/';
        $this->layoutPath = $this->viewPath . 'layouts/';
    }

    /**
     * Render a view template (now returns JSON for API)
     */
    public function render(string $template, array $data = [], string $layout = null): void
    {
        // Since we're now API-only, just return JSON
        http_response_code(200);
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'data' => array_merge($this->data, $data)
        ]);
    }

    /**
     * Render template with layout
     */
    private function renderWithLayout(string $template, string $layout): void
    {
        // Start output buffering for content
        ob_start();
        $this->renderTemplate($template);
        $content = ob_get_clean();
        
        // Add content to data for layout
        $this->data['content'] = $content;
        
        // Render layout
        $this->renderTemplate("layouts/{$layout}");
    }

    /**
     * Render a template file
     */
    private function renderTemplate(string $template): void
    {
        $templatePath = $this->viewPath . $template . '.php';
        
        if (!file_exists($templatePath)) {
            throw new Exception("View template not found: {$templatePath}");
        }
        
        // Extract data variables
        extract($this->data);
        
        // Include template
        include $templatePath;
    }

    /**
     * Set global view data
     */
    public function share(string $key, $value): void
    {
        $this->data[$key] = $value;
    }

    /**
     * Start a section
     */
    public function section(string $name): void
    {
        $this->currentSection = $name;
        ob_start();
    }

    /**
     * End current section
     */
    public function endSection(): void
    {
        if ($this->currentSection) {
            $this->sections[$this->currentSection] = ob_get_clean();
            $this->currentSection = null;
        }
    }

    /**
     * Yield a section
     */
    public function yield(string $name, string $default = ''): void
    {
        echo $this->sections[$name] ?? $default;
    }

    /**
     * Include a partial template
     */
    public function include(string $template, array $data = []): void
    {
        $originalData = $this->data;
        $this->data = array_merge($this->data, $data);
        
        $this->renderTemplate($template);
        
        $this->data = $originalData;
    }

    /**
     * Escape HTML output
     */
    public function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }

    /**
     * Generate URL
     */
    public function url(string $path = ''): string
    {
        $baseUrl = $this->getBaseUrl();
        return rtrim($baseUrl, '/') . '/' . ltrim($path, '/');
    }

    /**
     * Generate asset URL
     */
    public function asset(string $path): string
    {
        return $this->url('assets/' . ltrim($path, '/'));
    }

    /**
     * Get base URL
     */
    private function getBaseUrl(): string
    {
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $path = dirname($_SERVER['SCRIPT_NAME']);
        
        return $protocol . '://' . $host . $path;
    }

    /**
     * Check if section exists
     */
    public function hasSection(string $name): bool
    {
        return isset($this->sections[$name]);
    }

    /**
     * Get all sections
     */
    public function getSections(): array
    {
        return $this->sections;
    }

    /**
     * Clear all data and sections
     */
    public function clear(): void
    {
        $this->data = [];
        $this->sections = [];
        $this->currentSection = null;
    }
}