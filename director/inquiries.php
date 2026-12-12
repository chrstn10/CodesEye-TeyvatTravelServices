<?php
/**
 * Director inquiries: custom-trip requests sent from the website form.
 *
 * GET only, Director only. Status updates post to actions/director-inquiry-update.php.
 */
$PH_ROOT = '../';
require __DIR__ . '/../includes/bootstrap.php';
require_get();
$user = require_director();

$statuses = ['new', 'answered', 'closed'];
$fStatus = in_array(input($_GET, 'status'), $statuses, true) ? input($_GET, 'status') : '';
$rows = $fStatus
    ? q('SELECT * FROM inquiries WHERE status = ? ORDER BY created_at DESC, id DESC LIMIT 200', [$fStatus])->fetchAll()
    : q("SELECT * FROM inquiries ORDER BY status = 'new' DESC, created_at DESC, id DESC LIMIT 200")->fetchAll();
$names = [];
foreach (all_packages(false) as $p) {
    $names[$p['slug']] = $p['name'];
}

director_page_start('Inquiries', 'inquiries', $user);
?>
<div class="console-title">
  <div>
    <h1>Inquiries</h1>
    <p class="muted">Questions and custom-trip requests sent from the website.</p>
  </div>
</div>
<div class="segmented">
  <a href="<?= e(url('director/inquiries.php')) ?>"<?= $fStatus === '' ? ' class="active"' : '' ?>>All</a>
  <?php foreach ($statuses as $s): ?>
  <a href="<?= e(url('director/inquiries.php?status=' . $s)) ?>"<?= $fStatus === $s ? ' class="active"' : '' ?>><?= e(status_label($s)) ?></a>
  <?php endforeach; ?>
</div>
<?php if (!$rows): ?>
<div class="empty-state"><p>No inquiries here.</p></div>
<?php else: ?>
<div class="inquiry-list">
  <?php foreach ($rows as $iq): ?>
  <article class="panel inquiry">
    <div class="panel-head">
      <div>
        <h2><?= e($iq['first_name'] . ' ' . $iq['last_name']) ?> <?= status_badge($iq['status']) ?></h2>
        <p class="muted small"><?= e($iq['email']) ?> &middot; <?= e(display_phone($iq['phone'])) ?> &middot; <?= e(fmt_date($iq['created_at'], 'M j, Y g:i A')) ?></p>
      </div>
      <form method="post" action="<?= e(url('actions/director-inquiry-update.php')) ?>" class="quick-update" data-confirm="The inquiry will move to the status you picked." data-confirm-title="Update this inquiry?" data-confirm-ok="Update" data-confirm-icon="save">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) $iq['id'] ?>">
        <input type="hidden" name="return" value="director/inquiries.php<?= $fStatus ? '?status=' . e($fStatus) : '' ?>">
        <label class="sr-only" for="iq-<?= (int) $iq['id'] ?>">Status</label>
        <select id="iq-<?= (int) $iq['id'] ?>" name="status">
          <?php foreach ($statuses as $s): ?><option value="<?= $s ?>"<?= $iq['status'] === $s ? ' selected' : '' ?>><?= e(status_label($s)) ?></option><?php endforeach; ?>
        </select>
        <button type="submit" class="mini-btn">Save</button>
      </form>
    </div>
    <dl class="mini-facts">
      <div><dt>Destination</dt><dd><?= e($iq['destination'] ? ($names[$iq['destination']] ?? ucfirst($iq['destination'])) : '—') ?></dd></div>
      <div><dt>Guests</dt><dd><?= $iq['guests'] !== null ? (int) $iq['guests'] : '—' ?></dd></div>
      <div><dt>Budget</dt><dd><?= $iq['budget'] !== null ? e(peso($iq['budget'])) : '—' ?></dd></div>
      <div><dt>Account</dt><dd><?= $iq['user_id'] ? 'Registered' : 'Guest' ?></dd></div>
    </dl>
    <p class="inquiry-message"><?= nl2br(e($iq['message'])) ?></p>
    <?php
        $subject = 'Re: Your Primordial Haven inquiry';
        $body = 'Hi ' . $iq['first_name'] . ",\n\nThank you for reaching out to Primordial Haven!\n\n\n\nWarm regards,\n" . $user['first_name'] . "\nPrimordial Haven";
        $gmail = 'https://mail.google.com/mail/?' . http_build_query(['view' => 'cm', 'fs' => '1', 'to' => $iq['email'], 'su' => $subject, 'body' => $body], '', '&', PHP_QUERY_RFC3986);
        $mailto = 'mailto:' . rawurlencode($iq['email']) . '?subject=' . rawurlencode($subject) . '&body=' . rawurlencode($body);
    ?>
    <div class="reply-actions">
      <a class="pill-btn pill-btn-gold" href="<?= e($gmail) ?>" target="_blank" rel="noopener">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 5h16a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1z"/><path d="m3 7 9 6 9-6"/></svg>
        Reply in Gmail
      </a>
      <a class="pill-btn pill-btn-cream" href="<?= e($mailto) ?>" data-mailto data-gmail="<?= e($gmail) ?>" data-email="<?= e($iq['email']) ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="14" rx="2"/><path d="M8 21h8"/><path d="M12 18v3"/></svg>
        Open mail app
      </a>
      <button type="button" class="pill-btn pill-btn-cream" data-copy="<?= e($iq['email']) ?>">Copy email</button>
    </div>
  </article>
  <?php endforeach; ?>
</div>
<?php endif; ?>
<?php director_page_end();
