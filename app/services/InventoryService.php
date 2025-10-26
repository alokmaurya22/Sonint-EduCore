<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\AssetIssue;
use App\Models\Student;
use App\Models\User;
use Exception;

/**
 * Inventory Service
 * Handles inventory business logic and operations
 */
class InventoryService
{
    /**
     * Issue an asset to a user
     */
    public function issueAsset(int $assetId, string $userType, int $userId, int $issuedBy, int $quantity, ?string $expectedReturnDate, string $notes, int $schoolId): array
    {
        try {
            // Validate asset
            $asset = Asset::find($assetId);
            if (!$asset || $asset->school_id !== $schoolId) {
                return ['success' => false, 'message' => 'Asset not found'];
            }
            
            if (!$asset->isAvailable($quantity)) {
                return ['success' => false, 'message' => 'Insufficient asset quantity available'];
            }
            
            // Validate user based on type
            $user = null;
            switch ($userType) {
                case 'student':
                    $user = Student::find($userId);
                    if (!$user || $user->school_id !== $schoolId || !$user->isActive()) {
                        return ['success' => false, 'message' => 'Student not found or inactive'];
                    }
                    break;
                case 'teacher':
                case 'staff':
                    $user = User::find($userId);
                    if (!$user || $user->school_id !== $schoolId || !in_array($user->role, ['teacher', 'staff', 'admin'])) {
                        return ['success' => false, 'message' => 'User not found or invalid role'];
                    }
                    break;
                default:
                    return ['success' => false, 'message' => 'Invalid user type'];
            }
            
            // Issue the asset
            $issue = $asset->issueToUser($userType, $userId, $issuedBy, $quantity, $expectedReturnDate);
            if (!$issue) {
                return ['success' => false, 'message' => 'Failed to issue asset'];
            }
            
            // Add notes if provided
            if (!empty($notes)) {
                $issue->notes = $notes;
                $issue->save();
            }
            
            return [
                'success' => true, 
                'message' => 'Asset issued successfully',
                'issue' => $issue
            ];
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error issuing asset: ' . $e->getMessage()];
        }
    }

    /**
     * Return an asset from a user
     */
    public function returnAsset(int $issueId, int $returnedBy, int $quantity, string $condition, string $notes, int $schoolId): array
    {
        try {
            // Validate issue
            $issue = AssetIssue::find($issueId);
            if (!$issue || $issue->school_id !== $schoolId || $issue->status !== 'issued') {
                return ['success' => false, 'message' => 'Issue not found or already returned'];
            }
            
            $asset = $issue->asset();
            if (!$asset) {
                return ['success' => false, 'message' => 'Associated asset not found'];
            }
            
            // Validate quantity
            if ($quantity > $issue->quantity) {
                return ['success' => false, 'message' => 'Return quantity cannot exceed issued quantity'];
            }
            
            // Update issue record
            $issue->return_date = date('Y-m-d');
            $issue->returned_by = $returnedBy;
            $issue->condition_on_return = $condition;
            $issue->status = 'returned';
            
            if (!empty($notes)) {
                $issue->notes = ($issue->notes ? $issue->notes . "\n" : '') . "Return notes: " . $notes;
            }
            
            $issue->save();
            
            // Update asset availability
            $asset->available_quantity += $quantity;
            
            // Handle damaged/lost assets
            if (in_array($condition, ['damaged', 'lost'])) {
                $asset->total_quantity -= $quantity;
                $asset->available_quantity -= $quantity;
                
                // Update issue status
                $issue->status = $condition;
                $issue->save();
            }
            
            $asset->save();
            
            return [
                'success' => true, 
                'message' => 'Asset returned successfully',
                'issue' => $issue
            ];
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error returning asset: ' . $e->getMessage()];
        }
    }

