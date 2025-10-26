<?php

/**
 * System Requirements Checker
 * Validates system requirements and dependencies for Smart School ERP
 */

class RequirementsChecker
{
    private $requirements = [];
    private $recommendations = [];
    
    public function __construct()
    {
        $this->checkRequirements();
    }
    
    /**
     * Check all system requirements
     */
    private function checkRequirements(): void
    {
        $this->checkPhpVersion();
        $this->checkPhpExtensions();
        $this->checkDirectoryPermissions();
        $this->checkServerConfiguration();
        $this->checkOptionalFeatures();
    }
    
    /**
     * Check PHP version
     */
    private function checkPhpVersion(): void
    {
        $currentVersion = PHP_VERSION;
        $requiredVersion = '8.0.0';
        
        $this->requirements['php_version'] = [
            'name' => 'PHP Version',
            'required' => $requiredVersion . ' or higher',
            'current' => $currentVersion,
            'status' => version_compare($currentVersion, $requiredVersion, '>='),
            'critical' => true,
            'description' => 'PHP 8.0+ is required for modern language features and security.'
        ];
    }
    
    /**
     * Check required PHP extensions
     */
    private function checkPhpExtensions(): void
    {
        $extensions = [
            'pdo' => [
                'name' => 'PDO Extension',
                'description' => 'Required for database connectivity',
                'critical' => true
            ],
            'pdo_mysql' => [
                'name' => 'PDO MySQL Extension',
                'description' => 'Required for MySQL database support',
                'critical' => true
            ],
            'mbstring' => [
                'name' => 'Mbstring Extension',
                'description' => 'Required for multi-byte string handling',
                'critical' => true
            ],
            'json' => [
                'name' => 'JSON Extension',
                'description' => 'Required for JSON data processing',
                'critical' => true
            ],
            'curl' => [
                'name' => 'cURL Extension',
                'description' => 'Required for HTTP requests and payment gateways',
                'critical' => true
            ],
            'gd' => [
                'name' => 'GD Extension',
                'description' => 'Required for image processing and manipulation',
                'critical' => true
            ],
            'zip' => [
                'name' => 'ZIP Extension',
                'description' => 'Required for file compression and backups',
                'critical' => false
            ],
            'openssl' => [
                'name' => 'OpenSSL Extension',
                'description' => 'Required for secure communications',
                'critical' => true
            ],
            'fileinfo' => [
                'name' => 'Fileinfo Extension',
                'description' => 'Required for file type detection',
                'critical' => true
            ]
        ];
        
        foreach ($extensions as $ext => $info) {
            $loaded = extension_loaded($ext);
            
            $this->requirements["ext_{$ext}"] = [
                'name' => $info['name'],
                'required' => 'Loaded',
                'current' => $loaded ? 'Loaded' : 'Not Loaded',
                'status' => $loaded,
                'critical' => $info['critical'],
                'description' => $info['description']
            ];
        }
    }
    
    /**
     * Check directory permissions
     */
    private function checkDirectoryPermissions(): void
    {
        $directories = [
            'public/uploads' => 'File uploads storage',
            'public/assets' => 'Static assets',
            'database' => 'Database files and migrations',
            'app/logs' => 'Application logs'
        ];
        
        foreach ($directories as $dir => $description) {
            // Create directory if it doesn't exist
            if (!is_dir($dir)) {
                $created = mkdir($dir, 0755, true);
            } else {
                $created = true;
            }
            
            $writable = is_writable($dir);
            
            $this->requirements["dir_{$dir}"] = [
                'name' => "Directory: {$dir}",
                'required' => 'Writable',
                'current' => $writable ? 'Writable' : 'Not Writable',
                'status' => $writable && $created,
                'critical' => true,
                'description' => $description
            ];
        }
    }   
 
