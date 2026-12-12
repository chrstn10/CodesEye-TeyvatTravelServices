<?php
/**
 * Director dashboard: key figures plus a searchable, filterable booking queue
 * with quick status and payment updates.
 *
 * GET only, Director only.
 */
$PH_ROOT = '../';
require __DIR__ . '/../includes/bootstrap.php';
require_get();
$user = require_director();

/* ---------- KPIs ---------- */
$k = q("SELECT COUNT(*) AS total,
               SUM(status = 'pending')   AS pending,
               SUM(status = 'confirmed') AS confirmed,
               SUM(status = 'completed') AS completed,
               SUM(status = 'cancelled') AS cancelled,
               COALESCE(SUM(CASE WHEN status IN ('confirmed','completed') THEN total_amount END), 0) AS revenue,
               COALESCE(SUM(CASE WHEN status <> 'cancelled' THEN amount_paid END), 0) AS collected,
               SUM(status = 'pending' AND payment_status <> 'paid' AND payment_deadline < NOW()) AS overdue
        FROM bookings")->fetch();
$activePackages = (int) q('SELECT COUNT(*) FROM packages WHERE is_active = 1')->fetchColumn();
$totalPackages = (int) q('SELECT COUNT(*) FROM packages')->fetchColumn();
$seats = q("SELECT COALESCE(SUM(s.capacity),0) AS cap,
                   COALESCE(SUM((SELECT COALESCE(SUM(b.guests),0) FROM bookings b WHERE b.slot_id = s.id AND b.status IN " . SEAT_HOLDING . ")),0) AS held
            FROM package_slots s WHERE s.departure_date >= CURDATE() AND s.status = 'open'")->fetch();
$occupancy = (int) $seats['cap'] > 0 ? round(100 * (int) $seats['held'] / (int) $seats['cap']) : 0;

/* ---------- Queue filters (validated; invalid values are ignored) ---------- */
$statuses = ['pending', 'confirmed', 'cancelled', 'completed'];
$payments = ['unpaid', 'partial', 'paid', 'refunded'];
$sorts = [
    'newest'   => 'b.created_at DESC, b.id DESC',
    'oldest'   => 'b.created_at ASC, b.id ASC',
    'travel'   => 'b.check_in ASC, b.id ASC',
    'deadline' => 'b.payment_deadline ASC, b.id ASC',
    'amount'   => 'b.total_amount DESC, b.id DESC',
];
$qText = mb_substr(input($_GET, 'q'), 0, 60);
$fStatus = in_array(input($_GET, 'status'), $statuses, true) ? input($_GET, 'status') : '';
$fPay = in_array(input($_GET, 'payment'), $payments, true) ? input($_GET, 'payment') : '';
$fPkg = ctype_digit(input($_GET, 'package')) ? (int) input($_GET, 'package') : 0;
$fSort = isset($sorts[input($_GET, 'sort')]) ? input($_GET, 'sort') : 'newest';
$fOverdue = input($_GET, 'overdue') === '1';
$page = max(1, min(1000, ctype_digit(input($_GET, 'page')) ? (int) input($_GET, 'page') : 1));
$perPage = 10;

$where = [];
$params = [];
if ($qText !== '') {
    $like = '%' . addcslashes($qText, '%_\\') . '%';
    $where[] = "(b.booking_ref LIKE ? OR b.invoice_no LIKE ? OR CONCAT(b.contact_first_name, ' ', b.contact_last_name) LIKE ? OR b.contact_email LIKE ? OR p.name LIKE ?)";
    array_push($params, $like, $like, $like, $like, $like);
}
if ($fStatus !== '') { $where[] = 'b.status = ?'; $params[] = $fStatus; }
if ($fPay !== '')    { $where[] = 'b.payment_status = ?'; $params[] = $fPay; }
if ($fPkg)           { $where[] = 'b.package_id = ?'; $params[] = $fPkg; }
if ($fOverdue)       { $where[] = "b.status = 'pending' AND b.payment_status <> 'paid' AND b.payment_deadline < NOW()"; }
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$count = (int) q("SELECT COUNT(*) FROM bookings b JOIN packages p ON p.id = b.package_id $whereSql", $params)->fetchColumn();
$pages = max(1, (int) ceil($count / $perPage));
$page = min($page, $pages);
$offset = ($page - 1) * $perPage;
// ORDER BY comes from the allowed list above; LIMIT and OFFSET are computed integers.
$rows = q("SELECT b.*, p.name AS package_name, p.slug
           FROM bookings b JOIN packages p ON p.id = b.package_id
           $whereSql ORDER BY {$sorts[$fSort]} LIMIT $perPage OFFSET $offset", $params)->fetchAll();

$packageList = all_packages(false);

/** Builds a queue URL from the current filters with the given changes applied. */
function queue_url(array $changes): string
{
    $keep = array_intersect_key($_GET, array_flip(['q', 'status', 'payment', 'package', 'sort', 'overdue', 'page']));
    $all = array_filter(array_merge($keep, $changes), function ($v) { return $v !== '' && $v !== null; });
    return url('director/index.php' . ($all ? '?' . http_build_query($all) : ''));
}

director_page_start('Dashboard', 'dashboard', $user);
?>
<div class="console-title">
  <div>
    <h1>Director's Dashboard</h1>
    <p class="muted"><?= e(date('l, F j, Y')) ?> &middot; Welcome back, <?= e($user['first_name']) ?>.</p>
  </div>
  <a class="pill-btn pill-btn-gold" href="<?= e(url('director/packages.php?new=1')) ?>">+ New package</a>
</div>

<section class="kpi-grid" aria-label="Overview">
  <a class="kpi" href="<?= e(queue_url(['status' => '', 'page' => ''])) ?>">
    <span class="kpi-label">Total bookings</span>
    <strong class="kpi-value"><?= (int) $k['total'] ?></strong>
    <span class="kpi-sub"><?= (int) $k['completed'] ?> completed &middot; <?= (int) $k['cancelled'] ?> cancelled</span>
  </a>
  <a class="kpi kpi-pending" href="<?= e(queue_url(['status' => 'pending', 'page' => ''])) ?>">
    <span class="kpi-label">Pending</span>
    <strong class="kpi-value"><?= (int) $k['pending'] ?></strong>
    <span class="kpi-sub"><?= (int) $k['overdue'] ?> past payment deadline</span>
  </a>
  <a class="kpi kpi-confirmed" href="<?= e(queue_url(['status' => 'confirmed', 'page' => ''])) ?>">
    <span class="kpi-label">Confirmed</span>
    <strong class="kpi-value"><?= (int) $k['confirmed'] ?></strong>
    <span class="kpi-sub">Upcoming seat occupancy <?= $occupancy ?>%</span>
  </a>
  <a class="kpi" href="<?= e(url('director/packages.php')) ?>">
    <span class="kpi-label">Active packages</span>
    <strong class="kpi-value"><?= $activePackages ?></strong>
    <span class="kpi-sub">of <?= $totalPackages ?> total</span>
  </a>
  <div class="kpi kpi-revenue">
    <span class="kpi-label">Total revenue</span>
    <strong class="kpi-value"><?= e(peso($k['revenue'])) ?></strong>
    <span class="kpi-sub">Confirmed + completed &middot; <?= e(peso($k['collected'])) ?> collected</span>
  </div>
</section>

<section class="panel" id="queue">
  <div class="panel-head">
    <h2>Booking queue</h2>
    <span class="muted" data-live-region="queue-count"><?= $count ?> result<?= $count === 1 ? '' : 's' ?></span>
  </div>
  <form class="filter-bar" method="get" action="<?= e(url('director/index.php')) ?>" data-live>
    <label class="sr-only" for="f-q">Search</label>
    <input class="pill-input" type="search" id="f-q" name="q" value="<?= e($qText) ?>" maxlength="60" placeholder="Booking ID, invoice, name, email, package">
    <label class="sr-only" for="f-status">Status</label>
    <select class="pill-input" id="f-status" name="status" data-autosubmit>
      <option value="">All statuses</option>
      <?php foreach ($statuses as $s): ?><option value="<?= $s ?>"<?= $fStatus === $s ? ' selected' : '' ?>><?= e(status_label($s)) ?></option><?php endforeach; ?>
    </select>
    <label class="sr-only" for="f-pay">Payment</label>
    <select class="pill-input" id="f-pay" name="payment" data-autosubmit>
      <option value="">All payments</option>
      <?php foreach ($payments as $s): ?><option value="<?= $s ?>"<?= $fPay === $s ? ' selected' : '' ?>><?= e(status_label($s)) ?></option><?php endforeach; ?>
    </select>
    <label class="sr-only" for="f-pkg">Package</label>
    <select class="pill-input" id="f-pkg" name="package" data-autosubmit>
      <option value="">All packages</option>
      <?php foreach ($packageList as $p): ?><option value="<?= (int) $p['id'] ?>"<?= $fPkg === (int) $p['id'] ? ' selected' : '' ?>><?= e($p['name']) ?></option><?php endforeach; ?>
    </select>
    <label class="sr-only" for="f-sort">Sort</label>
    <select class="pill-input" id="f-sort" name="sort" data-autosubmit>
      <?php foreach (['newest' => 'Newest first', 'oldest' => 'Oldest first', 'travel' => 'Travel date', 'deadline' => 'Payment deadline', 'amount' => 'Highest amount'] as $kk => $label): ?>
      <option value="<?= $kk ?>"<?= $fSort === $kk ? ' selected' : '' ?>><?= e($label) ?></option>
      <?php endforeach; ?>
    </select>
    <label class="check-inline"><input type="checkbox" name="overdue" value="1"<?= $fOverdue ? ' checked' : '' ?> data-autosubmit> Overdue only</label>
    <button type="submit" class="pill-btn pill-btn-gold">Filter</button>
    <?php if ($qText !== '' || $fStatus || $fPay || $fPkg || $fOverdue || $fSort !== 'newest'): ?>
    <a class="link-btn" href="<?= e(url('director/index.php')) ?>">Clear</a>
    <?php endif; ?>
  </form>

  <div class="live-region" data-live-region="queue">
  <?php if (!$rows): ?>
  <div class="empty-state"><p>No bookings match these filters.</p></div>
  <?php else: ?>
  <div class="table-scroll">
    <table class="data-table queue-table">
      <thead>
        <tr>
          <th scope="col">Booking</th>
          <th scope="col">Customer</th>
          <th scope="col">Package &amp; dates</th>
          <th scope="col" class="num">Guests</th>
          <th scope="col" class="num">Total</th>
          <th scope="col">Status</th>
          <th scope="col">Quick update</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $b):
            $overdue = $b['status'] === 'pending' && $b['payment_status'] !== 'paid' && strtotime($b['payment_deadline']) < time(); ?>
        <tr<?= $overdue ? ' class="row-overdue"' : '' ?>>
          <td>
            <a class="strong-link" href="<?= e(url('director/booking.php?id=' . (int) $b['id'])) ?>"><?= e($b['booking_ref']) ?></a>
            <span class="cell-sub"><?= e(fmt_date($b['created_at'])) ?></span>
          </td>
          <td>
            <?= e($b['contact_first_name'] . ' ' . $b['contact_last_name']) ?>
            <span class="cell-sub"><?= e($b['contact_email']) ?></span>
          </td>
          <td>
            <?= nation_icon($b['slug']) ?> <?= e($b['package_name']) ?>
            <span class="cell-sub"><?= e(fmt_date($b['check_in'], 'M j')) ?> &ndash; <?= e(fmt_date($b['check_out'])) ?></span>
          </td>
          <td class="num"><?= (int) $b['guests'] ?></td>
          <td class="num"><?= e(peso($b['total_amount'])) ?><span class="cell-sub"><?= e(peso($b['amount_paid'])) ?> paid</span></td>
          <td>
            <?= status_badge($b['status']) ?> <?= status_badge($b['payment_status']) ?>
            <?php if ($overdue): ?><span class="cell-sub cell-alert">Overdue since <?= e(fmt_date($b['payment_deadline'], 'M j')) ?></span>
            <?php elseif ($b['status'] === 'pending'): ?><span class="cell-sub">Due <?= e(fmt_date($b['payment_deadline'], 'M j, g:i A')) ?></span><?php endif; ?>
          </td>
          <td>
            <form class="quick-update" method="post" action="<?= e(url('actions/director-booking-update.php')) ?>" data-confirm="The customer will be notified about the new status." data-confirm-title="Update booking <?= e($b['booking_ref']) ?>?" data-confirm-ok="Update booking" data-confirm-icon="save">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
              <input type="hidden" name="return" value="<?= e('director/index.php?' . http_build_query(array_intersect_key($_GET, array_flip(['q', 'status', 'payment', 'package', 'sort', 'overdue', 'page'])))) ?>">
              <label class="sr-only" for="qs-<?= (int) $b['id'] ?>">Status for <?= e($b['booking_ref']) ?></label>
              <select id="qs-<?= (int) $b['id'] ?>" name="status">
                <?php foreach ($statuses as $s): ?><option value="<?= $s ?>"<?= $b['status'] === $s ? ' selected' : '' ?>><?= e(status_label($s)) ?></option><?php endforeach; ?>
              </select>
              <label class="sr-only" for="qp-<?= (int) $b['id'] ?>">Payment for <?= e($b['booking_ref']) ?></label>
              <select id="qp-<?= (int) $b['id'] ?>" name="payment_status">
                <?php foreach ($payments as $s): ?><option value="<?= $s ?>"<?= $b['payment_status'] === $s ? ' selected' : '' ?>><?= e(status_label($s)) ?></option><?php endforeach; ?>
              </select>
              <button type="submit" class="mini-btn">Save</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php if ($pages > 1): ?>
  <nav class="pager" aria-label="Pages">
    <?php if ($page > 1): ?><a href="<?= e(queue_url(['page' => $page - 1])) ?>">&larr; Prev</a><?php endif; ?>
    <?php for ($i = 1; $i <= $pages; $i++): ?>
    <a href="<?= e(queue_url(['page' => $i])) ?>"<?= $i === $page ? ' class="active" aria-current="page"' : '' ?>><?= $i ?></a>
    <?php endfor; ?>
    <?php if ($page < $pages): ?><a href="<?= e(queue_url(['page' => $page + 1])) ?>">Next &rarr;</a><?php endif; ?>
  </nav>
  <?php endif; ?>
  <?php endif; ?>
  </div>
</section>
<?php director_page_end();
