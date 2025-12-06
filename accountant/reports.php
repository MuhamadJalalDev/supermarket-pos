<?php
// accountant/reports.php

require_once __DIR__ . '/../includes/auth.php';
requireRole(['accountant', 'admin']);
include __DIR__ . '/../includes/header.php';

global $pdo;

$today      = date('Y-m-d');
$firstOfMon = date('Y-m-01');

$date_from = isset($_GET['date_from']) && $_GET['date_from'] !== '' ? $_GET['date_from'] : $firstOfMon;
$date_to   = isset($_GET['date_to']) && $_GET['date_to'] !== '' ? $_GET['date_to'] : $today;

$fromDateTime = $date_from . ' 00:00:00';
$toDateTime   = $date_to . ' 23:59:59';

/* ========= SALES TOTALS ========= */

$sqlTotals = "SELECT
                COALESCE(SUM(total_amount), 0) AS total_sales,
                COALESCE(SUM(discount_amount), 0) AS total_discounts,
                COUNT(*) AS total_transactions
              FROM sales
              WHERE created_at BETWEEN ? AND ?";
$stmtTotals = $pdo->prepare($sqlTotals);
$stmtTotals->execute([$fromDateTime, $toDateTime]);
$totals = $stmtTotals->fetch();

$totalSales        = (float)$totals['total_sales'];
$totalDiscounts    = (float)$totals['total_discounts'];
$totalTransactions = (int)$totals['total_transactions'];

$sqlRefunds = "SELECT COALESCE(SUM(refund_amount), 0) AS total_refunds
               FROM returns
               WHERE created_at BETWEEN ? AND ?";
$stmtRefunds = $pdo->prepare($sqlRefunds);
$stmtRefunds->execute([$fromDateTime, $toDateTime]);
$rowRefunds    = $stmtRefunds->fetch();
$totalRefunds  = (float)$rowRefunds['total_refunds'];
$netSales      = $totalSales - $totalRefunds;

/* ========= BY PAYMENT METHOD ========= */

$sqlByPayment = "SELECT payment_method, COALESCE(SUM(total_amount), 0) AS total
                 FROM sales
                 WHERE created_at BETWEEN ? AND ?
                 GROUP BY payment_method";
$stmtByPayment = $pdo->prepare($sqlByPayment);
$stmtByPayment->execute([$fromDateTime, $toDateTime]);
$rowsByPayment = $stmtByPayment->fetchAll();

/* ========= BY CASHIER ========= */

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

/* ========= TOP PRODUCTS (BY QTY SOLD) ========= */

$sqlProducts = "SELECT
                    p.name,
                    p.barcode,
                    SUM(si.quantity) AS total_qty,
                    SUM(si.subtotal) AS total_revenue
                FROM sale_items si
                JOIN sales s ON si.sale_id = s.sale_id
                JOIN products p ON si.product_id = p.product_id
                WHERE s.created_at BETWEEN ? AND ?
                GROUP BY p.product_id, p.name, p.barcode
                ORDER BY total_qty DESC
                LIMIT 10";
$stmtProducts = $pdo->prepare($sqlProducts);
$stmtProducts->execute([$fromDateTime, $toDateTime]);
$topProducts = $stmtProducts->fetchAll();

/* ========= CASHIER SHIFTS & DISCREPANCIES =========
   Shows how many shifts, expected vs actual cash, and total discrepancy
   per cashier in the selected period.
*/

$sqlShifts = "SELECT
                u.user_id,
                u.full_name,
                u.username,
                COUNT(s.shift_id) AS total_shifts,
                COALESCE(SUM(s.expected_cash), 0) AS total_expected,
                COALESCE(SUM(s.actual_cash), 0)   AS total_actual,
                COALESCE(SUM(s.discrepancy), 0)   AS total_discrepancy
              FROM shifts s
              JOIN users u ON s.user_id = u.user_id
              WHERE s.start_time BETWEEN ? AND ?
                AND u.role = 'cashier'
              GROUP BY u.user_id, u.full_name, u.username
              ORDER BY total_discrepancy DESC";
$stmtShifts = $pdo->prepare($sqlShifts);
$stmtShifts->execute([$fromDateTime, $toDateTime]);
$cashierShifts = $stmtShifts->fetchAll();
?>

<h1>Accountant Reports</h1>

<section class="reports-section">
    <h2>Filter by Date</h2>

    <form method="get" action="<?php echo BASE_URL; ?>/accountant/reports.php" class="form-inline">
        <div class="form-group">
            <label for="date_from">From</label>
            <input type="date" id="date_from" name="date_from" value="<?php echo htmlspecialchars($date_from); ?>">
        </div>

        <div class="form-group">
            <label for="date_to">To</label>
            <input type="date" id="date_to" name="date_to" value="<?php echo htmlspecialchars($date_to); ?>">
        </div>

        <button type="submit" class="btn-primary">Apply</button>
        <a href="<?php echo BASE_URL; ?>/accountant/reports.php" class="btn-secondary">Reset</a>
    </form>
</section>

<section class="reports-section">
    <h2>Financial Overview</h2>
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

<section class="reports-section">
    <h2>Top Products (By Quantity Sold)</h2>
    <div class="table-responsive">
        <table class="pos-table">
            <thead>
                <tr>
                    <th>Barcode</th>
                    <th>Product</th>
                    <th>Total Qty</th>
                    <th>Total Revenue</th>
                </tr>
            </thead>
            <tbody>
            <?php if (count($topProducts) === 0): ?>
                <tr><td colspan="4">No products sold in this period.</td></tr>
            <?php else: ?>
                <?php foreach ($topProducts as $p): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($p['barcode']); ?></td>
                        <td><?php echo htmlspecialchars($p['name']); ?></td>
                        <td><?php echo (int)$p['total_qty']; ?></td>
                        <td><?php echo number_format($p['total_revenue'], 2); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="reports-section">
    <h2>Cashier Shifts & Discrepancies</h2>
    <div class="table-responsive">
        <table class="pos-table">
            <thead>
                <tr>
                    <th>Cashier</th>
                    <th>Username</th>
                    <th>Total Shifts</th>
                    <th>Total Expected Cash</th>
                    <th>Total Actual Cash</th>
                    <th>Total Discrepancy</th>
                </tr>
            </thead>
            <tbody>
            <?php if (count($cashierShifts) === 0): ?>
                <tr><td colspan="6">No shifts in this period.</td></tr>
            <?php else: ?>
                <?php foreach ($cashierShifts as $c): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($c['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($c['username']); ?></td>
                        <td><?php echo (int)$c['total_shifts']; ?></td>
                        <td><?php echo number_format($c['total_expected'], 2); ?></td>
                        <td><?php echo number_format($c['total_actual'], 2); ?></td>
                        <td><?php echo number_format($c['total_discrepancy'], 2); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <p style="margin-top:8px;font-size:0.9rem;">
        You can use this discrepancy information when deciding each cashier's monthly salary in the payroll page.
    </p>
</section>

<?php
include __DIR__ . '/../includes/footer.php';
