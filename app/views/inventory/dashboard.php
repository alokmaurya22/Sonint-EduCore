<?php
$title = 'Inventory Dashboard';
include 'app/views/layouts/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3 mb-0">Inventory Dashboard</h1>
                <div class="btn-group">
                    <a href="/inventory/assets" class="btn btn-outline-primary">
                        <i class="fas fa-boxes"></i> Assets
                    </a>
                    <a href="/inventory/assets/create" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Add Asset
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h4 class="card-title"><?= $asset_stats['total_assets'] ?></h4>
                            <p class="card-text">Total Assets</p>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-boxes fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h4 class="card-title"><?= $asset_stats['available_quantity'] ?></h4>
                            <p class="card-text">Available Items</p>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-check-circle fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-warning text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h4 class="card-title"><?= $asset_stats['issued_quantity'] ?></h4>
                            <p class="card-text">Items Issued</p>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-hand-holding fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-danger text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h4 class="card-title"><?= count($low_stock_assets) ?></h4>
                            <p class="card-text">Low Stock Items</p>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-exclamation-triangle fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Recent Issues -->
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Recent Asset Issues</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($recent_issues)): ?>
                        <p class="text-muted">No recent issues found.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Asset</th>
                                        <th>Issued To</th>
                                        <th>Quantity</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recent_issues as $issue): ?>
                                        <?php 
                                        $asset = $issue->asset();
                                        $issuedTo = $issue->issuedTo();
                                        ?>
                                        <tr>
                                            <td>
                                                <small><?= htmlspecialchars($asset ? $asset->name : 'N/A') ?></small>
                                            </td>
                                            <td>
                                                <small>
                                                    <?php if ($issuedTo): ?>
                                                        <?php if ($issue->issued_to_type === 'student'): ?>
                                                            <?= htmlspecialchars($issuedTo->getFullName()) ?>
                                                        <?php else: ?>
                                                            <?= htmlspecialchars($issuedTo->first_name . ' ' . $issuedTo->last_name) ?>
                                                        <?php endif; ?>
                                                    <?php else: ?>
                                                        N/A
                                                    <?php endif; ?>
                                                </small>
                                            </td>
                                            <td>
                                                <small><?= $issue->quantity ?></small>
                                            </td>
                                            <td>
                                                <small><?= date('M j', strtotime($issue->issue_date)) ?></small>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                    <div class="text-center mt-3">
                        <a href="/inventory/issues" class="btn btn-sm btn-outline-primary">View All Issues</a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Low Stock Alerts -->
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Low Stock Alerts</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($low_stock_assets)): ?>
                        <p class="text-muted">No low stock items found.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Asset</th>
                                        <th>Category</th>
                                        <th>Current</th>
                                        <th>Min Level</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach (array_slice($low_stock_assets, 0, 5) as $asset): ?>
                                        <tr>
                                            <td>
                                                <small><?= htmlspecialchars($asset->name) ?></small>
                                            </td>
                                            <td>
                                                <small><?= htmlspecialchars(ucfirst(str_replace('_', ' ', $asset->category))) ?></small>
                                            </td>
                                            <td>
                                                <small class="text-danger"><?= $asset->available_quantity ?></small>
                                            </td>
                                            <td>
                                                <small><?= $asset->minimum_stock_level ?></small>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                    <div class="text-center mt-3">
                        <a href="/inventory/low-stock" class="btn btn-sm btn-outline-danger">View All Low Stock</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Additional Information -->
    <div class="row mt-4">
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h6 class="card-title mb-0">Inventory Value</h6>
                </div>
                <div class="card-body">
                    <div class="text-center">
                        <h4 class="text-success">₹<?= number_format($asset_stats['total_value'], 2) ?></h4>
                        <small class="text-muted">Total Asset Value</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h6 class="card-title mb-0">Categories</h6>
                </div>
                <div class="card-body">
                    <div class="text-center">
                        <h4 class="text-info"><?= $asset_stats['categories_count'] ?></h4>
                        <small class="text-muted">Asset Categories</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h6 class="card-title mb-0">Utilization</h6>
                </div>
                <div class="card-body">
                    <div class="text-center">
                        <h4 class="text-primary"><?= $asset_stats['utilization_rate'] ?>%</h4>
                        <small class="text-muted">Asset Utilization</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Alerts Section -->
    <?php if (!empty($expiring_warranty) || !empty($overdue_issues)): ?>
        <div class="row mt-4">
            <?php if (!empty($expiring_warranty)): ?>
                <div class="col-md-6">
                    <div class="card border-warning">
                        <div class="card-header bg-warning text-dark">
                            <h6 class="card-title mb-0">
                                <i class="fas fa-clock"></i> Warranty Expiring Soon
                            </h6>
                        </div>
                        <div class="card-body">
                            <div class="list-group list-group-flush">
                                <?php foreach (array_slice($expiring_warranty, 0, 3) as $asset): ?>
                                    <div class="list-group-item px-0 py-2">
                                        <div class="d-flex justify-content-between">
                                            <div>
                                                <small class="fw-bold"><?= htmlspecialchars($asset->name) ?></small><br>
                                                <small class="text-muted"><?= htmlspecialchars($asset->asset_code) ?></small>
                                            </div>
                                            <div class="text-end">
                                                <small class="text-warning">
                                                    <?= date('M j, Y', strtotime($asset->warranty_expiry)) ?>
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <div class="text-center mt-2">
                                <a href="/inventory/warranty-expiry" class="btn btn-sm btn-outline-warning">View All</a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (!empty($overdue_issues)): ?>
                <div class="col-md-6">
                    <div class="card border-danger">
                        <div class="card-header bg-danger text-white">
                            <h6 class="card-title mb-0">
                                <i class="fas fa-exclamation-triangle"></i> Overdue Returns
                            </h6>
                        </div>
                        <div class="card-body">
                            <div class="list-group list-group-flush">
                                <?php foreach (array_slice($overdue_issues, 0, 3) as $issue): ?>
                                    <div class="list-group-item px-0 py-2">
                                        <div class="d-flex justify-content-between">
                                            <div>
                                                <small class="fw-bold"><?= htmlspecialchars($issue->asset_name) ?></small><br>
                                                <small class="text-muted"><?= htmlspecialchars($issue->issued_to_name ?? 'N/A') ?></small>
                                            </div>
                                            <div class="text-end">
                                                <small class="text-danger">
                                                    <?= $issue->getDaysOverdue() ?> days overdue
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <div class="text-center mt-2">
                                <a href="/inventory/issues?overdue=1" class="btn btn-sm btn-outline-danger">View All</a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<?php include 'app/views/layouts/footer.php'; ?>