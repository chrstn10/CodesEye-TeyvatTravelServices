<?php
/**
 * API: log in (POST, JSON).
 *
 * Body: identifier (email, mobile number, or the Director's username), password.
 * Responds { ok, role, redirect } or { ok: false, message, errors }.
 */
$PH_ROOT = '../';
require __DIR__ . '/../includes/bootstrap.php';

require_post();
verify_csrf();

// Short lockout after repeated failed attempts (per browser session).
$lockedUntil = $_SESSION['login_locked_until'] ?? 0;
if ($lockedUntil > time()) {
    json_response(['ok' => false, 'message' => 'Too many attempts. Please wait ' . ($lockedUntil - time()) . ' seconds and try again.'], 429);
}

$in = json_input();
$identifier = input($in, 'identifier');
$password = is_string($in['password'] ?? null) ? $in['password'] : '';

// Basic input checks.
$f = new Fields();
if ($identifier === '') {
    $f->error('identifier', 'Please enter your email, phone number, or username.');
} elseif (mb_strlen($identifier) > 120) {
    $f->error('identifier', 'That is too long to be an email, phone number, or username.');
}
if ($password === '') {
    $f->error('password', 'Please enter your password.');
} elseif (strlen($password) > 72) {
    $f->error('password', 'Password must be 72 characters or fewer.');
}
if (!$f->ok()) {
    json_response(['ok' => false, 'message' => 'Please enter the required inputs.', 'errors' => $f->errors], 422);
}

// Find the account by email, phone or username (always a bound parameter).
if (strpos($identifier, '@') !== false) {
    $user = q('SELECT * FROM users WHERE email = ?', [mb_strtolower($identifier)])->fetch();
} elseif (($phone = normalize_phone($identifier)) !== null) {
    $user = q('SELECT * FROM users WHERE phone = ?', [$phone])->fetch();
} else {
    $user = q('SELECT * FROM users WHERE username = ?', [mb_strtolower($identifier)])->fetch();
}

if (!$user || !password_verify($password, $user['password_hash'])) {
    $_SESSION['login_fails'] = ($_SESSION['login_fails'] ?? 0) + 1;
    if ($_SESSION['login_fails'] >= LOGIN_MAX_ATTEMPTS) {
        $_SESSION['login_locked_until'] = time() + LOGIN_LOCK_SECONDS;
        $_SESSION['login_fails'] = 0;
    }
    // Same message whether or not the account exists.
    json_response(['ok' => false, 'message' => 'The email/phone or password you entered is incorrect.', 'errors' => ['password' => 'Please check your password and try again.']], 401);
}

// Upgrade the stored hash if PHP's default algorithm has changed.
if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
    q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $user['id']]);
}

log_in_user($user);
flash('success', 'Welcome back, ' . $user['first_name'] . '!');

json_response([
    'ok'       => true,
    'role'     => $user['role'],
    // Directors go to their portal; customers stay on the current page.
    'redirect' => $user['role'] === 'director' ? 'director/index.php' : null,
]);
