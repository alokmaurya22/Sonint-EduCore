<?php

namespace App\Models;

use App\Core\Model;
use PDO;

/**
 * Asset Model
 * Represents school inventory assets like uniforms, lab equipment, etc.
 */
class Asset extends Model
{
    protected $table = 'assets';
    
    protected $fillable = [
        'asset_code',
        'name',
        'category',
        'subcategory',
        'description',
        'brand',
        'model',
        'serial_number',
        'purchase_date',
        'purchase_price',
        'vendor',
        'warranty_expiry',
        'location',
        'total_quantity',
        'available_quantity',
        'minimum_stock_level',
        'unit',
        'condition_status',
        'status',
        'school_id'
    ];

    protected $guarded = [
        'id',
        'created_at',
        'updated_at'
    ];

    /**
     * Get asset's school
     */
    public function school(): ?School
    {
        return School::find($this->school_id);
    }

    /**
     * Get asset issues
     */
    public function issues()
    {
        return AssetIssue::where('asset_id', $this->id);
    }

    /**
     * Get active asset issues
     */
    public function activeIssues()
    {
        return AssetIssue::where('asset_id', $this->id)
                        ->where('status', 'issued');
    }

    /**
     * Check if asset is available for issue
     */
    public function isAvailable(int $quantity = 1): bool
    {
        return $this->available_quantity >= $quantity && $this->status === 'active';
    }

    /**
     * Check if asset is low stock
     */
    public function isLowStock(): bool
    {
        return $this->available_quantity <= $this->minimum_stock_level;
    }

    /**
     * Get availability status
     */
    public function getAvailabilityStatus(): string
    {
        if ($this->status !== 'active') {
            return ucfirst($this->status);
        }
        
        if ($this->available_quantity > 0) {
            $status = "Available ({$this->available_quantity} of {$this->total_quantity} {$this->unit})";
            if ($this->isLowStock()) {
                $status .= " - Low Stock";
            }
            return $status;
        }
        
        return "Not Available (All items issued)";
    }

    /**
     * Search assets with advanced filters
     */
    public static function search(string $term, int $schoolId, array $filters = []): array
    {
        $instance = new static();
        $db = $instance->db;
        
        $sql = "SELECT * FROM {$instance->table} WHERE school_id = ?";
        $bindings = [$schoolId];
        
        // Apply search term
        if (!empty($term)) {
            $sql .= " AND (name LIKE ? OR asset_code LIKE ? OR brand LIKE ? OR model LIKE ? OR serial_number LIKE ? OR description LIKE ?)";
            $searchTerm = "%{$term}%";
            $bindings = array_merge($bindings, [$searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm]);
        }
        
        // Apply filters
        if (!empty($filters['category'])) {
            $sql .= " AND category = ?";
            $bindings[] = $filters['category'];
        }
        
        if (!empty($filters['subcategory'])) {
            $sql .= " AND subcategory = ?";
            $bindings[] = $filters['subcategory'];
        }
        
        if (!empty($filters['brand'])) {
            $sql .= " AND brand LIKE ?";
            $bindings[] = "%{$filters['brand']}%";
        }
        
        if (!empty($filters['location'])) {
            $sql .= " AND location LIKE ?";
            $bindings[] = "%{$filters['location']}%";
        }
        
        if (!empty($filters['status'])) {
            $sql .= " AND status = ?";
            $bindings[] = $filters['status'];
        }
        
        if (!empty($filters['condition_status'])) {
            $sql .= " AND condition_status = ?";
            $bindings[] = $filters['condition_status'];
        }
        
        if (!empty($filters['availability'])) {
            if ($filters['availability'] === 'available') {
                $sql .= " AND available_quantity > 0 AND status = 'active'";
            } elseif ($filters['availability'] === 'unavailable') {
                $sql .= " AND (available_quantity = 0 OR status != 'active')";
            } elseif ($filters['availability'] === 'low_stock') {
                $sql .= " AND available_quantity <= minimum_stock_level AND status = 'active'";
            }
        }
        
        if (!empty($filters['purchase_date_from'])) {
            $sql .= " AND purchase_date >= ?";
            $bindings[] = $filters['purchase_date_from'];
        }
        
        if (!empty($filters['purchase_date_to'])) {
            $sql .= " AND purchase_date <= ?";
            $bindings[] = $filters['purchase_date_to'];
        }
        
        if (!empty($filters['warranty_expiring'])) {
            $days = $filters['warranty_expiring_days'] ?? 30;
            $endDate = date('Y-m-d', strtotime("+{$days} days"));
            $sql .= " AND warranty_expiry IS NOT NULL AND warranty_expiry > CURDATE() AND warranty_expiry <= ?";
            $bindings[] = $endDate;
        }
        
        $sql .= " ORDER BY name ASC LIMIT 100";
        
        $stmt = $db->prepare($sql);
        $stmt->execute($bindings);
        
        $results = [];
        while ($data = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $results[] = $instance->newFromBuilder($data);
        }
        
        return $results;
    }

