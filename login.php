<?php
session_start();
include('db_config.php');

mysqli_query($conn, "ALTER TABLE users ADD COLUMN IF NOT EXISTS role VARCHAR(20) NOT NULL DEFAULT 'Admin'");
mysqli_query($conn, "ALTER TABLE users ADD COLUMN IF NOT EXISTS password_hash VARCHAR(255)");

$error = "";

if (isset($_POST['login'])) {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    $stmt = mysqli_prepare($conn, 'SELECT id, username, password, password_hash, role FROM users WHERE username = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 's', $username);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) === 1) {
        $user = mysqli_fetch_assoc($result);
        
        // Try password_hash first, then fall back to plain text for legacy passwords
        $passwordValid = false;
        if (!empty($user['password_hash'])) {
            $passwordValid = password_verify($password, $user['password_hash']);
        } else {
            // Legacy plain text password check (for backward compatibility)
            $passwordValid = ($password === $user['password']);
            
            // If legacy password matches, hash it and update database
            if ($passwordValid) {
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $updateStmt = mysqli_prepare($conn, 'UPDATE users SET password_hash = ? WHERE id = ?');
                mysqli_stmt_bind_param($updateStmt, 'si', $hashed, $user['id']);
                mysqli_stmt_execute($updateStmt);
            }
        }
        
        if ($passwordValid) {
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_user'] = $user['username'];
            $_SESSION['admin_role'] = $user['role'] ?? 'Admin';
            header("Location: admin.php");
            exit();
        } else {
            $error = "Invalid Username or Password!";
        }
    } else {
        $error = "Invalid Username or Password!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Login | THE GOLDEN FORK</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #121212; color: white; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .login-card { background: #1e1e1e; padding: 40px; border-radius: 10px; box-shadow: 0 10px 30px rgba(0,0,0,0.5); width: 350px; border-top: 3px solid #c5a059; }
        h2 { text-align: center; color: #c5a059; margin-bottom: 30px; }
        input { width: 100%; padding: 12px; margin-bottom: 20px; background: #2a2a2a; border: 1px solid #444; color: white; border-radius: 5px; box-sizing: border-box; }
        button { width: 100%; padding: 12px; background: #c5a059; border: none; color: black; font-weight: bold; border-radius: 5px; cursor: pointer; }
        .error { color: #ff6b6b; text-align: center; margin-bottom: 15px; font-size: 0.9rem; }
    </style>
</head>
<body>
    <div class="login-card">
        <h2>Admin Login</h2>
        <?php if($error != "") echo "<div class='error'>$error</div>"; ?>
        <form action="login.php" method="POST">
            <input type="text" name="username" placeholder="Username" required>
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit" name="login">Login to Dashboard</button>
        </form>
    </div>
</body>
</html>