<?php
/**
 * Shared helpers used across the whole site.
 *
 * Database access, output escaping, URLs and redirects, request guards,
 * CSRF protection, flash messages and display formatting.
 */
defined('PH_APP') or exit('No direct access.');

/* ---------- Database ---------- */

/**
 * Returns the single PDO connection for this request.
 *
 * Uses real prepared statements (emulation off) and throws an exception on
 * every SQL error. Shows a friendly message if MySQL is unreachable.
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $ex) {
            http_response_code(500);
            $msg = 'Could not connect to the database "' . DB_NAME . '". '
                 . 'Start MySQL in Laragon and import database/schema.sql and database/seed.sql.';
            if (APP_DEBUG) {
                $msg .= ' (MySQL said: ' . $ex->getMessage() . ')';
            }
            if (is_json_request()) {
                json_response(['ok' => false, 'message' => $msg], 500);
            }
            exit('<p style="font-family:sans-serif;padding:2rem">' . e($msg) . '</p>');
        }
    }
    return $pdo;
}

/** Runs a prepared statement with bound parameters and returns the statement. */
function q(string $sql, array $params = []): PDOStatement
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

/* ---------- Output escaping (XSS prevention) ---------- */

/**
 * Escapes a value for safe output in HTML (XSS prevention).
 * Every value from a user or the database is printed through e().
 */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Encodes data as JSON that is safe to place inside a <script> tag. */
function json_for_script($data): string
{
    return json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
}

/* ---------- URLs and redirects ---------- */

/** Builds a link relative to the current page, using $PH_ROOT. */
function url(string $path = ''): string
{
    global $PH_ROOT;
    return $PH_ROOT . ltrim($path, '/');
}

/**
 * URL for a CSS or JS file with its modified time appended, so browsers
 * fetch the new version as soon as the file changes.
 */
function asset(string $path): string
{
    $file = dirname(__DIR__) . '/' . ltrim($path, '/');
    $v = is_file($file) ? filemtime($file) : 0;
    return url($path) . '?v=' . $v;
}

/** Sends the browser to another page of the site and stops the script. */
function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

/**
 * Accepts a return path only if it points to a page inside this site
 * (blocks open redirects); otherwise returns the fallback.
 */
function safe_return_path($path, string $fallback): string
{
    $path = is_string($path) ? $path : '';
    if ($path === '' || strlen($path) > 300 || preg_match('~^(?:[a-z][a-z0-9+.-]*:|//|\\\\|/\\\\)~i', $path) || preg_match('/[\x00-\x1f]/', $path)) {
        return $fallback;
    }
    return ltrim($path, '/');
}

/** Redirects to the page a form came from (its hidden "return" field), or to the fallback. */
function back(string $fallback): void
{
    redirect(safe_return_path($_POST['return'] ?? '', $fallback));
}

/* ---------- Request guards ---------- */

/** True when the client expects JSON (fetch requests and everything under /api/). */
function is_json_request(): bool
{
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    return strpos($accept, 'application/json') !== false
        || strpos($_SERVER['SCRIPT_NAME'] ?? '', '/api/') !== false;
}

/** Sends a JSON response with the given HTTP status and stops the script. */
function json_response(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Allows POST only. Opening a data-changing URL in the address bar
 * returns 405 Method Not Allowed.
 */
function require_post(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        header('Allow: POST');
        if (is_json_request()) {
            json_response(['ok' => false, 'message' => 'This endpoint only accepts POST requests.'], 405);
        }
        http_response_code(405);
        render_error_page(405, 'Method Not Allowed', 'This address only accepts form submissions. Please use the buttons on the site instead.');
    }
}

/** Reads a JSON request body (max 64 KB) as an array; invalid JSON is rejected. */
function json_input(): array
{
    $raw = file_get_contents('php://input', false, null, 0, 65536);
    $data = json_decode((string) $raw, true);
    if (!is_array($data)) {
        json_response(['ok' => false, 'message' => 'The request was not valid JSON.'], 400);
    }
    // Convert every scalar to a string so the validators see exactly what was sent.
    array_walk_recursive($data, function (&$v) {
        if (is_bool($v)) {
            $v = $v ? '1' : '';
        } elseif (is_int($v) || is_float($v)) {
            $v = (string) $v;
        } elseif ($v === null) {
            $v = '';
        }
    });
    return $data;
}

