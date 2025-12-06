<?php
// cashier/dashboard.php
require_once __DIR__ . '/../includes/auth.php';
// Allow cashier and admin to see this
requireRole(['cashier', 'admin']);
include __DIR__ . '/../includes/header.php';
?>

<h1>Cashier Dashboard</h1>

<p>Welcome,
    <?php
    if (isset($_SESSION['full_name'])) {
        echo htmlspecialchars($_SESSION['full_name']);
    }
    ?>.
</p>

<div class="dashboard-grid">
    <a href="<?php echo BASE_URL; ?>/cashier/pos.php" class="card-link">
        <div class="card">
            <h2>POS</h2>
            <p>Start a new sale and scan barcodes.</p>
        </div>
    </a>

    <a href="<?php echo BASE_URL; ?>/cashier/shifts.php" class="card-link">
        <div class="card">
            <h2>Shifts</h2>
            <p>Open, close, and review your shifts.</p>
        </div>
    </a>

    <a href="<?php echo BASE_URL; ?>/cashier/returns.php" class="card-link">
        <div class="card">
            <h2>Returns</h2>
            <p>Process customer returns and refunds.</p>
        </div>
    </a>
</div>

<?php
include __DIR__ . '/../includes/footer.php';
