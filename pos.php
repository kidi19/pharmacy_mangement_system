<?php
require_once 'includes/auth_session.php';
require_once 'includes/db_connect.php';
require_once 'includes/functions.php';

// Initialize cart
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Handle cart actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add' && isset($_POST['medicine_id']) && isset($_POST['quantity'])) {
            $medicineId = intval($_POST['medicine_id']);
            $quantity = intval($_POST['quantity']);
            
            // Get medicine details
            $stmt = $conn->prepare("SELECT id, name, price, quantity as stock FROM medicines WHERE id = ?");
            $stmt->bind_param("i", $medicineId);
            $stmt->execute();
            $medicine = $stmt->get_result()->fetch_assoc();
            
            if ($medicine && $quantity > 0 && $quantity <= $medicine['stock']) {
                // Add to cart or update quantity
                if (isset($_SESSION['cart'][$medicineId])) {
                    $_SESSION['cart'][$medicineId]['quantity'] += $quantity;
                } else {
                    $_SESSION['cart'][$medicineId] = [
                        'name' => $medicine['name'],
                        'price' => $medicine['price'],
                        'quantity' => $quantity
                    ];
                }
                setToast('success', 'Added to cart successfully!');
            } else {
                setToast('error', 'Invalid quantity or insufficient stock.');
            }
        } elseif ($_POST['action'] === 'remove' && isset($_POST['medicine_id'])) {
            $medicineId = intval($_POST['medicine_id']);
            unset($_SESSION['cart'][$medicineId]);
            setToast('info', 'Item removed from cart.');
        } elseif ($_POST['action'] === 'clear') {
            $_SESSION['cart'] = [];
            setToast('info', 'Cart cleared.');
        } elseif ($_POST['action'] === 'update' && isset($_POST['medicine_id']) && isset($_POST['quantity'])) {
            $medicineId = intval($_POST['medicine_id']);
            $quantity = intval($_POST['quantity']);
            
            if ($quantity > 0) {
                $_SESSION['cart'][$medicineId]['quantity'] = $quantity;
            } else {
                unset($_SESSION['cart'][$medicineId]);
            }
        }
    }
    header("Location: pos.php");
    exit();
}

// Get all medicines for selection
$medicines = $conn->query("SELECT * FROM medicines WHERE quantity > 0 ORDER BY name ASC");

// Calculate cart total
$cartTotal = 0;
foreach ($_SESSION['cart'] as $item) {
    $cartTotal += $item['price'] * $item['quantity'];
}

include 'includes/header.php';
?>