    /**
     * Get assets with pagination and filters
     */
    public static function searchWithPagination(array $filters = [], int $perPage = 20, int $page = 1): array
    {
        $instance = new static();
        $db = $instance->db;
        $schoolId = $filters['school_id'] ?? 0;
        
        // Build base query
        $whereConditions = ["school_id = ?"];
        $bindings = [$schoolId];
        
        // Apply search term
        if (!empty($filters['search'])) {
            $term = $filters['search'];
            $whereConditions[] = "(name LIKE ? OR asset_code LIKE ? OR brand LIKE ? OR model LIKE ? OR serial_number LIKE ? OR description LIKE ?)";
            $searchTerm = "%{$term}%";
            $bindings = array_merge($bindings, [$searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm]);
        }
        
        // Apply other filters
        if (!empty($filters['category'])) {
            $whereConditions[] = "category = ?";
            $bindings[] = $filters['category'];
        }
        
        if (!empty($filters['subcategory'])) {
            $whereConditions[] = "subcategory = ?";
            $bindings[] = $filters['subcategory'];
        }
        
        if (!empty($filters['brand'])) {
            $whereConditions[] = "brand LIKE ?";
            $bindings[] = "%{$filters['brand']}%";
        }
        
        if (!empty($filters['location'])) {
            $whereConditions[] = "location LIKE ?";
            $bindings[] = "%{$filters['location']}%";
        }
        
        if (!empty($filters['status'])) {
            $whereConditions[] = "status = ?";
            $bindings[] = $filters['status'];
        }
        
        if (!empty($filters['condition_status'])) {
            $whereConditions[] = "condition_status = ?";
            $bindings[] = $filters['condition_status'];
        }
        
        if (!empty($filters['availability'])) {
            if ($filters['availability'] === 'available') {
                $whereConditions[] = "available_quantity > 0 AND status = 'active'";
            } elseif ($filters['availability'] === 'unavailable') {
                $whereConditions[] = "(available_quantity = 0 OR status != 'active')";
            } elseif ($filters['availability'] === 'low_stock') {
                $whereConditions[] = "available_quantity <= minimum_stock_level AND status = 'active'";
            }
        }
        
        if (!empty($filters['purchase_date_from'])) {
            $whereConditions[] = "purchase_date >= ?";
            $bindings[] = $filters['purchase_date_from'];
        }
        
        if (!empty($filters['purchase_date_to'])) {
            $whereConditions[] = "purchase_date <= ?";
            $bindings[] = $filters['purchase_date_to'];
        }
        
        if (!empty($filters['warranty_expiring'])) {
            $days = $filters['warranty_expiring_days'] ?? 30;
            $endDate = date('Y-m-d', strtotime("+{$days} days"));
            $whereConditions[] = "warranty_expiry IS NOT NULL AND warranty_expiry > CURDATE() AND warranty_expiry <= ?";
            $bindings[] = $endDate;
        }
        
        $whereClause = implode(' AND ', $whereConditions);
        
        // Get total count
        $countSql = "SELECT COUNT(*) as total FROM {$instance->table} WHERE {$whereClause}";
        $countStmt = $db->prepare($countSql);
        $countStmt->execute($bindings);
        $total = (int) $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        // Apply sorting
        $sortBy = $filters['sort_by'] ?? 'name';
        $sortOrder = $filters['sort_order'] ?? 'ASC';
        
        // Validate sort column to prevent SQL injection
        $allowedSortColumns = ['name', 'asset_code', 'category', 'brand', 'purchase_date', 'available_quantity', 'created_at'];
        if (!in_array($sortBy, $allowedSortColumns)) {
            $sortBy = 'name';
        }
        
        $sortOrder = strtoupper($sortOrder) === 'DESC' ? 'DESC' : 'ASC';
        
        // Apply pagination
        $offset = ($page - 1) * $perPage;
        
        // Build final query
        $sql = "SELECT * FROM {$instance->table} WHERE {$whereClause} ORDER BY {$sortBy} {$sortOrder} LIMIT {$perPage} OFFSET {$offset}";
        
        $stmt = $db->prepare($sql);
        $stmt->execute($bindings);
        
        // Convert to model instances
        $models = [];
        while ($data = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $models[] = $instance->newFromBuilder($data);
        }
        
        return [
            'data' => $models,
            'total' => $total,
            'per_page' => $perPage,
            'current_page' => $page,
            'last_page' => ceil($total / $perPage),
            'from' => $offset + 1,
            'to' => min($offset + $perPage, $total)
        ];
    }

