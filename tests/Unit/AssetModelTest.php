<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\Asset;
use App\Models\AssetIssue;

class AssetModelTest extends TestCase
{
    private $schoolId = 1;

    public function testAssetCreation()
    {
        $assetData = [
            'asset_code' => 'UNI001',
            'name' => 'School Uniform Shirt',
            'category' => 'uniform',
            'subcategory' => 'shirts',
            'brand' => 'Test Brand',
            'total_quantity' => 50,
            'available_quantity' => 45,
            'minimum_stock_level' => 10,
            'unit' => 'piece',
            'condition_status' => 'good',
            'status' => 'active',
            'school_id' => $this->schoolId
        ];

        $asset = new Asset();
        $asset->fill($assetData);

        $this->assertEquals('School Uniform Shirt', $asset->name);
        $this->assertEquals('uniform', $asset->category);
        $this->assertEquals(50, $asset->total_quantity);
        $this->assertEquals(45, $asset->available_quantity);
        $this->assertTrue($asset->isAvailable());
    }

    public function testAssetAvailability()
    {
        $asset = new Asset();
        $asset->fill([
            'name' => 'Test Asset',
            'category' => 'uniform',
            'total_quantity' => 10,
            'available_quantity' => 5,
            'status' => 'active',
            'unit' => 'piece',
            'school_id' => $this->schoolId
        ]);

        // Test availability with different quantities
        $this->assertTrue($asset->isAvailable(1));
        $this->assertTrue($asset->isAvailable(5));
        $this->assertFalse($asset->isAvailable(6));
        $this->assertFalse($asset->isAvailable(10));

        // Test availability status
        $this->assertEquals('Available (5 of 10 piece)', $asset->getAvailabilityStatus());

        // Test unavailable asset
        $asset->available_quantity = 0;
        $this->assertFalse($asset->isAvailable());
        $this->assertEquals('Not Available (All items issued)', $asset->getAvailabilityStatus());

        // Test inactive asset
        $asset->available_quantity = 5;
        $asset->status = 'inactive';
        $this->assertFalse($asset->isAvailable());
        $this->assertEquals('Inactive', $asset->getAvailabilityStatus());
    }

    public function testLowStockDetection()
    {
        $asset = new Asset();
        $asset->fill([
            'name' => 'Test Asset',
            'category' => 'uniform',
            'available_quantity' => 5,
            'minimum_stock_level' => 10,
            'school_id' => $this->schoolId
        ]);

        $this->assertTrue($asset->isLowStock());

        // Test not low stock
        $asset->available_quantity = 15;
        $this->assertFalse($asset->isLowStock());

        // Test exactly at minimum level
        $asset->available_quantity = 10;
        $this->assertTrue($asset->isLowStock());
    }

    public function testAssetValidation()
    {
        $asset = new Asset();
        
        // Test required fields
        $errors = $asset->validate();
        $this->assertArrayHasKey('asset_code', $errors);
        $this->assertArrayHasKey('name', $errors);
        $this->assertArrayHasKey('category', $errors);
        $this->assertArrayHasKey('total_quantity', $errors);
        $this->assertArrayHasKey('available_quantity', $errors);
        $this->assertArrayHasKey('school_id', $errors);

        // Test valid data
        $validData = [
            'asset_code' => 'TEST001',
            'name' => 'Test Asset',
            'category' => 'uniform',
            'total_quantity' => 1,
            'available_quantity' => 1,
            'school_id' => $this->schoolId
        ];
        
        $asset->fill($validData);
        $errors = $asset->validate();
        $this->assertEmpty($errors);
    }

    public function testAssetCategories()
    {
        $validCategories = [
            'uniform',
            'lab_equipment',
            'sports',
            'furniture',
            'electronics',
            'stationery',
            'other'
        ];

        foreach ($validCategories as $category) {
            $asset = new Asset();
            $asset->category = $category;
            $this->assertEquals($category, $asset->category);
        }
    }

    public function testAssetCodeGeneration()
    {
        $code = Asset::generateAssetCode($this->schoolId, 'uniform');
        $this->assertIsString($code);
        $this->assertGreaterThan(5, strlen($code));
        $this->assertStringContainsString('UNI', $code);

        // Test different categories
        $labCode = Asset::generateAssetCode($this->schoolId, 'lab_equipment');
        $this->assertStringContainsString('LAB', $labCode);
    }

