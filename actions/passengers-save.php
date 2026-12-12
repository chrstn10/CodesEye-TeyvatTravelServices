<?php
/**
 * Action: customer saves the passenger details of their own booking.
 *
 * POST only, CSRF-protected, customers only. Existing rows (with an id) are
 * updated and empty slots can be filled in as new rows, up to the number
 * of guests. Locked on departure day and for cancelled or completed trips.
 */
$PH_ROOT = '../';
require __DIR__ . '/../includes/bootstrap.php';

// Guards: POST only, valid CSRF token, customer only.
require_post();
verify_csrf();
$user = require_customer();

$ref = input($_POST, 'ref');
if (!preg_match('/^HVN\d{6}$/', $ref)) {
    flash('error', 'That booking could not be found.');
    redirect('account/index.php?tab=bookings');
}
// Ownership check: the booking must belong to the logged-in customer.
$booking = q('SELECT * FROM bookings WHERE booking_ref = ? AND user_id = ?', [$ref, $user['id']])->fetch();
if (!$booking) {
    flash('error', 'That booking could not be found.');
    redirect('account/index.php?tab=bookings');
}
$page = 'account/booking.php?ref=' . $ref;
if (in_array($booking['status'], ['cancelled', 'completed'], true) || $booking['check_in'] <= date('Y-m-d')) {
    flash('error', 'Passenger details can no longer be changed for this booking.');
    redirect($page);
}

// Never accept more rows than the booking has guests.
$rows = $_POST['p'] ?? [];
if (!is_array($rows) || count($rows) > (int) $booking['guests']) {
    flash('error', 'Please submit one entry per traveler.');
    redirect($page);
}

$existing = [];
foreach (q('SELECT id FROM passengers WHERE booking_id = ?', [$booking['id']])->fetchAll() as $r) {
    $existing[(int) $r['id']] = true;
}

// Validate each row; existing IDs must belong to this booking.
$clean = [];
$errors = [];
$n = 0;
foreach ($rows as $key => $row) {
    $n++;
    if (!is_array($row)) {
        continue;
    }
    $id = input($row, 'id');
    // Skip empty new slots.
    if ($id === '' && input($row, 'first_name') === '' && input($row, 'last_name') === '') {
        continue;
    }
    if ($id !== '' && (!ctype_digit($id) || !isset($existing[(int) $id]))) {
        flash('error', 'One of the passengers does not belong to this booking.');
        redirect($page);
    }
    [$values, $errs] = validate_passenger($row, "traveler $n ");
    foreach ($errs as $field => $msg) {
        $errors[(string) $key][$field] = $msg;
    }
    $clean[] = [$id === '' ? null : (int) $id, $values];
}

$newCount = count(array_filter($clean, function ($c) { return $c[0] === null; }));
if (count($existing) + $newCount > (int) $booking['guests']) {
    flash('error', 'This booking is for ' . (int) $booking['guests'] . ' travelers only.');
    redirect($page);
}

if ($errors) {
    remember_form('passengers', $rows, $errors);
    flash('error', 'Some passenger details need fixing. Please check the highlighted fields.');
    redirect($page . '#passengers');
}

// Save all rows together in one transaction.
$pdo = db();
$pdo->beginTransaction();
$upd = $pdo->prepare('UPDATE passengers SET first_name = ?, last_name = ?, birthdate = ?, gender = ?, nationality = ?, id_number = ?, special_needs = ?
                      WHERE id = ? AND booking_id = ?');
$ins = $pdo->prepare('INSERT INTO passengers (booking_id, first_name, last_name, birthdate, gender, nationality, id_number, special_needs, is_lead)
                      VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0)');
foreach ($clean as [$id, $v]) {
    $vals = [$v['first_name'], $v['last_name'], $v['birthdate'], $v['gender'], $v['nationality'], $v['id_number'], $v['special_needs']];
    if ($id === null) {
        $ins->execute(array_merge([$booking['id']], $vals));
    } else {
        $upd->execute(array_merge($vals, [$id, $booking['id']]));
    }
}
$pdo->commit();

flash('success', 'Passenger details saved.');
redirect($page . '#passengers');
