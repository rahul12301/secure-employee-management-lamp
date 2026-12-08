<?php
include "db.php";
$msg = isset($_GET["timeout"]) ? "Session expired due to 10 minutes of inactivity." : "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST["username"]);
    $password = trim($_POST["password"]);

    if (empty($username) || empty($password)) {
        $msg = "Please fill in both fields.";
    } else {
        $stmt = $conn->prepare("SELECT id, password, role, failed_attempts, locked_until FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($row = $result->fetch_assoc()) {
            // 1. Check if account is currently locked
            if ($row["locked_until"] !== NULL && strtotime($row["locked_until"]) > time()) {
                $msg = "SECURITY LOCK: Too many failed attempts. Try again after " . $row["locked_until"];
            } elseif (password_verify($password, $row["password"])) {
                // 2. Correct password: reset failed attempts and log in
                $reset = $conn->prepare("UPDATE users SET failed_attempts = 0, locked_until = NULL WHERE id = ?");
                $reset->bind_param("i", $row["id"]);
                $reset->execute();

                $_SESSION["username"]    = $username;
                $_SESSION["role"]        = $row["role"];
                $_SESSION["last_active"] = time();
                log_activity($conn, $username, "Logged in");
                header("Location: dashboard.php");
                exit();
            } else {
                // 3. Wrong password: add 1 to failed_attempts
                $attempts = $row["failed_attempts"] + 1;
                if ($attempts >= 3) {
                    $lock_time = date("Y-m-d H:i:s", time() + 300); // Lock for 5 minutes (300s)
                    $lock = $conn->prepare("UPDATE users SET failed_attempts = ?, locked_until = ? WHERE id = ?");
                    $lock->bind_param("isi", $attempts, $lock_time, $row["id"]);
                    $lock->execute();
                    log_activity($conn, $username, "SECURITY ALERT: Account locked for 5 mins (3 failed logins)");
                    $msg = "Account locked for 5 minutes due to 3 failed attempts.";
                } else {
                    $upd = $conn->prepare("UPDATE users SET failed_attempts = ? WHERE id = ?");
                    $upd->bind_param("ii", $attempts, $row["id"]);
                    $upd->execute();
                    log_activity($conn, $username, "Failed login attempt ($attempts/3)");
                    $msg = "Wrong password. Attempt $attempts of 3.";
                }
            }
        } else {
            $msg = "User not found.";
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Login - Employee System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="auth-box">
    <h2>Employee System Login</h2>
    <p style="color:#d9534f; font-weight:bold;"><?php echo htmlspecialchars($msg); ?></p>
    <form method="POST">
        <label>Username</label>
        <input type="text" name="username" required>
        <label>Password</label>
        <input type="password" name="password" required>
        <button type="submit" style="width:100%;">Login</button>
    </form>
    <p style="text-align:center; margin-top:15px;">New here? <a href="register.php">Create an Account</a></p>
</div>
</body>
</html>
