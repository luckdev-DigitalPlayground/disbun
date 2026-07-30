<?php
require __DIR__ . '/includes/config.php';

// Destroy session
session_destroy();

// Redirect ke login
redirect('login.php');
