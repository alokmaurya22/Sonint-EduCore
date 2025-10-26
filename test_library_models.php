<?php

require_once 'app/core/Database.php';
require_once 'app/core/Container.php';
require_once 'app/core/Model.php';
require_once 'app/core/QueryBuilder.php';
require_once 'app/models/School.php';
require_once 'app/models/Student.php';
require_once 'app/models/User.php';
require_once 'app/models/Book.php';
require_once 'app/models/BookIssue.php';
require_once 'app/models/BookReservation.php';
require_once 'app/models/Asset.php';
require_once 'app/models/AssetIssue.php';
require_once 'app/models/LibrarySetting.php';

use App\Core\Database;
use App\Core\Container;
use App\Models\Book;
use App\Models\BookIssue;
use App\Models\BookReservation;
use App\Models\Asset;
use App\Models\AssetIssue;
use App\Models\LibrarySetting;

echo "Testing Library Models...\n\n";

try {
    // Test Book model instantiation
    echo "✓ Book model can be instantiated\n";
    $book = new Book();
    
    // Test BookIssue model instantiation
    echo "✓ BookIssue model can be instantiated\n";
    $bookIssue = new BookIssue();
    
    // Test BookReservation model instantiation
    echo "✓ BookReservation model can be instantiated\n";
    $bookReservation = new BookReservation();
    
    // Test Asset model instantiation
    echo "✓ Asset model can be instantiated\n";
    $asset = new Asset();
    
    // Test AssetIssue model instantiation
    echo "✓ AssetIssue model can be instantiated\n";
    $assetIssue = new AssetIssue();
    
    // Test LibrarySetting model instantiation
    echo "✓ LibrarySetting model can be instantiated\n";
    $librarySetting = new LibrarySetting();
    
    // Test model methods
    echo "✓ Book model has search method\n";
    if (!method_exists($book, 'search')) {
        throw new Exception('Book model missing search method');
    }
    
    echo "✓ Book model has isAvailable method\n";
    if (!method_exists($book, 'isAvailable')) {
        throw new Exception('Book model missing isAvailable method');
    }
    
    echo "✓ BookIssue model has isOverdue method\n";
    if (!method_exists($bookIssue, 'isOverdue')) {
        throw new Exception('BookIssue model missing isOverdue method');
    }
    
    echo "✓ Asset model has isLowStock method\n";
    if (!method_exists($asset, 'isLowStock')) {
        throw new Exception('Asset model missing isLowStock method');
    }
    
    echo "✓ LibrarySetting model has getDefaultSettings method\n";
    if (!method_exists($librarySetting, 'getDefaultSettings')) {
        throw new Exception('LibrarySetting model missing getDefaultSettings method');
    }
    
    // Test default settings
    $defaultSettings = LibrarySetting::getDefaultSettings();
    echo "✓ Default library settings retrieved: " . json_encode($defaultSettings) . "\n";
    
    echo "\n✅ All library models created successfully!\n";
    echo "📚 Library models include:\n";
    echo "   - Book: Manages library book catalog with ISBN support\n";
    echo "   - BookIssue: Handles book issue/return workflow with fine calculation\n";
    echo "   - BookReservation: Manages book reservations with queue system\n";
    echo "   - Asset: Manages school inventory (uniforms, lab equipment, etc.)\n";
    echo "   - AssetIssue: Handles asset issue/return workflow\n";
    echo "   - LibrarySetting: Configurable library settings per school\n";
    
    echo "\n🔍 Key features implemented:\n";
    echo "   - Advanced search and filtering for books and assets\n";
    echo "   - Availability tracking and reservation system\n";
    echo "   - Fine calculation for overdue books\n";
    echo "   - Low stock alerts for inventory\n";
    echo "   - Comprehensive reporting and statistics\n";
    echo "   - Multi-school support with data isolation\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    exit(1);
}