    /**
     * Get inventory dashboard data
     */
    public function getDashboardData(int $schoolId): array
    {
        try {
            $assetStats = Asset::getStatistics($schoolId);
            $issueStats = AssetIssue::getStatistics($schoolId);
            
            // Get alerts
            $lowStockAssets = Asset::lowStock($schoolId);
            $expiringWarranty = Asset::expiringWarranty($schoolId, 30);
            $overdueIssues = AssetIssue::overdueIssues($schoolId);
            
            // Get recent activities
            $recentIssues = AssetIssue::forSchool($schoolId)
                                   ->orderBy('created_at', 'DESC')
                                   ->limit(10)
                                   ->get();
            
            $recentReturns = AssetIssue::forSchool($schoolId)
                                    ->where('status', '=', 'returned')
                                    ->orderBy('return_date', 'DESC')
                                    ->limit(10)
                                    ->get();
            
            return [
                'success' => true,
                'data' => [
                    'asset_stats' => $assetStats,
                    'issue_stats' => $issueStats,
                    'recent_issues' => $recentIssues,
                    'recent_returns' => $recentReturns,
                    'alerts' => [
                        'low_stock_count' => count($lowStockAssets),
                        'expiring_warranty_count' => count($expiringWarranty),
                        'overdue_issues_count' => count($overdueIssues),
                        'low_stock_assets' => $lowStockAssets,
                        'expiring_warranty' => $expiringWarranty,
                        'overdue_issues' => $overdueIssues
                    ]
                ]
            ];
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error getting dashboard data: ' . $e->getMessage()];
        }
    }

    /**
     * Get summary report
     */
    public function getSummaryReport(int $schoolId): array
    {
        try {
            $stats = Asset::getStatistics($schoolId);
            $issueStats = AssetIssue::getStatistics($schoolId);
            
            // Get category breakdown
            $categories = Asset::getCategories($schoolId);
            $categoryStats = [];
            
            foreach ($categories as $category) {
                $categoryAssets = Asset::byCategory($category, $schoolId);
                $totalQuantity = array_sum(array_column($categoryAssets, 'total_quantity'));
                $availableQuantity = array_sum(array_column($categoryAssets, 'available_quantity'));
                
                $categoryStats[] = [
                    'category' => $category,
                    'total_assets' => count($categoryAssets),
                    'total_quantity' => $totalQuantity,
                    'available_quantity' => $availableQuantity,
                    'issued_quantity' => $totalQuantity - $availableQuantity,
                    'utilization_rate' => $totalQuantity > 0 ? round((($totalQuantity - $availableQuantity) / $totalQuantity) * 100, 1) : 0
                ];
            }
            
            return [
                'success' => true,
                'overall_stats' => $stats,
                'issue_stats' => $issueStats,
                'category_stats' => $categoryStats
            ];
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error generating summary report: ' . $e->getMessage()];
        }
    }

    /**
     * Get category report
     */
    public function getCategoryReport(int $schoolId): array
    {
        try {
            $categories = Asset::getCategories($schoolId);
            $categoryData = [];
            
            foreach ($categories as $category) {
                $assets = Asset::byCategory($category, $schoolId);
                $subcategories = Asset::getSubcategories($category, $schoolId);
                
                $totalValue = 0;
                $totalQuantity = 0;
                $availableQuantity = 0;
                
                foreach ($assets as $asset) {
                    $totalQuantity += $asset->total_quantity;
                    $availableQuantity += $asset->available_quantity;
                    if ($asset->purchase_price) {
                        $totalValue += $asset->purchase_price * $asset->total_quantity;
                    }
                }
                
                $categoryData[] = [
                    'category' => $category,
                    'total_assets' => count($assets),
                    'subcategories' => $subcategories,
                    'total_quantity' => $totalQuantity,
                    'available_quantity' => $availableQuantity,
                    'issued_quantity' => $totalQuantity - $availableQuantity,
                    'total_value' => $totalValue,
                    'utilization_rate' => $totalQuantity > 0 ? round((($totalQuantity - $availableQuantity) / $totalQuantity) * 100, 1) : 0
                ];
            }
            
            return [
                'success' => true,
                'category_data' => $categoryData
            ];
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error generating category report: ' . $e->getMessage()];
        }
    }

