<?php
/**
 * Authentication and access control.
 *
 * Who is logged in, logging in and out, role guards for protected pages,
 * and customer notifications.
 */
defined('PH_APP') or exit('No direct access.');

/** The logged-in user's row (without the password hash), or null for guests. */
function current_user(): ?array
{
    static $user = false;
    if ($user === false) {
        $user = null;
        if (!empty($_SESSION['user_id'])) {
            $row = q('SELECT id, role, username, first_name, last_name, email, phone, created_at, last_login_at
                      FROM users WHERE id = ?', [$_SESSION['user_id']])->fetch();
            if ($row) {
                $user = $row;
            } else {
                unset($_SESSION['user_id'], $_SESSION['role']);
            }
        }
    }
    return $user;
}

/** True when the Director is logged in. */
function is_director(): bool
{
    $u = current_user();
    return $u !== null && $u['role'] === 'director';
}

/** Starts a session for a verified user and records the login time. */
function log_in_user(array $user): void
{
    session_regenerate_id(true);           // new session ID prevents session fixation
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['role'] = $user['role'];
    unset($_SESSION['login_fails'], $_SESSION['login_locked_until']);
    q('UPDATE users SET last_login_at = NOW() WHERE id = ?', [$user['id']]);
}

/** Ends the session and deletes the session cookie. */
function log_out_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/** The page each role lands on after logging in. */
function home_for(array $user): string
{
    return $user['role'] === 'director' ? 'director/index.php' : 'account/index.php';
}

/**
 * Guard for customer-only pages. Guests are sent to the homepage with the
 * login pop-up; the Director is sent to the portal.
 */
function require_customer(): array
{
    $u = current_user();
    if ($u === null) {
        flash('info', 'Please log in to view your account.');
        redirect('index.php#login');
    }
    if ($u['role'] !== 'customer') {
        redirect('director/index.php');
    }
    return $u;
}

/** Guard for Director-only pages and actions. Guests are asked to log in; customers get 403. */
function require_director(): array
{
    $u = current_user();
    if ($u === null) {
        if (is_json_request()) {
            json_response(['ok' => false, 'message' => 'Please log in.'], 401);
        }
        flash('info', 'Please log in with your Director account.');
        redirect('index.php#login');
    }
    if ($u['role'] !== 'director') {
        http_response_code(403);
        render_error_page(403, 'Directors Only', 'This page is only for the Primordial Haven Director.');
    }
    return $u;
}

/* ---------- Notifications ---------- */

/** Adds a notification to a customer's inbox (shown in the account and the bell). */
function notify(int $userId, string $title, string $message, ?string $link = null): void
{
    q('INSERT INTO notifications (user_id, title, message, link) VALUES (?, ?, ?, ?)', [$userId, $title, $message, $link]);
}

/**
 * Notification title in title case, e.g. "Booking cancelled: payment not received"
 * becomes "Booking Cancelled: Payment Not Received". Titles saved before the
 * wording was title-cased are fixed here when shown, without editing the rows.
 */
function notification_title(string $title): string
{
    $minor = ['a', 'an', 'the', 'and', 'but', 'or', 'nor', 'for', 'of', 'in', 'on', 'at', 'to', 'by', 'per', 'as', 'via', 'with', 'from', 'into', 'than'];
    $words = preg_split('/\s+/', trim($title));
    $last = count($words) - 1;
    $startsPart = true;
    foreach ($words as $i => $w) {
        if ($startsPart || $i === $last || !in_array(strtolower($w), $minor, true)) {
            $words[$i] = implode('-', array_map('ucfirst', explode('-', $w)));
        }
        $startsPart = substr($w, -1) === ':';
    }
    return implode(' ', $words);
}

/** Number of unread notifications for the bell badge. */
function unread_count(int $userId): int
{
    return (int) q('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0', [$userId])->fetchColumn();
}
