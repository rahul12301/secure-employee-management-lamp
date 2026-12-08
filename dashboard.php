<?php
include "db.php";

if (!isset($_SESSION["username"])) {
    header("Location: login.php");
    exit();
}

$current_user = $_SESSION["username"];
$current_role = $_SESSION["role"];
$msg = "";

// ADMIN ONLY: Add employee
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["add_emp"]) && $current_role === "admin") {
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
        $stmt = $conn->prepare("INSERT INTO employees (emp_name, emp_role, salary) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $emp_name, $emp_role, $salary);
        $stmt->execute();
        log_activity($conn, $current_user, "Added employee: $emp_name");
        $msg = "Employee added successfully.";
    }
}

// ADMIN ONLY: Delete employee
if (isset($_GET["delete"]) && $current_role === "admin") {
    $del_id = intval($_GET["delete"]);
    if ($del_id > 0) {
        $stmt = $conn->prepare("DELETE FROM employees WHERE id = ?");
        $stmt->bind_param("i", $del_id);
        $stmt->execute();
        log_activity($conn, $current_user, "Deleted employee ID: $del_id");
    }
    header("Location: dashboard.php");
    exit();
}

// Search & Filter query
$search = trim($_GET["search"] ?? "");
if (!empty($search)) {
    $like = "%" . $search . "%";
    $stmt = $conn->prepare("SELECT * FROM employees WHERE emp_name LIKE ? OR emp_role LIKE ?");
    $stmt->bind_param("ss", $like, $like);
    $stmt->execute();
    $emps = $stmt->get_result();
} else {
    $emps = $conn->query("SELECT * FROM employees");
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Dashboard - Employee Management</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <div class="top-bar">
        <div>
            <h2 style="margin-bottom:5px;">Employee Management Dashboard</h2>
            <span>Logged in as: <strong><?php echo htmlspecialchars($current_user); ?></strong></span>
            <span class="badge"><?php echo strtoupper(htmlspecialchars($current_role)); ?></span>
        </div>
        <a href="logout.php" class="btn-logout">Logout</a>
    </div>

    <?php if (!empty($msg)): ?>
        <p style="color:#1e3c72; font-weight:bold;"><?php echo htmlspecialchars($msg); ?></p>
    <?php endif; ?>

    <?php if ($current_role === "admin"): ?>
        <h3>Add New Employee</h3>
        <form method="POST" class="inline-form">
            <input type="text" name="emp_name" placeholder="Employee Name" pattern="[a-zA-Z\s.\-]{2,50}" title="Letters, spaces, dots, or hyphens only" required>
            <input type="text" name="emp_role" placeholder="Job Role" pattern="[a-zA-Z\s.\-]{2,50}" title="Letters, spaces, dots, or hyphens only" required>
            <input type="number" name="salary" placeholder="Salary (Numbers only)" min="1" step="0.01" required>
            <button type="submit" name="add_emp">Add Employee</button>
        </form>
    <?php endif; ?>

    <div class="top-bar" style="border:none; margin-top:25px; margin-bottom:5px; padding:0;">
        <h3 style="margin:0;">Employee Directory</h3>
        <?php if ($current_role === "admin"): ?>
            <a href="export.php?type=employees">Download Employees CSV</a>
        <?php endif; ?>
    </div>

    <form method="GET" class="inline-form" style="margin-bottom:15px;">
        <input type="text" name="search" placeholder="Search by name or job role..." value="<?php echo htmlspecialchars($search); ?>">
        <button type="submit">Search</button>
        <?php if (!empty($search)): ?>
            <a href="dashboard.php" style="padding:10px;">Reset</a>
        <?php endif; ?>
    </form>

    <table>
        <tr>
            <th>ID</th><th>Name</th><th>Job Role</th><th>Salary</th>
            <?php if ($current_role === "admin") echo "<th>Actions</th>"; ?>
        </tr>
        <?php while ($e = $emps->fetch_assoc()): ?>
        <tr>
            <td><?php echo $e["id"]; ?></td>
            <td><?php echo htmlspecialchars($e["emp_name"]); ?></td>
            <td><?php echo htmlspecialchars($e["emp_role"]); ?></td>
            <td><?php echo htmlspecialchars($e["salary"]); ?></td>
            <?php if ($current_role === "admin"): ?>
                <td>
                    <a href="edit.php?id=<?php echo $e["id"]; ?>" style="margin-right:8px;">Edit</a>
                    <a href="dashboard.php?delete=<?php echo $e["id"]; ?>" class="btn-delete">Delete</a>
                </td>
            <?php endif; ?>
        </tr>
        <?php endwhile; ?>
    </table>

    <?php if ($current_role === "admin"): ?>
        <div class="top-bar" style="border:none; margin-top:25px; margin-bottom:5px; padding:0;">
            <h3 style="margin:0;">System Activity Logs</h3>
            <a href="export.php?type=logs">Download Logs CSV</a>
        </div>
        <table>
            <tr><th>Time</th><th>User</th><th>Action</th></tr>
            <?php
            $logs = $conn->query("SELECT * FROM activity_logs ORDER BY id DESC LIMIT 15");
            while ($l = $logs->fetch_assoc()):
            ?>
            <tr>
                <td><?php echo $l["log_time"]; ?></td>
                <td><?php echo htmlspecialchars($l["username"]); ?></td>
                <td><?php echo htmlspecialchars($l["action"]); ?></td>
            </tr>
            <?php endwhile; ?>
        </table>
    <?php endif; ?>
</div>
</body>
</html>
