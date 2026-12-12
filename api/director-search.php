<?php
/**
 * API: quick search for the Director Portal's top search box (GET ?q=...).
 *
 * Director only, read-only. Returns up to 6 matching bookings and
 * 4 matching passengers while the Director types.
 */
$PH_ROOT = '../';
require __DIR__ . '/../includes/bootstrap.php';

require_get();

// Directors only: 401 if logged out, 403 for customers.
$u = current_user();
if ($u === null || $u['role'] !== 'director') {
    json_response(['ok' => false, 'message' => 'Directors only.'], $u === null ? 401 : 403);
}

// Trim to 60 characters; fewer than 2 characters returns no results.
$qText = mb_substr(input($_GET, 'q'), 0, 60);
if (mb_strlen($qText) < 2) {
    json_response(['ok' => true, 'q' => $qText, 'bookings' => [], 'passengers' => []]);
}
$like = '%' . addcslashes($qText, '%_\\') . '%';

// Match bookings by reference, invoice, contact name, email or package.
$bookings = q(
    "SELECT b.id, b.booking_ref, b.invoice_no, b.contact_first_name, b.contact_last_name, b.contact_email,
            b.status, b.payment_status, b.check_in, p.name AS package_name
     FROM bookings b JOIN packages p ON p.id = b.package_id
     WHERE b.booking_ref LIKE ? OR b.invoice_no LIKE ?
        OR CONCAT(b.contact_first_name, ' ', b.contact_last_name) LIKE ?
        OR b.contact_email LIKE ? OR p.name LIKE ?
     ORDER BY b.created_at DESC, b.id DESC
     LIMIT 6",
    [$like, $like, $like, $like, $like]
)->fetchAll();

// Match passengers by name or ID number.
$passengers = q(
    "SELECT ps.id, ps.first_name, ps.last_name, b.booking_ref, p.name AS package_name
     FROM passengers ps
     JOIN bookings b ON b.id = ps.booking_id
     JOIN packages p ON p.id = b.package_id
     WHERE CONCAT(ps.first_name, ' ', ps.last_name) LIKE ? OR ps.id_number LIKE ?
     ORDER BY b.check_in DESC, ps.id
     LIMIT 4",
    [$like, $like]
)->fetchAll();

// Plain text only; the browser inserts it with textContent.
json_response([
    'ok' => true,
    'q'  => $qText,
    'bookings' => array_map(function ($b) {
        return [
            'ref'     => $b['booking_ref'],
            'name'    => $b['contact_first_name'] . ' ' . $b['contact_last_name'],
            'detail'  => $b['package_name'] . ' · ' . fmt_date($b['check_in'], 'M j, Y') . ' · ' . $b['invoice_no'],
            'status'  => status_label($b['status']),
            'tone'    => $b['status'],
            'url'     => url('director/booking.php?id=' . (int) $b['id']),
        ];
    }, $bookings),
    'passengers' => array_map(function ($p) {
        return [
            'name'   => $p['first_name'] . ' ' . $p['last_name'],
            'detail' => $p['booking_ref'] . ' · ' . $p['package_name'],
            'url'    => url('director/passengers.php?edit=' . (int) $p['id']) . '#edit',
        ];
    }, $passengers),
    'all_url' => url('director/index.php?q=' . rawurlencode($qText)) . '#queue',
]);
