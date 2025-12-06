<?php
// ajax/login.php
require_once '../config/database.php';
require_once '../includes/auth.php';

$auth = new Auth();

if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    if($auth->login($username, $password)) {
        echo json_encode([
            'success' => true,
            'role' => $_SESSION['role'],
            'message' => 'Login successful'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid username or password'
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method'
    ]);
}
?>