<?php

/**
 * Migration CLI Script
 * Run database migrations from command line
 */

require_once __DIR__ . '/app/core/Autoloader.php';

use App\Core\Autoloader;
use App\Core\Migration;
use App\Core\Database;

// Initialize autoloader
$autoloader = new Autoloader();
$autoloader->register();

// Define APP_ROOT constant
define('APP_ROOT', __DIR__);

// Load environment variables if .env file exists
if (file_exists(__DIR__ . '/.env')) {
    $lines = file(__DIR__ . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos($line, '=') !== false && strpos($line, '#') !== 0) {
            list($key, $value) = explode('=', $line, 2);
            $_ENV[trim($key)] = trim($value);
        }
    }
}

try {
    $migration = new Migration();
    
    $command = $argv[1] ?? 'status';
    
    switch ($command) {
        case 'migrate':
        case 'up':
            echo "Running migrations...\n";
            $result = $migration->migrate();
            if (isset($result['executed']) && !empty($result['executed'])) {
                echo "Successfully executed " . count($result['executed']) . " migrations.\n";
            } else {
                echo $result['message'] ?? "No migrations executed.\n";
            }
            break;
            
        case 'rollback':
        case 'down':
            $steps = isset($argv[2]) ? (int)$argv[2] : 1;
            echo "Rolling back {$steps} migration(s)...\n";
            $result = $migration->rollback($steps);
            if (!empty($result['rolled_back'])) {
                echo "Successfully rolled back " . count($result['rolled_back']) . " migrations.\n";
            } else {
                echo "No migrations to rollback.\n";
            }
            break;
            
        case 'status':
        default:
            echo "Migration Status:\n";
            $status = $migration->status();
            echo "Total migrations: {$status['total']}\n";
            echo "Executed: {$status['executed']}\n";
            echo "Pending: {$status['pending']}\n";
            
            if (!empty($status['pending_list'])) {
                echo "\nPending migrations:\n";
                foreach ($status['pending_list'] as $pending) {
                    echo "  - {$pending}\n";
                }
            }
            break;
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}

echo "\nUsage:\n";
echo "  php migrate.php status    - Show migration status\n";
echo "  php migrate.php migrate   - Run pending migrations\n";
echo "  php migrate.php rollback [steps] - Rollback migrations\n";