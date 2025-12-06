<?php
// cashier/shifts.php

require_once __DIR__ . '/../includes/auth.php';
requireRole(['cashier', 'admin']);
include __DIR__ . '/../includes/header.php';

global $pdo;

$userId  = (int)$_SESSION['user_id'];
$error   = '';
$success = '';

// Handle "start shift" form (multi-step: check + insert, so we use transaction)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';

    if ($action === 'start_shift') {
        $start_cash = isset($_POST['start_cash']) ? trim($_POST['start_cash']) : '0';

        if ($start_cash === '') {
            $start_cash = '0';
        }

        $start_cash_val = (float)$start_cash;

        if ($start_cash_val < 0) {
            $error = 'Starting cash cannot be negative.';
        } else {
            try {
                $pdo->beginTransaction();

                // Check for existing open shift for this user (lock rows)
                $sqlCheck = "SELECT shift_id FROM shifts WHERE user_id = ? AND end_time IS NULL FOR UPDATE";
                $stmtCheck = $pdo->prepare($sqlCheck);
                $stmtCheck->execute([$userId]);
                $existing = $stmtCheck->fetch();

                if ($existing) {
                    $pdo->rollBack();
                    $error = 'You already have an open shift. Please end it before starting a new one.';
                } else {
                    $sqlInsert = "INSERT INTO shifts (user_id, start_cash)
                                  VALUES (?, ?)";
                    $stmtInsert = $pdo->prepare($sqlInsert);
                    $stmtInsert->execute([$userId, $start_cash_val]);

                    $pdo->commit();
                    $success = 'Shift started successfully.';
                }
            } catch (Exception $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $error = 'Error starting shift: ' . $e->getMessage();
            }
        }
    }
}

// Fetch current open shift for this user
$sqlOpen = "SELECT * FROM shifts
            WHERE user_id = ? AND end_time IS NULL
            ORDER BY start_time DESC
            LIMIT 1";
$stmtOpen = $pdo->prepare($sqlOpen);
$stmtOpen->execute([$userId]);
$currentShift = $stmtOpen->fetch();

// Fetch recent shifts for this user (closed or open, but sorted)
$sqlList = "SELECT * FROM shifts
            WHERE user_id = ?
            ORDER BY start_time DESC
            LIMIT 20";
$stmtList = $pdo->prepare($sqlList);
$stmtList->execute([$userId]);
$shifts = $stmtList->fetchAll();
?>

<h1>Shifts</h1>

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

<div class="shifts-layout">

    <!-- LEFT: Start / Current Shift -->
    <div class="shifts-left">
        <?php if ($currentShift): ?>
            <section class="shift-section">
                <h2>Current Open Shift</h2>

                <p><strong>Shift ID:</strong> <?php echo (int)$currentShift['shift_id']; ?></p>
                <p><strong>Start Time:</strong> <?php echo htmlspecialchars($currentShift['start_time']); ?></p>
                <p><strong>Start Cash:</strong> <?php echo number_format($currentShift['start_cash'], 2); ?></p>

                <div id="end_shift_message" class="alert" style="display:none;"></div>

                <form id="end_shift_form" onsubmit="return false;">
                    <input type="hidden" id="shift_id" value="<?php echo (int)$currentShift['shift_id']; ?>">

                    <div class="form-group">
                        <label for="actual_cash">Actual Cash in Drawer</label>
                        <input
                            type="number"
                            step="0.01"
                            id="actual_cash"
                            name="actual_cash"
                            min="0"
                            required
                        >
                    </div>

                    <button type="button" id="btn_end_shift" class="btn-primary">End Shift</button>
                </form>
            </section>
        <?php else: ?>
            <section class="shift-section">
                <h2>Start New Shift</h2>

                <form method="post" action="<?php echo BASE_URL; ?>/cashier/shifts.php">
                    <input type="hidden" name="action" value="start_shift">

                    <div class="form-group">
                        <label for="start_cash">Starting Cash in Drawer</label>
                        <input
                            type="number"
                            step="0.01"
                            id="start_cash"
                            name="start_cash"
                            min="0"
                            value="0"
                        >
                    </div>

                    <button type="submit" class="btn-primary">Start Shift</button>
                </form>
            </section>
        <?php endif; ?>
    </div>

    <!-- RIGHT: Recent Shifts -->
    <div class="shifts-right">
        <section class="shift-section">
            <h2>Recent Shifts</h2>

            <div class="table-responsive">
                <table class="pos-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Start Time</th>
                            <th>End Time</th>
                            <th>Start Cash</th>
                            <th>Expected Cash</th>
                            <th>Actual Cash</th>
                            <th>Discrepancy</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (count($shifts) === 0): ?>
                        <tr>
                            <td colspan="7">No shifts found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($shifts as $s): ?>
                            <tr>
                                <td><?php echo (int)$s['shift_id']; ?></td>
                                <td><?php echo htmlspecialchars($s['start_time']); ?></td>
                                <td><?php echo htmlspecialchars($s['end_time']); ?></td>
                                <td><?php echo number_format($s['start_cash'], 2); ?></td>
                                <td><?php echo number_format($s['expected_cash'], 2); ?></td>
                                <td><?php echo number_format($s['actual_cash'], 2); ?></td>
                                <td><?php echo number_format($s['discrepancy'], 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>

<script>
// Fallback if BASE_URL is not defined
if (typeof BASE_URL === 'undefined') {
    var BASE_URL = '<?php echo BASE_URL; ?>';
}

function showEndShiftMessage(text, isError) {
    var box = document.getElementById('end_shift_message');
    if (!box) {
        return;
    }

    box.style.display = 'block';
    box.textContent = text;

    if (isError) {
        box.classList.remove('alert-success');
        box.classList.add('alert-error');
    } else {
        box.classList.remove('alert-error');
        box.classList.add('alert-success');
    }
}

document.addEventListener('DOMContentLoaded', function () {
    var btnEndShift = document.getElementById('btn_end_shift');
    if (!btnEndShift) {
        return;
    }

    btnEndShift.addEventListener('click', function () {
        var shiftIdInput = document.getElementById('shift_id');
        var actualCashInput = document.getElementById('actual_cash');

        if (!shiftIdInput || !actualCashInput) {
            return;
        }

        var shiftId = shiftIdInput.value;
        var actualCash = actualCashInput.value;

        if (!actualCash || parseFloat(actualCash) < 0) {
            showEndShiftMessage('Please enter a valid actual cash amount.', true);
            return;
        }

        var xhr = new XMLHttpRequest();
        xhr.open('POST', BASE_URL + '/ajax/end_shift.php', true);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');

        xhr.onreadystatechange = function () {
            if (xhr.readyState === 4) {
                if (xhr.status === 200) {
                    var res;
                    try {
                        res = JSON.parse(xhr.responseText);
                    } catch (e) {
                        showEndShiftMessage('Invalid response from server.', true);
                        return;
                    }

                    if (res.success) {
                        showEndShiftMessage(res.message, false);
                        // Reload to show new shift status + updated list
                        setTimeout(function () {
                            window.location.href = BASE_URL + '/cashier/shifts.php';
                        }, 1200);
                    } else {
                        showEndShiftMessage(res.message || 'Failed to end shift.', true);
                    }
                } else {
                    showEndShiftMessage('Request failed with status ' + xhr.status + '.', true);
                }
            }
        };

        var params = 'shift_id=' + encodeURIComponent(shiftId)
            + '&actual_cash=' + encodeURIComponent(actualCash);

        xhr.send(params);
    });
});
</script>

<?php
include __DIR__ . '/../includes/footer.php';
