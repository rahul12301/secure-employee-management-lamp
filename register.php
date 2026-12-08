<?php
include "db.php";
$msg = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username    = trim($_POST["username"]);
    $password    = trim($_POST["password"]);
    $invite_code = trim($_POST["invite_code"]);

    // Default role is normal user; only grant admin if secret invite code matches
    $role = "user";
    if (!empty($invite_code)) {
        if ($invite_code === "ADMIN2026") {
            $role = "admin";
        } else {
            $msg = "Error: Invalid Admin Invite Code.";
        }
    }

    if (empty($msg)) {
        if (!preg_match('/^[a-zA-Z0-9_]{3,20}$/', $username)) {
            $msg = "Error: Username must be 3-20 characters and contain only letters, numbers, or underscores.";
        } elseif (strlen($password) < 6) {
            $msg = "Error: Password must be at least 6 characters long.";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $username, $hashed_password, $role);

            if ($stmt->execute()) {
                log_activity($conn, $username, "Registered new $role account");
                $msg = "Account created as " . strtoupper($role) . "! You can now login.";
            } else {
                $msg = "Error: Username already exists.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Register - Employee System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="auth-box">
    <h2>Create Account</h2>
    <p style="color:#1e3c72; font-weight:bold;"><?php echo htmlspecialchars($msg); ?></p>
    <form method="POST">
        <label>Username (Letters, numbers, underscores only)</label>
        <input type="text" name="username" pattern="[a-zA-Z0-9_]{3,20}" title="3-20 characters: letters, numbers, or underscores only" required>
        <label>Password (Minimum 6 characters)</label>
        <input type="password" name="password" minlength="6" required>
        <label>Admin Invite Code (Leave blank for Normal User)</label>
        <input type="password" name="invite_code" placeholder="Optional - Admins only">
        <button type="submit" style="width:100%;">Register</button>
    </form>
    <p style="text-align:center; margin-top:15px;">Already have an account? <a href="login.php">Login here</a></p>
</div>
</body>
</html>