    /**
     * Get assets by category
     */
    public static function byCategory(string $category, int $schoolId): array
    {
        return static::forSchool($schoolId)
                    ->where('category', '=', $category)
                    ->where('status', '=', 'active')
                    ->orderBy('name', 'ASC')
                    ->get();
    }

    /**
     * Get available assets
     */
    public static function available(int $schoolId): array
    {
        $instance = new static();
        $db = $instance->db;
        
        $sql = "SELECT * FROM {$instance->table} WHERE school_id = ? AND available_quantity > 0 AND status = 'active' ORDER BY name ASC";
        $stmt = $db->prepare($sql);
        $stmt->execute([$schoolId]);
        
        $results = [];
        while ($data = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $results[] = $instance->newFromBuilder($data);
        }
        
        return $results;
    }

    /**
     * Get low stock assets
     */
    public static function lowStock(int $schoolId): array
    {
        $instance = new static();
        $db = $instance->db;
        
        $sql = "SELECT * FROM {$instance->table} WHERE school_id = ? AND available_quantity <= minimum_stock_level AND status = 'active' ORDER BY available_quantity ASC";
        $stmt = $db->prepare($sql);
        $stmt->execute([$schoolId]);
        
        $results = [];
        while ($data = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $results[] = $instance->newFromBuilder($data);
        }
        
        return $results;
    }

    /**
     * Get assets with expiring warranty
     */
    public static function expiringWarranty(int $schoolId, int $days = 30): array
    {
        $instance = new static();
        $db = $instance->db;
        $endDate = date('Y-m-d', strtotime("+{$days} days"));
        
        $sql = "SELECT * FROM {$instance->table} WHERE school_id = ? AND warranty_expiry IS NOT NULL AND warranty_expiry > CURDATE() AND warranty_expiry <= ? AND status = 'active' ORDER BY warranty_expiry ASC";
        $stmt = $db->prepare($sql);
        $stmt->execute([$schoolId, $endDate]);
        
        $results = [];
        while ($data = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $results[] = $instance->newFromBuilder($data);
        }
        
        return $results;
    }

    /**
     * Issue asset to user
     */
    public function issueToUser(string $userType, int $userId, int $issuedBy, int $quantity = 1, string $expectedReturnDate = null): ?AssetIssue
    {
        if (!$this->isAvailable($quantity)) {
            return null;
        }
        
        // Create asset issue record
        $issue = AssetIssue::create([
            'asset_id' => $this->id,
            'issued_to_type' => $userType,
            'issued_to_id' => $userId,
            'issued_by' => $issuedBy,
            'quantity' => $quantity,
            'issue_date' => date('Y-m-d'),
            'expected_return_date' => $expectedReturnDate,
            'condition_on_issue' => $this->condition_status,
            'status' => 'issued',
            'school_id' => $this->school_id
        ]);
        
        // Update available quantity
        $this->available_quantity -= $quantity;
        $this->save();
        
        return $issue;
    }

