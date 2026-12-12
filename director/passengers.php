<?php
/**
 * Director passengers: search, edit and delete passenger records.
 *
 *   director/passengers.php?q=&booking=HVN000001&missing=1&page=2   list
 *   director/passengers.php?edit=ID                                 edit form
 *
 * GET only, Director only.
 */
$PH_ROOT = '../';
require __DIR__ . '/../includes/bootstrap.php';
require_get();
$user = require_director();

$editId = input($_GET, 'edit');
$editing = null;
if ($editId !== '') {
    $editing = ctype_digit($editId)
        ? q('SELECT x.*, b.booking_ref, b.check_in, b.status AS booking_status, p.name AS package_name
             FROM passengers x JOIN bookings b ON b.id = x.booking_id JOIN packages p ON p.id = b.package_id
             WHERE x.id = ?', [(int) $editId])->fetch()
        : false;
    if (!$editing) {
        flash('error', 'That passenger could not be found.');
        redirect('director/passengers.php');
    }
}

$qText = mb_substr(input($_GET, 'q'), 0, 60);
$fBooking = preg_match('/^HVN\d{6}$/', input($_GET, 'booking')) ? input($_GET, 'booking') : '';
$fMissing = input($_GET, 'missing') === '1';
$fUpcoming = input($_GET, 'upcoming') === '1';
$page = max(1, min(1000, ctype_digit(input($_GET, 'page')) ? (int) input($_GET, 'page') : 1));
$perPage = 15;

$where = [];
$params = [];
if ($qText !== '') {
    $like = '%' . addcslashes($qText, '%_\\') . '%';
    $where[] = "(CONCAT(x.first_name, ' ', x.last_name) LIKE ? OR x.id_number LIKE ? OR x.nationality LIKE ? OR b.booking_ref LIKE ?)";
    array_push($params, $like, $like, $like, $like);
}
if ($fBooking !== '') { $where[] = 'b.booking_ref = ?'; $params[] = $fBooking; }
if ($fMissing)        { $where[] = '(x.birthdate IS NULL OR x.nationality IS NULL OR x.id_number IS NULL)'; }
if ($fUpcoming)       { $where[] = "b.check_in >= CURDATE() AND b.status IN ('pending','confirmed')"; }
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$from = 'FROM passengers x JOIN bookings b ON b.id = x.booking_id JOIN packages p ON p.id = b.package_id';
$count = (int) q("SELECT COUNT(*) $from $whereSql", $params)->fetchColumn();
$pages = max(1, (int) ceil($count / $perPage));
$page = min($page, $pages);
$offset = ($page - 1) * $perPage;
$rows = q("SELECT x.*, b.id AS booking_id, b.booking_ref, b.check_in, b.status AS booking_status, p.name AS package_name, p.slug
           $from $whereSql ORDER BY b.check_in DESC, b.id, x.is_lead DESC, x.id LIMIT $perPage OFFSET $offset", $params)->fetchAll();

$listQuery = array_filter([
    'q' => $qText, 'booking' => $fBooking, 'missing' => $fMissing ? '1' : '', 'upcoming' => $fUpcoming ? '1' : '', 'page' => $page > 1 ? $page : '',
], function ($v) { return $v !== '' && $v !== null; });
$listUrl = 'director/passengers.php' . ($listQuery ? '?' . http_build_query($listQuery) : '');
/** Builds a list URL from the current filters with the given changes applied. */
function pax_url(array $base, array $changes): string
{
    $all = array_filter(array_merge($base, $changes), function ($v) { return $v !== '' && $v !== null; });
    return url('director/passengers.php' . ($all ? '?' . http_build_query($all) : ''));
}

director_page_start('Passengers', 'passengers', $user);
?>
<div class="console-title">
  <div>
    <h1>Passenger records</h1>
    <p class="muted">Every traveler on every booking. Customers can edit their own until departure; you can correct or remove records here.</p>
  </div>
</div>

<?php if ($editing):
    $form = recall_form('passenger-' . $editing['id']);
    $in = $form['input'];
    $er = $form['errors'];
    $v = function ($key) use ($in, $editing) { return old($in, $key, $editing[$key]); }; ?>
<section class="panel panel-highlight" id="edit">
  <div class="panel-head">
    <h2>Edit passenger</h2>
    <span class="muted"><?= e($editing['booking_ref']) ?> &middot; <?= e($editing['package_name']) ?> &middot; departs <?= e(fmt_date($editing['check_in'])) ?></span>
  </div>
  <form method="post" action="<?= e(url('actions/director-passenger-save.php')) ?>" class="pax-form" novalidate data-confirm="The passenger record will be updated." data-confirm-title="Save passenger?" data-confirm-ok="Save passenger" data-confirm-icon="save">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $editing['id'] ?>">
    <input type="hidden" name="return" value="<?= e($listUrl) ?>">
    <div class="pax-grid">
      <div class="field">
        <label for="ep-first">First name</label>
        <input class="pill-input" id="ep-first" name="first_name" maxlength="60" required value="<?= e($v('first_name')) ?>"<?= invalid_attr($er, 'first_name') ?>>
        <?= field_error($er, 'first_name') ?>
      </div>
      <div class="field">
        <label for="ep-last">Last name</label>
        <input class="pill-input" id="ep-last" name="last_name" maxlength="60" required value="<?= e($v('last_name')) ?>"<?= invalid_attr($er, 'last_name') ?>>
        <?= field_error($er, 'last_name') ?>
      </div>
      <div class="field">
        <label for="ep-birth">Birthdate</label>
        <input class="pill-input" type="date" id="ep-birth" name="birthdate" min="1900-01-01" max="<?= e(date('Y-m-d')) ?>" value="<?= e($v('birthdate')) ?>"<?= invalid_attr($er, 'birthdate') ?>>
        <?= field_error($er, 'birthdate') ?>
      </div>
      <div class="field">
        <label for="ep-gender">Gender</label>
        <select class="pill-input" id="ep-gender" name="gender">
          <option value="">—</option>
          <?php foreach (PASSENGER_GENDERS as $g): ?><option value="<?= e($g) ?>"<?= $v('gender') === $g ? ' selected' : '' ?>><?= e(gender_label($g)) ?></option><?php endforeach; ?>
        </select>
        <?= field_error($er, 'gender') ?>
      </div>
      <div class="field">
        <label for="ep-nat">Nationality</label>
        <input class="pill-input" id="ep-nat" name="nationality" maxlength="60" value="<?= e($v('nationality')) ?>"<?= invalid_attr($er, 'nationality') ?>>
        <?= field_error($er, 'nationality') ?>
      </div>
      <div class="field">
        <label for="ep-id">Passport / ID no.</label>
        <input class="pill-input" id="ep-id" name="id_number" maxlength="40" value="<?= e($v('id_number')) ?>"<?= invalid_attr($er, 'id_number') ?>>
        <?= field_error($er, 'id_number') ?>
      </div>
      <div class="field field-wide">
        <label for="ep-needs">Special needs</label>
        <input class="pill-input" id="ep-needs" name="special_needs" maxlength="200" value="<?= e($v('special_needs')) ?>"<?= invalid_attr($er, 'special_needs') ?>>
        <?= field_error($er, 'special_needs') ?>
      </div>
    </div>
    <div class="form-actions">
      <button type="submit" class="pill-btn pill-btn-gold">Save passenger</button>
      <a class="link-btn" href="<?= e(url($listUrl)) ?>">Cancel</a>
    </div>
  </form>
</section>
<?php endif; ?>

<section class="panel">
  <form class="filter-bar" method="get" action="<?= e(url('director/passengers.php')) ?>" data-live>
    <label class="sr-only" for="pf-q">Search</label>
    <input class="pill-input" type="search" id="pf-q" name="q" value="<?= e($qText) ?>" maxlength="60" placeholder="Name, ID number, nationality or booking ID">
    <?php if ($fBooking): ?><input type="hidden" name="booking" value="<?= e($fBooking) ?>"><?php endif; ?>
    <label class="check-inline"><input type="checkbox" name="missing" value="1"<?= $fMissing ? ' checked' : '' ?> data-autosubmit> Missing details</label>
    <label class="check-inline"><input type="checkbox" name="upcoming" value="1"<?= $fUpcoming ? ' checked' : '' ?> data-autosubmit> Upcoming trips only</label>
    <button type="submit" class="pill-btn pill-btn-gold">Search</button>
    <?php if ($qText !== '' || $fBooking || $fMissing || $fUpcoming): ?><a class="link-btn" href="<?= e(url('director/passengers.php')) ?>">Clear</a><?php endif; ?>
  </form>
  <div class="live-region" data-live-region="passengers">
  <?php if ($fBooking): ?><p class="filter-note">Showing booking <strong><?= e($fBooking) ?></strong> only.</p><?php endif; ?>
  <p class="muted small"><?= $count ?> passenger<?= $count === 1 ? '' : 's' ?></p>

  <?php if (!$rows): ?>
  <div class="empty-state"><p>No passengers match.</p></div>
  <?php else: ?>
  <div class="table-scroll">
    <table class="data-table">
      <thead><tr><th>Passenger</th><th>Booking</th><th>Birthdate</th><th>Gender</th><th>Nationality</th><th>ID no.</th><th>Special needs</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach ($rows as $p): ?>
        <tr<?= $editing && (int) $editing['id'] === (int) $p['id'] ? ' class="row-selected"' : '' ?>>
          <td>
            <strong><?= e($p['first_name'] . ' ' . $p['last_name']) ?></strong><?= $p['is_lead'] ? ' <span class="badge badge-lead">Lead</span>' : '' ?>
            <?php if (!passenger_complete($p)): ?><span class="cell-sub cell-alert">Incomplete</span><?php endif; ?>
          </td>
          <td>
            <a href="<?= e(url('director/booking.php?id=' . (int) $p['booking_id'])) ?>"><?= e($p['booking_ref']) ?></a>
            <span class="cell-sub"><?= e($p['package_name']) ?> &middot; <?= e(fmt_date($p['check_in'], 'M j, Y')) ?></span>
          </td>
          <td><?= e(fmt_date($p['birthdate'])) ?></td>
          <td><?= e(gender_label($p['gender'])) ?></td>
          <td><?= e($p['nationality'] ?: '—') ?></td>
          <td><?= e($p['id_number'] ?: '—') ?></td>
          <td><?= e($p['special_needs'] ?: '—') ?></td>
          <td class="cell-actions">
            <a class="mini-btn" href="<?= e(pax_url($listQuery, ['edit' => (int) $p['id']])) ?>#edit">Edit</a>
            <?php if (!$p['is_lead']): ?>
            <form method="post" action="<?= e(url('actions/director-passenger-delete.php')) ?>" data-confirm="This passenger record will be removed. This can’t be undone." data-confirm-title="Remove <?= e($p['first_name'] . ' ' . $p['last_name']) ?> from <?= e($p['booking_ref']) ?>?" data-confirm-ok="Remove" data-confirm-tone="danger">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
              <input type="hidden" name="return" value="<?= e($listUrl) ?>">
              <button type="submit" class="mini-btn mini-btn-danger">Delete</button>
            </form>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php if ($pages > 1): ?>
  <nav class="pager" aria-label="Pages">
    <?php for ($i = 1; $i <= $pages; $i++): ?>
    <a href="<?= e(pax_url($listQuery, ['page' => $i > 1 ? $i : ''])) ?>"<?= $i === $page ? ' class="active" aria-current="page"' : '' ?>><?= $i ?></a>
    <?php endfor; ?>
  </nav>
  <?php endif; ?>
  <?php endif; ?>
  </div>
</section>
<?php director_page_end();
