<?php
// public/index.php
session_start();
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}
require_once __DIR__ . '/../config/database.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    // Supports plain-text ('admin123') from seed query or hashed passwords
    if ($user && ($password === $user['password'] || password_verify($password, $user['password']))) {
        $_SESSION['user_id']  = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role']     = $user['role'];
        header("Location: dashboard.php");
        exit;
    } else {
        $error = "Invalid username or password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>SIS // Login</title>
    <link rel="stylesheet" href="assets/style.css">
    <style>
        body { display: grid; place-items: center; }
        .login-box { width: 100%; max-width: 380px; }
    </style>
</head>
<body>
    <div class="card login-box">
        <h3>SIS Portal Login</h3>
        <p style="color: var(--text-muted); font-size: 0.85rem; margin-bottom: 1.2rem;">
            VM Database: <?= htmlspecialchars($vm_ip) ?>
        </p>
        <?php if ($error): ?>
            <div class="alert"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <form method="POST">
            <div style="margin-bottom: 12px;">
                <input type="text" name="username" placeholder="Username" required>
            </div>
            <div style="margin-bottom: 16px;">
                <input type="password" name="password" placeholder="Password " required>
            </div>
            <button type="submit" class="btn" style="width: 100%;">Sign In</button>
        </form>
    </div>
</body>
</html>