    /**
     * Get utilization report
     */
    public function getUtilizationReport(int $schoolId): array
    {
        try {
            // Get most utilized assets
            $assets = Asset::forSchool($schoolId)->get();
            $utilizationData = [];
            
            foreach ($assets as $asset) {
                $issuedQuantity = $asset->total_quantity - $asset->available_quantity;
                $utilizationRate = $asset->total_quantity > 0 ? ($issuedQuantity / $asset->total_quantity) * 100 : 0;
                
                $utilizationData[] = [
                    'asset' => $asset,
                    'total_quantity' => $asset->total_quantity,
                    'available_quantity' => $asset->available_quantity,
                    'issued_quantity' => $issuedQuantity,
                    'utilization_rate' => round($utilizationRate, 1)
                ];
            }
            
            // Sort by utilization rate
            usort($utilizationData, function($a, $b) {
                return $b['utilization_rate'] <=> $a['utilization_rate'];
            });
            
            // Get issue frequency data
            $issueFrequency = AssetIssue::getStatistics($schoolId)['issues_by_category'];
            
            return [
                'success' => true,
                'utilization_data' => $utilizationData,
                'issue_frequency' => $issueFrequency
            ];
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error generating utilization report: ' . $e->getMessage()];
        }
    }

    /**
     * Get valuation report
     */
    public function getValuationReport(int $schoolId): array
    {
        try {
            $assets = Asset::forSchool($schoolId)->get();
            $valuationData = [];
            $totalValue = 0;
            $categoryValues = [];
            
            foreach ($assets as $asset) {
                $assetValue = $asset->purchase_price ? $asset->purchase_price * $asset->total_quantity : 0;
                $totalValue += $assetValue;
                
                if (!isset($categoryValues[$asset->category])) {
                    $categoryValues[$asset->category] = 0;
                }
                $categoryValues[$asset->category] += $assetValue;
                
                if ($asset->purchase_price) {
                    $valuationData[] = [
                        'asset' => $asset,
                        'unit_price' => $asset->purchase_price,
                        'quantity' => $asset->total_quantity,
                        'total_value' => $assetValue,
                        'depreciation_years' => $asset->purchase_date ? 
                            (int)((strtotime(date('Y-m-d')) - strtotime($asset->purchase_date)) / (365 * 24 * 60 * 60)) : 0
                    ];
                }
            }
            
            // Sort by value
            usort($valuationData, function($a, $b) {
                return $b['total_value'] <=> $a['total_value'];
            });
            
            // Sort category values
            arsort($categoryValues);
            
            return [
                'success' => true,
                'total_value' => $totalValue,
                'category_values' => $categoryValues,
                'asset_valuations' => $valuationData
            ];
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error generating valuation report: ' . $e->getMessage()];
        }
    }

    /**
     * Process low stock alerts
     */
    public function processLowStockAlerts(int $schoolId): array
    {
        try {
            $lowStockAssets = Asset::lowStock($schoolId);
            $alerts = [];
            
            foreach ($lowStockAssets as $asset) {
                $alerts[] = [
                    'asset_id' => $asset->id,
                    'asset_name' => $asset->name,
                    'asset_code' => $asset->asset_code,
                    'category' => $asset->category,
                    'current_stock' => $asset->available_quantity,
                    'minimum_level' => $asset->minimum_stock_level,
                    'shortage' => $asset->minimum_stock_level - $asset->available_quantity,
                    'location' => $asset->location
                ];
            }
            
            return [
                'success' => true,
                'alerts' => $alerts,
                'count' => count($alerts)
            ];
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error processing low stock alerts: ' . $e->getMessage()];
        }
    }

