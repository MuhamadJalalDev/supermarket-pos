<?php
// accountant/payroll.php

require_once __DIR__ . '/../includes/auth.php';
requireRole(['accountant', 'admin']);
include __DIR__ . '/../includes/header.php';

global $pdo;

$error   = '';
$success = '';

$currentYear  = (int)date('Y');
$currentMonth = (int)date('n');

$year  = isset($_GET['year']) && $_GET['year'] !== '' ? (int)$_GET['year'] : $currentYear;
$month = isset($_GET['month']) && $_GET['month'] !== '' ? (int)$_GET['month'] : $currentMonth;

/* ========= HANDLE ACTIONS ========= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';

    if ($action === 'generate') {
        $genYear  = isset($_POST['year']) ? (int)$_POST['year'] : $currentYear;
        $genMonth = isset($_POST['month']) ? (int)$_POST['month'] : $currentMonth;

        if ($genYear <= 0 || $genMonth <= 0 || $genMonth > 12) {
            $error = 'Invalid year or month.';
        } else {
            try {
                $pdo->beginTransaction();

                // Get all active users
                $sqlUsers = "SELECT user_id, base_salary FROM users WHERE is_active = 1";
                $stmtUsers = $pdo->query($sqlUsers);
                $users = $stmtUsers->fetchAll();

                foreach ($users as $u) {
                    $uid   = (int)$u['user_id'];
                    $basic = (float)$u['base_salary'];
                    if ($basic < 0) {
                        $basic = 0;
                    }

                    // Check if payroll already exists for this user/month/year
                    $sqlCheck = "SELECT payroll_id
                                 FROM payroll
                                 WHERE user_id = ? AND month = ? AND year = ?
                                 LIMIT 1";
                    $stmtCheck = $pdo->prepare($sqlCheck);
                    $stmtCheck->execute([$uid, $genMonth, $genYear]);
                    $exists = $stmtCheck->fetch();

                    if (!$exists) {
                        // Default salary = base_salary (can be adjusted later by accountant)
                        $sqlInsert = "INSERT INTO payroll (user_id, month, year, total_salary, status)
                                      VALUES (?, ?, ?, ?, 'Pending')";
                        $stmtInsert = $pdo->prepare($sqlInsert);
                        $stmtInsert->execute([$uid, $genMonth, $genYear, $basic]);
                    }
                }

                $pdo->commit();
                $success = 'Payroll generated successfully for ' . $genMonth . '/' . $genYear . '.';
                $year  = $genYear;
                $month = $genMonth;
            } catch (Exception $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $error = 'Error generating payroll: ' . $e->getMessage();
            }
        }
    } elseif ($action === 'mark_paid') {
        $payrollId = isset($_POST['payroll_id']) ? (int)$_POST['payroll_id'] : 0;

        if ($payrollId <= 0) {
            $error = 'Invalid payroll record.';
        } else {
            try {
                $sqlUpdate = "UPDATE payroll
                              SET status = 'Paid'
                              WHERE payroll_id = ?";
                $stmtUpdate = $pdo->prepare($sqlUpdate);
                $stmtUpdate->execute([$payrollId]);

                $success = 'Payroll marked as Paid.';
            } catch (Exception $e) {
                $error = 'Error updating payroll status: ' . $e->getMessage();
            }
        }
    } elseif ($action === 'update_salary') {
        $payrollId   = isset($_POST['payroll_id']) ? (int)$_POST['payroll_id'] : 0;
        $newSalary   = isset($_POST['total_salary']) ? trim($_POST['total_salary']) : '';
        $salaryValue = (float)$newSalary;

        if ($payrollId <= 0) {
            $error = 'Invalid payroll record.';
        } elseif ($newSalary === '' || $salaryValue < 0) {
            $error = 'Invalid salary amount.';
        } else {
            try {
                $sqlUpdate = "UPDATE payroll
                              SET total_salary = ?
                              WHERE payroll_id = ?";
                $stmtUpdate = $pdo->prepare($sqlUpdate);
                $stmtUpdate->execute([$salaryValue, $payrollId]);

                $success = 'Salary updated successfully.';
            } catch (Exception $e) {
                $error = 'Error updating salary: ' . $e->getMessage();
            }
        }
    }
}

/* ========= FETCH PAYROLL LIST ========= */

$sqlList = "SELECT
                p.*,
                u.full_name,
                u.username,
                u.role
            FROM payroll p
            JOIN users u ON p.user_id = u.user_id
            WHERE p.month = ? AND p.year = ?
            ORDER BY u.full_name ASC";
