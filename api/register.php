<?php
/**
 * API: create a customer account and log it in (POST, JSON).
 *
 * Body: firstName, lastName, email, phone, password, confirm, terms.
 */
$PH_ROOT = '../';
require __DIR__ . '/../includes/bootstrap.php';

require_post();
verify_csrf();

$in = json_input();
$f = new Fields();
$first = $f->add('firstName', v_name(input($in, 'firstName'), 'first name'));
$last  = $f->add('lastName', v_name(input($in, 'lastName'), 'last name'));
$email = $f->add('email', v_email(input($in, 'email')));
$phone = $f->add('phone', v_phone(input($in, 'phone')));
$pass  = is_string($in['password'] ?? null) ? $in['password'] : '';
$f->add('password', v_password($pass));
if (!is_string($in['confirm'] ?? null) || $in['confirm'] !== $pass) {
    $f->error('confirm', 'Passwords don’t match.');
}
if (input($in, 'terms') !== '1') {
    $f->error('terms', 'Please agree to the Terms and Privacy Statement to continue.');
}

// Unique email and phone. Checked here for a friendly message; the database's UNIQUE keys are the real guard.
if (!isset($f->errors['email']) && q('SELECT 1 FROM users WHERE email = ?', [$email])->fetchColumn()) {
    $f->error('email', 'An account with this email already exists. Try logging in instead.');
}
if (!isset($f->errors['phone']) && q('SELECT 1 FROM users WHERE phone = ?', [$phone])->fetchColumn()) {
    $f->error('phone', 'This mobile number is already registered.');
}

if (!$f->ok()) {
    json_response(['ok' => false, 'message' => 'Please check the highlighted fields.', 'errors' => $f->errors], 422);
}

try {
    q('INSERT INTO users (role, first_name, last_name, email, phone, password_hash) VALUES (\'customer\', ?, ?, ?, ?, ?)',
      [$first, $last, $email, $phone, password_hash($pass, PASSWORD_DEFAULT)]);
} catch (PDOException $ex) {
    if ($ex->getCode() === '23000') { // Duplicate key: the same email or phone was registered a moment ago.
        json_response(['ok' => false, 'message' => 'That email or mobile number is already registered.'], 409);
    }
    throw $ex;
}

$userId = (int) db()->lastInsertId();
notify($userId, 'Welcome to Primordial Haven!', 'Your account is ready. Browse the seven nations and book your first journey across Teyvat.', 'packages.php');

$user = q('SELECT * FROM users WHERE id = ?', [$userId])->fetch();
log_in_user($user);
flash('success', 'Welcome to Primordial Haven, ' . $first . '! Your account is ready.');

json_response(['ok' => true, 'role' => 'customer', 'redirect' => null], 201);
