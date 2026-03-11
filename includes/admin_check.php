<?php
session_start();
if(!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin'){
    header("Location: ../user/dashboard.php"); // redirect non-admins
    exit;
}
?>