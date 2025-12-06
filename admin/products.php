<?php
// admin/products.php

require_once __DIR__ . '/../includes/auth.php';
requireRole(['admin']);
include __DIR__ . '/../includes/header.php';

global $pdo;

$error   = '';
$success = '';

// Handle messages from redirects (optional)
if (isset($_GET['msg']) && $_GET['msg'] !== '') {
    $success = $_GET['msg'];
}

// Handle CREATE / UPDATE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';

    $barcode        = isset($_POST['barcode']) ? trim($_POST['barcode']) : '';
    $name           = isset($_POST['name']) ? trim($_POST['name']) : '';
    $cost_price     = isset($_POST['cost_price']) ? trim($_POST['cost_price']) : '';
    $selling_price  = isset($_POST['selling_price']) ? trim($_POST['selling_price']) : '';
    $stock_quantity = isset($_POST['stock_quantity']) ? trim($_POST['stock_quantity']) : '0';
    $expiry_date    = isset($_POST['expiry_date']) ? trim($_POST['expiry_date']) : '';
    $category       = isset($_POST['category']) ? trim($_POST['category']) : '';

    if ($barcode === '' || $name === '' || $cost_price === '' || $selling_price === '') {
        $error = 'Barcode, Name, Cost Price, and Selling Price are required.';
    } else {
        $cost_price     = (float)$cost_price;
        $selling_price  = (float)$selling_price;
        $stock_quantity = (int)$stock_quantity;

        if ($cost_price < 0 || $selling_price < 0 || $stock_quantity < 0) {
            $error = 'Prices and stock quantity cannot be negative.';
        }
    }

    if ($error === '') {
        if ($expiry_date === '') {
            $expiry_value = null;
        } else {
            $expiry_value = $expiry_date; // Expecting YYYY-MM-DD
        }

        if ($action === 'create') {
            try {
                $sql = "INSERT INTO products
                        (barcode, name, cost_price, selling_price, stock_quantity, expiry_date, category)
                        VALUES (?, ?, ?, ?, ?, ?, ?)";

                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    $barcode,
                    $name,
                    $cost_price,
                    $selling_price,
                    $stock_quantity,
                    $expiry_value,
                    $category
                ]);

                $success = 'Product created successfully.';
            } catch (PDOException $e) {
                $error = 'Error creating product: ' . $e->getMessage();
            }
        } elseif ($action === 'update') {
            $product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;

            if ($product_id <= 0) {
                $error = 'Invalid product ID.';
            } else {
                try {
                    $sql = "UPDATE products
                            SET barcode = ?, name = ?, cost_price = ?, selling_price = ?,
                                stock_quantity = ?, expiry_date = ?, category = ?
                            WHERE product_id = ?";

                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([
                        $barcode,
                        $name,
                        $cost_price,
                        $selling_price,
                        $stock_quantity,
                        $expiry_value,
                        $category,
                        $product_id
                    ]);

                    $success = 'Product updated successfully.';
                } catch (PDOException $e) {
                    $error = 'Error updating product: ' . $e->getMessage();
                }
            }
        }
    }
}

// Handle DELETE (simple single-step operation, no transaction needed)
if (isset($_GET['delete_id'])) {
    $delete_id = (int)$_GET['delete_id'];

    if ($delete_id > 0) {
        try {
            $sql = "DELETE FROM products WHERE product_id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$delete_id]);

            // Redirect to avoid re-submission
            header('Location: ' . BASE_URL . '/admin/products.php?msg=' . urlencode('Product deleted successfully.'));
            exit;
        } catch (PDOException $e) {
            $error = 'Error deleting product: ' . $e->getMessage();
        }
    }
}

// If editing, fetch product data
$editProduct = null;
if (isset($_GET['edit_id'])) {
    $edit_id = (int)$_GET['edit_id'];

    if ($edit_id > 0) {
        $stmt = $pdo->prepare("SELECT * FROM products WHERE product_id = ? LIMIT 1");
        $stmt->execute([$edit_id]);
        $editProduct = $stmt->fetch();
    }
}

// Fetch all products for listing
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

if ($search !== '') {
    $like = '%' . $search . '%';
    $sqlList = "SELECT * FROM products
                WHERE name LIKE ? OR barcode LIKE ?
                ORDER BY name ASC";
    $stmtList = $pdo->prepare($sqlList);
    $stmtList->execute([$like, $like]);
} else {
    $sqlList = "SELECT * FROM products ORDER BY name ASC";
    $stmtList = $pdo->query($sqlList);
}

$products = $stmtList->fetchAll();
?>

<h1>Products Management</h1>

<?php if ($error !== ''): ?>
    <div class="alert alert-error">
        <?php echo htmlspecialchars($error); ?>
    </div>
<?php endif; ?>

<?php if ($success !== ''): ?>
    <div class="alert alert-success">
        <?php echo htmlspecialchars($success); ?>
    </div>
<?php endif; ?>
<body class="role-admin">

