<?php
include "db.php";

if (!isset($_SESSION["username"]) || $_SESSION["role"] !== "admin") {
    header("Location: dashboard.php");
    exit();
}

$type = $_GET["type"] ?? "employees";
header("Content-Type: text/csv");
$output = fopen("php://output", "w");

if ($type === "logs") {
    header("Content-Disposition: attachment; filename=activity_logs.csv");
    fputcsv($output, ["ID", "Username", "Action", "Timestamp"]);
    $res = $conn->query("SELECT * FROM activity_logs ORDER BY id DESC");
    while ($row = $res->fetch_assoc()) {
        fputcsv($output, $row);
    }
    log_activity($conn, $_SESSION["username"], "Exported Activity Logs to CSV");
} else {
    header("Content-Disposition: attachment; filename=employees_directory.csv");
    fputcsv($output, ["ID", "Employee Name", "Job Role", "Salary"]);
    $res = $conn->query("SELECT * FROM employees");
    while ($row = $res->fetch_assoc()) {
        fputcsv($output, $row);
    }
    log_activity($conn, $_SESSION["username"], "Exported Employee Directory to CSV");
}
fclose($output);
exit();
?>
