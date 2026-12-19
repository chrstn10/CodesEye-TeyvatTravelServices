<?php
/**
 * Action: Director edits a passenger record.
 *
 * POST only, CSRF-protected, Director only. Uses the same validation as the
 * customer's passenger form.
 */
$PH_ROOT = '../';
require __DIR__ . '/../includes/bootstrap.php';

// Guards: POST only, valid CSRF token, Director only.
require_post();
verify_csrf();
require_director();

$id = input($_POST, 'id');
$passenger = ctype_digit($id) ? q('SELECT * FROM passengers WHERE id = ?', [(int) $id])->fetch() : false;
if (!$passenger) {
    flash('error', 'That passenger could not be found.');
    back('director/passengers.php');
}

[$v, $errors] = validate_passenger($_POST);
if ($errors) {
    remember_form('passenger-' . $passenger['id'], $_POST, $errors);
    flash('error', 'Passenger not saved: ' . implode(' ', $errors));
    redirect('director/passengers.php?edit=' . (int) $passenger['id']);
}

// Save and return to the passenger list.
q('UPDATE passengers SET first_name = ?, last_name = ?, birthdate = ?, gender = ?, nationality = ?, id_number = ?, special_needs = ? WHERE id = ?',
  [$v['first_name'], $v['last_name'], $v['birthdate'], $v['gender'], $v['nationality'], $v['id_number'], $v['special_needs'], $passenger['id']]);

flash('success', 'Passenger ' . $v['first_name'] . ' ' . $v['last_name'] . ' saved.');
back('director/passengers.php');
