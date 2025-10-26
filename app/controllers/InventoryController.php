<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Asset;
use App\Models\AssetIssue;
use App\Models\Student;
use App\Models\User;
use App\Services\InventoryService;

/**
 * Inventory Controller
 * Handles school inventory and asset management
 */
class InventoryController extends Controller
{
    private $inventoryService;

    public function __construct()
    {
        parent::__construct();
        $this->inventoryService = new InventoryService();
    }

    /**
     * Display inventory dashboard
     */
    public function index()
    {
        $this->requireAuth();
        $schoolId = $this->getSchoolId();
        
        // Get inventory statistics
        $assetStats = Asset::getStatistics($schoolId);
        $issueStats = AssetIssue::getStatistics($schoolId);
        
        // Get alerts
        $lowStockAssets = Asset::lowStock($schoolId);
        $expiringWarranty = Asset::expiringWarranty($schoolId, 30);
        $overdueIssues = AssetIssue::overdueIssues($schoolId);
        
        // Get recent activities
        $recentIssues = AssetIssue::forSchool($schoolId)
                                 ->orderBy('created_at', 'DESC')
                                 ->limit(5)
                                 ->get();
        
        $data = [
            'asset_stats' => $assetStats,
            'issue_stats' => $issueStats,
            'low_stock_assets' => $lowStockAssets,
            'expiring_warranty' => $expiringWarranty,
            'overdue_issues' => $overdueIssues,
            'recent_issues' => $recentIssues
        ];
        
        $this->view('inventory/dashboard', $data);
    }

    /**
     * Display assets list
     */
    public function assets()
    {
        $this->requireAuth();
        $schoolId = $this->getSchoolId();
        
        $filters = [
            'school_id' => $schoolId,
            'search' => $_GET['search'] ?? '',
            'category' => $_GET['category'] ?? '',
            'subcategory' => $_GET['subcategory'] ?? '',
            'brand' => $_GET['brand'] ?? '',
            'location' => $_GET['location'] ?? '',
            'status' => $_GET['status'] ?? '',
            'availability' => $_GET['availability'] ?? '',
            'sort_by' => $_GET['sort_by'] ?? 'name',
            'sort_order' => $_GET['sort_order'] ?? 'ASC'
        ];
        
        $page = (int) ($_GET['page'] ?? 1);
        $perPage = 20;
        
        $assets = Asset::searchWithPagination($filters, $perPage, $page);
        $categories = Asset::getCategories($schoolId);
        $brands = Asset::getBrands($schoolId);
        $locations = Asset::getLocations($schoolId);
        
        // Get subcategories for selected category
        $subcategories = [];
        if (!empty($filters['category'])) {
            $subcategories = Asset::getSubcategories($filters['category'], $schoolId);
        }
        
        $data = [
            'assets' => $assets,
            'categories' => $categories,
            'subcategories' => $subcategories,
            'brands' => $brands,
            'locations' => $locations,
            'filters' => $filters,
            'current_page' => $page
        ];
        
        $this->view('inventory/assets/index', $data);
    }

    /**
     * Show asset creation form
     */
    public function createAsset()
    {
        $this->requireAuth(['admin', 'teacher']);
        $schoolId = $this->getSchoolId();
        
        $categories = [
            'uniform' => 'Uniform',
            'lab_equipment' => 'Lab Equipment',
            'sports' => 'Sports Equipment',
            'furniture' => 'Furniture',
            'electronics' => 'Electronics',
            'stationery' => 'Stationery',
            'other' => 'Other'
        ];
        
        $data = [
            'categories' => $categories
        ];
        
        $this->view('inventory/assets/create', $data);
    }

