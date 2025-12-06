<?php
// accountant/dashboard.php
require_once __DIR__ . '/../includes/auth.php';
// Allow accountant and admin to see this
requireRole(['accountant', 'admin']);
include __DIR__ . '/../includes/header.php';
?>

<h1>Accountant Dashboard</h1>

<p>Welcome,
    <?php
    if (isset($_SESSION['full_name'])) {
        echo htmlspecialchars($_SESSION['full_name']);
    }
    ?>.
</p>

<div class="dashboard-grid">
    <a href="<?php echo BASE_URL; ?>/accountant/reports.php" class="card-link">
        <div class="card">
            <h2>Financial Reports</h2>
            <p>Analyze sales and financial performance.</p>
        </div>
    </a>

    <a href="<?php echo BASE_URL; ?>/accountant/profit-loss.php" class="card-link">
        <div class="card">
            <h2>Profit &amp; Loss</h2>
            <p>View profit and loss summaries.</p>
        </div>
    </a>

    <a href="<?php echo BASE_URL; ?>/accountant/payroll.php" class="card-link">
        <div class="card">
            <h2>Payroll</h2>
            <p>Review and manage payroll status.</p>
        </div>
    </a>
</div>

<?php
include __DIR__ . '/../includes/footer.php';
