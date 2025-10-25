<?php

/**
 * Application Routes
 * Define all application routes here
 */

use App\Core\Router;
use App\Core\AuthMiddleware;
use App\Core\RoleMiddleware;
use App\Core\CsrfMiddleware;

/** @var Router $router */

// Register middleware
$router->middleware('auth', AuthMiddleware::class);
$router->middleware('csrf', CsrfMiddleware::class);
$router->middleware('role', RoleMiddleware::class);
$router->middleware('school_context', \App\Core\SchoolContextMiddleware::class);

// Home route
$router->get('/', function() {
    echo "<h1>Welcome to Sonint EduCore</h1>";
    echo "<p>Smart School ERP System</p>";
    echo "<p>Framework successfully initialized!</p>";
});

// Test route to verify routing works
$router->get('/test', function() {
    echo json_encode([
        'message' => 'Routing system working!',
        'timestamp' => date('Y-m-d H:i:s'),
        'framework' => 'Sonint EduCore'
    ]);
});

// API test route
$router->get('/api/test', function() {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'message' => 'API endpoint working',
        'data' => [
            'framework' => 'Sonint EduCore',
            'version' => '1.0.0',
            'timestamp' => date('c')
        ]
    ]);
});

// Health check route
$router->get('/health', function() {
    header('Content-Type: application/json');
    echo json_encode([
        'status' => 'healthy',
        'timestamp' => date('c'),
        'services' => [
            'web' => 'running',
            'framework' => 'initialized'
        ]
    ]);
});

// Authentication Routes
$router->get('/login', 'App\Controllers\AuthController@showLogin');
$router->post('/login', 'App\Controllers\AuthController@login', ['csrf']);
$router->post('/logout', 'App\Controllers\AuthController@logout', ['auth']);

// Password Reset Routes
$router->get('/forgot-password', 'App\Controllers\AuthController@showForgotPassword');
$router->post('/forgot-password', 'App\Controllers\AuthController@forgotPassword', ['csrf']);
$router->get('/reset-password', 'App\Controllers\AuthController@showResetPassword');
$router->post('/reset-password', 'App\Controllers\AuthController@resetPassword', ['csrf']);

// Profile Management Routes (Protected)
$router->get('/profile', 'App\Controllers\AuthController@showProfile', ['auth']);
$router->post('/profile', 'App\Controllers\AuthController@updateProfile', ['auth', 'csrf']);
$router->get('/change-password', 'App\Controllers\AuthController@showChangePassword', ['auth']);
$router->post('/change-password', 'App\Controllers\AuthController@changePassword', ['auth', 'csrf']);

// Dashboard Routes (Protected by role)
$router->get('/dashboard', function() {
    // Generic dashboard - redirect based on role
    $auth = Container::getInstance()->get(\App\Core\Auth::class);
    if ($auth->check()) {
        $user = $auth->user();
        switch ($user->role) {
            case 'admin':
                header('Location: /admin/dashboard');
                break;
            case 'teacher':
                header('Location: /teacher/dashboard');
                break;
            case 'parent':
                header('Location: /parent/dashboard');
                break;
            case 'student':
                header('Location: /student/dashboard');
                break;
            default:
                echo "<h1>Welcome to Sonint EduCore</h1><p>Role: {$user->role}</p>";
        }
    } else {
        header('Location: /login');
    }
}, ['auth']);

// Admin Routes
$router->group(['prefix' => 'admin', 'middleware' => ['auth']], function($router) {
    $router->get('/dashboard', function() {
        echo "<h1>Admin Dashboard</h1><p>Welcome to the admin panel</p>";
    });
});

// Teacher Routes
$router->group(['prefix' => 'teacher', 'middleware' => ['auth']], function($router) {
    $router->get('/dashboard', function() {
        echo "<h1>Teacher Dashboard</h1><p>Welcome to the teacher panel</p>";
    });
});

// Parent Routes
$router->group(['prefix' => 'parent', 'middleware' => ['auth']], function($router) {
    $router->get('/dashboard', function() {
        echo "<h1>Parent Dashboard</h1><p>Welcome to the parent panel</p>";
    });
});

// Student Routes
$router->group(['prefix' => 'student', 'middleware' => ['auth']], function($router) {
    $router->get('/dashboard', function() {
        echo "<h1>Student Dashboard</h1><p>Welcome to the student panel</p>";
    });
});

