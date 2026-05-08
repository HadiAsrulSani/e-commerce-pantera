<?php
// logout.php - Simple Logout Handler
session_start();
session_unset();
session_destroy();
header("Location: login.php");
exit();
?>