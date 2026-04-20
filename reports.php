<?php
require_once 'includes/auth_session.php';
require_once 'includes/db_connect.php';
require_once 'includes/functions.php';

// Date range filter
$startDate = $_GET['start_date'] ?? date('Y-m-01'); // First day of month
$endDate = $_GET['end_date'] ?? date('Y-m-d');

// Sales Report
$salesQuery = $conn->prepare("SELECT COUNT(*) as transaction_count, COALESCE(SUM(total_amount), 0) as total_revenue 
                               FROM sales WHERE DATE(sale_date) BETWEEN ? AND ?");
$salesQuery->bind_param("ss", $startDate, $endDate);
$salesQuery->execute();
$salesReport = $salesQuery->get_result()->fetch_assoc();

$avgTransaction = $salesReport['transaction_count'] > 0 ? $salesReport['total_revenue'] / $salesReport['transaction_count'] : 0;

// Top selling medicines
$topSelling = $conn->prepare("SELECT m.name, SUM(si.quantity) as total_sold, SUM(si.subtotal) as revenue 
                               FROM sale_items si 
                               JOIN medicines m ON si.medicine_id = m.id 
                               JOIN sales s ON si.sale_id = s.id 
                               WHERE DATE(s.sale_date) BETWEEN ? AND ? 
                               GROUP BY m.id ORDER BY total_sold DESC LIMIT 5");
$topSelling->bind_param("ss", $startDate, $endDate);
$topSelling->execute();
$topProducts = $topSelling->get_result();

include 'includes/header.php';
?>

<div class="container-fluid">
    <div class="row mb-4 fade-in">
        <div class="col-12">
            <h1 class="section-title">
                <i class="bi bi-graph-up me-2"></i>Reports & Analytics
            </h1>
        </div>
    </div>
    
    <!-- Date Range Filter -->
    <div class="card-premium mb-4 fade-in">
        <div class="card-body">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label">Start Date</label>
                    <input type="date" name="start_date" class="form-control" value="<?php echo $startDate; ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">End Date</label>
                    <input type="date" name="end_date" class="form-control" value="<?php echo $endDate; ?>">
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-gradient w-100">
                        <i class="bi bi-filter me-2"></i>Apply Filter
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Sales Overview -->
    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="kpi-card">
                <div class="kpi-icon" style="background: var(--primary-gradient);">
                    <i class="bi bi-cash-stack text-white"></i>
                </div>
                <div class="kpi-value"><?php echo formatCurrency($salesReport['total_revenue']); ?></div>
                <div class="kpi-label">Total Revenue</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="kpi-card">
                <div class="kpi-icon" style="background: var(--success-gradient);">
                    <i class="bi bi-receipt text-white"></i>
                </div>
                <div class="kpi-value"><?php echo $salesReport['transaction_count']; ?></div>
                <div class="kpi-label">Total Transactions</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="kpi-card">
                <div class="kpi-icon" style="background: var(--warning-gradient);">
                    <i class="bi bi-graph-up-arrow text-white"></i>
                </div>
                <div class="kpi-value"><?php echo formatCurrency($avgTransaction); ?></div>
                <div class="kpi-label">Average Transaction</div>
            </div>
        </div>
    </div>
    
    <!-- Top Selling Products -->
    <div class="card-premium fade-in">
        <div class="card-gradient-header">
            <i class="bi bi-trophy me-2"></i>Top Selling Medicines
        </div>
        <div class="card-body">
            <?php if ($topProducts->num_rows > 0): ?>
            <div class="table-responsive">
                <table class="table table-premium">
                    <thead>
                        <tr>
                            <th>Rank</th>
                            <th>Medicine Name</th>
                            <th>Units Sold</th>
                            <th>Revenue</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $rank = 1; while ($product = $topProducts->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <?php if ($rank == 1): ?>
                                    <i class="bi bi-trophy-fill text-warning fs-4"></i>
                                <?php elseif ($rank == 2): ?>
                                    <i class="bi bi-trophy-fill text-secondary fs-4"></i>
                                <?php elseif ($rank == 3): ?>
                                    <i class="bi bi-trophy-fill fs-4" style="color: #cd7f32;"></i>
                                <?php else: ?>
                                    <?php echo $rank; ?>
                                <?php endif; ?>
                            </td>
                            <td><strong><?php echo htmlspecialchars($product['name']); ?></strong></td>
                            <td><?php echo $product['total_sold']; ?> units</td>
                            <td><strong><?php echo formatCurrency($product['revenue']); ?></strong></td>
                        </tr>
                        <?php $rank++; endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <p class="text-center text-muted py-4">No sales data for selected period</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