// School Management Routes (Super Admin only)
$router->get('/schools', 'App\Controllers\SchoolController@index', ['auth']);
$router->get('/schools/create', 'App\Controllers\SchoolController@create');
$router->post('/schools', 'App\Controllers\SchoolController@store', ['csrf']);
$router->get('/schools/{id}', 'App\Controllers\SchoolController@show', ['auth']);
$router->get('/schools/{id}/edit', 'App\Controllers\SchoolController@edit', ['auth']);
$router->post('/schools/{id}', 'App\Controllers\SchoolController@update', ['auth', 'csrf']);
$router->post('/schools/{id}/suspend', 'App\Controllers\SchoolController@suspend', ['auth']);
$router->post('/schools/{id}/activate', 'App\Controllers\SchoolController@activate', ['auth']);
$router->post('/schools/{id}/mark-setup-fee-paid', 'App\Controllers\SchoolController@markSetupFeePaid', ['auth']);
$router->get('/schools/{id}/config', 'App\Controllers\SchoolController@getConfig', ['auth']);

// Student Management Routes (Protected)
$router->get('/students', 'App\Controllers\StudentController@index', ['auth', 'school_context']);
$router->get('/students/create', 'App\Controllers\StudentController@create', ['auth', 'school_context']);
$router->post('/students', 'App\Controllers\StudentController@store', ['auth', 'csrf', 'school_context']);
$router->get('/students/{id}', 'App\Controllers\StudentController@show', ['auth', 'school_context']);
$router->get('/students/{id}/edit', 'App\Controllers\StudentController@edit', ['auth', 'school_context']);
$router->post('/students/{id}', 'App\Controllers\StudentController@update', ['auth', 'csrf', 'school_context']);
$router->delete('/students/{id}', 'App\Controllers\StudentController@destroy', ['auth', 'school_context']);

// Student Management Actions (AJAX)
$router->post('/students/{id}/promote', 'App\Controllers\StudentController@promote', ['auth', 'school_context']);
$router->post('/students/{id}/transfer', 'App\Controllers\StudentController@transfer', ['auth', 'school_context']);
$router->post('/students/{id}/archive', 'App\Controllers\StudentController@archive', ['auth', 'school_context']);
$router->get('/students/search', 'App\Controllers\StudentController@search', ['auth', 'school_context']);
$router->get('/students/{id}/data', 'App\Controllers\StudentController@getData', ['auth', 'school_context']);

// Bulk Student Management Actions
$router->post('/students/bulk-promote', 'App\Controllers\StudentController@bulkPromote', ['auth', 'school_context']);
$router->post('/students/bulk-transfer', 'App\Controllers\StudentController@bulkTransfer', ['auth', 'school_context']);
$router->post('/students/bulk-archive', 'App\Controllers\StudentController@bulkArchive', ['auth', 'school_context']);

// Student Export and Utility Routes
$router->get('/students/export', 'App\Controllers\StudentController@export', ['auth', 'school_context']);
$router->get('/students/sections-by-class/{classId}', 'App\Controllers\StudentController@getSectionsByClass', ['auth', 'school_context']);
$router->get('/students/statistics', 'App\Controllers\StudentController@getStatistics', ['auth', 'school_context']);

// Attendance Management Routes (Protected)
$router->get('/attendance', 'App\Controllers\AttendanceController@index', ['auth', 'school_context']);
$router->get('/attendance/student-register', 'App\Controllers\AttendanceController@studentRegister', ['auth', 'school_context']);
$router->get('/attendance/staff-register', 'App\Controllers\AttendanceController@staffRegister', ['auth', 'school_context']);

// Attendance Marking (AJAX)
$router->post('/attendance/mark-student', 'App\Controllers\AttendanceController@markStudentAttendance', ['auth', 'school_context']);
$router->post('/attendance/mark-staff', 'App\Controllers\AttendanceController@markStaffAttendance', ['auth', 'school_context']);
$router->post('/attendance/bulk-mark-student', 'App\Controllers\AttendanceController@bulkMarkStudentAttendance', ['auth', 'school_context']);

// Attendance CSV Upload and Analytics
$router->post('/attendance/upload-csv', 'App\Controllers\AttendanceController@uploadCsv', ['auth', 'school_context']);
$router->get('/attendance/analytics', 'App\Controllers\AttendanceController@getAnalytics', ['auth', 'school_context']);
$router->get('/attendance/detailed-analytics', 'App\Controllers\AttendanceController@detailedAnalytics', ['auth', 'school_context']);

// Attendance Reporting
$router->get('/attendance/monthly-report', 'App\Controllers\AttendanceController@monthlyReport', ['auth', 'school_context']);
$router->get('/attendance/export', 'App\Controllers\AttendanceController@exportReport', ['auth', 'school_context']);

// Initialize and register school-specific routes
$schoolRouter = new \App\Core\SchoolRouter($router);
$schoolRouter->registerSchoolRoutes();