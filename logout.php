<?php
include "db.php";
if (isset($_SESSION["username"])) {
    log_activity($conn, $_SESSION["username"], "Logged out");
}
session_destroy();
header("Location: login.php");
exit();
?>
