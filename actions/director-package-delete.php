<?php
/**
 * Action: Director deletes a package and its departures.
 *
 * POST only, CSRF-protected, Director only. Only packages that were never
 * booked can be deleted; booked packages keep their history and can be
 * hidden from the website instead.
 */
$PH_ROOT = '../';
require __DIR__ . '/../includes/bootstrap.php';

// Guards: POST only, valid CSRF token, Director only.
require_post();
verify_csrf();
require_director();

$id = input($_POST, 'id');
$pkg = ctype_digit($id) ? package_by_id((int) $id) : null;
if (!$pkg) {
    flash('error', 'That package could not be found.');
    redirect('director/packages.php');
}

// Refuse when any booking (past or present) uses this package.
$bookings = (int) q('SELECT COUNT(*) FROM bookings WHERE package_id = ?', [$pkg['id']])->fetchColumn();
if ($bookings > 0) {
    flash('error', $pkg['name'] . ' has ' . $bookings . ' booking(s), so it can’t be deleted. Untick "Show on website" to hide it instead.');
    redirect('director/packages.php?edit=' . (int) $pkg['id']);
}

// Delete departures and the package together, in one transaction.
$pdo = db();
$pdo->beginTransaction();
q('DELETE FROM package_slots WHERE package_id = ?', [$pkg['id']]);
q('DELETE FROM packages WHERE id = ?', [$pkg['id']]);
$pdo->commit();

flash('success', $pkg['name'] . ' package deleted.');
redirect('director/packages.php');