<div class="products-layout">
    <!-- FORM: Create / Edit -->
    <div class="products-form">
        <h2><?php echo $editProduct ? 'Edit Product' : 'Add New Product'; ?></h2>

        <form method="post" action="<?php echo BASE_URL; ?>/admin/products.php">
            <input type="hidden" name="action" value="<?php echo $editProduct ? 'update' : 'create'; ?>">
            <?php if ($editProduct): ?>
                <input type="hidden" name="product_id" value="<?php echo (int)$editProduct['product_id']; ?>">
            <?php endif; ?>

            <div class="form-group">
                <label for="barcode">Barcode *</label>
                <input
                    type="text"
                    id="barcode"
                    name="barcode"
                    required
                    value="<?php echo $editProduct ? htmlspecialchars($editProduct['barcode']) : ''; ?>"
                >
            </div>

            <div class="form-group">
                <label for="name">Name *</label>
                <input
                    type="text"
                    id="name"
                    name="name"
                    required
                    value="<?php echo $editProduct ? htmlspecialchars($editProduct['name']) : ''; ?>"
                >
            </div>

            <div class="form-group">
                <label for="cost_price">Cost Price *</label>
                <input
                    type="number"
                    step="0.01"
                    min="0"
                    id="cost_price"
                    name="cost_price"
                    required
                    value="<?php echo $editProduct ? htmlspecialchars($editProduct['cost_price']) : ''; ?>"
                >
            </div>

            <div class="form-group">
                <label for="selling_price">Selling Price *</label>
                <input
                    type="number"
                    step="0.01"
                    min="0"
                    id="selling_price"
                    name="selling_price"
                    required
                    value="<?php echo $editProduct ? htmlspecialchars($editProduct['selling_price']) : ''; ?>"
                >
            </div>

            <div class="form-group">
                <label for="stock_quantity">Stock Quantity</label>
                <input
                    type="number"
                    min="0"
                    id="stock_quantity"
                    name="stock_quantity"
                    value="<?php echo $editProduct ? htmlspecialchars($editProduct['stock_quantity']) : '0'; ?>"
                >
            </div>

            <div class="form-group">
                <label for="expiry_date">Expiry Date</label>
                <input
                    type="date"
                    id="expiry_date"
                    name="expiry_date"
                    value="<?php echo ($editProduct && $editProduct['expiry_date']) ? htmlspecialchars($editProduct['expiry_date']) : ''; ?>"
                >
            </div>

            <div class="form-group">
                <label for="category">Category</label>
                <input
                    type="text"
                    id="category"
                    name="category"
                    value="<?php echo $editProduct ? htmlspecialchars($editProduct['category']) : ''; ?>"
                >
            </div>

            <button type="submit" class="btn-primary">
                <?php echo $editProduct ? 'Update Product' : 'Create Product'; ?>
            </button>

            <?php if ($editProduct): ?>
                <a href="<?php echo BASE_URL; ?>/admin/products.php" class="btn-secondary">Cancel Edit</a>
            <?php endif; ?>
        </form>
    </div>

    <!-- LIST: Products -->
    <div class="products-list">
        <h2>Product List</h2>

        <form method="get" action="<?php echo BASE_URL; ?>/admin/products.php" class="form-inline">
            <input
                type="text"
                name="search"
                placeholder="Search by name or barcode"
                value="<?php echo htmlspecialchars($search); ?>"
            >
            <button type="submit" class="btn-secondary">Search</button>
            <a href="<?php echo BASE_URL; ?>/admin/products.php" class="btn-secondary">Reset</a>
        </form>

        <div class="table-responsive">
            <table class="pos-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Barcode</th>
                        <th>Name</th>
                        <th>Cost</th>
                        <th>Selling</th>
                        <th>Stock</th>
                        <th>Expiry</th>
                        <th>Category</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (count($products) === 0): ?>
                    <tr>
                        <td colspan="9">No products found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($products as $p): ?>
                        <tr>
                            <td><?php echo (int)$p['product_id']; ?></td>
                            <td><?php echo htmlspecialchars($p['barcode']); ?></td>
                            <td><?php echo htmlspecialchars($p['name']); ?></td>
                            <td><?php echo number_format($p['cost_price'], 2); ?></td>
                            <td><?php echo number_format($p['selling_price'], 2); ?></td>
                            <td><?php echo (int)$p['stock_quantity']; ?></td>
                            <td><?php echo htmlspecialchars($p['expiry_date']); ?></td>
                            <td><?php echo htmlspecialchars($p['category']); ?></td>
                            <td>
                                <a
                                    href="<?php echo BASE_URL; ?>/admin/products.php?edit_id=<?php echo (int)$p['product_id']; ?>"
                                    class="btn-small"
                                >Edit</a>

                                <a
                                    href="<?php echo BASE_URL; ?>/admin/products.php?delete_id=<?php echo (int)$p['product_id']; ?>"
                                    class="btn-small-danger"
                                    onclick="return confirm('Delete this product?');"
                                >Delete</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php
include __DIR__ . '/../includes/footer.php';
