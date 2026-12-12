<?php
/**
 * Action: change the logged-in user's password (customer or Director).
 *
 * POST only, CSRF-protected. Verifies the current password, validates the
 * new one, then saves it and issues a fresh session ID.
 */
$PH_ROOT = '../';
require __DIR__ . '/../includes/bootstrap.php';

// Guards: POST only, valid CSRF token, logged-in user.
require_post();
verify_csrf();
$user = current_user();
if ($user === null) {
    flash('error', 'Please log in first.');
    redirect('index.php#login');
}
$page = $user['role'] === 'director' ? 'director/profile.php#security' : 'account/index.php?tab=settings#security';

// Raw passwords are read as-is (not trimmed): spaces are allowed in passwords.
$current = is_string($_POST['current_password'] ?? null) ? $_POST['current_password'] : '';
$new     = is_string($_POST['new_password'] ?? null) ? $_POST['new_password'] : '';
$confirm = is_string($_POST['confirm_password'] ?? null) ? $_POST['confirm_password'] : '';

// Validate: correct current password, strong new password, matching confirmation.
$f = new Fields();
$hash = q('SELECT password_hash FROM users WHERE id = ?', [$user['id']])->fetchColumn();
if ($current === '' || !password_verify($current, $hash)) {
    $f->error('current_password', 'Your current password is incorrect.');
}
$f->add('new_password', v_password($new));
if ($confirm !== $new) {
    $f->error('confirm_password', 'Passwords don’t match.');
}
if (!isset($f->errors['new_password']) && $current !== '' && $current === $new) {
    $f->error('new_password', 'Choose a password different from your current one.');
}

if (!$f->ok()) {
    remember_form('password', [], $f->errors);
    flash('error', 'Your password was not changed. Please check the highlighted fields.');
    redirect($page);
}

// Save the new hash, rotate the session ID and notify the account owner.
q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $user['id']]);
session_regenerate_id(true);
notify((int) $user['id'], 'Password changed', 'Your account password was changed. If this wasn’t you, contact us right away.');
flash('success', 'Your password has been changed.');
redirect($page);
