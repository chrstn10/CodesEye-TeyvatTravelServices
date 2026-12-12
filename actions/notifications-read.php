<?php
/**
 * Action: customer marks one notification (id) or all notifications as read.
 *
 * POST only, CSRF-protected, customers only. Only the customer's own
 * notifications are updated.
 */
$PH_ROOT = '../';
require __DIR__ . '/../includes/bootstrap.php';

require_post();
verify_csrf();
$user = require_customer();

$id = input($_POST, 'id');
if ($id !== '' && ctype_digit($id)) {
    q('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?', [(int) $id, $user['id']]);
} else {
    q('UPDATE notifications SET is_read = 1 WHERE user_id = ?', [$user['id']]);
    flash('success', 'All notifications marked as read.');
}
back('account/index.php?tab=notifications');
