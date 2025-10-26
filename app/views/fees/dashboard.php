<?php $this->layout('layouts/app', ['title' => 'Fee Management Dashboard']) ?>

<div class="container-fluid">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0 text-gray-800">Fee Management Dashboard</h1>
        <div>
            <a href="/fees/create" class="btn btn-primary">
                <i class="fas fa-plus"></i> Create Fee
            </a>
            <a href="/fees/create-bulk" class="btn btn-info">
                <i class="fas fa-layer-group"></i> Bulk Create
            </a>
        </div>
    </div>

    <!-- Collection Summary Cards -->
    <div class="row mb-4">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Total Collection
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                ₹<?= number_format($collection_summary['collected_amount'] ?? 0, 2) ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-rupee-sign fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                Collection Rate
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= number_format($collection_summary['collection_percentage'] ?? 0, 1) ?>%
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-percentage fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                Pending Amount
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                ₹<?= number_format($collection_summary['pending_amount'] ?? 0, 2) ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-clock fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-danger shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">
                                Overdue Fees
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= count($overdue_fees) ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-exclamation-triangle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Recent Transactions -->
        <div class="col-lg-8 mb-4">
            <div class="card shadow">
                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-primary">Recent Transactions</h6>
                    <a href="/fees" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                <div class="card-body">
                    <?php if (empty($recent_transactions)): ?>
                        <p class="text-muted text-center py-4">No recent transactions found.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Student</th>
                                        <th>Amount</th>
                                        <th>Method</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recent_transactions as $transaction): ?>
                                        <?php $fee = $transaction->fee(); $student = $fee ? $fee->student() : null; ?>
                                        <tr>
                                            <td><?= date('M d, Y', strtotime($transaction->created_at)) ?></td>
                                            <td>
                                                <?php if ($student): ?>
                                                    <?= htmlspecialchars($student->first_name . ' ' . $student->last_name) ?>
                                                <?php else: ?>
                                                    <span class="text-muted">Unknown</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>₹<?= number_format($transaction->amount, 2) ?></td>
                                            <td>
                                                <span class="badge badge-secondary">
                                                    <?= ucfirst($transaction->payment_method) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php
                                                $statusClass = match($transaction->payment_status) {
                                                    'success' => 'badge-success',
                                                    'pending' => 'badge-warning',
                                                    'failed' => 'badge-danger',
                                                    default => 'badge-secondary'
                                                };
                                                ?>
                                                <span class="badge <?= $statusClass ?>">
                                                    <?= ucfirst($transaction->payment_status) ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="col-lg-4 mb-4">
            <div class="card shadow">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Quick Actions</h6>
                </div>
                <div class="card-body">
                    <div class="list-group list-group-flush">
                        <a href="/fees/create" class="list-group-item list-group-item-action">
                            <i class="fas fa-plus text-primary"></i>
                            Create New Fee
                        </a>
                        <a href="/fees/create-bulk" class="list-group-item list-group-item-action">
                            <i class="fas fa-layer-group text-info"></i>
                            Create Bulk Fees
                        </a>
                        <a href="/fees/reminders" class="list-group-item list-group-item-action">
                            <i class="fas fa-bell text-warning"></i>
                            Send Reminders
                            <?php if (count($overdue_fees) > 0): ?>
                                <span class="badge badge-warning float-right"><?= count($overdue_fees) ?></span>
                            <?php endif; ?>
                        </a>
                        <a href="/fees/reports" class="list-group-item list-group-item-action">
                            <i class="fas fa-chart-bar text-success"></i>
                            View Reports
                        </a>
                        <button onclick="updateOverdueFees()" class="list-group-item list-group-item-action">
                            <i class="fas fa-sync text-secondary"></i>
                            Update Overdue Status
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Payment Analytics Chart -->
    <?php if (!empty($payment_analytics)): ?>
    <div class="row">
        <div class="col-12">
            <div class="card shadow">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Payment Analytics (Last 6 Months)</h6>
                </div>
                <div class="card-body">
                    <canvas id="paymentChart" width="100%" height="30"></canvas>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
function updateOverdueFees() {
    if (confirm('This will update the status of all overdue fees. Continue?')) {
        fetch('/fees/update-overdue', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(data.message);
                location.reload();
            } else {
                alert('Failed to update overdue fees');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred');
        });
    }
}

<?php if (!empty($payment_analytics)): ?>
// Payment Analytics Chart
const ctx = document.getElementById('paymentChart').getContext('2d');
const paymentChart = new Chart(ctx, {
    type: 'line',
    data: {
        labels: <?= json_encode(array_column($payment_analytics, 'month_name')) ?>,
        datasets: [{
            label: 'Revenue (₹)',
            data: <?= json_encode(array_column($payment_analytics, 'revenue')) ?>,
            borderColor: '#004aad',
            backgroundColor: 'rgba(0, 74, 173, 0.1)',
            borderWidth: 2,
            fill: true
        }]
    },
    options: {
        responsive: true,
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: function(value) {
                        return '₹' + value.toLocaleString();
                    }
                }
            }
        },
        plugins: {
            tooltip: {
                callbacks: {
                    label: function(context) {
                        return 'Revenue: ₹' + context.parsed.y.toLocaleString();
                    }
                }
            }
        }
    }
});
<?php endif; ?>
</script>