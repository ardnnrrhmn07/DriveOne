<?php
require_once 'config/app.php';
require_once 'config/auth.php';

// Simple Router
if (isLoggedIn()) {
    header("Location: " . BASE_URL . "dashboard/");
} else {
    header("Location: " . BASE_URL . "login/");
}
exit;
?>
