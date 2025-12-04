<?php
require_once 'config.php';
requireLogin();
requireAdmin();

$controller = new ExpiredProductsController();

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete_product'])) {
        if ($controller->deleteProduct($_POST['product_id'])) {
            $success_message = "Product marked as inactive successfully!";
        } else {
            $error_message = "Error updating product.";
        }
    }
}

$expiredProducts = $controller->getExpiredProducts();

$page_title = 'Expired Products';
ob_start();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-0">
            <i class="fas fa-skull-crossbones text-danger me-2"></i>
            Expired Products
        </h2>
        <p class="text-muted mb-0">Products that have passed their expiry date</p>
    </div>
    <div>
        <a href="inventory.php" class="btn btn-primary me-2">
            <i class="fas fa-plus me-2"></i>Add New Product
        </a>
        <a href="dashboard.php" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
        </a>
    </div>
</div>

<?php if (isset($success_message)): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle me-2"></i>
        <?php echo htmlspecialchars($success_message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (isset($error_message)): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-circle me-2"></i>
        <?php echo htmlspecialchars($error_message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="content-card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">
            <i class="fas fa-list me-2"></i>
            Expired Products List
        </h5>
        <input type="text" id="searchInput" class="form-control form-control-sm" placeholder="Search products..." style="width: 250px;">
    </div>
    <div class="card-body p-0">
        <?php if (empty($expiredProducts)): ?>
            <div class="text-center py-5">
                <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                <h5 class="text-success">No Expired Products!</h5>
                <p class="text-muted">There are no expired products in the inventory</p>
                <a href="inventory.php" class="btn btn-primary">
                    <i class="fas fa-boxes me-2"></i>View All Inventory
                </a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0" id="expiredTable">
                    <thead class="table-light">
                        <tr>
                            <th>Product</th>
                            <th>Category</th>
                            <th class="text-center">Stock</th>
                            <th class="text-center">Expiry Date</th>
                            <th class="text-center">Days Expired</th>
                            <th class="text-center">Price</th>
                            <th class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($expiredProducts as $product): ?>
                            <tr class="table-danger">
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="product-icon bg-danger text-white rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px;">
                                            <i class="fas fa-skull-crossbones"></i>
                                        </div>
                                        <div>
                                            <h6 class="mb-0"><?php echo htmlspecialchars($product['name']); ?></h6>
                                            <small class="text-muted"><?php echo htmlspecialchars($product['description'] ?: 'No description'); ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-secondary">
                                        <?php echo htmlspecialchars($product['category_name'] ?: 'Uncategorized'); ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <span class="fw-bold"><?php echo $product['stock_quantity'] ?? 'N/A'; ?></span>
                                </td>
                                <td class="text-center">
                                    <div class="fw-bold"><?php echo date('M d, Y', strtotime($product['expiry'])); ?></div>
                                    <small class="text-muted"><?php echo date('l', strtotime($product['expiry'])); ?></small>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-dark fs-6">
                                        <?php echo abs($product['days_expired']); ?> days ago
                                    </span>
                                </td>
                                <td class="text-center">
                                    <div class="fw-bold"><?php echo formatCurrency($product['price']); ?></div>
                                </td>
                                <td class="text-center">
                                    <div class="btn-group" role="group">
                                        <button class="btn btn-sm btn-outline-danger" onclick="deleteProduct(<?php echo $product['id']; ?>, '<?php echo htmlspecialchars($product['name']); ?>')" title="Mark as Inactive">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                        <a href="inventory.php?edit=<?php echo $product['id']; ?>" class="btn btn-sm btn-outline-secondary" title="Edit Product">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    Confirm Action
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="deleteForm">
                <div class="modal-body">
                    <input type="hidden" name="delete_product" value="1">
                    <input type="hidden" name="product_id" id="deleteProductId">
                    
                    <p>Are you sure you want to mark <strong id="deleteProductName"></strong> as inactive?</p>
                    <p class="text-danger mb-0"><small>This action will hide the product from active inventory.</small></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">
                        <i class="fas fa-trash-alt me-2"></i>Mark Inactive
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
.content-card {
    border: none;
    box-shadow: 0 2px 4px rgba(0,0,0,0.05);
    border-radius: 10px;
}

.table th {
    border-top: none;
    font-weight: 600;
    color: #495057;
}

.table td {
    vertical-align: middle;
}

.product-icon {
    font-size: 0.9rem;
}

.btn-group .btn {
    border-radius: 6px;
    margin: 0 2px;
}

.alert {
    border-radius: 10px;
    border: none;
}
</style>

<script>
// Search functionality
document.getElementById('searchInput').addEventListener('keyup', function() {
    const searchValue = this.value.toLowerCase();
    const tableRows = document.querySelectorAll('#expiredTable tbody tr');
    
    tableRows.forEach(row => {
        const productName = row.cells[0].textContent.toLowerCase();
        const category = row.cells[1].textContent.toLowerCase();
        
        if (productName.includes(searchValue) || category.includes(searchValue)) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
});

// Delete product function
function deleteProduct(productId, productName) {
    document.getElementById('deleteProductId').value = productId;
    document.getElementById('deleteProductName').textContent = productName;
    
    const deleteModal = new bootstrap.Modal(document.getElementById('deleteModal'));
    deleteModal.show();
}

// Auto-hide alerts after 5 seconds
setTimeout(function() {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        const bsAlert = new bootstrap.Alert(alert);
        bsAlert.close();
    });
}, 5000);
</script>

<?php
$content = ob_get_clean();
include 'layout.php';
?>
