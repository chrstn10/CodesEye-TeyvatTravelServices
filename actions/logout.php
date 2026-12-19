<?php
/**
 * Action: log out.
 *
 * POST with a CSRF token, so a link or image on another site can't log
 * someone out. Starts a fresh session afterwards to show the goodbye message.
 */
$PH_ROOT = '../';
require __DIR__ . '/../includes/bootstrap.php';

require_post();
verify_csrf();

log_out_user();
session_start();
flash('success', 'You have been logged out. See you on your next journey!');
redirect('index.php');
