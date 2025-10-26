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

// Home route - API info
$router->get('/', 'App\Controllers\HomeController@index');
$router->get('/api', 'App\Controllers\HomeController@index');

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

// API Documentation (Swagger UI)
$router->get('/docs', function() {
    header('Location: swagger-ui.html');
    exit;
});

$router->get('/api/docs', function() {
    header('Location: swagger-ui.html');
    exit;
});

// Authentication Routes (API)
$router->get('/api/login', 'App\Controllers\AuthController@showLogin');
$router->post('/api/login', 'App\Controllers\AuthController@login');
$router->post('/api/logout', 'App\Controllers\AuthController@logout', ['auth']);

// Password Reset Routes (API)
$router->get('/api/forgot-password', 'App\Controllers\AuthController@showForgotPassword');
$router->post('/api/forgot-password', 'App\Controllers\AuthController@forgotPassword');
$router->get('/api/reset-password', 'App\Controllers\AuthController@showResetPassword');
$router->post('/api/reset-password', 'App\Controllers\AuthController@resetPassword');

// Profile Management Routes (Protected API)
$router->get('/api/profile', 'App\Controllers\AuthController@showProfile', ['auth']);
$router->post('/api/profile', 'App\Controllers\AuthController@updateProfile', ['auth']);
$router->get('/api/change-password', 'App\Controllers\AuthController@showChangePassword', ['auth']);
$router->post('/api/change-password', 'App\Controllers\AuthController@changePassword', ['auth']);

// Dashboard Routes (Protected by role)
$router->get('/dashboard', 'App\Controllers\DashboardController@index', ['auth', 'school_context']);
$router->get('/dashboard/widget-data', 'App\Controllers\DashboardController@getWidgetData', ['auth', 'school_context']);

// Role-specific Dashboard Routes
$router->get('/admin/dashboard', 'App\Controllers\DashboardController@adminDashboard', ['auth', 'school_context']);
$router->get('/teacher/dashboard', 'App\Controllers\DashboardController@teacherDashboard', ['auth', 'school_context']);
$router->get('/parent/dashboard', 'App\Controllers\DashboardController@parentDashboard', ['auth', 'school_context']);
$router->get('/student/dashboard', 'App\Controllers\DashboardController@studentDashboard', ['auth', 'school_context']);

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

// Analytics Routes (Protected)
$router->get('/analytics', 'App\Controllers\AnalyticsController@index', ['auth', 'school_context']);
$router->get('/analytics/attendance', 'App\Controllers\AnalyticsController@attendance', ['auth', 'school_context']);
$router->get('/analytics/fee-collection', 'App\Controllers\AnalyticsController@feeCollection', ['auth', 'school_context']);
$router->get('/analytics/student-performance', 'App\Controllers\AnalyticsController@studentPerformance', ['auth', 'school_context']);
$router->get('/analytics/data', 'App\Controllers\AnalyticsController@getAnalyticsData', ['auth', 'school_context']);
$router->get('/analytics/export', 'App\Controllers\AnalyticsController@exportData', ['auth', 'school_context']);

// Report Routes (Protected)
$router->get('/reports', 'App\Controllers\ReportController@index', ['auth', 'school_context']);
$router->get('/reports/attendance', 'App\Controllers\ReportController@attendanceReport', ['auth', 'school_context']);
$router->post('/reports/attendance', 'App\Controllers\ReportController@attendanceReport', ['auth', 'school_context']);
$router->get('/reports/fee-collection', 'App\Controllers\ReportController@feeCollectionReport', ['auth', 'school_context']);
$router->post('/reports/fee-collection', 'App\Controllers\ReportController@feeCollectionReport', ['auth', 'school_context']);
$router->get('/reports/exam-performance', 'App\Controllers\ReportController@examPerformanceReport', ['auth', 'school_context']);
$router->post('/reports/exam-performance', 'App\Controllers\ReportController@examPerformanceReport', ['auth', 'school_context']);
$router->get('/reports/student-profile', 'App\Controllers\ReportController@studentProfileReport', ['auth', 'school_context']);
$router->post('/reports/student-profile', 'App\Controllers\ReportController@studentProfileReport', ['auth', 'school_context']);
$router->get('/reports/library', 'App\Controllers\ReportController@libraryReport', ['auth', 'school_context']);
$router->post('/reports/library', 'App\Controllers\ReportController@libraryReport', ['auth', 'school_context']);
$router->get('/reports/comprehensive', 'App\Controllers\ReportController@comprehensiveReport', ['auth', 'school_context']);
$router->post('/reports/comprehensive', 'App\Controllers\ReportController@comprehensiveReport', ['auth', 'school_context']);
$router->get('/reports/schedule', 'App\Controllers\ReportController@scheduleReport', ['auth', 'school_context']);
$router->post('/reports/schedule', 'App\Controllers\ReportController@scheduleReport', ['auth', 'school_context']);
$router->get('/reports/quick-export', 'App\Controllers\ReportController@quickExport', ['auth', 'school_context']);

// Initialize and register school-specific routes
$schoolRouter = new \App\Core\SchoolRouter($router);
$schoolRouter->registerSchoolRoutes();