    /**
     * Store new asset
     */
    public function storeAsset()
    {
        $this->requireAuth(['admin', 'teacher']);
        $this->requirePost();
        
        $schoolId = $this->getSchoolId();
        
        $assetData = [
            'asset_code' => trim($_POST['asset_code'] ?? ''),
            'name' => trim($_POST['name'] ?? ''),
            'category' => $_POST['category'] ?? '',
            'subcategory' => trim($_POST['subcategory'] ?? '') ?: null,
            'description' => trim($_POST['description'] ?? '') ?: null,
            'brand' => trim($_POST['brand'] ?? '') ?: null,
            'model' => trim($_POST['model'] ?? '') ?: null,
            'serial_number' => trim($_POST['serial_number'] ?? '') ?: null,
            'purchase_date' => $_POST['purchase_date'] ?: null,
            'purchase_price' => !empty($_POST['purchase_price']) ? (float) $_POST['purchase_price'] : null,
            'vendor' => trim($_POST['vendor'] ?? '') ?: null,
            'warranty_expiry' => $_POST['warranty_expiry'] ?: null,
            'location' => trim($_POST['location'] ?? '') ?: null,
            'total_quantity' => (int) ($_POST['total_quantity'] ?? 1),
            'available_quantity' => (int) ($_POST['available_quantity'] ?? 1),
            'minimum_stock_level' => (int) ($_POST['minimum_stock_level'] ?? 0),
            'unit' => trim($_POST['unit'] ?? 'piece'),
            'condition_status' => $_POST['condition_status'] ?? 'good',
            'status' => $_POST['status'] ?? 'active',
            'school_id' => $schoolId
        ];
        
        // Generate asset code if not provided
        if (empty($assetData['asset_code'])) {
            $assetData['asset_code'] = Asset::generateAssetCode($schoolId, $assetData['category']);
        }
        
        try {
            $asset = Asset::create($assetData);
            $this->redirect('/inventory/assets', 'Asset created successfully');
        } catch (Exception $e) {
            $this->redirect('/inventory/assets/create', 'Error creating asset: ' . $e->getMessage());
        }
    }

    /**
     * Show asset details
     */
    public function showAsset($id)
    {
        $this->requireAuth();
        $schoolId = $this->getSchoolId();
        
        $asset = Asset::find($id);
        if (!$asset || $asset->school_id !== $schoolId) {
            $this->redirect('/inventory/assets', 'Asset not found');
            return;
        }
        
        $issueHistory = AssetIssue::historyForAsset($id, $schoolId, 10);
        $activeIssues = $asset->activeIssues()->get();
        
        $data = [
            'asset' => $asset,
            'issue_history' => $issueHistory,
            'active_issues' => $activeIssues
        ];
        
        $this->view('inventory/assets/show', $data);
    }

    /**
     * Show asset edit form
     */
    public function editAsset($id)
    {
        $this->requireAuth(['admin', 'teacher']);
        $schoolId = $this->getSchoolId();
        
        $asset = Asset::find($id);
        if (!$asset || $asset->school_id !== $schoolId) {
            $this->redirect('/inventory/assets', 'Asset not found');
            return;
        }
        
        $categories = [
            'uniform' => 'Uniform',
            'lab_equipment' => 'Lab Equipment',
            'sports' => 'Sports Equipment',
            'furniture' => 'Furniture',
            'electronics' => 'Electronics',
            'stationery' => 'Stationery',
            'other' => 'Other'
        ];
        
        $data = [
            'asset' => $asset,
            'categories' => $categories
        ];
        
        $this->view('inventory/assets/edit', $data);
    }

    /**
     * Update asset
     */
    public function updateAsset($id)
    {
        $this->requireAuth(['admin', 'teacher']);
        $this->requirePost();
        
        $schoolId = $this->getSchoolId();
        
        $asset = Asset::find($id);
        if (!$asset || $asset->school_id !== $schoolId) {
            $this->redirect('/inventory/assets', 'Asset not found');
            return;
        }
        
        $assetData = [
            'name' => trim($_POST['name'] ?? ''),
            'category' => $_POST['category'] ?? '',
            'subcategory' => trim($_POST['subcategory'] ?? '') ?: null,
            'description' => trim($_POST['description'] ?? '') ?: null,
            'brand' => trim($_POST['brand'] ?? '') ?: null,
            'model' => trim($_POST['model'] ?? '') ?: null,
            'serial_number' => trim($_POST['serial_number'] ?? '') ?: null,
            'purchase_date' => $_POST['purchase_date'] ?: null,
            'purchase_price' => !empty($_POST['purchase_price']) ? (float) $_POST['purchase_price'] : null,
            'vendor' => trim($_POST['vendor'] ?? '') ?: null,
            'warranty_expiry' => $_POST['warranty_expiry'] ?: null,
            'location' => trim($_POST['location'] ?? '') ?: null,
            'total_quantity' => (int) ($_POST['total_quantity'] ?? 1),
            'available_quantity' => (int) ($_POST['available_quantity'] ?? 1),
            'minimum_stock_level' => (int) ($_POST['minimum_stock_level'] ?? 0),
            'unit' => trim($_POST['unit'] ?? 'piece'),
            'condition_status' => $_POST['condition_status'] ?? 'good',
            'status' => $_POST['status'] ?? 'active'
        ];
        
        try {
            $asset->fill($assetData);
            $asset->save();
            $this->redirect('/inventory/assets/' . $id, 'Asset updated successfully');
        } catch (Exception $e) {
            $this->redirect('/inventory/assets/' . $id . '/edit', 'Error updating asset: ' . $e->getMessage());
        }
    }

