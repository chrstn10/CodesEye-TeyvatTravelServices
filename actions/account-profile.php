<?php
/**
 * Action: customer updates their name, email and mobile number.
 *
 * POST only, CSRF-protected, customers only. Email and mobile number must
 * stay unique across accounts.
 */
$PH_ROOT = '../';
require __DIR__ . '/../includes/bootstrap.php';

// Guards: POST only, valid CSRF token, customer only.
require_post();
verify_csrf();
$user = require_customer();

// Validate each field, then check that email and mobile aren't used by another account.
$f = new Fields();
$first = $f->add('first_name', v_name(input($_POST, 'first_name'), 'first name'));
$last  = $f->add('last_name', v_name(input($_POST, 'last_name'), 'last name'));
$email = $f->add('email', v_email(input($_POST, 'email')));
$phone = $f->add('phone', v_phone(input($_POST, 'phone')));

if (!isset($f->errors['email']) && q('SELECT 1 FROM users WHERE email = ? AND id <> ?', [$email, $user['id']])->fetchColumn()) {
    $f->error('email', 'Another account already uses this email.');
}
if (!isset($f->errors['phone']) && q('SELECT 1 FROM users WHERE phone = ? AND id <> ?', [$phone, $user['id']])->fetchColumn()) {
    $f->error('phone', 'Another account already uses this mobile number.');
}

if (!$f->ok()) {
    remember_form('profile', $_POST, $f->errors);
    flash('error', 'Please check the highlighted fields.');
    redirect('account/index.php?tab=settings');
}

// Save and return to Account Settings.
q('UPDATE users SET first_name = ?, last_name = ?, email = ?, phone = ? WHERE id = ?', [$first, $last, $email, $phone, $user['id']]);
flash('success', 'Your profile has been updated.');
redirect('account/index.php?tab=settings');