$stmtList = $pdo->prepare($sqlList);
$stmtList->execute([$month, $year]);
$payrolls = $stmtList->fetchAll();

$totalPending = 0;
$totalPaid    = 0;
foreach ($payrolls as $pr) {
    if ($pr['status'] === 'Pending') {
        $totalPending += (float)$pr['total_salary'];
    } elseif ($pr['status'] === 'Paid') {
        $totalPaid += (float)$pr['total_salary'];
    }
}
?>

<h1>Payroll (Accountant)</h1>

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

<section class="reports-section">
    <h2>Select Month / Year</h2>

    <form method="get" action="<?php echo BASE_URL; ?>/accountant/payroll.php" class="form-inline">
        <div class="form-group">
            <label for="month">Month</label>
            <input type="number" id="month" name="month" min="1" max="12" value="<?php echo (int)$month; ?>">
        </div>

        <div class="form-group">
            <label for="year">Year</label>
            <input type="number" id="year" name="year" value="<?php echo (int)$year; ?>">
        </div>

        <button type="submit" class="btn-primary">Apply</button>
        <a href="<?php echo BASE_URL; ?>/accountant/payroll.php" class="btn-secondary">Reset</a>
    </form>
</section>

<section class="reports-section">
    <h2>Generate Payroll (for all active users)</h2>

    <form method="post" action="<?php echo BASE_URL; ?>/accountant/payroll.php" class="form-inline">
        <input type="hidden" name="action" value="generate">
        <div class="form-group">
            <label for="gen_month">Month</label>
            <input type="number" id="gen_month" name="month" min="1" max="12" value="<?php echo (int)$month; ?>">
        </div>
        <div class="form-group">
            <label for="gen_year">Year</label>
            <input type="number" id="gen_year" name="year" value="<?php echo (int)$year; ?>">
        </div>
        <button type="submit" class="btn-primary">Generate Payroll</button>
    </form>

    <p style="margin-top:8px;font-size:0.9rem;">
        After generating, you can adjust each cashier's salary manually based on their shift discrepancies (see Accountant Reports).
    </p>
</section>

<section class="reports-section">
    <h2>Payroll List (<?php echo (int)$month . '/' . (int)$year; ?>)</h2>

    <p><strong>Total Pending:</strong> <?php echo number_format($totalPending, 2); ?></p>
    <p><strong>Total Paid:</strong> <?php echo number_format($totalPaid, 2); ?></p>

    <div class="table-responsive">
        <table class="pos-table">
            <thead>
                <tr>
                    <th>Employee</th>
                    <th>Username</th>
                    <th>Role</th>
                    <th>Total Salary (Editable)</th>
                    <th>Status</th>
                    <th>Update Salary</th>
                    <th>Mark Paid</th>
                </tr>
            </thead>
            <tbody>
            <?php if (count($payrolls) === 0): ?>
                <tr><td colspan="7">No payroll records for this month/year.</td></tr>
            <?php else: ?>
                <?php foreach ($payrolls as $pr): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($pr['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($pr['username']); ?></td>
                        <td><?php echo htmlspecialchars($pr['role']); ?></td>
                        <td>
                            <form method="post" action="<?php echo BASE_URL; ?>/accountant/payroll.php" class="form-inline">
                                <input type="hidden" name="action" value="update_salary">
                                <input type="hidden" name="payroll_id" value="<?php echo (int)$pr['payroll_id']; ?>">
                                <input
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    name="total_salary"
                                    value="<?php echo htmlspecialchars($pr['total_salary']); ?>"
                                >
                                <button type="submit" class="btn-small">Save</button>
                            </form>
                        </td>
                        <td><?php echo htmlspecialchars($pr['status']); ?></td>
                        <td>
                            <!-- Included in the same column above (Save button), so nothing here -->
                        </td>
                        <td>
                            <?php if ($pr['status'] === 'Pending'): ?>
                                <form method="post" action="<?php echo BASE_URL; ?>/accountant/payroll.php">
                                    <input type="hidden" name="action" value="mark_paid">
                                    <input type="hidden" name="payroll_id" value="<?php echo (int)$pr['payroll_id']; ?>">
                                    <button type="submit" class="btn-small">Mark Paid</button>
                                </form>
                            <?php else: ?>
                                <span>-</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php
include __DIR__ . '/../includes/footer.php';
