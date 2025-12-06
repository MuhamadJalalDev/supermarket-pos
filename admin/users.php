<?php
// admin/users.php

require_once __DIR__ . '/../includes/auth.php';
requireRole(['admin']);
include __DIR__ . '/../includes/header.php';

global $pdo;

$error   = '';
$success = '';

// Handle messages from redirects
if (isset($_GET['msg']) && $_GET['msg'] !== '') {
    $success = $_GET['msg'];
}

// Handle CREATE / UPDATE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';

    $username    = isset($_POST['username']) ? trim($_POST['username']) : '';
    $password    = isset($_POST['password']) ? trim($_POST['password']) : '';
    $role        = isset($_POST['role']) ? trim($_POST['role']) : '';
    $full_name   = isset($_POST['full_name']) ? trim($_POST['full_name']) : '';
    $base_salary = isset($_POST['base_salary']) ? trim($_POST['base_salary']) : '';
    $is_active   = isset($_POST['is_active']) ? 1 : 0;

    if ($username === '' || $role === '') {
        $error = 'Username and Role are required.';
    } else {
        if ($base_salary === '') {
            $base_salary = '0';
        }

        $base_salary_val = (float)$base_salary;
        if ($base_salary_val < 0) {
            $error = 'Base salary cannot be negative.';
        }

        // Role must be one of enum values
        if ($role !== 'admin' && $role !== 'cashier' && $role !== 'accountant') {
            $error = 'Invalid role selected.';
        }
    }

    if ($error === '') {
        if ($action === 'create') {
            // For create: password is required
            if ($password === '') {
                $error = 'Password is required for new users.';
            } else {
                try {
                    $sql = "INSERT INTO users
                            (username, password, role, full_name, base_salary, is_active)
                            VALUES (?, ?, ?, ?, ?, ?)";

                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([
                        $username,
                        $password, // plain-text password (as requested)
                        $role,
                        $full_name,
                        $base_salary_val,
                        $is_active
                    ]);

                    $success = 'User created successfully.';
                } catch (PDOException $e) {
                    $error = 'Error creating user: ' . $e->getMessage();
                }
            }
        } elseif ($action === 'update') {
            $user_id = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;

            if ($user_id <= 0) {
                $error = 'Invalid user ID.';
            } else {
                try {
                    if ($password === '') {
                        // Do not change password
                        $sql = "UPDATE users
                                SET username = ?, role = ?, full_name = ?, base_salary = ?, is_active = ?
                                WHERE user_id = ?";
                        $stmt = $pdo->prepare($sql);
                        $stmt->execute([
                            $username,
                            $role,
                            $full_name,
                            $base_salary_val,
                            $is_active,
                            $user_id
                        ]);
                    } else {
                        // Update password as plain text
                        $sql = "UPDATE users
                                SET username = ?, password = ?, role = ?, full_name = ?, base_salary = ?, is_active = ?
                                WHERE user_id = ?";
                        $stmt = $pdo->prepare($sql);
                        $stmt->execute([
                            $username,
                            $password, // plain-text password
                            $role,
                            $full_name,
                            $base_salary_val,
                            $is_active,
                            $user_id
                        ]);
                    }

                    $success = 'User updated successfully.';
                } catch (PDOException $e) {
                    $error = 'Error updating user: ' . $e->getMessage();
                }
            }
        }
    }
}

// Handle activation/deactivation (no delete, just toggle is_active)
if (isset($_GET['toggle_id']) && isset($_GET['status'])) {
    $toggle_id = (int)$_GET['toggle_id'];
    $status    = (int)$_GET['status'];

    if ($toggle_id > 0 && ($status === 0 || $status === 1)) {
        try {
            $sql = "UPDATE users SET is_active = ? WHERE user_id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$status, $toggle_id]);

            $msg = $status === 1 ? 'User activated successfully.' : 'User deactivated successfully.';
            header('Location: ' . BASE_URL . '/admin/users.php?msg=' . urlencode($msg));
            exit;
        } catch (PDOException $e) {
            $error = 'Error changing user status: ' . $e->getMessage();
        }
    }
}

// If editing, fetch user data
$editUser = null;
if (isset($_GET['edit_id'])) {
    $edit_id = (int)$_GET['edit_id'];

    if ($edit_id > 0) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ? LIMIT 1");
        $stmt->execute([$edit_id]);
        $editUser = $stmt->fetch();
    }
}

// Fetch all users for listing
$sqlList = "SELECT * FROM users ORDER BY role ASC, full_name ASC, username ASC";
$stmtList = $pdo->query($sqlList);
$users = $stmtList->fetchAll();
?>
<body class="role-admin">

<h1>User Management</h1>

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

