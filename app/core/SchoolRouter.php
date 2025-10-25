<?php

namespace App\Core;

use App\Models\School;

/**
 * School Router
 * Handles school-specific routing and URL generation
 */
class SchoolRouter
{
    private Router $router;
    private ?School $currentSchool = null;

    public function __construct(Router $router)
    {
        $this->router = $router;
    }

    /**
     * Set current school context
     */
    public function setSchool(?School $school): void
    {
        $this->currentSchool = $school;
    }

    /**
     * Register school-specific routes
     */
    public function registerSchoolRoutes(): void
    {
        // School-specific routes with prefix pattern: /school/{code}/...
        $this->router->group(['prefix' => 'school/{code}', 'middleware' => ['school_context']], function($router) {
            
            // Dashboard routes
            $router->get('/dashboard', 'App\Controllers\DashboardController@index', ['auth']);
            
            // Student management routes
            $router->group(['prefix' => 'students', 'middleware' => ['auth']], function($router) {
                $router->get('/', 'App\Controllers\StudentController@index');
                $router->get('/create', 'App\Controllers\StudentController@create');
                $router->post('/', 'App\Controllers\StudentController@store', ['csrf']);
                $router->get('/search', 'App\Controllers\StudentController@search');
                $router->get('/{id}', 'App\Controllers\StudentController@show');
                $router->get('/{id}/edit', 'App\Controllers\StudentController@edit');
                $router->get('/{id}/data', 'App\Controllers\StudentController@getData');
                $router->post('/{id}', 'App\Controllers\StudentController@update', ['csrf']);
                $router->post('/{id}/promote', 'App\Controllers\StudentController@promote', ['csrf']);
                $router->post('/{id}/transfer', 'App\Controllers\StudentController@transfer', ['csrf']);
                $router->post('/{id}/archive', 'App\Controllers\StudentController@archive', ['csrf']);
                $router->delete('/{id}', 'App\Controllers\StudentController@destroy');
            });
            
            // Attendance routes
            $router->group(['prefix' => 'attendance', 'middleware' => ['auth']], function($router) {
                $router->get('/', 'App\Controllers\AttendanceController@index');
                $router->get('/mark', 'App\Controllers\AttendanceController@mark');
                $router->post('/mark', 'App\Controllers\AttendanceController@store', ['csrf']);
                $router->get('/reports', 'App\Controllers\AttendanceController@reports');
                $router->post('/bulk-upload', 'App\Controllers\AttendanceController@bulkUpload', ['csrf']);
            });
            
            // Fee management routes
            $router->group(['prefix' => 'fees', 'middleware' => ['auth']], function($router) {
                $router->get('/', 'App\Controllers\FeeController@index');
                $router->get('/collect', 'App\Controllers\FeeController@collect');
                $router->post('/payment', 'App\Controllers\FeeController@processPayment', ['csrf']);
                $router->get('/reports', 'App\Controllers\FeeController@reports');
                $router->get('/receipts/{id}', 'App\Controllers\FeeController@receipt');
            });
            
            // Examination routes
            $router->group(['prefix' => 'exams', 'middleware' => ['auth']], function($router) {
                $router->get('/', 'App\Controllers\ExamController@index');
                $router->get('/create', 'App\Controllers\ExamController@create');
                $router->post('/', 'App\Controllers\ExamController@store', ['csrf']);
                $router->get('/{id}/marks', 'App\Controllers\ExamController@marks');
                $router->post('/{id}/marks', 'App\Controllers\ExamController@storeMarks', ['csrf']);
                $router->get('/{id}/marksheet/{student_id}', 'App\Controllers\ExamController@marksheet');
            });
            
            // Homework routes
            $router->group(['prefix' => 'homework', 'middleware' => ['auth']], function($router) {
                $router->get('/', 'App\Controllers\HomeworkController@index');
                $router->get('/create', 'App\Controllers\HomeworkController@create');
                $router->post('/', 'App\Controllers\HomeworkController@store', ['csrf']);
                $router->get('/{id}', 'App\Controllers\HomeworkController@show');
            });
            
            // Notice routes
            $router->group(['prefix' => 'notices', 'middleware' => ['auth']], function($router) {
                $router->get('/', 'App\Controllers\NoticeController@index');
                $router->get('/create', 'App\Controllers\NoticeController@create');
                $router->post('/', 'App\Controllers\NoticeController@store', ['csrf']);
                $router->get('/{id}', 'App\Controllers\NoticeController@show');
            });
            
            // Library routes
            $router->group(['prefix' => 'library', 'middleware' => ['auth']], function($router) {
                $router->get('/', 'App\Controllers\LibraryController@index');
                $router->get('/books', 'App\Controllers\LibraryController@books');
                $router->get('/issue', 'App\Controllers\LibraryController@issue');
                $router->post('/issue', 'App\Controllers\LibraryController@storeIssue', ['csrf']);
                $router->post('/return/{id}', 'App\Controllers\LibraryController@returnBook', ['csrf']);
            });
            
            // Settings routes (Admin only)
            $router->group(['prefix' => 'settings', 'middleware' => ['auth', 'role:admin']], function($router) {
                $router->get('/', 'App\Controllers\SettingsController@index');
                $router->post('/general', 'App\Controllers\SettingsController@updateGeneral', ['csrf']);
                $router->post('/theme', 'App\Controllers\SettingsController@updateTheme', ['csrf']);
                $router->post('/features', 'App\Controllers\SettingsController@updateFeatures', ['csrf']);
            });
        });
    }

