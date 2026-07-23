<?php
/**
 * Customer Portal Index Handler
 * Auto-redirect to dashboard if logged in, otherwise to login page
 */

require_once '../includes/auth.php';

if (isCustomerLoggedIn()) {
    redirect('dashboard.php');
} else {
    redirect('login.php');
}
