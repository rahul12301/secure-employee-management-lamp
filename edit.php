<?php
include "db.php";

if (!isset($_SESSION["username"]) || $_SESSION["role"] !== "admin") {
    header("Location: dashboard.php");
    exit();
}

$id  = intval($_GET["id"]);
$msg = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $emp_name = trim($_POST["emp_name"]);
    $emp_role = trim($_POST["emp_role"]);
    $salary   = trim($_POST["salary"]);

    if (!empty($emp_name) && !empty($emp_role) && is_numeric($salary)) {
        $stmt = $conn->prepare("UPDATE employees SET emp_name = ?, emp_role = ?, salary = ? WHERE id = ?");
        $stmt->bind_param("sssi", $emp_name, $emp_role, $salary, $id);
        $stmt->execute();
        log_activity($conn, $_SESSION["username"], "Updated employee ID: $id ($emp_name)");
        header("Location: dashboard.php");
        exit();
    } else {
        $msg = "Validation Error: Fill all fields and enter numbers only for salary.";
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
        <input type="text" name="emp_name" value="<?php echo htmlspecialchars($emp["emp_name"]); ?>" required>
        <label>Job Role</label>
        <input type="text" name="emp_role" value="<?php echo htmlspecialchars($emp["emp_role"]); ?>" required>
        <label>Salary</label>
        <input type="text" name="salary" value="<?php echo htmlspecialchars($emp["salary"]); ?>" required>
        <button type="submit" style="width:100%;">Save Changes</button>
    </form>
    <p style="text-align:center; margin-top:15px;"><a href="dashboard.php">Cancel and Go Back</a></p>
</div>
</body>
</html>