    /**
     * Generate school-specific URL
     */
    public function schoolUrl(string $path = '', ?School $school = null): string
    {
        $school = $school ?: $this->currentSchool;
        
        if (!$school) {
            return $path;
        }
        
        $baseUrl = $this->getBaseUrl();
        $schoolPath = "/school/{$school->code}";
        
        if ($path && !str_starts_with($path, '/')) {
            $path = '/' . $path;
        }
        
        return $baseUrl . $schoolPath . $path;
    }

    /**
     * Generate URL for current school
     */
    public function url(string $path = ''): string
    {
        return $this->schoolUrl($path, $this->currentSchool);
    }

    /**
     * Check if current request is for a school
     */
    public function isSchoolRequest(): bool
    {
        $path = $this->getCurrentPath();
        return preg_match('/^\/school\/[A-Z0-9]+/', $path) === 1;
    }

    /**
     * Extract school code from URL
     */
    public function extractSchoolCode(): ?string
    {
        $path = $this->getCurrentPath();
        
        if (preg_match('/^\/school\/([A-Z0-9]+)/', $path, $matches)) {
            return $matches[1];
        }
        
        return null;
    }

    /**
     * Redirect to school-specific URL
     */
    public function redirectToSchool(string $path = '', ?School $school = null): void
    {
        $url = $this->schoolUrl($path, $school);
        header("Location: $url");
        exit;
    }

    /**
     * Get school-aware asset URL
     */
    public function asset(string $path, ?School $school = null): string
    {
        $school = $school ?: $this->currentSchool;
        $baseUrl = $this->getBaseUrl();
        
        // Check for school-specific assets first
        if ($school) {
            $schoolAssetPath = "/assets/schools/{$school->code}/$path";
            if (file_exists(public_path($schoolAssetPath))) {
                return $baseUrl . $schoolAssetPath;
            }
        }
        
        // Fallback to default assets
        return $baseUrl . "/assets/$path";
    }

    /**
     * Generate breadcrumb for school context
     */
    public function getBreadcrumb(): array
    {
        $breadcrumb = [];
        
        if ($this->currentSchool) {
            $breadcrumb[] = [
                'title' => 'Schools',
                'url' => '/schools'
            ];
            
            $breadcrumb[] = [
                'title' => $this->currentSchool->name,
                'url' => $this->schoolUrl()
            ];
        }
        
        return $breadcrumb;
    }

    /**
     * Get navigation menu for school
     */
    public function getSchoolNavigation(): array
    {
        if (!$this->currentSchool) {
            return [];
        }

        $config = SchoolConfig::current();
        $navigation = [
            [
                'title' => 'Dashboard',
                'url' => $this->url('/dashboard'),
                'icon' => 'fas fa-tachometer-alt'
            ]
        ];

        // Add menu items based on enabled features
        if ($config->isFeatureEnabled('attendance_tracking')) {
            $navigation[] = [
                'title' => 'Attendance',
                'url' => $this->url('/attendance'),
                'icon' => 'fas fa-calendar-check'
            ];
        }

        if ($config->isFeatureEnabled('fee_management')) {
            $navigation[] = [
                'title' => 'Fees',
                'url' => $this->url('/fees'),
                'icon' => 'fas fa-money-bill-wave'
            ];
        }

        if ($config->isFeatureEnabled('examination_module')) {
            $navigation[] = [
                'title' => 'Exams',
                'url' => $this->url('/exams'),
                'icon' => 'fas fa-graduation-cap'
            ];
        }

        if ($config->isFeatureEnabled('homework_module')) {
            $navigation[] = [
                'title' => 'Homework',
                'url' => $this->url('/homework'),
                'icon' => 'fas fa-book-open'
            ];
        }

        if ($config->isFeatureEnabled('notice_board')) {
            $navigation[] = [
                'title' => 'Notices',
                'url' => $this->url('/notices'),
                'icon' => 'fas fa-bullhorn'
            ];
        }

        if ($config->isFeatureEnabled('library_management')) {
            $navigation[] = [
                'title' => 'Library',
                'url' => $this->url('/library'),
                'icon' => 'fas fa-book'
            ];
        }

        $navigation[] = [
            'title' => 'Students',
            'url' => $this->url('/students'),
            'icon' => 'fas fa-user-graduate'
        ];

        return $navigation;
    }

    /**
     * Get base URL
     */
    private function getBaseUrl(): string
    {
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        return $protocol . '://' . $host;
    }

    /**
     * Get current request path
     */
    private function getCurrentPath(): string
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        return parse_url($uri, PHP_URL_PATH) ?? '/';
    }
}

/**
 * Helper function to get public path
 */
function public_path(string $path = ''): string
{
    return __DIR__ . '/../../public' . ($path ? '/' . ltrim($path, '/') : '');
}