<?php
session_start();
$conn = new mysqli("localhost", "emp_user", "YOUR_DB_PASSWORD", "company_db");

if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

// Function to record activity in activity_logs
function log_activity($conn, $user, $action) {
    $stmt = $conn->prepare("INSERT INTO activity_logs (username, action) VALUES (?, ?)");
    $stmt->bind_param("ss", $user, $action);
    $stmt->execute();
}

// Auto-Logout after 10 minutes (600 seconds) of inactivity
if (isset($_SESSION["username"])) {
    if (isset($_SESSION["last_active"]) && (time() - $_SESSION["last_active"] > 600)) {
        log_activity($conn, $_SESSION["username"], "Auto-logged out due to inactivity");
        session_unset();
        session_destroy();
        header("Location: login.php?timeout=1");
        exit();
    }
    $_SESSION["last_active"] = time();
}
?>