<div class="container-fluid">
    <div class="row mb-4 fade-in">
        <div class="col-12">
            <h1 class="section-title">
                <i class="bi bi-cart3 me-2"></i>Point of Sale
            </h1>
        </div>
    </div>
    
    <div class="row g-4">
        <!-- Left Column: Product Selection -->
        <div class="col-lg-7">
            <div class="card-premium fade-in">
                <div class="card-gradient-header">
                    <i class="bi bi-search me-2"></i>Select Medicine
                </div>
                <div class="card-body">
                    <!-- Search -->
                    <div class="mb-3">
                        <input type="text" id="medicineSearch" class="form-control form-control-lg" 
                               placeholder="🔍 Search medicine name or barcode...">
                    </div>
                    
                    <!-- Medicine List -->
                    <div class="row g-3" id="medicineList">
                        <?php while ($med = $medicines->fetch_assoc()): ?>
                        <div class="col-md-6 medicine-item" data-name="<?php echo strtolower($med['name']); ?>">
                            <div class="kpi-card" style="cursor: pointer;" onclick="showAddModal(<?php echo $med['id']; ?>, '<?php echo htmlspecialchars($med['name']); ?>', <?php echo $med['price']; ?>, <?php echo $med['quantity']; ?>)">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h6 class="mb-1"><strong><?php echo htmlspecialchars($med['name']); ?></strong></h6>
                                        <p class="text-muted mb-1"><?php echo htmlspecialchars($med['category']); ?></p>
                                        <p class="mb-0">
                                            <strong class="text-primary"><?php echo formatCurrency($med['price']); ?></strong>
                                            <span class="text-muted ms-2">Stock: <?php echo $med['quantity']; ?></span>
                                        </p>
                                    </div>
                                    <i class="bi bi-plus-circle fs-3 text-primary"></i>
                                </div>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Right Column: Cart & Checkout -->
        <div class="col-lg-5">
            <div class="card-premium fade-in" style="position: sticky; top: 85px;">
                <div class="card-gradient-header">
                    <i class="bi bi-cart-check me-2"></i>Shopping Cart
                    <?php if (count($_SESSION['cart']) > 0): ?>
                    <span class="badge bg-light text-dark ms-2"><?php echo count($_SESSION['cart']); ?></span>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <?php if (empty($_SESSION['cart'])): ?>
                    <div class="text-center py-5">
                        <i class="bi bi-cart-x display-1 text-muted"></i>
                        <p class="text-muted mt-3">Your cart is empty</p>
                        <p class="text-muted">Add items to get started</p>
                    </div>
                    <?php else: ?>
                    <!-- Cart Items -->
                    <div class="cart-items mb-3">
                        <?php foreach ($_SESSION['cart'] as $medicineId => $item): ?>
                        <div class="cart-item mb-3 p-3" style="background: var(--bg-tertiary); border-radius: var(--radius-md);">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <h6 class="mb-0"><?php echo htmlspecialchars($item['name']); ?></h6>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="action" value="remove">
                                    <input type="hidden" name="medicine_id" value="<?php echo $medicineId; ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                        <i class="bi bi-x"></i>
                                    </button>
                                </form>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <div class="d-flex align-items-center">
                                    <button class="btn btn-sm btn-outline-secondary" onclick="updateQuantity(<?php echo $medicineId; ?>, -1)">
                                        <i class="bi bi-dash"></i>
                                    </button>
                                    <span class="mx-3"><strong><?php echo $item['quantity']; ?></strong></span>
                                    <button class="btn btn-sm btn-outline-secondary" onclick="updateQuantity(<?php echo $medicineId; ?>, 1)">
                                        <i class="bi bi-plus"></i>
                                    </button>
                                </div>
                                <div>
                                    <div class="text-muted small"><?php echo formatCurrency($item['price']); ?> each</div>
                                    <div><strong><?php echo formatCurrency($item['price'] * $item['quantity']); ?></strong></div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <!-- Total -->
                    <div class="p-3 mb-3" style="background: var(--primary-gradient); border-radius: var(--radius-md);">
                        <div class="d-flex justify-content-between align-items-center text-white">
                            <h5 class="mb-0">Total:</h5>
                            <h4 class="mb-0"><strong><?php echo formatCurrency($cartTotal); ?></strong></h4>
                        </div>
                    </div>
                    
                    <!-- Customer Info -->
                    <form method="GET" action="process_sale.php" id="checkoutForm">
                        <div class="mb-3">
                            <label class="form-label">Customer Name (Optional)</label>
                            <input type="text" name="customer_name" class="form-control">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Payment Method</label>
                            <select name="payment_method" class="form-select" required>
                                <option value="cash">Cash</option>
                                <option value="card">Card</option>
                                <option value="insurance">Insurance</option>
                            </select>
                        </div>
                        
                        <!-- Action Buttons -->
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-gradient btn-lg">
                                <i class="bi bi-check-circle me-2"></i>Checkout
                            </button>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="action" value="clear">
                                <button type="submit" class="btn btn-outline-gradient w-100" onclick="return confirm('Clear entire cart?')">
                                    <i class="bi bi-trash me-2"></i>Clear Cart
                                </button>
                            </form>
                        </div>
                    </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add to Cart Modal -->
<div class="modal fade" id="addToCartModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-cart-plus me-2"></i>Add to Cart</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="medicine_id" id="modalMedicineId">
                <div class="modal-body">
                    <h6 id="modalMedicineName"></h6>
                    <p class="text-muted">Price: <strong id="modalMedicinePrice"></strong></p>
                    <p class="text-muted">Available Stock: <strong id="modalMedicineStock"></strong></p>
                    
                    <div class="mt-3">
                        <label class="form-label">Quantity</label>
                        <input type="number" name="quantity" id="modalQuantity" class="form-control" min="1" value="1" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-gradient" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-gradient">
                        <i class="bi bi-cart-plus me-2"></i>Add to Cart
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Medicine search
document.getElementById('medicineSearch').addEventListener('input', function(e) {
    const searchTerm = e.target.value.toLowerCase();
    const items = document.querySelectorAll('.medicine-item');
    
    items.forEach(item => {
        const name = item.dataset.name;
        item.style.display = name.includes(searchTerm) ? '' : 'none';
    });
});

// Show add modal
function showAddModal(id, name, price, stock) {
    document.getElementById('modalMedicineId').value = id;
    document.getElementById('modalMedicineName').textContent = name;
    document.getElementById('modalMedicinePrice').textContent = '$' + price.toFixed(2);
    document.getElementById('modalMedicineStock').textContent = stock;
    document.getElementById('modalQuantity').max = stock;
    
    new bootstrap.Modal(document.getElementById('addToCartModal')).show();
}

// Update quantity
function updateQuantity(medicineId, change) {
    const form = document.createElement('form');
    form.method = 'POST';
    form.innerHTML = `
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="medicine_id" value="${medicineId}">
        <input type="hidden" name="quantity" value="${change}">
    `;
    
    // Get current quantity and update
    const currentQuantity = parseInt(document.querySelector(`[data-medicine-id="${medicineId}"]`)?.dataset.quantity || 0);
    const newQuantity = Math.max(0, currentQuantity + change);
    
    form.querySelector('[name="quantity"]').value = newQuantity;
    document.body.appendChild(form);
    form.submit();
}
</script>

<?php include 'includes/footer.php'; ?>
