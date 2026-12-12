<?php
/**
 * Action: Director updates their own name, username, email and mobile number.
 *
 * POST only, CSRF-protected, Director only. Username, email and mobile
 * number must be unique across accounts.
 */
$PH_ROOT = '../';
require __DIR__ . '/../includes/bootstrap.php';

// Guards: POST only, valid CSRF token, Director only.
require_post();
verify_csrf();
$user = require_director();

// Validate each field (usernames are stored in lowercase).
$f = new Fields();
$first = $f->add('first_name', v_name(input($_POST, 'first_name'), 'first name'));
$last  = $f->add('last_name', v_name(input($_POST, 'last_name'), 'last name'));
$username = mb_strtolower(input($_POST, 'username'));
if (!preg_match('/^[a-z0-9_.]{3,30}$/', $username)) {
    $f->error('username', 'Username: 3–30 lowercase letters, numbers, dots or underscores.');
}
$email = $f->add('email', v_email(input($_POST, 'email')));
$phone = $f->add('phone', v_phone(input($_POST, 'phone')));

// Uniqueness checks against other accounts.
if (!isset($f->errors['username']) && q('SELECT 1 FROM users WHERE username = ? AND id <> ?', [$username, $user['id']])->fetchColumn()) {
    $f->error('username', 'That username is taken.');
}
if (!isset($f->errors['email']) && q('SELECT 1 FROM users WHERE email = ? AND id <> ?', [$email, $user['id']])->fetchColumn()) {
    $f->error('email', 'Another account already uses this email.');
}
if (!isset($f->errors['phone']) && q('SELECT 1 FROM users WHERE phone = ? AND id <> ?', [$phone, $user['id']])->fetchColumn()) {
    $f->error('phone', 'Another account already uses this mobile number.');
}

if (!$f->ok()) {
    remember_form('director-profile', $_POST, $f->errors);
    flash('error', 'Please check the highlighted fields.');
    redirect('director/profile.php');
}

// Save and return to My Profile.
q('UPDATE users SET first_name = ?, last_name = ?, username = ?, email = ?, phone = ? WHERE id = ?',
  [$first, $last, $username, $email, $phone, $user['id']]);
flash('success', 'Your profile has been updated.');
redirect('director/profile.php');