    /**
     * Check server configuration
     */
    private function checkServerConfiguration(): void
    {
        // Memory limit
        $memoryLimit = ini_get('memory_limit');
        $memoryBytes = $this->convertToBytes($memoryLimit);
        $requiredMemory = 128 * 1024 * 1024; // 128MB
        
        $this->requirements['memory_limit'] = [
            'name' => 'Memory Limit',
            'required' => '128M or higher',
            'current' => $memoryLimit,
            'status' => $memoryBytes >= $requiredMemory,
            'critical' => false,
            'description' => 'Sufficient memory for processing large datasets'
        ];
        
        // Max execution time
        $maxExecutionTime = ini_get('max_execution_time');
        
        $this->requirements['max_execution_time'] = [
            'name' => 'Max Execution Time',
            'required' => '30 seconds or higher',
            'current' => $maxExecutionTime . ' seconds',
            'status' => $maxExecutionTime >= 30 || $maxExecutionTime == 0,
            'critical' => false,
            'description' => 'Sufficient time for report generation and data processing'
        ];
        
        // File upload size
        $uploadMaxFilesize = ini_get('upload_max_filesize');
        $uploadBytes = $this->convertToBytes($uploadMaxFilesize);
        $requiredUpload = 10 * 1024 * 1024; // 10MB
        
        $this->requirements['upload_max_filesize'] = [
            'name' => 'Upload Max Filesize',
            'required' => '10M or higher',
            'current' => $uploadMaxFilesize,
            'status' => $uploadBytes >= $requiredUpload,
            'critical' => false,
            'description' => 'Allow uploading of documents and images'
        ];
        
        // Post max size
        $postMaxSize = ini_get('post_max_size');
        $postBytes = $this->convertToBytes($postMaxSize);
        
        $this->requirements['post_max_size'] = [
            'name' => 'Post Max Size',
            'required' => '10M or higher',
            'current' => $postMaxSize,
            'status' => $postBytes >= $requiredUpload,
            'critical' => false,
            'description' => 'Handle large form submissions'
        ];
    }
    
    /**
     * Check optional features
     */
    private function checkOptionalFeatures(): void
    {
        // Redis extension for caching
        $this->recommendations['redis'] = [
            'name' => 'Redis Extension',
            'status' => extension_loaded('redis'),
            'description' => 'Improves performance with caching'
        ];
        
        // Imagick for advanced image processing
        $this->recommendations['imagick'] = [
            'name' => 'ImageMagick Extension',
            'status' => extension_loaded('imagick'),
            'description' => 'Advanced image processing capabilities'
        ];
        
        // OPcache for performance
        $this->recommendations['opcache'] = [
            'name' => 'OPcache Extension',
            'status' => extension_loaded('opcache') && ini_get('opcache.enable'),
            'description' => 'Improves PHP performance significantly'
        ];
    }
    
    /**
     * Convert size string to bytes
     */
    private function convertToBytes(string $size): int
    {
        $size = trim($size);
        $last = strtolower($size[strlen($size) - 1]);
        $size = (int) $size;
        
        switch ($last) {
            case 'g':
                $size *= 1024;
            case 'm':
                $size *= 1024;
            case 'k':
                $size *= 1024;
        }
        
        return $size;
    }
    
    /**
     * Get all requirements
     */
    public function getRequirements(): array
    {
        return $this->requirements;
    }
    
    /**
     * Get recommendations
     */
    public function getRecommendations(): array
    {
        return $this->recommendations;
    }
    
    /**
     * Check if all critical requirements are met
     */
    public function allCriticalRequirementsMet(): bool
    {
        foreach ($this->requirements as $req) {
            if ($req['critical'] && !$req['status']) {
                return false;
            }
        }
        return true;
    }
    
    /**
     * Generate report
     */
    public function generateReport(bool $html = false): string
    {
        if ($html) {
            return $this->generateHtmlReport();
        } else {
            return $this->generateTextReport();
        }
    } 
   
    /**
     * Generate text report
     */
    private function generateTextReport(): string
    {
        $report = "Smart School ERP - System Requirements Check\n";
        $report .= str_repeat("=", 50) . "\n\n";
        
        $report .= "CRITICAL REQUIREMENTS:\n";
        $report .= str_repeat("-", 25) . "\n";
        
        foreach ($this->requirements as $req) {
            if ($req['critical']) {
                $status = $req['status'] ? '✓ PASS' : '✗ FAIL';
                $report .= sprintf("%-30s %s\n", $req['name'], $status);
                $report .= sprintf("  Required: %s\n", $req['required']);
                $report .= sprintf("  Current:  %s\n", $req['current']);
                $report .= sprintf("  Info:     %s\n\n", $req['description']);
            }
        }
        
        $report .= "NON-CRITICAL REQUIREMENTS:\n";
        $report .= str_repeat("-", 30) . "\n";
        
        foreach ($this->requirements as $req) {
            if (!$req['critical']) {
                $status = $req['status'] ? '✓ PASS' : '⚠ WARN';
                $report .= sprintf("%-30s %s\n", $req['name'], $status);
                $report .= sprintf("  Required: %s\n", $req['required']);
                $report .= sprintf("  Current:  %s\n", $req['current']);
                $report .= sprintf("  Info:     %s\n\n", $req['description']);
            }
        }
        
        $report .= "RECOMMENDATIONS:\n";
        $report .= str_repeat("-", 20) . "\n";
        
        foreach ($this->recommendations as $rec) {
            $status = $rec['status'] ? '✓ Available' : '○ Not Available';
            $report .= sprintf("%-30s %s\n", $rec['name'], $status);
            $report .= sprintf("  Info:     %s\n\n", $rec['description']);
        }
        
        $report .= "SUMMARY:\n";
        $report .= str_repeat("-", 10) . "\n";
        
        if ($this->allCriticalRequirementsMet()) {
            $report .= "✓ All critical requirements are met. You can proceed with installation.\n";
        } else {
            $report .= "✗ Some critical requirements are not met. Please fix them before installation.\n";
        }
        
        return $report;
    }
    
