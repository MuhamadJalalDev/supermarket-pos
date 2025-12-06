<?php
// admin/reports.php

require_once __DIR__ . '/../includes/auth.php';
requireRole(['admin']);
include __DIR__ . '/../includes/header.php';

global $pdo;

$error = '';

// Date filter
$today      = date('Y-m-d');
$firstOfMon = date('Y-m-01');

$date_from = isset($_GET['date_from']) && $_GET['date_from'] !== '' ? $_GET['date_from'] : $firstOfMon;
$date_to   = isset($_GET['date_to']) && $_GET['date_to'] !== '' ? $_GET['date_to'] : $today;

// Normalize to datetime range
$fromDateTime = $date_from . ' 00:00:00';
$toDateTime   = $date_to . ' 23:59:59';

// Overall totals
$sqlTotals = "SELECT
                COALESCE(SUM(total_amount), 0) AS total_sales,
                COALESCE(SUM(discount_amount), 0) AS total_discounts,
                COUNT(*) AS total_transactions
              FROM sales
              WHERE created_at BETWEEN ? AND ?";
$stmtTotals = $pdo->prepare($sqlTotals);
$stmtTotals->execute([$fromDateTime, $toDateTime]);
$totals = $stmtTotals->fetch();

$totalSales       = (float)$totals['total_sales'];
$totalDiscounts   = (float)$totals['total_discounts'];
$totalTransactions = (int)$totals['total_transactions'];

// Total refunds
$sqlRefunds = "SELECT COALESCE(SUM(refund_amount), 0) AS total_refunds
               FROM returns
               WHERE created_at BETWEEN ? AND ?";
$stmtRefunds = $pdo->prepare($sqlRefunds);
$stmtRefunds->execute([$fromDateTime, $toDateTime]);
$rowRefunds = $stmtRefunds->fetch();
$totalRefunds = (float)$rowRefunds['total_refunds'];

$netSales = $totalSales - $totalRefunds;

// Sales by payment method
$sqlByPayment = "SELECT payment_method, COALESCE(SUM(total_amount), 0) AS total
                 FROM sales
                 WHERE created_at BETWEEN ? AND ?
                 GROUP BY payment_method";
$stmtByPayment = $pdo->prepare($sqlByPayment);
$stmtByPayment->execute([$fromDateTime, $toDateTime]);
$rowsByPayment = $stmtByPayment->fetchAll();

// Sales by cashier
$sqlByCashier = "SELECT
                    u.full_name,
                    u.username,
                    COALESCE(SUM(s.total_amount), 0) AS total,
                    COUNT(*) AS transactions
                 FROM sales s
                 LEFT JOIN users u ON s.user_id = u.user_id
                 WHERE s.created_at BETWEEN ? AND ?
                 GROUP BY u.user_id, u.full_name, u.username
                 ORDER BY total DESC";
$stmtByCashier = $pdo->prepare($sqlByCashier);
$stmtByCashier->execute([$fromDateTime, $toDateTime]);
$rowsByCashier = $stmtByCashier->fetchAll();
?>
<body class="role-admin">

<h1>Admin Reports</h1>

<section class="reports-section">
    <h2>Filter by Date</h2>

    <form method="get" action="<?php echo BASE_URL; ?>/admin/reports.php" class="form-inline">
        <div class="form-group">
            <label for="date_from">From</label>
            <input type="date" id="date_from" name="date_from" value="<?php echo htmlspecialchars($date_from); ?>">
        </div>

        <div class="form-group">
            <label for="date_to">To</label>
            <input type="date" id="date_to" name="date_to" value="<?php echo htmlspecialchars($date_to); ?>">
        </div>

        <button type="submit" class="btn-primary">Apply</button>
        <a href="<?php echo BASE_URL; ?>/admin/reports.php" class="btn-secondary">Reset</a>
    </form>
</section>

<section class="reports-section">
    <h2>Overview</h2>
    <div class="dashboard-grid">
        <div class="card">
            <h3>Total Sales</h3>
            <p><?php echo number_format($totalSales, 2); ?></p>
        </div>
        <div class="card">
            <h3>Total Refunds</h3>
            <p><?php echo number_format($totalRefunds, 2); ?></p>
        </div>
        <div class="card">
            <h3>Net Sales</h3>
            <p><?php echo number_format($netSales, 2); ?></p>
        </div>
        <div class="card">
            <h3>Discounts</h3>
            <p><?php echo number_format($totalDiscounts, 2); ?></p>
        </div>
        <div class="card">
            <h3>Transactions</h3>
            <p><?php echo $totalTransactions; ?></p>
        </div>
    </div>
</section>

<section class="reports-section">
    <h2>Sales by Payment Method</h2>
    <div class="table-responsive">
        <table class="pos-table">
            <thead>
                <tr>
                    <th>Payment Method</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
            <?php if (count($rowsByPayment) === 0): ?>
                <tr><td colspan="2">No sales in this period.</td></tr>
            <?php else: ?>
                <?php foreach ($rowsByPayment as $row): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['payment_method']); ?></td>
                        <td><?php echo number_format($row['total'], 2); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="reports-section">
    <h2>Sales by Cashier</h2>
    <div class="table-responsive">
        <table class="pos-table">
            <thead>
                <tr>
                    <th>Cashier</th>
                    <th>Username</th>
                    <th>Transactions</th>
                    <th>Total Sales</th>
                </tr>
            </thead>
            <tbody>
            <?php if (count($rowsByCashier) === 0): ?>
                <tr><td colspan="4">No sales in this period.</td></tr>
            <?php else: ?>
                <?php foreach ($rowsByCashier as $row): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($row['username']); ?></td>
                        <td><?php echo (int)$row['transactions']; ?></td>
                        <td><?php echo number_format($row['total'], 2); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php
include __DIR__ . '/../includes/footer.php';
