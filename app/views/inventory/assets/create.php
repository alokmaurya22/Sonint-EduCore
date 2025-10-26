<?php
$title = 'Add New Asset';
include 'app/views/layouts/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3 mb-0">Add New Asset</h1>
                <a href="/inventory/assets" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Assets
                </a>
            </div>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-md-10">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Asset Information</h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="/inventory/assets" id="assetForm">
                        <div class="row">
                            <!-- Basic Information -->
                            <div class="col-md-6">
                                <h6 class="text-primary mb-3">Basic Information</h6>
                                
                                <div class="mb-3">
                                    <label for="name" class="form-label">Asset Name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="name" name="name" required>
                                </div>

                                <div class="mb-3">
                                    <label for="asset_code" class="form-label">Asset Code</label>
                                    <input type="text" class="form-control" id="asset_code" name="asset_code" 
                                           placeholder="Leave blank to auto-generate">
                                    <div class="form-text">Unique identifier for the asset</div>
                                </div>

                                <div class="mb-3">
                                    <label for="category" class="form-label">Category <span class="text-danger">*</span></label>
                                    <select class="form-select" id="category" name="category" required>
                                        <option value="">Select category...</option>
                                        <?php foreach ($categories as $value => $label): ?>
                                            <option value="<?= $value ?>"><?= $label ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label for="subcategory" class="form-label">Subcategory</label>
                                    <input type="text" class="form-control" id="subcategory" name="subcategory" 
                                           placeholder="e.g., Shirts, Microscopes, Footballs">
                                </div>

                                <div class="mb-3">
                                    <label for="description" class="form-label">Description</label>
                                    <textarea class="form-control" id="description" name="description" rows="3" 
                                              placeholder="Detailed description of the asset..."></textarea>
                                </div>
                            </div>

                            <!-- Technical Details -->
                            <div class="col-md-6">
                                <h6 class="text-primary mb-3">Technical Details</h6>
                                
                                <div class="mb-3">
                                    <label for="brand" class="form-label">Brand</label>
                                    <input type="text" class="form-control" id="brand" name="brand">
                                </div>

                                <div class="mb-3">
                                    <label for="model" class="form-label">Model</label>
                                    <input type="text" class="form-control" id="model" name="model">
                                </div>

                                <div class="mb-3">
                                    <label for="serial_number" class="form-label">Serial Number</label>
                                    <input type="text" class="form-control" id="serial_number" name="serial_number">
                                </div>

                                <div class="mb-3">
                                    <label for="location" class="form-label">Location</label>
                                    <input type="text" class="form-control" id="location" name="location" 
                                           placeholder="e.g., Store Room A, Lab 1, Sports Room">
                                </div>

                                <div class="mb-3">
                                    <label for="condition_status" class="form-label">Condition</label>
                                    <select class="form-select" id="condition_status" name="condition_status">
                                        <option value="excellent">Excellent</option>
                                        <option value="good" selected>Good</option>
                                        <option value="fair">Fair</option>
                                        <option value="poor">Poor</option>
                                        <option value="damaged">Damaged</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <hr>

                        <div class="row">
                            <!-- Quantity Information -->
                            <div class="col-md-6">
                                <h6 class="text-primary mb-3">Quantity & Stock</h6>
                                
                                <div class="mb-3">
                                    <label for="total_quantity" class="form-label">Total Quantity <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control" id="total_quantity" name="total_quantity" 
                                           min="1" value="1" required>
                                </div>

                                <div class="mb-3">
                                    <label for="available_quantity" class="form-label">Available Quantity <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control" id="available_quantity" name="available_quantity" 
                                           min="0" value="1" required>
                                    <div class="form-text">Should be ≤ Total Quantity</div>
                                </div>

                                <div class="mb-3">
                                    <label for="minimum_stock_level" class="form-label">Minimum Stock Level</label>
                                    <input type="number" class="form-control" id="minimum_stock_level" name="minimum_stock_level" 
                                           min="0" value="0">
                                    <div class="form-text">Alert when stock falls below this level</div>
                                </div>

                                <div class="mb-3">
                                    <label for="unit" class="form-label">Unit</label>
                                    <input type="text" class="form-control" id="unit" name="unit" value="piece" 
                                           placeholder="e.g., piece, set, pair, kg">
                                </div>
                            </div>

                            <!-- Purchase Information -->
                            <div class="col-md-6">
                                <h6 class="text-primary mb-3">Purchase Information</h6>
                                
                                <div class="mb-3">
                                    <label for="purchase_date" class="form-label">Purchase Date</label>
                                    <input type="date" class="form-control" id="purchase_date" name="purchase_date">
                                </div>

                                <div class="mb-3">
                                    <label for="purchase_price" class="form-label">Purchase Price (per unit)</label>
                                    <div class="input-group">
                                        <span class="input-group-text">₹</span>
                                        <input type="number" class="form-control" id="purchase_price" name="purchase_price" 
                                               min="0" step="0.01">
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="vendor" class="form-label">Vendor/Supplier</label>
                                    <input type="text" class="form-control" id="vendor" name="vendor">
                                </div>

                                <div class="mb-3">
                                    <label for="warranty_expiry" class="form-label">Warranty Expiry</label>
                                    <input type="date" class="form-control" id="warranty_expiry" name="warranty_expiry">
                                </div>

                                <div class="mb-3">
                                    <label for="status" class="form-label">Status</label>
                                    <select class="form-select" id="status" name="status">
                                        <option value="active" selected>Active</option>
                                        <option value="inactive">Inactive</option>
                                        <option value="maintenance">Under Maintenance</option>
                                        <option value="disposed">Disposed</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <hr>

                        <div class="d-flex justify-content-between">
                            <a href="/inventory/assets" class="btn btn-secondary">Cancel</a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Save Asset
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const totalQuantityInput = document.getElementById('total_quantity');
    const availableQuantityInput = document.getElementById('available_quantity');
    const purchaseDateInput = document.getElementById('purchase_date');
    const warrantyExpiryInput = document.getElementById('warranty_expiry');
    const assetForm = document.getElementById('assetForm');

    // Sync available quantity with total quantity
    totalQuantityInput.addEventListener('input', function() {
        const totalQty = parseInt(this.value) || 0;
        const availableQty = parseInt(availableQuantityInput.value) || 0;
        
        if (availableQty > totalQty) {
            availableQuantityInput.value = totalQty;
        }
        
        availableQuantityInput.max = totalQty;
    });

    // Validate available quantity
    availableQuantityInput.addEventListener('input', function() {
        const totalQty = parseInt(totalQuantityInput.value) || 0;
        const availableQty = parseInt(this.value) || 0;
        
        if (availableQty > totalQty) {
            this.value = totalQty;
        }
    });

    // Validate warranty expiry date
    warrantyExpiryInput.addEventListener('change', function() {
        const purchaseDate = purchaseDateInput.value;
        const warrantyDate = this.value;
        
        if (purchaseDate && warrantyDate && warrantyDate < purchaseDate) {
            alert('Warranty expiry date cannot be before purchase date');
            this.value = '';
        }
    });

    // Form validation
    assetForm.addEventListener('submit', function(e) {
        const name = document.getElementById('name').value.trim();
        const category = document.getElementById('category').value;
        const totalQty = parseInt(document.getElementById('total_quantity').value) || 0;
        const availableQty = parseInt(document.getElementById('available_quantity').value) || 0;

        if (!name) {
            alert('Please enter asset name');
            e.preventDefault();
            return;
        }

        if (!category) {
            alert('Please select a category');
            e.preventDefault();
            return;
        }

        if (totalQty < 1) {
            alert('Total quantity must be at least 1');
            e.preventDefault();
            return;
        }

        if (availableQty > totalQty) {
            alert('Available quantity cannot exceed total quantity');
            e.preventDefault();
            return;
        }

        // Confirm creation
        if (!confirm('Are you sure you want to create this asset?')) {
            e.preventDefault();
        }
    });

    // Auto-sync available quantity when total quantity changes
    totalQuantityInput.dispatchEvent(new Event('input'));
});
</script>

<?php include 'app/views/layouts/footer.php'; ?>