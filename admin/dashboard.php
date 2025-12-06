<?php
// admin/dashboard.php
require_once __DIR__ . '/../includes/auth.php';
requireRole(['admin']);
include __DIR__ . '/../includes/header.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <title>Document</title>
</head>
<body class="role-admin">

<h1>Admin Dashboard</h1>

<p>Welcome,
    <?php
    if (isset($_SESSION['full_name'])) {
        echo htmlspecialchars($_SESSION['full_name']);
    }
    ?>.
</p>

<div class="dashboard-grid">
    <a href="<?php echo BASE_URL; ?>/admin/products.php" class="card-link">
        <div class="card">
            <h2>Products</h2>
            <p>Manage inventory, prices, and stock levels.</p>
        </div>
    </a>

    <a href="<?php echo BASE_URL; ?>/admin/users.php" class="card-link">
        <div class="card">
            <h2>Users</h2>
            <p>Manage cashiers, accountants, and admins.</p>
        </div>
    </a>

    <a href="<?php echo BASE_URL; ?>/admin/reports.php" class="card-link">
        <div class="card">
            <h2>Reports</h2>
            <p>View sales reports and system analytics.</p>
        </div>
    </a>

    <a href="<?php echo BASE_URL; ?>/admin/payroll.php" class="card-link">
        <div class="card">
            <h2>Payroll</h2>
            <p>Manage staff payroll and salaries.</p>
        </div>
    </a>
</div>

    
</body>
</html>

<?php
include __DIR__ . '/../includes/footer.php';
