<?php
// No session needed for print page
require_once 'includes/db_connect.php';
require_once 'includes/functions.php';

// Start session to get sale summary
session_start();

// Get transaction ID from URL or session
$transactionId = $_GET['id'] ?? ($_SESSION['sale_summary']['transaction_id'] ?? null);

if (!$transactionId) {
    die('No transaction found');
}

// Get sale details
$stmt = $conn->prepare("SELECT * FROM sales WHERE transaction_id = ?");
$stmt->bind_param("s", $transactionId);
$stmt->execute();
$sale = $stmt->get_result()->fetch_assoc();

if (!$sale) {
    die('Transaction not found');
}

// Get sale items
$items = $conn->query("SELECT * FROM sale_items WHERE sale_id = {$sale['id']}");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt - <?php echo $transactionId; ?></title>
    <style>
        @media print {
            body { margin: 0; padding: 0; }
            .no-print { display: none; }
        }
        
        body {
            font-family: 'Courier New', monospace;
            max-width: 300px;
            margin: 20px auto;
            padding: 10px;
        }
        
        .receipt {
            border: 2px dashed #000;
            padding: 15px;
        }
        
        .header {
            text-align: center;
            margin-bottom: 15px;
            border-bottom: 2px solid #000;
            padding-bottom: 10px;
        }
        
        .header h2 {
            margin: 0;
            font-size: 24px;
        }
        
        .info {
            margin-bottom: 15px;
            font-size: 12px;
        }
        
        .items {
            margin-bottom: 15px;
            border-top: 1px dashed #000;
            border-bottom: 1px dashed #000;
            padding: 10px 0;
        }
        
        .item {
            margin-bottom: 8px;
        }
        
        .item-name {
            font-weight: bold;
        }
        
        .item-details {
            display: flex;
            justify-content: space-between;
            font-size: 12px;
        }
        
        .total {
            font-size: 16px;
            font-weight: bold;
            text-align: right;
            margin-top: 10px;
            padding-top: 10px;
            border-top: 2px solid #000;
        }
        
        .footer {
            text-align: center;
            margin-top: 15px;
            font-size: 11px;
        }
        
        .barcode {
            text-align: center;
            margin: 15px 0;
            font-family: 'Libre Barcode 128', cursive;
            font-size: 40px;
            letter-spacing: 0;
        }
    </style>
    <link href="https://fonts.googleapis.com/css2?family=Libre+Barcode+128&display=swap" rel="stylesheet">
</head>
<body>
    <div class="receipt">
        <div class="header">
            <h2>PharmaSys</h2>
            <div>Pharmacy Management System</div>
        </div>
        
        <div class="info">
            <div><strong>Transaction ID:</strong> <?php echo htmlspecialchars($transactionId); ?></div>
            <div><strong>Date:</strong> <?php echo date('M d, Y h:i A', strtotime($sale['sale_date'])); ?></div>
            <?php if ($sale['customer_name']): ?>
            <div><strong>Customer:</strong> <?php echo htmlspecialchars($sale['customer_name']); ?></div>
            <?php endif; ?>
            <div><strong>Payment:</strong> <?php echo ucfirst($sale['payment_method']); ?></div>
        </div>
        
        <div class="items">
            <?php while ($item = $items->fetch_assoc()): ?>
            <div class="item">
                <div class="item-name"><?php echo htmlspecialchars($item['medicine_name']); ?></div>
                <div class="item-details">
                    <span><?php echo $item['quantity']; ?> x <?php echo formatCurrency($item['unit_price']); ?></span>
                    <span><?php echo formatCurrency($item['subtotal']); ?></span>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
        
        <div class="total">
            TOTAL: <?php echo formatCurrency($sale['total_amount']); ?>
        </div>
        
        <div class="barcode">
            *<?php echo $transactionId; ?>*
        </div>
        
        <div class="footer">
            Thank you for your purchase!<br>
            Please keep this receipt for your records
        </div>
    </div>
    
    <div class="no-print" style="text-align: center; margin-top: 20px;">
        <button onclick="window.print()" style="padding: 10px 20px; font-size: 16px; cursor: pointer;">
            Print Receipt
        </button>
        <button onclick="window.close()" style="padding: 10px 20px; font-size: 16px; cursor: pointer; margin-left: 10px;">
            Close
        </button>
    </div>
    
    <script>
        // Auto-print on load (optional)
        // window.onload = function() { window.print(); }
    </script>
</body>
</html>