<div class="users-layout">
    <!-- FORM: Create / Edit -->
    <div class="users-form">
        <h2><?php echo $editUser ? 'Edit User' : 'Add New User'; ?></h2>

        <form method="post" action="<?php echo BASE_URL; ?>/admin/users.php">
            <input type="hidden" name="action" value="<?php echo $editUser ? 'update' : 'create'; ?>">
            <?php if ($editUser): ?>
                <input type="hidden" name="user_id" value="<?php echo (int)$editUser['user_id']; ?>">
            <?php endif; ?>

            <div class="form-group">
                <label for="username">Username *</label>
                <input
                    type="text"
                    id="username"
                    name="username"
                    required
                    value="<?php echo $editUser ? htmlspecialchars($editUser['username']) : ''; ?>"
                >
            </div>

            <div class="form-group">
                <label for="password">
                    Password <?php echo $editUser ? '(leave blank to keep current)' : '*'; ?>
                </label>
                <input
                    type="text"
                    id="password"
                    name="password"
                    <?php echo $editUser ? '' : 'required'; ?>
                    value=""
                >
            </div>

            <div class="form-group">
                <label for="role">Role *</label>
                <select id="role" name="role" required>
                    <option value="">-- Select Role --</option>
                    <option value="admin" <?php echo ($editUser && $editUser['role'] === 'admin') ? 'selected' : ''; ?>>Admin</option>
                    <option value="cashier" <?php echo ($editUser && $editUser['role'] === 'cashier') ? 'selected' : ''; ?>>Cashier</option>
                    <option value="accountant" <?php echo ($editUser && $editUser['role'] === 'accountant') ? 'selected' : ''; ?>>Accountant</option>
                </select>
            </div>

            <div class="form-group">
                <label for="full_name">Full Name</label>
                <input
                    type="text"
                    id="full_name"
                    name="full_name"
                    value="<?php echo $editUser ? htmlspecialchars($editUser['full_name']) : ''; ?>"
                >
            </div>

            <div class="form-group">
                <label for="base_salary">Base Salary</label>
                <input
                    type="number"
                    step="0.01"
                    min="0"
                    id="base_salary"
                    name="base_salary"
                    value="<?php echo $editUser ? htmlspecialchars($editUser['base_salary']) : '0'; ?>"
                >
            </div>

            <div class="form-group form-group-inline">
                <label for="is_active">Active</label>
                <input
                    type="checkbox"
                    id="is_active"
                    name="is_active"
                    value="1"
                    <?php
                    if ($editUser) {
                        if ((int)$editUser['is_active'] === 1) {
                            echo 'checked';
                        }
                    } else {
                        echo 'checked';
                    }
                    ?>
                >
            </div>

            <button type="submit" class="btn-primary">
                <?php echo $editUser ? 'Update User' : 'Create User'; ?>
            </button>

            <?php if ($editUser): ?>
                <a href="<?php echo BASE_URL; ?>/admin/users.php" class="btn-secondary">Cancel Edit</a>
            <?php endif; ?>
        </form>
    </div>

    <!-- LIST: Users -->
    <div class="users-list">
        <h2>Users List</h2>

        <div class="table-responsive">
            <table class="pos-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Full Name</th>
                        <th>Role</th>
                        <th>Base Salary</th>
                        <th>Active</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (count($users) === 0): ?>
                    <tr>
                        <td colspan="7">No users found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td><?php echo (int)$u['user_id']; ?></td>
                            <td><?php echo htmlspecialchars($u['username']); ?></td>
                            <td><?php echo htmlspecialchars($u['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($u['role']); ?></td>
                            <td><?php echo number_format($u['base_salary'], 2); ?></td>
                            <td><?php echo ((int)$u['is_active'] === 1) ? 'Yes' : 'No'; ?></td>
                            <td>
                                <a
                                    href="<?php echo BASE_URL; ?>/admin/users.php?edit_id=<?php echo (int)$u['user_id']; ?>"
                                    class="btn-small"
                                >Edit</a>

                                <?php if ((int)$u['is_active'] === 1): ?>
                                    <a
                                        href="<?php echo BASE_URL; ?>/admin/users.php?toggle_id=<?php echo (int)$u['user_id']; ?>&status=0"
                                        class="btn-small-danger"
                                        onclick="return confirm('Deactivate this user?');"
                                    >Deactivate</a>
                                <?php else: ?>
                                    <a
                                        href="<?php echo BASE_URL; ?>/admin/users.php?toggle_id=<?php echo (int)$u['user_id']; ?>&status=1"
                                        class="btn-small"
                                        onclick="return confirm('Activate this user?');"
                                    >Activate</a>
                                <?php endif; ?>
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
