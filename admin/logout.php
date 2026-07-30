<?php
require __DIR__ . '/../includes/config.php';
requireLogin();

$_SESSION['admin_logged_in'] = false;
unset($_SESSION['admin_user']);
session_destroy();

redirect('../index.php');
?>
