<?php
/**
 * Customer & Sales Management System
 * Logout Handler
 */

require_once __DIR__ . '/includes/bootstrap.php';

logout_user();

set_flash('info', 'You have been successfully signed out.');
redirect('login.php');
