<?php
/**
 * Root Index Router
 * SIPADJA
 */
require_once __DIR__ . '/config/app.php';

if (auth_check()) {
    header('Location: ' . BASE_URL . 'modules/dashboard/index.php');
} else {
    header('Location: ' . BASE_URL . 'auth/login.php');
}
exit;
