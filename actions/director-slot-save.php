<?php
/**
 * Action: Director adds (no id) or edits a departure date.
 *
 * POST only, CSRF-protected, Director only. Seats can never drop below the
 * number already booked, and a booked departure's date can't be moved.
 */
$PH_ROOT = '../';
require __DIR__ . '/../includes/bootstrap.php';

// Guards: POST only, valid CSRF token, Director only.
require_post();
verify_csrf();
require_director();

// The package, and when editing, the departure, must exist.
$pkgId = input($_POST, 'package_id');
$pkg = ctype_digit($pkgId) ? package_by_id((int) $pkgId) : null;
if (!$pkg) {
    flash('error', 'That package could not be found.');
    redirect('director/packages.php');
}
$page = 'director/packages.php?edit=' . (int) $pkg['id'] . '#slots';

$id = input($_POST, 'id');
$slot = null;
if ($id !== '') {
    $slot = ctype_digit($id) ? q('SELECT * FROM package_slots WHERE id = ? AND package_id = ?', [(int) $id, $pkg['id']])->fetch() : false;
    if (!$slot) {
        flash('error', 'That departure could not be found.');
        redirect($page);
    }
}

// Validate the fields.
$f = new Fields();
$date     = $f->add('departure_date', v_date(input($_POST, 'departure_date'), 'departure date'));
$capacity = $f->add('capacity', v_int(input($_POST, 'capacity'), 'number of seats', 1, 500));
$status   = $f->add('status', v_enum(input($_POST, 'status'), ['open', 'closed'], 'status'));
$notes    = $f->add('notes', v_optional_text(input($_POST, 'notes'), 'note', 160));

// Date rules: in the future, within 3 years, one departure per date.
if (!isset($f->errors['departure_date'])) {
    if (!$slot && $date <= date('Y-m-d')) {
        $f->error('departure_date', 'New departures must be after today.');
    }
    if ($date > date('Y-m-d', strtotime('+3 years'))) {
        $f->error('departure_date', 'Departures can be scheduled up to 3 years ahead.');
    }
    $dupe = q('SELECT id FROM package_slots WHERE package_id = ? AND departure_date = ? AND id <> ?', [$pkg['id'], $date, $slot ? $slot['id'] : 0])->fetchColumn();
    if ($dupe) {
        $f->error('departure_date', 'This package already has a departure on ' . fmt_date($date) . '.');
    }
}

// Editing a booked departure: keep enough seats and keep its date.
if ($slot) {
    $held = (int) q('SELECT COALESCE(SUM(guests),0) FROM bookings WHERE slot_id = ? AND status IN ' . SEAT_HOLDING, [$slot['id']])->fetchColumn();
    $anyBooking = (int) q('SELECT COUNT(*) FROM bookings WHERE slot_id = ?', [$slot['id']])->fetchColumn();
    if (is_int($capacity) && $capacity < $held) {
        $f->error('capacity', "$held seats are already booked on this date, so capacity can’t go below $held.");
    }
    if ($anyBooking && !isset($f->errors['departure_date']) && $date !== $slot['departure_date']) {
        $f->error('departure_date', 'This departure already has bookings, so its date can’t be moved. Close it and add a new date instead.');
    }
}

if (!$f->ok()) {
    flash('error', 'Departure not saved: ' . implode(' ', $f->errors));
    redirect($page);
}

// Save and return to the departures list.
if ($slot) {
    q('UPDATE package_slots SET departure_date = ?, capacity = ?, status = ?, notes = ? WHERE id = ?', [$date, $capacity, $status, $notes, $slot['id']]);
    flash('success', 'Departure on ' . fmt_date($date) . ' updated.');
} else {
    q('INSERT INTO package_slots (package_id, departure_date, capacity, status, notes) VALUES (?, ?, ?, ?, ?)', [$pkg['id'], $date, $capacity, $status, $notes]);
    flash('success', 'Departure on ' . fmt_date($date) . ' added with ' . $capacity . ' seats.');
}
redirect($page);