    /**
     * Show asset issue form
     */
    public function issueForm($assetId = null)
    {
        $this->requireAuth(['admin', 'teacher']);
        $schoolId = $this->getSchoolId();
        
        $asset = null;
        if ($assetId) {
            $asset = Asset::find($assetId);
            if (!$asset || $asset->school_id !== $schoolId) {
                $this->redirect('/inventory/assets', 'Asset not found');
                return;
            }
        }
        
        // Get available assets if no specific asset selected
        $availableAssets = $asset ? [$asset] : Asset::available($schoolId);
        
        // Get active students
        $students = Student::forSchool($schoolId)
                          ->where('status', '=', 'active')
                          ->orderBy('first_name', 'ASC')
                          ->get();
        
        // Get teachers and staff
        $teachers = User::forSchool($schoolId)
                       ->where('role', 'IN', ['teacher', 'staff'])
                       ->orderBy('first_name', 'ASC')
                       ->get();
        
        $data = [
            'asset' => $asset,
            'available_assets' => $availableAssets,
            'students' => $students,
            'teachers' => $teachers
        ];
        
        $this->view('inventory/issue/form', $data);
    }

    /**
     * Process asset issue
     */
    public function issueAsset()
    {
        $this->requireAuth(['admin', 'teacher']);
        $this->requirePost();
        
        $schoolId = $this->getSchoolId();
        $userId = $this->getCurrentUserId();
        
        $assetId = (int) ($_POST['asset_id'] ?? 0);
        $issuedToType = $_POST['issued_to_type'] ?? '';
        $issuedToId = (int) ($_POST['issued_to_id'] ?? 0);
        $quantity = (int) ($_POST['quantity'] ?? 1);
        $expectedReturnDate = $_POST['expected_return_date'] ?: null;
        $notes = trim($_POST['notes'] ?? '');
        
        try {
            $result = $this->inventoryService->issueAsset($assetId, $issuedToType, $issuedToId, $userId, $quantity, $expectedReturnDate, $notes, $schoolId);
            
            if ($result['success']) {
                $this->redirect('/inventory/issues', 'Asset issued successfully');
            } else {
                $this->redirect('/inventory/issue', $result['message']);
            }
        } catch (Exception $e) {
            $this->redirect('/inventory/issue', 'Error issuing asset: ' . $e->getMessage());
        }
    }

    /**
     * Display asset issues
     */
    public function issues()
    {
        $this->requireAuth();
        $schoolId = $this->getSchoolId();
        
        $filters = [
            'school_id' => $schoolId,
            'search' => $_GET['search'] ?? '',
            'status' => $_GET['status'] ?? '',
            'issued_to_type' => $_GET['issued_to_type'] ?? '',
            'category' => $_GET['category'] ?? '',
            'overdue' => isset($_GET['overdue']) ? (bool) $_GET['overdue'] : false,
            'sort_by' => $_GET['sort_by'] ?? 'issue_date',
            'sort_order' => $_GET['sort_order'] ?? 'DESC'
        ];
        
        $page = (int) ($_GET['page'] ?? 1);
        $perPage = 20;
        
        $issues = AssetIssue::searchWithPagination($filters, $perPage, $page);
        $categories = Asset::getCategories($schoolId);
        
        $data = [
            'issues' => $issues,
            'categories' => $categories,
            'filters' => $filters,
            'current_page' => $page
        ];
        
        $this->view('inventory/issues/index', $data);
    }

    /**
     * Show asset return form
     */
    public function returnForm($issueId)
    {
        $this->requireAuth(['admin', 'teacher']);
        $schoolId = $this->getSchoolId();
        
        $issue = AssetIssue::find($issueId);
        if (!$issue || $issue->school_id !== $schoolId || $issue->status !== 'issued') {
            $this->redirect('/inventory/issues', 'Issue not found or already returned');
            return;
        }
        
        $asset = $issue->asset();
        $issuedTo = $issue->issuedTo();
        
        $data = [
            'issue' => $issue,
            'asset' => $asset,
            'issued_to' => $issuedTo
        ];
        
        $this->view('inventory/return/form', $data);
    }

    /**
     * Process asset return
     */
    public function returnAsset()
    {
        $this->requireAuth(['admin', 'teacher']);
        $this->requirePost();
        
        $schoolId = $this->getSchoolId();
        $userId = $this->getCurrentUserId();
        
        $issueId = (int) ($_POST['issue_id'] ?? 0);
        $quantity = (int) ($_POST['quantity'] ?? 1);
        $condition = $_POST['condition'] ?? 'good';
        $notes = trim($_POST['notes'] ?? '');
        
        try {
            $result = $this->inventoryService->returnAsset($issueId, $userId, $quantity, $condition, $notes, $schoolId);
            
            if ($result['success']) {
                $this->redirect('/inventory/issues', 'Asset returned successfully');
            } else {
                $this->redirect('/inventory/return/' . $issueId, $result['message']);
            }
        } catch (Exception $e) {
            $this->redirect('/inventory/return/' . $issueId, 'Error returning asset: ' . $e->getMessage());
        }
    }

