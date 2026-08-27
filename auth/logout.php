<?php
/**
 * Logout Handler
 * Student Placement Portal
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

logout_user();
set_flash_message('success', 'You have been successfully signed out.');
header('Location: ' . BASE_URL . '/auth/login.php');
exit;
