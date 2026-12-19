<?php
/**
 * Action: Director removes a passenger record (e.g. a duplicate or a
 * traveler who dropped out).
 *
 * POST only, CSRF-protected, Director only. The lead traveler can't be
 * removed. The booking's guest count and invoice stay the same; the
 * customer sees an empty slot to fill in again.
 */
$PH_ROOT = '../';
require __DIR__ . '/../includes/bootstrap.php';

// Guards: POST only, valid CSRF token, Director only.
require_post();
verify_csrf();
require_director();

$id = input($_POST, 'id');
$passenger = ctype_digit($id)
    ? q('SELECT p.*, b.booking_ref FROM passengers p JOIN bookings b ON b.id = p.booking_id WHERE p.id = ?', [(int) $id])->fetch()
    : false;
if (!$passenger) {
    flash('error', 'That passenger could not be found.');
    back('director/passengers.php');
}
if ((int) $passenger['is_lead'] === 1) {
    flash('error', 'The lead traveler of ' . $passenger['booking_ref'] . ' can’t be deleted. Edit their details instead.');
    back('director/passengers.php');
}

q('DELETE FROM passengers WHERE id = ?', [$passenger['id']]);
flash('success', 'Passenger ' . $passenger['first_name'] . ' ' . $passenger['last_name'] . ' removed from ' . $passenger['booking_ref'] . '.');
back('director/passengers.php');