    /**
     * Display low stock alerts
     */
    public function lowStock()
    {
        $this->requireAuth();
        $schoolId = $this->getSchoolId();
        
        $lowStockAssets = Asset::lowStock($schoolId);
        
        $data = [
            'low_stock_assets' => $lowStockAssets
        ];
        
        $this->view('inventory/alerts/low_stock', $data);
    }

    /**
     * Display warranty expiry alerts
     */
    public function warrantyExpiry()
    {
        $this->requireAuth();
        $schoolId = $this->getSchoolId();
        
        $days = (int) ($_GET['days'] ?? 30);
        $expiringAssets = Asset::expiringWarranty($schoolId, $days);
        
        $data = [
            'expiring_assets' => $expiringAssets,
            'days' => $days
        ];
        
        $this->view('inventory/alerts/warranty_expiry', $data);
    }

    /**
     * Generate inventory reports
     */
    public function reports()
    {
        $this->requireAuth(['admin', 'teacher']);
        $schoolId = $this->getSchoolId();
        
        $reportType = $_GET['type'] ?? 'summary';
        
        switch ($reportType) {
            case 'summary':
                $data = $this->inventoryService->getSummaryReport($schoolId);
                break;
            case 'category':
                $data = $this->inventoryService->getCategoryReport($schoolId);
                break;
            case 'utilization':
                $data = $this->inventoryService->getUtilizationReport($schoolId);
                break;
            case 'valuation':
                $data = $this->inventoryService->getValuationReport($schoolId);
                break;
            default:
                $data = $this->inventoryService->getSummaryReport($schoolId);
        }
        
        $data['report_type'] = $reportType;
        $this->view('inventory/reports/index', $data);
    }

    /**
     * Export inventory data
     */
    public function export()
    {
        $this->requireAuth(['admin', 'teacher']);
        $schoolId = $this->getSchoolId();
        
        $type = $_GET['type'] ?? 'assets';
        $format = $_GET['format'] ?? 'csv';
        
        try {
            switch ($type) {
                case 'assets':
                    $data = Asset::exportData(['school_id' => $schoolId], $format);
                    $filename = 'assets_' . date('Y-m-d');
                    break;
                case 'issues':
                    $data = AssetIssue::exportData(['school_id' => $schoolId], $format);
                    $filename = 'asset_issues_' . date('Y-m-d');
                    break;
                case 'low_stock':
                    $lowStockAssets = Asset::lowStock($schoolId);
                    $data = [];
                    foreach ($lowStockAssets as $asset) {
                        $data[] = $asset->toArray();
                    }
                    $filename = 'low_stock_assets_' . date('Y-m-d');
                    break;
                default:
                    throw new Exception('Invalid export type');
            }
            
            $this->exportToCsv($data, $filename);
        } catch (Exception $e) {
            $this->redirect('/inventory', 'Error exporting data: ' . $e->getMessage());
        }
    }

    /**
     * Get subcategories for category (AJAX)
     */
    public function getSubcategories()
    {
        $this->requireAuth();
        $schoolId = $this->getSchoolId();
        
        $category = $_GET['category'] ?? '';
        
        if (empty($category)) {
            $this->jsonResponse(['success' => false, 'message' => 'Category is required']);
            return;
        }
        
        try {
            $subcategories = Asset::getSubcategories($category, $schoolId);
            $this->jsonResponse(['success' => true, 'subcategories' => $subcategories]);
        } catch (Exception $e) {
            $this->jsonResponse(['success' => false, 'message' => 'Error getting subcategories: ' . $e->getMessage()]);
        }
    }

    /**
     * Update stock levels (bulk operation)
     */
    public function updateStock()
    {
        $this->requireAuth(['admin']);
        $this->requirePost();
        
        $schoolId = $this->getSchoolId();
        $updates = $_POST['updates'] ?? [];
        
        try {
            $result = $this->inventoryService->bulkUpdateStock($updates, $schoolId);
            
            if ($result['success']) {
                $this->redirect('/inventory/assets', 'Stock levels updated successfully');
            } else {
                $this->redirect('/inventory/assets', $result['message']);
            }
        } catch (Exception $e) {
            $this->redirect('/inventory/assets', 'Error updating stock: ' . $e->getMessage());
        }
    }
}