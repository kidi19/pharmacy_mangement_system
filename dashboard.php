<?php
require_once 'includes/auth_session.php';
require_once 'includes/db_connect.php';
require_once 'includes/functions.php';

// Get statistics
$totalMedicines = $conn->query("SELECT COUNT(*) as count FROM medicines")->fetch_assoc()['count'];
$lowStockCount = $conn->query("SELECT COUNT(*) as count FROM medicines WHERE quantity < reorder_level")->fetch_assoc()['count'];
$expiringCount = $conn->query("SELECT COUNT(*) as count FROM medicines WHERE expiry_date <= DATE_ADD(NOW(), INTERVAL 7 DAY) AND expiry_date >= NOW()")->fetch_assoc()['count'];
$todaySales = $conn->query("SELECT COALESCE(SUM(total_amount), 0) as total FROM sales WHERE DATE(sale_date) = CURDATE()")->fetch_assoc()['total'];

// Function to get sales data for a specific period
function getSalesData($conn, $days) {
    $salesData = [];
    $salesLabels = [];
    $salesCount = [];
    for ($i = $days - 1; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-$i days"));
        $result = $conn->query("SELECT COALESCE(SUM(total_amount), 0) as total, COUNT(*) as count FROM sales WHERE DATE(sale_date) = '$date'");
        $row = $result->fetch_assoc();
        $salesData[] = floatval($row['total']);
        $salesCount[] = intval($row['count']);
        $salesLabels[] = date('M d', strtotime($date));
    }
    return ['data' => $salesData, 'labels' => $salesLabels, 'count' => $salesCount];
}

// Function to get previous period data for comparison
function getPreviousPeriodData($conn, $days) {
    $salesData = [];
    for ($i = $days - 1; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-" . ($i + $days) . " days"));
        $result = $conn->query("SELECT COALESCE(SUM(total_amount), 0) as total FROM sales WHERE DATE(sale_date) = '$date'");
        $salesData[] = floatval($result->fetch_assoc()['total']);
    }
    return $salesData;
}

// Get sales data for multiple periods
$period7 = getSalesData($conn, 7);
$period14 = getSalesData($conn, 14);
$period30 = getSalesData($conn, 30);

// Get previous period comparison data
$prevPeriod7 = getPreviousPeriodData($conn, 7);
$prevPeriod14 = getPreviousPeriodData($conn, 14);
$prevPeriod30 = getPreviousPeriodData($conn, 30);

// Calculate period totals and growth
$total7 = array_sum($period7['data']);
$total14 = array_sum($period14['data']);
$total30 = array_sum($period30['data']);
$prevTotal7 = array_sum($prevPeriod7);
$prevTotal14 = array_sum($prevPeriod14);
$prevTotal30 = array_sum($prevPeriod30);

// Calculate growth percentages
$growth7 = $prevTotal7 > 0 ? round((($total7 - $prevTotal7) / $prevTotal7) * 100, 1) : 0;
$growth14 = $prevTotal14 > 0 ? round((($total14 - $prevTotal14) / $prevTotal14) * 100, 1) : 0;
$growth30 = $prevTotal30 > 0 ? round((($total30 - $prevTotal30) / $prevTotal30) * 100, 1) : 0;

// For backward compatibility
$salesData = $period7['data'];
$salesLabels = $period7['labels'];

// Get category breakdown
$categories = [];
$categoryCounts = [];
$categoryQuery = $conn->query("SELECT category, COUNT(*) as count FROM medicines GROUP BY category");
while ($row = $categoryQuery->fetch_assoc()) {
    $categories[] = $row['category'];
    $categoryCounts[] = $row['count'];
}

// Get recent transactions
$recentSales = $conn->query("SELECT s.*, u.full_name FROM sales s LEFT JOIN users u ON s.served_by = u.id ORDER BY sale_date DESC LIMIT 5");

include 'includes/header.php';
?>