    /**
     * Generate HTML report
     */
    private function generateHtmlReport(): string
    {
        $html = '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Requirements Check</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .requirement-pass { color: #28a745; }
        .requirement-fail { color: #dc3545; }
        .requirement-warn { color: #ffc107; }
    </style>
</head>
<body class="bg-light">
    <div class="container mt-5">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h3 class="mb-0">Smart School ERP - System Requirements Check</h3>
            </div>
            <div class="card-body">';
        
        // Critical requirements
        $html .= '<h4>Critical Requirements</h4>';
        $html .= '<div class="table-responsive">';
        $html .= '<table class="table table-striped">';
        $html .= '<thead><tr><th>Requirement</th><th>Required</th><th>Current</th><th>Status</th><th>Description</th></tr></thead>';
        $html .= '<tbody>';
        
        foreach ($this->requirements as $req) {
            if ($req['critical']) {
                $statusClass = $req['status'] ? 'requirement-pass' : 'requirement-fail';
                $statusText = $req['status'] ? '✓ PASS' : '✗ FAIL';
                
                $html .= '<tr>';
                $html .= '<td>' . htmlspecialchars($req['name']) . '</td>';
                $html .= '<td>' . htmlspecialchars($req['required']) . '</td>';
                $html .= '<td>' . htmlspecialchars($req['current']) . '</td>';
                $html .= '<td class="' . $statusClass . '">' . $statusText . '</td>';
                $html .= '<td>' . htmlspecialchars($req['description']) . '</td>';
                $html .= '</tr>';
            }
        }
        
        $html .= '</tbody></table></div>';
        
        // Non-critical requirements
        $html .= '<h4 class="mt-4">Non-Critical Requirements</h4>';
        $html .= '<div class="table-responsive">';
        $html .= '<table class="table table-striped">';
        $html .= '<thead><tr><th>Requirement</th><th>Required</th><th>Current</th><th>Status</th><th>Description</th></tr></thead>';
        $html .= '<tbody>';
        
        foreach ($this->requirements as $req) {
            if (!$req['critical']) {
                $statusClass = $req['status'] ? 'requirement-pass' : 'requirement-warn';
                $statusText = $req['status'] ? '✓ PASS' : '⚠ WARN';
                
                $html .= '<tr>';
                $html .= '<td>' . htmlspecialchars($req['name']) . '</td>';
                $html .= '<td>' . htmlspecialchars($req['required']) . '</td>';
                $html .= '<td>' . htmlspecialchars($req['current']) . '</td>';
                $html .= '<td class="' . $statusClass . '">' . $statusText . '</td>';
                $html .= '<td>' . htmlspecialchars($req['description']) . '</td>';
                $html .= '</tr>';
            }
        }
        
        $html .= '</tbody></table></div>';
        
        // Summary
        $html .= '<div class="mt-4">';
        if ($this->allCriticalRequirementsMet()) {
            $html .= '<div class="alert alert-success">';
            $html .= '<h5>✓ Ready for Installation</h5>';
            $html .= '<p>All critical requirements are met. You can proceed with installation.</p>';
            $html .= '</div>';
        } else {
            $html .= '<div class="alert alert-danger">';
            $html .= '<h5>✗ Requirements Not Met</h5>';
            $html .= '<p>Some critical requirements are not met. Please fix them before installation.</p>';
            $html .= '</div>';
        }
        $html .= '</div>';
        
        $html .= '</div></div></div></body></html>';
        
        return $html;
    }
}

// CLI usage
if (php_sapi_name() === 'cli') {
    $checker = new RequirementsChecker();
    echo $checker->generateReport(false);
    
    if (!$checker->allCriticalRequirementsMet()) {
        exit(1);
    }
} else {
    // Web usage
    $checker = new RequirementsChecker();
    echo $checker->generateReport(true);
}