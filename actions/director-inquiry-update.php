<?php
/**
 * Action: Director marks an inquiry as new, answered or closed.
 *
 * POST only, CSRF-protected, Director only.
 */
$PH_ROOT = '../';
require __DIR__ . '/../includes/bootstrap.php';

// Guards: POST only, valid CSRF token, Director only.
require_post();
verify_csrf();
require_director();

$id = input($_POST, 'id');
[$status, $err] = v_enum(input($_POST, 'status'), ['new', 'answered', 'closed'], 'status');
if (!ctype_digit($id) || $err) {
    flash('error', 'Inquiry not updated.');
    back('director/inquiries.php');
}
q('UPDATE inquiries SET status = ? WHERE id = ?', [$status, (int) $id]);
flash('success', 'Inquiry marked ' . status_label($status) . '.');
back('director/inquiries.php');