/** Allows GET only, for read-only pages and JSON endpoints. */
function require_get(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
        header('Allow: GET');
        if (is_json_request()) {
            json_response(['ok' => false, 'message' => 'This endpoint only accepts GET requests.'], 405);
        }
        http_response_code(405);
        render_error_page(405, 'Method Not Allowed', 'This page can only be opened, not submitted to.');
    }
}

/* ---------- CSRF protection ---------- */

/** Returns this session's CSRF token, creating it on first use. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

/** Hidden form field that carries the CSRF token. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/** Rejects the request (419) unless the token from the form field or X-CSRF-Token header matches. */
function verify_csrf(): void
{
    $sent = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!is_string($sent) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $sent)) {
        if (is_json_request()) {
            json_response(['ok' => false, 'message' => 'Your session expired. Please refresh the page and try again.'], 419);
        }
        flash('error', 'Your session expired. Please try again.');
        redirect(safe_return_path($_POST['return'] ?? '', 'index.php'));
    }
}

/* ---------- Flash messages (shown once after a redirect) ---------- */

/** Queues a one-time message: success, error or info. */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/** Returns the queued messages and clears them. */
function take_flashes(): array
{
    $list = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $list;
}

/** Keeps a form's input and errors across a redirect so the form can be refilled. */
function remember_form(string $key, array $input, array $errors): void
{
    $_SESSION['forms'][$key] = ['input' => $input, 'errors' => $errors];
}

/** Returns (and clears) the input and errors saved by remember_form(). */
function recall_form(string $key): array
{
    $data = $_SESSION['forms'][$key] ?? ['input' => [], 'errors' => []];
    unset($_SESSION['forms'][$key]);
    return $data;
}

/* ---------- Formatting ---------- */

/** Formats an amount as "PHP 12,500" (or with centavos when $decimals is true). */
function peso($amount, bool $decimals = false): string
{
    return 'PHP ' . number_format((float) $amount, $decimals ? 2 : 0);
}

/** Formats a number with thousands separators and no decimals. */
function num($amount): string
{
    return number_format((float) $amount, 0);
}

/** Formats a date for display; returns an em dash when empty or invalid. */
function fmt_date(?string $date, string $format = 'M j, Y'): string
{
    if (!$date) {
        return '—';
    }
    $ts = strtotime($date);
    return $ts ? date($format, $ts) : '—';
}

/** Converts a database datetime to ISO 8601, for countdowns in JavaScript. */
function iso_datetime(string $datetime): string
{
    return date('c', strtotime($datetime));
}

/** "4 Days, 3 Nights" */
function duration_label(int $days, int $nights): string
{
    return $days . ' Day' . ($days === 1 ? '' : 's') . ', ' . $nights . ' Night' . ($nights === 1 ? '' : 's');
}

/** "4D3N" */
function duration_short(int $days, int $nights): string
{
    return $days . 'D' . $nights . 'N';
}

/** Shows a local mobile number (09171234567) as +63 917 123 4567. */
function display_phone(?string $phone): string
{
    $d = preg_replace('/\D/', '', (string) $phone);
    if (strlen($d) === 11 && $d[0] === '0') {
        return '+63 ' . substr($d, 1, 3) . ' ' . substr($d, 4, 3) . ' ' . substr($d, 7);
    }
    return (string) $phone;
}

/** Two-letter initials for avatars, e.g. "AK". */
function initials(string $first, string $last): string
{
    return mb_strtoupper(mb_substr($first, 0, 1) . mb_substr($last, 0, 1));
}

/** Readable label for a booking, payment, slot or inquiry status. */
function status_label(string $status): string
{
    $labels = [
        'pending' => 'Pending', 'confirmed' => 'Confirmed', 'cancelled' => 'Cancelled', 'completed' => 'Completed',
        'unpaid' => 'Unpaid', 'partial' => 'Partially Paid', 'paid' => 'Paid', 'refunded' => 'Refunded',
        'open' => 'Open', 'closed' => 'Closed', 'new' => 'New', 'answered' => 'Answered',
    ];
    return $labels[$status] ?? ucfirst($status);
}

/** Coloured status pill (HTML, already escaped). */
function status_badge(string $status): string
{
    return '<span class="badge badge-' . e($status) . '">' . e(status_label($status)) . '</span>';
}
