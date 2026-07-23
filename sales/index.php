<?php
/**
 * Sales Index Handler
 * Auto-redirect to dashboard if logged in, otherwise to login page
 */

require_once '../includes/auth.php';

if (isSalesLoggedIn()) {
    redirect('dashboard.php');
} else {
    redirect('login.php');
}