<div class="container-fluid">
    <div class="row mb-4 fade-in">
        <div class="col-12">
            <h1 class="section-title">
                <i class="bi bi-speedometer2 me-2"></i>Dashboard
            </h1>
            <p class="text-muted">Welcome back, <?php echo htmlspecialchars($userFullName); ?>!</p>
        </div>
    </div>
    
    <!-- KPI Cards -->
    <div class="row g-4 mb-4">
        <div class="col-md-6 col-lg-3">
            <div class="kpi-card slide-up" style="animation-delay: 0.1s">
                <div class="kpi-icon" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                    <i class="bi bi-box-seam text-white"></i>
                </div>
                <div class="kpi-value"><?php echo $totalMedicines; ?></div>
                <div class="kpi-label">Total Medicines</div>
            </div>
        </div>
        
        <div class="col-md-6 col-lg-3">
            <div class="kpi-card slide-up <?php echo $lowStockCount > 0 ? 'pulse' : ''; ?>" style="animation-delay: 0.2s">
                <div class="kpi-icon" style="background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);">
                    <i class="bi bi-exclamation-triangle text-white"></i>
                </div>
                <div class="kpi-value"><?php echo $lowStockCount; ?></div>
                <div class="kpi-label">Low Stock Items</div>
            </div>
        </div>
        
        <div class="col-md-6 col-lg-3">
            <div class="kpi-card slide-up" style="animation-delay: 0.3s">
                <div class="kpi-icon" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                    <i class="bi bi-currency-dollar text-white"></i>
                </div>
                <div class="kpi-value"><?php echo formatCurrency($todaySales); ?></div>
                <div class="kpi-label">Today's Sales</div>
            </div>
        </div>
        
        <div class="col-md-6 col-lg-3">
            <div class="kpi-card slide-up <?php echo $expiringCount > 0 ? 'pulse' : ''; ?>" style="animation-delay: 0.4s">
                <div class="kpi-icon" style="background: linear-gradient(135deg, #ff6b6b 0%, #ee5a6f 100%);">
                    <i class="bi bi-calendar-x text-white"></i>
                </div>
                <div class="kpi-value"><?php echo $expiringCount; ?></div>
                <div class="kpi-label">Expiring Soon</div>
            </div>
        </div>
    </div>
    
    <!-- Charts Row -->
    <div class="row g-4 mb-4">
        <div class="col-lg-8">
            <div class="card-premium fade-in">
                <div class="card-gradient-header d-flex justify-content-between align-items-center flex-wrap">
                    <div>
                        <i class="bi bi-graph-up me-2"></i>
                        <span id="chartTitle">Sales Trend</span>
                    </div>
                    <div class="d-flex gap-2 mt-2 mt-md-0 flex-wrap">
                        <!-- Date Range Selector -->
                        <div class="btn-group btn-group-sm" role="group" id="periodSelector">
                            <button type="button" class="btn btn-light btn-sm active" data-period="7">7 Days</button>
                            <button type="button" class="btn btn-light btn-sm" data-period="14">14 Days</button>
                            <button type="button" class="btn btn-light btn-sm" data-period="30">30 Days</button>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Chart Controls -->
                    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                        <div class="d-flex gap-2 flex-wrap">
                            <!-- Chart Type Selector -->
                            <div class="btn-group btn-group-sm" role="group" id="chartTypeSelector">
                                <button type="button" class="btn btn-outline-primary btn-sm active" data-type="line" title="Line Chart">
                                    <i class="bi bi-graph-up"></i>
                                </button>
                                <button type="button" class="btn btn-outline-primary btn-sm" data-type="bar" title="Bar Chart">
                                    <i class="bi bi-bar-chart"></i>
                                </button>
                                <button type="button" class="btn btn-outline-primary btn-sm" data-type="area" title="Area Chart">
                                    <i class="bi bi-layers"></i>
                                </button>
                            </div>
                            
                            <!-- Compare Previous Period Toggle -->
                            <div class="form-check form-switch d-flex align-items-center ms-2">
                                <input class="form-check-input" type="checkbox" id="compareToggle" style="cursor: pointer;">
                                <label class="form-check-label ms-1 small" for="compareToggle" style="cursor: pointer;">
                                    Compare Previous
                                </label>
                            </div>
                            
                            <!-- Transaction Count Toggle -->
                            <div class="form-check form-switch d-flex align-items-center ms-2">
                                <input class="form-check-input" type="checkbox" id="showCountToggle" style="cursor: pointer;">
                                <label class="form-check-label ms-1 small" for="showCountToggle" style="cursor: pointer;">
                                    Show Count
                                </label>
                            </div>
                        </div>
                        
                        <div class="d-flex gap-2">
                            <!-- Download Button -->
                            <button class="btn btn-outline-secondary btn-sm" id="downloadChart" title="Download Chart">
                                <i class="bi bi-download"></i>
                            </button>
                            <!-- Fullscreen Button -->
                            <button class="btn btn-outline-secondary btn-sm" id="fullscreenChart" title="Fullscreen">
                                <i class="bi bi-arrows-fullscreen"></i>
                            </button>
                        </div>
                    </div>
                    
                    <!-- Statistics Summary -->
                    <div class="row g-3 mb-3" id="chartStats">
                        <div class="col-4">
                            <div class="p-2 rounded text-center" style="background: var(--bg-tertiary);">
                                <div class="small text-muted">Total Sales</div>
                                <div class="fw-bold" id="statTotal"><?php echo formatCurrency($total7); ?></div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-2 rounded text-center" style="background: var(--bg-tertiary);">
                                <div class="small text-muted">Avg/Day</div>
                                <div class="fw-bold" id="statAvg"><?php echo formatCurrency($total7 / 7); ?></div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-2 rounded text-center" style="background: var(--bg-tertiary);">
                                <div class="small text-muted">Growth</div>
                                <div class="fw-bold" id="statGrowth">
                                    <span class="<?php echo $growth7 >= 0 ? 'text-success' : 'text-danger'; ?>">
                                        <i class="bi bi-<?php echo $growth7 >= 0 ? 'arrow-up' : 'arrow-down'; ?>"></i>
                                        <?php echo abs($growth7); ?>%
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Chart Canvas -->
                    <div id="chartContainer" style="position: relative; height: 280px;">
                        <canvas id="salesChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-4">
            <div class="card-premium fade-in">
                <div class="card-gradient-header">
                    <i class="bi bi-pie-chart me-2"></i>Inventory by Category
                </div>
                <div class="card-body">
                    <canvas id="categoryChart"></canvas>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Recent Transactions -->
    <div class="row">
        <div class="col-12">
            <div class="card-premium fade-in">
                <div class="card-gradient-header">
                    <i class="bi bi-clock-history me-2"></i>Recent Transactions
                </div>
                <div class="card-body">
                    <?php if ($recentSales->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-premium">
                            <thead>
                                <tr>
                                    <th>Transaction ID</th>
                                    <th>Date & Time</th>
                                    <th>Amount</th>
                                    <th>Payment</th>
                                    <th>Served By</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($sale = $recentSales->fetch_assoc()): ?>
                                <tr>
                                    <td><span class="badge-gradient"><?php echo htmlspecialchars($sale['transaction_id']); ?></span></td>
                                    <td><?php echo date('M d, Y H:i', strtotime($sale['sale_date'])); ?></td>
                                    <td><strong><?php echo formatCurrency($sale['total_amount']); ?></strong></td>
                                    <td><?php echo ucfirst($sale['payment_method']); ?></td>
                                    <td><?php echo htmlspecialchars($sale['full_name'] ?? 'N/A'); ?></td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <p class="text-center text-muted py-4">No recent transactions</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Quick Actions -->
    <div class="row g-4 mt-2 mb-4">
        <div class="col-md-4">
            <a href="pos.php" class="text-decoration-none">
                <div class="kpi-card text-center" style="cursor: pointer;">
                    <div class="kpi-icon mx-auto" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                        <i class="bi bi-cart-plus text-white"></i>
                    </div>
                    <h5 class="mt-3">New Sale</h5>
                    <p class="text-muted">Process a new transaction</p>
                </div>
            </a>
        </div>
        <div class="col-md-4">
            <a href="inventory.php" class="text-decoration-none">
                <div class="kpi-card text-center" style="cursor: pointer;">
                    <div class="kpi-icon mx-auto" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                        <i class="bi bi-box-seam text-white"></i>
                    </div>
                    <h5 class="mt-3">Manage Inventory</h5>
                    <p class="text-muted">Add or update medicines</p>
                </div>
            </a>
        </div>
        <div class="col-md-4">
            <a href="reports.php" class="text-decoration-none">
                <div class="kpi-card text-center" style="cursor: pointer;">
                    <div class="kpi-icon mx-auto" style="background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);">
                        <i class="bi bi-file-earmark-bar-graph text-white"></i>
                    </div>
                    <h5 class="mt-3">View Reports</h5>
                    <p class="text-muted">Sales and inventory analytics</p>
                </div>
            </a>
        </div>
    </div>
</div>

<script>
// ==================== CHART DATA ====================
const chartData = {
    7: {
        labels: <?php echo json_encode($period7['labels']); ?>,
        data: <?php echo json_encode($period7['data']); ?>,
        count: <?php echo json_encode($period7['count']); ?>,
        prevData: <?php echo json_encode($prevPeriod7); ?>,
        total: <?php echo $total7; ?>,
        growth: <?php echo $growth7; ?>
    },
    14: {
        labels: <?php echo json_encode($period14['labels']); ?>,
        data: <?php echo json_encode($period14['data']); ?>,
        count: <?php echo json_encode($period14['count']); ?>,
        prevData: <?php echo json_encode($prevPeriod14); ?>,
        total: <?php echo $total14; ?>,
        growth: <?php echo $growth14; ?>
    },
    30: {
        labels: <?php echo json_encode($period30['labels']); ?>,
        data: <?php echo json_encode($period30['data']); ?>,
        count: <?php echo json_encode($period30['count']); ?>,
        prevData: <?php echo json_encode($prevPeriod30); ?>,
        total: <?php echo $total30; ?>,
        growth: <?php echo $growth30; ?>
    }
};

// ==================== CHART STATE ====================
let currentPeriod = 7;
let currentChartType = 'line';
let showComparison = false;
let showCount = false;

// ==================== INITIALIZE CHART ====================
const salesCtx = document.getElementById('salesChart').getContext('2d');
let salesChart = createChart();

function createChart() {
    const data = chartData[currentPeriod];
    const datasets = [getMainDataset(data)];
    
    if (showComparison) {
        datasets.push(getComparisonDataset(data));
    }
    
    if (showCount) {
        datasets.push(getCountDataset(data));
    }
    
    return new Chart(salesCtx, {
        type: currentChartType === 'area' ? 'line' : currentChartType,
        data: { labels: data.labels, datasets: datasets },
        options: getChartOptions()
    });
}

function getMainDataset(data) {
    const isArea = currentChartType === 'area';
    const isLine = currentChartType === 'line' || isArea;
    
    return {
        label: 'Current Period Sales ($)',
        data: data.data,
        borderColor: '#667eea',
        backgroundColor: isLine ? 'rgba(102, 126, 234, 0.2)' : 'rgba(102, 126, 234, 0.7)',
        tension: isLine ? 0.4 : 0,
        fill: isArea,
        borderWidth: 3,
        pointBackgroundColor: '#667eea',
        pointBorderColor: '#fff',
        pointBorderWidth: 2,
        pointRadius: isLine ? 5 : 0,
        pointHoverRadius: 7,
        yAxisID: 'y'
    };
}

function getComparisonDataset(data) {
    const isLine = currentChartType === 'line' || currentChartType === 'area';
    
    return {
        label: 'Previous Period Sales ($)',
        data: data.prevData,
        borderColor: '#adb5bd',
        backgroundColor: isLine ? 'rgba(173, 181, 189, 0.1)' : 'rgba(173, 181, 189, 0.5)',
        tension: isLine ? 0.4 : 0,
        fill: false,
        borderWidth: 2,
        borderDash: [5, 5],
        pointBackgroundColor: '#adb5bd',
        pointBorderColor: '#fff',
        pointBorderWidth: 1,
        pointRadius: isLine ? 3 : 0,
        pointHoverRadius: 5,
        yAxisID: 'y'
    };
}

function getCountDataset(data) {
    return {
        label: 'Transaction Count',
        data: data.count,
        borderColor: '#f5576c',
        backgroundColor: 'rgba(245, 87, 108, 0.1)',
        tension: 0.4,
        fill: false,
        borderWidth: 2,
        pointBackgroundColor: '#f5576c',
        pointBorderColor: '#fff',
        pointBorderWidth: 1,
        pointRadius: 4,
        pointHoverRadius: 6,
        yAxisID: 'y1',
        type: 'line'
    };
}

function getChartOptions() {
    const options = {
        responsive: true,
        maintainAspectRatio: false,
        interaction: {
            mode: 'index',
            intersect: false
        },
        plugins: {
            legend: {
                display: showComparison || showCount,
                position: 'top',
                labels: { 
                    usePointStyle: true, 
                    padding: 15,
                    font: { size: 11 }
                }
            },
            tooltip: {
                backgroundColor: 'rgba(0, 0, 0, 0.8)',
                padding: 12,
                borderRadius: 8,
                titleFont: { size: 14, weight: 'bold' },
                bodyFont: { size: 13 },
                callbacks: {
                    label: function(context) {
                        if (context.dataset.yAxisID === 'y1') {
                            return 'Transactions: ' + context.parsed.y;
                        }
                        return context.dataset.label + ': $' + context.parsed.y.toFixed(2);
                    }
                }
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                position: 'left',
                ticks: {
                    callback: function(value) {
                        return '$' + value;
                    }
                },
                grid: { color: 'rgba(0, 0, 0, 0.05)' }
            },
            x: {
                grid: { display: false }
            }
        },
        animation: {
            duration: 600,
            easing: 'easeOutQuart'
        }
    };
    
    // Add secondary Y-axis for transaction count
    if (showCount) {
        options.scales.y1 = {
            beginAtZero: true,
            position: 'right',
            grid: { drawOnChartArea: false },
            title: { display: true, text: 'Count' }
        };
    }
    
    return options;
}

function updateChart() {
    salesChart.destroy();
    salesChart = createChart();
    updateStats();
}

function updateStats() {
    const data = chartData[currentPeriod];
    const avg = data.total / currentPeriod;
    const growth = data.growth;
    
    document.getElementById('statTotal').textContent = formatCurrency(data.total);
    document.getElementById('statAvg').textContent = formatCurrency(avg);
    document.getElementById('statGrowth').innerHTML = `
        <span class="${growth >= 0 ? 'text-success' : 'text-danger'}">
            <i class="bi bi-${growth >= 0 ? 'arrow-up' : 'arrow-down'}"></i>
            ${Math.abs(growth)}%
        </span>
    `;
    document.getElementById('chartTitle').textContent = `Sales Trend (Last ${currentPeriod} Days)`;
}

function formatCurrency(amount) {
    return new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(amount);
}

// ==================== EVENT LISTENERS ====================

// Period Selector
document.querySelectorAll('#periodSelector button').forEach(btn => {
    btn.addEventListener('click', function() {
        document.querySelectorAll('#periodSelector button').forEach(b => b.classList.remove('active'));
        this.classList.add('active');
        currentPeriod = parseInt(this.dataset.period);
        updateChart();
    });
});

// Chart Type Selector
document.querySelectorAll('#chartTypeSelector button').forEach(btn => {
    btn.addEventListener('click', function() {
        document.querySelectorAll('#chartTypeSelector button').forEach(b => b.classList.remove('active'));
        this.classList.add('active');
        currentChartType = this.dataset.type;
        updateChart();
    });
});

// Compare Previous Toggle
document.getElementById('compareToggle').addEventListener('change', function() {
    showComparison = this.checked;
    updateChart();
});

// Show Transaction Count Toggle
document.getElementById('showCountToggle').addEventListener('change', function() {
    showCount = this.checked;
    updateChart();
});

// Download Chart
document.getElementById('downloadChart').addEventListener('click', function() {
    const link = document.createElement('a');
    link.download = `sales-trend-${currentPeriod}-days.png`;
    link.href = salesChart.toBase64Image('image/png', 1);
    link.click();
});

// Fullscreen Chart
document.getElementById('fullscreenChart').addEventListener('click', function() {
    const container = document.getElementById('chartContainer');
    if (document.fullscreenElement) {
        document.exitFullscreen();
        this.innerHTML = '<i class="bi bi-arrows-fullscreen"></i>';
    } else {
        container.parentElement.requestFullscreen();
        this.innerHTML = '<i class="bi bi-fullscreen-exit"></i>';
    }
});

// Handle exiting fullscreen
document.addEventListener('fullscreenchange', function() {
    if (!document.fullscreenElement) {
        document.getElementById('fullscreenChart').innerHTML = '<i class="bi bi-arrows-fullscreen"></i>';
    }
    // Resize chart when entering/exiting fullscreen
    setTimeout(() => salesChart.resize(), 100);
});

// ==================== CATEGORY CHART ====================
const categoryCtx = document.getElementById('categoryChart').getContext('2d');
const categoryChart = new Chart(categoryCtx, {
    type: 'doughnut',
    data: {
        labels: <?php echo json_encode($categories); ?>,
        datasets: [{
            data: <?php echo json_encode($categoryCounts); ?>,
            backgroundColor: [
                '#667eea',
                '#764ba2',
                '#f093fb',
                '#f5576c',
                '#4facfe',
                '#00f2fe',
                '#51cf66',
                '#fee140'
            ],
            borderWidth: 0
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
            legend: {
                position: 'bottom',
                labels: {
                    padding: 15,
                    font: { size: 12 },
                    usePointStyle: true
                }
            },
            tooltip: {
                backgroundColor: 'rgba(0, 0, 0, 0.8)',
                padding: 12,
                borderRadius: 8
            }
        }
    }
});
</script>

<?php include 'includes/footer.php'; ?>
