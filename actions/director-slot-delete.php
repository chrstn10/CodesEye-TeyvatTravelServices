<?php
/**
 * Action: Director deletes a departure date.
 *
 * POST only, CSRF-protected, Director only. Only departures without bookings
 * can be deleted; booked ones can be closed instead, which keeps history.
 */
$PH_ROOT = '../';
require __DIR__ . '/../includes/bootstrap.php';

// Guards: POST only, valid CSRF token, Director only.
require_post();
verify_csrf();
require_director();

$id = input($_POST, 'id');
$slot = ctype_digit($id) ? q('SELECT * FROM package_slots WHERE id = ?', [(int) $id])->fetch() : false;
if (!$slot) {
    flash('error', 'That departure could not be found.');
    redirect('director/packages.php');
}
$page = 'director/packages.php?edit=' . (int) $slot['package_id'] . '#slots';

$bookings = (int) q('SELECT COUNT(*) FROM bookings WHERE slot_id = ?', [$slot['id']])->fetchColumn();
if ($bookings > 0) {
    flash('error', 'The ' . fmt_date($slot['departure_date']) . ' departure has bookings, so it can’t be deleted. Set it to Closed instead.');
    redirect($page);
}

q('DELETE FROM package_slots WHERE id = ?', [$slot['id']]);
flash('success', 'Departure on ' . fmt_date($slot['departure_date']) . ' deleted.');
redirect($page);
