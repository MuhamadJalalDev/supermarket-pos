<?php
// includes/header.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

/*
 * Role color theme for body (blue=admin, green=cashier, purple=accountant)
 */
$roleClass = '';

if (!empty($_SESSION['role'])) {
    if ($_SESSION['role'] === 'admin') {
        $roleClass = 'role-admin';
    } elseif ($_SESSION['role'] === 'cashier') {
        $roleClass = 'role-cashier';
    } elseif ($_SESSION['role'] === 'accountant') {
        $roleClass = 'role-accountant';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Supermarket POS</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Main stylesheet -->
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/style.css?v=3">

    <!-- Font Awesome (icons) -->
    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"
          integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA=="
          crossorigin="anonymous"
          referrerpolicy="no-referrer" />
</head>
<body class="<?php echo htmlspecialchars($roleClass); ?>">
<header class="top-bar">
    <div class="container">
        <div class="logo">
            <a href="<?php echo BASE_URL; ?>/index.php">
                <i class="fa-solid fa-cash-register"></i>
                <span>Supermarket POS</span>
            </a>
        </div>
        <nav class="main-nav">
            <?php if (!empty($_SESSION['user_id'])): ?>
                <span class="user-info">
                    <i class="fa-regular fa-user"></i>
                    <?php echo htmlspecialchars($_SESSION['full_name']); ?>
                    (<?php echo htmlspecialchars($_SESSION['role']); ?>)
                </span>

                <!-- Dark mode toggle button -->
                <button type="button" id="themeToggleBtn" class="btn-small" title="Toggle dark mode">
                    <i id="themeToggleIcon" class="fa-solid fa-moon"></i>
                </button>

                <a href="<?php echo BASE_URL; ?>/logout.php" class="btn-logout">
                    <i class="fa-solid fa-right-from-bracket"></i>
                    Logout
                </a>
            <?php else: ?>
                <!-- Still show dark mode toggle on login page -->
                <button type="button" id="themeToggleBtn" class="btn-small" title="Toggle dark mode">
                    <i id="themeToggleIcon" class="fa-solid fa-moon"></i>
                </button>
                <a href="<?php echo BASE_URL; ?>/index.php">
                    <i class="fa-solid fa-right-to-bracket"></i>
                    Login
                </a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main class="page-content">
    <div class="container">
