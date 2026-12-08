<?php
include "db.php";

if (!isset($_SESSION["username"]) || $_SESSION["role"] !== "admin") {
    header("Location: dashboard.php");
    exit();
}

$id  = intval($_GET["id"] ?? 0);
if ($id <= 0) {
    header("Location: dashboard.php");
    exit();
}
$msg = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $emp_name = trim($_POST["emp_name"]);
    $emp_role = trim($_POST["emp_role"]);
    $salary   = trim($_POST["salary"]);

    if (!preg_match('/^[a-zA-Z\s.\-]{2,50}$/', $emp_name)) {
        $msg = "Validation Error: Employee Name must be 2-50 characters (letters, spaces, dots, or hyphens only).";
    } elseif (!preg_match('/^[a-zA-Z\s.\-]{2,50}$/', $emp_role)) {
        $msg = "Validation Error: Job Role must be 2-50 characters (letters, spaces, dots, or hyphens only).";
    } elseif (!is_numeric($salary) || floatval($salary) <= 0) {
        $msg = "Validation Error: Salary must be a positive number greater than 0.";
    } else {
        $stmt = $conn->prepare("UPDATE employees SET emp_name = ?, emp_role = ?, salary = ? WHERE id = ?");
        $stmt->bind_param("sssi", $emp_name, $emp_role, $salary, $id);
        $stmt->execute();
        log_activity($conn, $_SESSION["username"], "Updated employee ID: $id ($emp_name)");
        header("Location: dashboard.php");
        exit();
    }
}

$stmt = $conn->prepare("SELECT * FROM employees WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$emp = $stmt->get_result()->fetch_assoc();
if (!$emp) {
    header("Location: dashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Edit Employee</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="auth-box">
    <h2>Edit Employee #<?php echo $emp["id"]; ?></h2>
    <p style="color:#d9534f; font-weight:bold;"><?php echo htmlspecialchars($msg); ?></p>
    <form method="POST">
        <label>Employee Name</label>
        <input type="text" name="emp_name" value="<?php echo htmlspecialchars($emp["emp_name"]); ?>" pattern="[a-zA-Z\s.\-]{2,50}" title="Letters, spaces, dots, or hyphens only" required>
        <label>Job Role</label>
        <input type="text" name="emp_role" value="<?php echo htmlspecialchars($emp["emp_role"]); ?>" pattern="[a-zA-Z\s.\-]{2,50}" title="Letters, spaces, dots, or hyphens only" required>
        <label>Salary</label>
        <input type="number" name="salary" value="<?php echo htmlspecialchars($emp["salary"]); ?>" min="1" step="0.01" required>
        <button type="submit" style="width:100%;">Save Changes</button>
    </form>
    <p style="text-align:center; margin-top:15px;"><a href="dashboard.php">Cancel and Go Back</a></p>
</div>
</body>
</html>
