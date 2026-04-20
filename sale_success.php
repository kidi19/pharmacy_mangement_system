<?php
require_once 'includes/auth_session.php';
require_once 'includes/db_connect.php';
require_once 'includes/functions.php';

// Check if we have sale summary
if (!isset($_SESSION['sale_summary'])) {
    header("Location: pos.php");
    exit();
}

$sale = $_SESSION['sale_summary'];

include 'includes/header.php';
?>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="text-center my-5 fade-in">
                <div class="mb-4">
                    <i class="bi bi-check-circle display-1" style="color: var(--accent-green);"></i>
                </div>
                <h1 class="section-title">Sale Completed!</h1>
                <p class="text-muted">Transaction processed successfully</p>
            </div>
            
            <div class="card-premium slide-up">
                <div class="card-gradient-header">
                    <i class="bi bi-receipt me-2"></i>Transaction Details
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <strong>Transaction ID:</strong><br>
                        <span class="badge-gradient fs-5"><?php echo htmlspecialchars($sale['transaction_id']); ?></span>
                    </div>
                    
                    <div class="mb-3">
                        <strong>Date & Time:</strong><br>
                        <?php echo date('F d, Y - h:i A'); ?>
                    </div>
                    
                    <?php if ($sale['customer_name']): ?>
                    <div class="mb-3">
                        <strong>Customer:</strong><br>
                        <?php echo htmlspecialchars($sale['customer_name']); ?>
                    </div>
                    <?php endif; ?>
                    
                    <div class="mb-3">
                        <strong>Payment Method:</strong><br>
                        <?php echo ucfirst($sale['payment_method']); ?>
                    </div>
                    
                    <hr>
                    
                    <h6 class="mb-3"><strong>Items Purchased:</strong></h6>
                    <?php foreach ($sale['items'] as $item): ?>
                    <div class="d-flex justify-content-between mb-2">
                        <div>
                            <?php echo htmlspecialchars($item['name']); ?>
                            <span class="text-muted">(x<?php echo $item['quantity']; ?>)</span>
                        </div>
                        <div>
                            <strong><?php echo formatCurrency($item['price'] * $item['quantity']); ?></strong>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    
                    <hr>
                    
                    <div class="d-flex justify-content-between align-items-center p-3" 
                         style="background: var(--primary-gradient); border-radius: var(--radius-md);">
                        <h5 class="text-white mb-0">Total Paid:</h5>
                        <h4 class="text-white mb-0"><strong><?php echo formatCurrency($sale['total_amount']); ?></strong></h4>
                    </div>
                    
                    <div class="d-grid gap-2 mt-4">
                        <a href="print_receipt.php?id=<?php echo urlencode($sale['transaction_id']); ?>" target="_blank" class="btn btn-outline-gradient">
                            <i class="bi bi-printer me-2"></i>Print Receipt
                        </a>
                        <a href="pos.php" class="btn btn-gradient">
                            <i class="bi bi-arrow-left me-2"></i>New Transaction
                        </a>
                        <a href="dashboard.php" class="btn btn-outline-gradient">
                            <i class="bi bi-house me-2"></i>Back to Dashboard
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// Clear sale summary
unset($_SESSION['sale_summary']);
include 'includes/footer.php';
?>
