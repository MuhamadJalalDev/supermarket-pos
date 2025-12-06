<?php
// accountant/profit-loss.php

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

/* ========= REVENUE (SALES - REFUNDS) ========= */

// Total sales in period
$sqlSales = "SELECT COALESCE(SUM(total_amount), 0) AS total_sales
             FROM sales
             WHERE created_at BETWEEN ? AND ?";
$stmtSales = $pdo->prepare($sqlSales);
$stmtSales->execute([$fromDateTime, $toDateTime]);
$rowSales = $stmtSales->fetch();
$totalSales = (float)$rowSales['total_sales'];

// Total refunds in period
$sqlRefunds = "SELECT COALESCE(SUM(refund_amount), 0) AS total_refunds
               FROM returns
               WHERE created_at BETWEEN ? AND ?";
$stmtRefunds = $pdo->prepare($sqlRefunds);
$stmtRefunds->execute([$fromDateTime, $toDateTime]);
$rowRefunds = $stmtRefunds->fetch();
$totalRefunds = (float)$rowRefunds['total_refunds'];

$revenue = $totalSales - $totalRefunds;

/* ========= COGS (COST OF GOODS SOLD) ========= */

// Cost of sold items
$sqlCostSold = "SELECT COALESCE(SUM(si.quantity * p.cost_price), 0) AS cost_sold
                FROM sale_items si
                JOIN sales s ON si.sale_id = s.sale_id
                JOIN products p ON si.product_id = p.product_id
                WHERE s.created_at BETWEEN ? AND ?";
$stmtCostSold = $pdo->prepare($sqlCostSold);
$stmtCostSold->execute([$fromDateTime, $toDateTime]);
$rowCostSold = $stmtCostSold->fetch();
$costSold = (float)$rowCostSold['cost_sold'];

// Cost of returned items
$sqlCostReturned = "SELECT COALESCE(SUM(r.quantity * p.cost_price), 0) AS cost_returned
                    FROM returns r
                    JOIN products p ON r.product_id = p.product_id
                    WHERE r.created_at BETWEEN ? AND ?";
$stmtCostReturned = $pdo->prepare($sqlCostReturned);
$stmtCostReturned->execute([$fromDateTime, $toDateTime]);
$rowCostReturned = $stmtCostReturned->fetch();
$costReturned = (float)$rowCostReturned['cost_returned'];

$cogs = $costSold - $costReturned;
if ($cogs < 0) {
    $cogs = 0;
}

$grossProfit = $revenue - $cogs;

/* ========= PAYROLL EXPENSE (FROM payroll TABLE) =========
   We include all PAID payroll rows whose (year,month)
   fall between the from/to dates (by year+month range).
*/

$fromYear  = (int)date('Y', strtotime($date_from));
$fromMonth = (int)date('n', strtotime($date_from));
$toYear    = (int)date('Y', strtotime($date_to));
$toMonth   = (int)date('n', strtotime($date_to));

$sqlPayroll = "SELECT COALESCE(SUM(total_salary), 0) AS payroll_total
               FROM payroll
               WHERE status = 'Paid'
                 AND (
                       year > ?
                       OR (year = ? AND month >= ?)
                     )
                 AND (
                       year < ?
                       OR (year = ? AND month <= ?)
                     )";
$stmtPayroll = $pdo->prepare($sqlPayroll);
$stmtPayroll->execute([
    $fromYear, $fromYear, $fromMonth,
    $toYear,   $toYear,   $toMonth
]);
$rowPayroll = $stmtPayroll->fetch();
$payrollExpense = (float)$rowPayroll['payroll_total'];

/* ========= NET PROFIT ========= */

$netProfit = $grossProfit - $payrollExpense;
?>

<h1>Profit &amp; Loss</h1>

<section class="reports-section">
    <h2>Filter by Date</h2>

    <form method="get" action="<?php echo BASE_URL; ?>/accountant/profit-loss.php" class="form-inline">
        <div class="form-group">
            <label for="date_from">From</label>
            <input type="date" id="date_from" name="date_from" value="<?php echo htmlspecialchars($date_from); ?>">
        </div>

        <div class="form-group">
            <label for="date_to">To</label>
            <input type="date" id="date_to" name="date_to" value="<?php echo htmlspecialchars($date_to); ?>">
        </div>

        <button type="submit" class="btn-primary">Apply</button>
        <a href="<?php echo BASE_URL; ?>/accountant/profit-loss.php" class="btn-secondary">Reset</a>
    </form>
</section>

<section class="reports-section">
    <h2>Summary</h2>
    <div class="dashboard-grid">
        <div class="card">
            <h3>Revenue (Sales - Refunds)</h3>
            <p><?php echo number_format($revenue, 2); ?></p>
        </div>
        <div class="card">
            <h3>Cost of Goods Sold (COGS)</h3>
            <p><?php echo number_format($cogs, 2); ?></p>
        </div>
        <div class="card">
            <h3>Gross Profit</h3>
            <p><?php echo number_format($grossProfit, 2); ?></p>
        </div>
        <div class="card">
            <h3>Payroll Expense (Paid)</h3>
            <p><?php echo number_format($payrollExpense, 2); ?></p>
        </div>
        <div class="card">
            <h3>Net Profit</h3>
            <p><?php echo number_format($netProfit, 2); ?></p>
        </div>
    </div>
</section>

<?php
include __DIR__ . '/../includes/footer.php';
