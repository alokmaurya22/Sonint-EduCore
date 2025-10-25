<?php

/**
 * PHPUnit Bootstrap File
 * Sets up testing environment
 */

// Define constants
define('APP_ROOT', dirname(__DIR__));
define('APP_ENV', 'testing');

// Load autoloader
require_once APP_ROOT . '/app/core/Autoloader.php';

use App\Core\Autoloader;

$autoloader = new Autoloader();
$autoloader->register();

// Set up test environment variables
$_ENV['DB_CONNECTION'] = 'sqlite';
$_ENV['DB_DATABASE'] = ':memory:';
$_ENV['APP_ENV'] = 'testing';