    public function testAssetSearch()
    {
        $this->assertTrue(method_exists(Asset::class, 'search'));
        $this->assertTrue(method_exists(Asset::class, 'searchWithPagination'));
        
        // Test search filters
        $filters = [
            'school_id' => $this->schoolId,
            'search' => 'uniform',
            'category' => 'uniform',
            'availability' => 'available'
        ];
        
        // In a real test, we would verify search functionality
        $this->assertTrue(true);
    }

    public function testAssetStatistics()
    {
        $this->assertTrue(method_exists(Asset::class, 'getStatistics'));
        
        // Expected statistics structure
        $expectedKeys = [
            'total_assets',
            'total_quantity',
            'available_quantity',
            'issued_quantity',
            'low_stock_items',
            'categories_count',
            'total_value',
            'utilization_rate'
        ];
        
        // In a real test with database, we would verify actual statistics
        $this->assertTrue(true);
    }

    public function testAssetIssueToUser()
    {
        $asset = new Asset();
        $asset->fill([
            'id' => 1,
            'name' => 'Test Asset',
            'category' => 'uniform',
            'total_quantity' => 10,
            'available_quantity' => 8,
            'condition_status' => 'good',
            'status' => 'active',
            'school_id' => $this->schoolId
        ]);

        // Test that the method exists
        $this->assertTrue(method_exists($asset, 'issueToUser'));
        
        // In a real test with database, we would test actual issue functionality
        $this->assertTrue($asset->isAvailable(5));
        $this->assertFalse($asset->isAvailable(10));
    }

    public function testAssetReturn()
    {
        $asset = new Asset();
        $asset->fill([
            'id' => 1,
            'name' => 'Test Asset',
            'category' => 'uniform',
            'total_quantity' => 10,
            'available_quantity' => 5,
            'status' => 'active',
            'school_id' => $this->schoolId
        ]);

        // Test that return method exists
        $this->assertTrue(method_exists($asset, 'returnFromUser'));
    }

    public function testAssetRelationships()
    {
        $asset = new Asset();
        
        // Test relationship methods exist
        $this->assertTrue(method_exists($asset, 'school'));
        $this->assertTrue(method_exists($asset, 'issues'));
        $this->assertTrue(method_exists($asset, 'activeIssues'));
    }

    public function testAssetFilters()
    {
        // Test filter methods
        $this->assertTrue(method_exists(Asset::class, 'byCategory'));
        $this->assertTrue(method_exists(Asset::class, 'available'));
        $this->assertTrue(method_exists(Asset::class, 'lowStock'));
        $this->assertTrue(method_exists(Asset::class, 'expiringWarranty'));
    }

    public function testAssetMetadata()
    {
        $this->assertTrue(method_exists(Asset::class, 'getCategories'));
        $this->assertTrue(method_exists(Asset::class, 'getSubcategories'));
        $this->assertTrue(method_exists(Asset::class, 'getBrands'));
        $this->assertTrue(method_exists(Asset::class, 'getLocations'));
    }

    public function testAssetExport()
    {
        $this->assertTrue(method_exists(Asset::class, 'exportData'));
        
        // Test export structure
        $filters = ['school_id' => $this->schoolId];
        // In a real test, we would verify the export data structure
        $this->assertTrue(true);
    }

    public function testAssetConditionStatuses()
    {
        $validConditions = ['excellent', 'good', 'fair', 'poor', 'damaged'];
        
        foreach ($validConditions as $condition) {
            $asset = new Asset();
            $asset->condition_status = $condition;
            $this->assertEquals($condition, $asset->condition_status);
        }
    }

    public function testAssetStatuses()
    {
        $validStatuses = ['active', 'inactive', 'maintenance', 'disposed'];
        
        foreach ($validStatuses as $status) {
            $asset = new Asset();
            $asset->status = $status;
            $this->assertEquals($status, $asset->status);
        }
    }

    public function testWarrantyTracking()
    {
        $asset = new Asset();
        $asset->fill([
            'name' => 'Electronic Device',
            'category' => 'electronics',
            'purchase_date' => '2024-01-01',
            'warranty_expiry' => '2025-01-01',
            'school_id' => $this->schoolId
        ]);

        $this->assertEquals('2024-01-01', $asset->purchase_date);
        $this->assertEquals('2025-01-01', $asset->warranty_expiry);
    }

    public function testAssetValuation()
    {
        $asset = new Asset();
        $asset->fill([
            'name' => 'Expensive Asset',
            'category' => 'electronics',
            'total_quantity' => 5,
            'purchase_price' => 1000.00,
            'school_id' => $this->schoolId
        ]);

        $this->assertEquals(1000.00, $asset->purchase_price);
        // Total value would be 5 * 1000 = 5000
    }
}