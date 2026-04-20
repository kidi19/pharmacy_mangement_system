<?php
require_once 'includes/auth_session.php';
require_once 'includes/db_connect.php';
require_once 'includes/functions.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add') {
            // Add new medicine
            $name = sanitizeInput($_POST['name']);
            $category = sanitizeInput($_POST['category']);
            $manufacturer = sanitizeInput($_POST['manufacturer']);
            $barcode = sanitizeInput($_POST['barcode']);
            $price = floatval($_POST['price']);
            $quantity = intval($_POST['quantity']);
            $reorder_level = intval($_POST['reorder_level']) ?: 10;
            $expiry_date = $_POST['expiry_date'];
            $description = sanitizeInput($_POST['description']);
            
            $stmt = $conn->prepare("INSERT INTO medicines (name, category, manufacturer, barcode, price, quantity, reorder_level, expiry_date, description) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssdiiss", $name, $category, $manufacturer, $barcode, $price, $quantity, $reorder_level, $expiry_date, $description);
            
            if ($stmt->execute()) {
                logActivity($conn, $userId, 'Add Medicine', 'medicine', $stmt->insert_id, "Added medicine: $name");
                setToast('success', 'Medicine added successfully!');
            } else {
                setToast('error', 'Error adding medicine.');
            }
            $stmt->close();
        } elseif ($_POST['action'] === 'delete' && isset($_POST['id'])) {
            // Delete medicine
            $id = intval($_POST['id']);
            $stmt = $conn->prepare("DELETE FROM medicines WHERE id = ?");
            $stmt->bind_param("i", $id);
            
            if ($stmt->execute()) {
                logActivity($conn, $userId, 'Delete Medicine', 'medicine', $id, "Deleted medicine ID: $id");
                setToast('success', 'Medicine deleted successfully!');
            } else {
                setToast('error', 'Error deleting medicine.');
            }
            $stmt->close();
        }
    }
    header("Location: inventory.php");
    exit();
}
          // Get all medicines
$medicines = $conn->query("SELECT * FROM medicines ORDER BY name ASC");
$categories = $conn->query("SELECT DISTINCT category FROM medicines ORDER BY category ASC");

include 'includes/header.php';
?>

