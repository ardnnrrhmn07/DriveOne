<?php
require_once 'config/app.php';
require_once 'config/auth.php';

destroySession();

// Redirect to login page
header("Location: " . BASE_URL . "login/");
exit;
?>
