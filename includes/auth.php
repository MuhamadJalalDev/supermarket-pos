<?php
// includes/auth.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

// Check if user is logged in
function isLoggedIn()
{
    if (isset($_SESSION['user_id'])) {
        return true;
    } else {
        return false;
    }
}

// Require user to be logged in, otherwise redirect to login page
function requireLogin()
{
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . '/index.php');
        exit;
    }
}

// Require user to have one of the allowed roles
// Example: requireRole(['admin']); or requireRole(['admin', 'cashier']);
function requireRole($roles = [])
{
    requireLogin();

    if (!isset($_SESSION['role'])) {
        header('Location: ' . BASE_URL . '/index.php');
        exit;
    }

    $currentRole = $_SESSION['role'];

    if (!in_array($currentRole, $roles)) {
        // Simple behavior: kick user back to login (you can change later)
        header('Location: ' . BASE_URL . '/index.php');
        exit;
    }
}

// Plain-text login (NO HASHING)
function login($username, $password)
{
    global $pdo;

    $sql = "SELECT * FROM users 
            WHERE username = ? 
              AND password = ? 
              AND is_active = 1 
            LIMIT 1";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$username, $password]);
    $user = $stmt->fetch();

    if ($user) {
        // Store required session data
        $_SESSION['user_id']   = $user['user_id'];
        $_SESSION['username']  = $user['username'];
        $_SESSION['role']      = $user['role'];
        $_SESSION['full_name'] = $user['full_name'];

        return true;
    } else {
        return false;
    }
}

// Logout helper
function logout()
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $_SESSION = [];

    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params["path"],
            $params["domain"],
            $params["secure"],
            $params["httponly"]
        );
    }

    session_destroy();
}