    /**
     * Process warranty expiry alerts
     */
    public function processWarrantyExpiryAlerts(int $schoolId, int $days = 30): array
    {
        try {
            $expiringAssets = Asset::expiringWarranty($schoolId, $days);
            $alerts = [];
            
            foreach ($expiringAssets as $asset) {
                $daysToExpiry = (int)((strtotime($asset->warranty_expiry) - strtotime(date('Y-m-d'))) / (24 * 60 * 60));
                
                $alerts[] = [
                    'asset_id' => $asset->id,
                    'asset_name' => $asset->name,
                    'asset_code' => $asset->asset_code,
                    'category' => $asset->category,
                    'warranty_expiry' => $asset->warranty_expiry,
                    'days_to_expiry' => $daysToExpiry,
                    'vendor' => $asset->vendor,
                    'purchase_date' => $asset->purchase_date
                ];
            }
            
            return [
                'success' => true,
                'alerts' => $alerts,
                'count' => count($alerts)
            ];
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error processing warranty expiry alerts: ' . $e->getMessage()];
        }
    }

    /**
     * Bulk update stock levels
     */
    public function bulkUpdateStock(array $updates, int $schoolId): array
    {
        try {
            $successCount = 0;
            $errors = [];
            
            foreach ($updates as $update) {
                $assetId = (int) ($update['asset_id'] ?? 0);
                $newQuantity = (int) ($update['quantity'] ?? 0);
                $reason = trim($update['reason'] ?? '');
                
                $asset = Asset::find($assetId);
                if (!$asset || $asset->school_id !== $schoolId) {
                    $errors[] = "Asset ID {$assetId} not found";
                    continue;
                }
                
                if ($newQuantity < 0) {
                    $errors[] = "Invalid quantity for asset {$asset->name}";
                    continue;
                }
                
                // Calculate the difference
                $difference = $newQuantity - $asset->total_quantity;
                
                // Update quantities
                $asset->total_quantity = $newQuantity;
                $asset->available_quantity += $difference;
                
                // Ensure available quantity doesn't go negative
                if ($asset->available_quantity < 0) {
                    $asset->available_quantity = 0;
                }
                
                $asset->save();
                $successCount++;
                
                // Log the change (this would integrate with audit system)
                // For now, just add to notes if reason provided
                if (!empty($reason)) {
                    // This would be logged in an audit table
                }
            }
            
            return [
                'success' => true,
                'message' => "Updated {$successCount} assets successfully",
                'success_count' => $successCount,
                'errors' => $errors
            ];
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error updating stock: ' . $e->getMessage()];
        }
    }

    /**
     * Search assets with advanced filters
     */
    public function searchAssets(array $filters, int $page = 1, int $perPage = 20): array
    {
        try {
            $assets = Asset::searchWithPagination($filters, $perPage, $page);
            
            return [
                'success' => true,
                'data' => $assets
            ];
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error searching assets: ' . $e->getMessage()];
        }
    }

    /**
     * Get asset maintenance schedule
     */
    public function getMaintenanceSchedule(int $schoolId): array
    {
        try {
            // Get assets that need maintenance based on various criteria
            $maintenanceAssets = [];
            
            // Assets with poor condition
            $poorConditionAssets = Asset::forSchool($schoolId)
                                       ->where('condition_status', '=', 'poor')
                                       ->where('status', '=', 'active')
                                       ->get();
            
            foreach ($poorConditionAssets as $asset) {
                $maintenanceAssets[] = [
                    'asset' => $asset,
                    'reason' => 'Poor condition',
                    'priority' => 'high',
                    'recommended_action' => 'Immediate maintenance required'
                ];
            }
            
            // Assets with expiring warranty
            $expiringWarranty = Asset::expiringWarranty($schoolId, 60); // 60 days
            
            foreach ($expiringWarranty as $asset) {
                $daysToExpiry = (int)((strtotime($asset->warranty_expiry) - strtotime(date('Y-m-d'))) / (24 * 60 * 60));
                
                $maintenanceAssets[] = [
                    'asset' => $asset,
                    'reason' => 'Warranty expiring in ' . $daysToExpiry . ' days',
                    'priority' => $daysToExpiry <= 30 ? 'high' : 'medium',
                    'recommended_action' => 'Schedule maintenance before warranty expires'
                ];
            }
            
            return [
                'success' => true,
                'maintenance_schedule' => $maintenanceAssets
            ];
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error getting maintenance schedule: ' . $e->getMessage()];
        }
    }
}