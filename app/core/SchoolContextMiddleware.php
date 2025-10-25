<?php

namespace App\Core;

use App\Models\School;

/**
 * School Context Middleware
 * Detects and sets school context for multi-tenant routing
 */
class SchoolContextMiddleware implements Middleware
{
    /**
     * Handle the request and set school context
     */
    public function handle(Request $request, callable $next)
    {
        $school = $this->detectSchool($request);
        
        if ($school) {
            // Set school context in session
            $_SESSION['school_context'] = [
                'id' => $school->id,
                'code' => $school->code,
                'name' => $school->name,
                'subscription_status' => $school->subscription_status
            ];
            
            // Add school to request for easy access
            $request->setSchool($school);
            
            // Check if school is active
            if (!$school->isActive()) {
                return $this->handleInactiveSchool($school);
            }
        }
        
        return $next($request);
    }

    /**
     * Detect school from request
     */
    private function detectSchool(Request $request): ?School
    {
        // Method 1: Check for subdomain
        $school = $this->detectFromSubdomain($request);
        if ($school) {
            return $school;
        }

        // Method 2: Check for URL prefix
        $school = $this->detectFromUrlPrefix($request);
        if ($school) {
            return $school;
        }

        // Method 3: Check for query parameter
        $school = $this->detectFromQueryParam($request);
        if ($school) {
            return $school;
        }

        // Method 4: Check session context
        $school = $this->detectFromSession();
        if ($school) {
            return $school;
        }

        return null;
    }

    /**
     * Detect school from subdomain (e.g., school1.educore.com)
     */
    private function detectFromSubdomain(Request $request): ?School
    {
        $host = $request->getHost();
        
        // Extract subdomain
        $parts = explode('.', $host);
        if (count($parts) >= 3) {
            $subdomain = $parts[0];
            
            // Skip common subdomains
            if (in_array($subdomain, ['www', 'api', 'admin', 'app'])) {
                return null;
            }
            
            return School::findByCode($subdomain);
        }
        
        return null;
    }

    /**
     * Detect school from URL prefix (e.g., /school/SCHOOL1/dashboard)
     */
    private function detectFromUrlPrefix(Request $request): ?School
    {
        $path = trim($request->getPath(), '/');
        $segments = explode('/', $path);
        
        // Check if first segment is 'school' and second is school code
        if (count($segments) >= 2 && $segments[0] === 'school') {
            $schoolCode = strtoupper($segments[1]);
            return School::findByCode($schoolCode);
        }
        
        return null;
    }

    /**
     * Detect school from query parameter (e.g., ?school=SCHOOL1)
     */
    private function detectFromQueryParam(Request $request): ?School
    {
        $schoolParam = $request->get('school');
        if ($schoolParam) {
            $schoolCode = strtoupper($schoolParam);
            return School::findByCode($schoolCode);
        }
        
        return null;
    }

    /**
     * Detect school from session context
     */
    private function detectFromSession(): ?School
    {
        if (isset($_SESSION['school_context']['id'])) {
            return School::find($_SESSION['school_context']['id']);
        }
        
        return null;
    }

    /**
     * Handle inactive school
     */
    private function handleInactiveSchool(School $school)
    {
        $message = match($school->subscription_status) {
            'suspended' => 'This school account has been suspended. Please contact support.',
            'expired' => 'This school subscription has expired. Please renew to continue.',
            default => 'This school account is not active.'
        };

        // Return JSON for API requests
        if ($this->isApiRequest()) {
            header('Content-Type: application/json');
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'message' => $message,
                'school_status' => $school->subscription_status
            ]);
            exit;
        }

        // Return HTML for web requests
        return View::render('errors/school-inactive', [
            'school' => $school,
            'message' => $message
        ]);
    }

    /**
     * Check if request is for API
     */
    private function isApiRequest(): bool
    {
        return strpos($_SERVER['REQUEST_URI'] ?? '', '/api/') === 0 ||
               strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false;
    }

    /**
     * Get current school context
     */
    public static function getCurrentSchool(): ?array
    {
        return $_SESSION['school_context'] ?? null;
    }

    /**
     * Clear school context
     */
    public static function clearSchoolContext(): void
    {
        unset($_SESSION['school_context']);
    }

    /**
     * Set school context manually
     */
    public static function setSchoolContext(School $school): void
    {
        $_SESSION['school_context'] = [
            'id' => $school->id,
            'code' => $school->code,
            'name' => $school->name,
            'subscription_status' => $school->subscription_status
        ];
    }
}