<div class="container-fluid">
    <div class="row mb-4 fade-in">
        <div class="col-md-8">
            <h1 class="section-title">
                <i class="bi bi-box-seam me-2"></i>Inventory Management
            </h1>
        </div>
        <div class="col-md-4 text-end">
            <button class="btn btn-gradient" data-bs-toggle="modal" data-bs-target="#addMedicineModal">
                <i class="bi bi-plus-circle me-2"></i>Add Medicine
            </button>
        </div>
    </div>
    
    <!-- Search and Filter -->
    <div class="row mb-3">
        <div class="col-md-6">
            <input type="text" id="searchInput" class="form-control" placeholder="🔍 Search medicines...">
        </div>
        <div class="col-md-3">
            <select id="categoryFilter" class="form-select">
                <option value="">All Categories</option>
                <?php
                mysqli_data_seek($categories, 0);
                while ($cat = $categories->fetch_assoc()):
                ?>
                <option value="<?php echo htmlspecialchars($cat['category']); ?>">
                    <?php echo htmlspecialchars($cat['category']); ?>
                </option>
                <?php endwhile; ?>
            </select>
        </div>
    </div>
    
    <!-- Inventory Table -->
    <div class="card-premium fade-in">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-premium" id="inventoryTable">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Category</th>
                            <th>Manufacturer</th>
                            <th>Price</th>
                            <th>Quantity</th>
                            <th>Expiry Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($med = $medicines->fetch_assoc()):
                            $stockClass = getStockStatusClass($med['quantity'], $med['reorder_level']);
                            $expiryClass = getExpiryStatusClass($med['expiry_date']);
                            $daysUntilExpiry = daysUntilExpiry($med['expiry_date']);
                        ?>
                        <tr class="<?php echo $stockClass; ?>" data-category="<?php echo htmlspecialchars($med['category']); ?>">
                            <td>
                                <strong><?php echo htmlspecialchars($med['name']); ?></strong>
                                <?php if ($med['barcode']): ?>
                                <br><small class="text-muted"><?php echo htmlspecialchars($med['barcode']); ?></small>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($med['category']); ?></td>
                            <td><?php echo htmlspecialchars($med['manufacturer'] ?? 'N/A'); ?></td>
                            <td><strong><?php echo formatCurrency($med['price']); ?></strong></td>
                            <td>
                                <span class="badge badge-<?php echo $stockClass; ?>" style="font-size: 0.9rem;">
                                    <?php echo $med['quantity']; ?> units
                                </span>
                            </td>
                            <td>
                                <span class="<?php echo $expiryClass; ?>">
                                    <?php echo date('M d, Y', strtotime($med['expiry_date'])); ?>
                                </span>
                                <?php if ($daysUntilExpiry <= 30 && $daysUntilExpiry > 0): ?>
                                    <br><small>(<?php echo $daysUntilExpiry; ?> days left)</small>
                                <?php elseif ($daysUntilExpiry <= 0): ?>
                                    <br><small class="text-danger"><strong>EXPIRED</strong></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <form method="POST" style="display: inline;" class="delete-form">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo $med['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger btn-delete">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add Medicine Modal -->
<div class="modal fade" id="addMedicineModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-plus-circle me-2"></i>Add New Medicine</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Medicine Name *</label>
                            <input type="text" name="name" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Category *</label>
                            <select name="category" class="form-select" required>
                                <option value="">Select Category</option>
                                <option value="Pain Relief">Pain Relief</option>
                                <option value="Antibiotics">Antibiotics</option>
                                <option value="Antihistamines">Antihistamines</option>
                                <option value="Supplements">Supplements</option>
                                <option value="Vitamins">Vitamins</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Manufacturer</label>
                            <input type="text" name="manufacturer" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Barcode</label>
                            <input type="text" name="barcode" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Price ($) *</label>
                            <input type="number" name="price" class="form-control" step="0.01" min="0" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Quantity *</label>
                            <input type="number" name="quantity" class="form-control" min="0" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Reorder Level</label>
                            <input type="number" name="reorder_level" class="form-control" value="10" min="1">
                        </div>
                        <div class="col-md-12">
                            <label class="form-label">Expiry Date *</label>
                            <input type="date" name="expiry_date" class="form-control" required>
                        </div>
                        <div class="col-md-12">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="2"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-gradient" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-gradient">
                        <i class="bi bi-save me-2"></i>Add Medicine
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Live search
window.pharmacyApp.initLiveSearch('searchInput', 'inventoryTable');

// Category filter
document.getElementById('categoryFilter').addEventListener('change', function() {
    const selectedCategory = this.value.toLowerCase();
    const rows = document.querySelectorAll('#inventoryTable tbody tr');
    
    rows.forEach(row => {
        const category = row.dataset.category.toLowerCase();
        row.style.display = !selectedCategory || category === selectedCategory ? '' : 'none';
    });
});

// Add custom badge styling
const style = document.createElement('style');
style.textContent = `
    .badge-stock-out { background: #ff6b6b; color: white; padding: 0.35rem 0.75rem; border-radius: 0.5rem; }
    .badge-stock-critical { background: #fa709a; color: white; padding: 0.35rem 0.75rem; border-radius: 0.5rem; }
    .badge-stock-warning { background: #ffd93d; color: #333; padding: 0.35rem 0.75rem; border-radius: 0.5rem; }
    .badge-stock-good { background: #51cf66; color: white; padding: 0.35rem 0.75rem; border-radius: 0.5rem; }
`;
document.head.appendChild(style);
</script>

<?php include 'includes/footer.php'; ?>
