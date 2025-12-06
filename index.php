<?php
// index.php

require_once __DIR__ . '/includes/auth.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$error = '';

// If already logged in, redirect based on role
if (!empty($_SESSION['user_id']) && !empty($_SESSION['role'])) {
    $role = $_SESSION['role'];
    if ($role === 'admin') {
        header('Location: ' . BASE_URL . '/admin/dashboard.php');
        exit;
    } elseif ($role === 'cashier') {
        header('Location: ' . BASE_URL . '/cashier/dashboard.php');
        exit;
    } elseif ($role === 'accountant') {
        header('Location: ' . BASE_URL . '/accountant/dashboard.php');
        exit;
    }
}

// Handle login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = isset($_POST['username']) ? trim($_POST['username']) : '';
    $password = isset($_POST['password']) ? trim($_POST['password']) : '';

    if ($username === '' || $password === '') {
        $error = 'Please enter both username and password.';
    } else {
        if (login($username, $password)) {
            // login() sets session; redirect based on role
            $role = $_SESSION['role'];
            if ($role === 'admin') {
                header('Location: ' . BASE_URL . '/admin/dashboard.php');
                exit;
            } elseif ($role === 'cashier') {
                header('Location: ' . BASE_URL . '/cashier/dashboard.php');
                exit;
            } elseif ($role === 'accountant') {
                header('Location: ' . BASE_URL . '/accountant/dashboard.php');
                exit;
            } else {
                header('Location: ' . BASE_URL . '/index.php');
                exit;
            }
        } else {
            $error = 'Invalid username or password, or account inactive.';
        }
    }
}

include __DIR__ . '/includes/header.php';
?>

<div class="auth-wrapper">
    <div class="auth-card">
        <div class="auth-title">
            <i class="fa-solid fa-cash-register"></i>
            <div>Welcome to Supermarket POS</div>
        </div>
        <p class="text-muted mb-3" style="text-align:center;font-size:0.9rem;">
            Please sign in with your staff account.
        </p>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="post" action="<?php echo BASE_URL; ?>/index.php">
            <div class="form-group">
                <label for="username">
                    <i class="fa-regular fa-user"></i> Username
                </label>
                <input
                    type="text"
                    id="username"
                    name="username"
                    required
                    autocomplete="username"
                >
            </div>

            <div class="form-group">
                <label for="password">
                    <i class="fa-solid fa-lock"></i> Password
                </label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    required
                    autocomplete="current-password"
                >
            </div>

            <button type="submit" class="btn-primary" style="width:100%;margin-top:0.5rem;">
                <i class="fa-solid fa-right-to-bracket"></i>
                Login
            </button>

            <p class="text-muted mt-3" style="font-size:0.8rem;text-align:center;">
                Tip: first create an admin in the <code>users</code> table manually.
            </p>
        </form>
    </div>
</div>

<?php
include __DIR__ . '/includes/footer.php';
