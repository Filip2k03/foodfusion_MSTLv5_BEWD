<?php
// auth.php - Handles Registration, Login, and Lockout Logic (Task 2)
session_start();
require '../config.php';

header('Content-Type: application/json');
$action = $_POST['action'] ?? '';

if ($action === 'register') {
    $fname = trim($_POST['first_name']);
    $lname = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    // Password Encryption (5 Marks)
    $hashed_password = password_hash($password, PASSWORD_BCRYPT);

    try {
        $stmt = $pdo->prepare("INSERT INTO users (first_name, last_name, email, password_hash) VALUES (?, ?, ?, ?)");
        $stmt->execute([$fname, $lname, $email, $hashed_password]);
        echo json_encode(['status' => 'success', 'message' => 'Registration successful! You can now log in.']);
    } catch (PDOException $e) {
        if ($e->errorInfo[1] == 1062) {
            echo json_encode(['status' => 'error', 'message' => 'Email already exists.']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Registration failed.']);
        }
    }
    exit;
}

if ($action === 'login') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    // Clean up old login attempts (older than 3 minutes)
    $stmt = $pdo->prepare("DELETE FROM login_attempts WHERE attempt_time < (NOW() - INTERVAL 3 MINUTE)");
    $stmt->execute();

    // Check Lockout Status (5 Marks)
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM login_attempts WHERE email = ?");
    $stmt->execute([$email]);
    $attempts = $stmt->fetchColumn();

    if ($attempts >= 3) {
        echo json_encode(['status' => 'error', 'message' => 'Account locked due to too many failed attempts. Please try again in 3 minutes.']);
        exit;
    }

    // Verify User
    $stmt = $pdo->prepare("SELECT id, first_name, password_hash FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        // Success: Clear attempts and set session
        $stmt = $pdo->prepare("DELETE FROM login_attempts WHERE email = ?");
        $stmt->execute([$email]);
        
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['first_name'] = $user['first_name'];
        
        echo json_encode(['status' => 'success', 'message' => 'Login successful!']);
    } else {
        // Failure: Record attempt
        $stmt = $pdo->prepare("INSERT INTO login_attempts (email) VALUES (?)");
        $stmt->execute([$email]);
        
        $remaining = 2 - $attempts;
        $msg = $remaining > 0 ? "Invalid credentials. $remaining attempts remaining." : "Account locked. Try again in 3 minutes.";
        echo json_encode(['status' => 'error', 'message' => $msg]);
    }
    exit;
}
?>