    /**
     * Return asset from user
     */
    public function returnFromUser(int $issueId, int $returnedBy, int $quantity, string $condition = 'good'): bool
    {
        $issue = AssetIssue::find($issueId);
        
        if (!$issue || $issue->asset_id !== $this->id || $issue->status !== 'issued') {
            return false;
        }
        
        // Update issue record
        $issue->return_date = date('Y-m-d');
        $issue->returned_by = $returnedBy;
        $issue->condition_on_return = $condition;
        $issue->status = 'returned';
        $issue->save();
        
        // Update available quantity
        $this->available_quantity += $quantity;
        $this->save();
        
        return true;
    }

    /**
     * Get asset categories for school
     */
    public static function getCategories(int $schoolId): array
    {
        $instance = new static();
        $db = $instance->db;
        
        $sql = "SELECT DISTINCT category FROM {$instance->table} WHERE school_id = ? ORDER BY category ASC";
        $stmt = $db->prepare($sql);
        $stmt->execute([$schoolId]);
        
        $categories = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $categories[] = $row['category'];
        }
        
        return $categories;
    }

    /**
     * Get asset subcategories for category
     */
    public static function getSubcategories(string $category, int $schoolId): array
    {
        $instance = new static();
        $db = $instance->db;
        
        $sql = "SELECT DISTINCT subcategory FROM {$instance->table} WHERE school_id = ? AND category = ? AND subcategory IS NOT NULL ORDER BY subcategory ASC";
        $stmt = $db->prepare($sql);
        $stmt->execute([$schoolId, $category]);
        
        $subcategories = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $subcategories[] = $row['subcategory'];
        }
        
        return $subcategories;
    }

    /**
     * Get asset brands for school
     */
    public static function getBrands(int $schoolId): array
    {
        $instance = new static();
        $db = $instance->db;
        
        $sql = "SELECT DISTINCT brand FROM {$instance->table} WHERE school_id = ? AND brand IS NOT NULL ORDER BY brand ASC";
        $stmt = $db->prepare($sql);
        $stmt->execute([$schoolId]);
        
        $brands = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $brands[] = $row['brand'];
        }
        
        return $brands;
    }

    /**
     * Get asset locations for school
     */
    public static function getLocations(int $schoolId): array
    {
        $instance = new static();
        $db = $instance->db;
        
        $sql = "SELECT DISTINCT location FROM {$instance->table} WHERE school_id = ? AND location IS NOT NULL ORDER BY location ASC";
        $stmt = $db->prepare($sql);
        $stmt->execute([$schoolId]);
        
        $locations = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $locations[] = $row['location'];
        }
        
        return $locations;
    }

    /**
     * Get inventory statistics
     */
    public static function getStatistics(int $schoolId): array
    {
        $instance = new static();
        $db = $instance->db;
        
        // Total assets
        $totalAssets = static::forSchool($schoolId)->count();
        
        // Total quantity
        $totalQuantityStmt = $db->prepare("SELECT SUM(total_quantity) as total FROM {$instance->table} WHERE school_id = ?");
        $totalQuantityStmt->execute([$schoolId]);
        $totalQuantity = (int) $totalQuantityStmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        // Available quantity
        $availableQuantityStmt = $db->prepare("SELECT SUM(available_quantity) as available FROM {$instance->table} WHERE school_id = ? AND status = 'active'");
        $availableQuantityStmt->execute([$schoolId]);
        $availableQuantity = (int) $availableQuantityStmt->fetch(PDO::FETCH_ASSOC)['available'];
        
        // Issued quantity
        $issuedQuantity = $totalQuantity - $availableQuantity;
        
        // Low stock items
        $lowStockStmt = $db->prepare("SELECT COUNT(*) as count FROM {$instance->table} WHERE school_id = ? AND available_quantity <= minimum_stock_level AND status = 'active'");
        $lowStockStmt->execute([$schoolId]);
        $lowStockItems = (int) $lowStockStmt->fetch(PDO::FETCH_ASSOC)['count'];
        
        // Categories count
        $categoriesCount = count(static::getCategories($schoolId));
        
        // Total value
        $totalValueStmt = $db->prepare("SELECT SUM(total_quantity * purchase_price) as total_value FROM {$instance->table} WHERE school_id = ? AND purchase_price IS NOT NULL");
        $totalValueStmt->execute([$schoolId]);
        $totalValue = (float) $totalValueStmt->fetch(PDO::FETCH_ASSOC)['total_value'];
        
        return [
            'total_assets' => $totalAssets,
            'total_quantity' => $totalQuantity,
            'available_quantity' => $availableQuantity,
            'issued_quantity' => $issuedQuantity,
            'low_stock_items' => $lowStockItems,
            'categories_count' => $categoriesCount,
            'total_value' => $totalValue,
            'utilization_rate' => $totalQuantity > 0 ? round(($issuedQuantity / $totalQuantity) * 100, 1) : 0
        ];
    }

    /**
     * Validate asset data
     */
    public function validate(array $rules = []): array
    {
        $defaultRules = [
            'asset_code' => 'required|string|max:50|unique:assets,asset_code,' . ($this->id ?? 'NULL'),
            'name' => 'required|string|max:255',
            'category' => 'required|in:uniform,lab_equipment,sports,furniture,electronics,stationery,other',
            'subcategory' => 'string|max:100',
            'brand' => 'string|max:100',
            'model' => 'string|max:100',
            'serial_number' => 'string|max:100',
            'purchase_date' => 'date',
            'purchase_price' => 'numeric|min:0',
            'vendor' => 'string|max:255',
            'warranty_expiry' => 'date|after:purchase_date',
            'location' => 'string|max:255',
            'total_quantity' => 'required|integer|min:1',
            'available_quantity' => 'required|integer|min:0',
            'minimum_stock_level' => 'integer|min:0',
            'unit' => 'string|max:50',
            'condition_status' => 'in:excellent,good,fair,poor,damaged',
            'status' => 'in:active,inactive,maintenance,disposed',
            'school_id' => 'required|integer|exists:schools,id'
        ];

        return parent::validate(array_merge($defaultRules, $rules));
    }

    /**
     * Generate unique asset code
     */
    public static function generateAssetCode(int $schoolId, string $category): string
    {
        $school = School::find($schoolId);
        $prefix = $school ? strtoupper(substr($school->code, 0, 2)) : 'AS';
        $categoryCode = strtoupper(substr($category, 0, 3));
        
        // Get last asset code for this category
        $lastAsset = static::forSchool($schoolId)
                          ->where('category', '=', $category)
                          ->orderBy('id', 'DESC')
                          ->first();
        
        $nextNumber = $lastAsset ? ($lastAsset->id + 1) : 1;
        
        return $prefix . $categoryCode . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Export assets data
     */
    public static function exportData(array $filters = [], string $format = 'csv'): array
    {
        $assets = static::searchWithPagination($filters, 1000, 1); // Get up to 1000 records
        
        $data = [];
        foreach ($assets['data'] as $asset) {
            $data[] = [
                'asset_code' => $asset->asset_code,
                'name' => $asset->name,
                'category' => $asset->category,
                'subcategory' => $asset->subcategory,
                'brand' => $asset->brand,
                'model' => $asset->model,
                'serial_number' => $asset->serial_number,
                'purchase_date' => $asset->purchase_date,
                'purchase_price' => $asset->purchase_price,
                'vendor' => $asset->vendor,
                'warranty_expiry' => $asset->warranty_expiry,
                'location' => $asset->location,
                'total_quantity' => $asset->total_quantity,
                'available_quantity' => $asset->available_quantity,
                'minimum_stock_level' => $asset->minimum_stock_level,
                'unit' => $asset->unit,
                'condition_status' => $asset->condition_status,
                'status' => $asset->status,
                'created_at' => $asset->created_at
            ];
        }
        
        return $data;
    }
}