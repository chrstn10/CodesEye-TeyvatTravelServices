<?php
/**
 * Director packages: manage tour packages and their departure dates.
 *
 *   director/packages.php           list of packages
 *   director/packages.php?new=1     new package form
 *   director/packages.php?edit=ID   edit form with departure dates
 *
 * GET only, Director only. Changes post to actions/director-*.php.
 */
$PH_ROOT = '../';
require __DIR__ . '/../includes/bootstrap.php';
require_get();
$user = require_director();

$editId = input($_GET, 'edit');
$isNew = input($_GET, 'new') === '1';
$pkg = null;
if ($editId !== '') {
    $pkg = ctype_digit($editId) ? package_by_id((int) $editId) : null;
    if (!$pkg) {
        flash('error', 'That package could not be found.');
        redirect('director/packages.php');
    }
}
$showForm = $isNew || $pkg !== null;

$form = recall_form('package');
$in = $form['input'];
$err = $form['errors'];
$pageChoices = ['mondstadt.php', 'liyue.php', 'inazuma.php', 'sumeru.php', 'fontaine.php', 'natlan.php', 'snezhnaya.php'];
$images = hero_image_choices();

$defaults = $pkg ?? [
    'id' => '', 'name' => '', 'slug' => '', 'title' => '', 'tagline' => '', 'description' => '',
    'duration_days' => 3, 'duration_nights' => 2, 'price_per_person' => '', 'min_guests' => 1, 'max_guests' => 10,
    'default_capacity' => 12, 'accent_color' => '#f0b429', 'sort_order' => 99, 'hero_image' => $images[0] ?? '',
    'is_active' => 1, 'page_url' => '',
];
// Form value: the remembered input after an error, else the saved value.
$val = function (string $key) use ($in, $defaults) {
    return old($in, $key, $defaults[$key] ?? '');
};
// Unchecked boxes aren't posted, so a remembered form without is_active means off.
$activeChecked = $in ? (($in['is_active'] ?? '') === '1') : (bool) $defaults['is_active'];

if (!$showForm) {
    $list = q("SELECT p.*,
                      (SELECT COUNT(*) FROM package_slots s WHERE s.package_id = p.id AND s.departure_date >= CURDATE()) AS upcoming_slots,
                      (SELECT MIN(s.departure_date) FROM package_slots s WHERE s.package_id = p.id AND s.departure_date >= CURDATE() AND s.status = 'open') AS next_departure,
                      (SELECT COUNT(*) FROM bookings b WHERE b.package_id = p.id) AS booking_count,
                      (SELECT COALESCE(SUM(b.total_amount),0) FROM bookings b WHERE b.package_id = p.id AND b.status IN ('confirmed','completed')) AS revenue
               FROM packages p ORDER BY p.sort_order, p.name")->fetchAll();
} else {
    $slots = [];
    $bookingCount = 0;
    if ($pkg) {
        $rows = q("SELECT s.*, p.duration_nights,
                          COALESCE(SUM(CASE WHEN b.status IN " . SEAT_HOLDING . " THEN b.guests END), 0) AS seats_booked,
                          COUNT(b.id) AS bookings_total
                   FROM package_slots s
                   JOIN packages p ON p.id = s.package_id
                   LEFT JOIN bookings b ON b.slot_id = s.id
                   WHERE s.package_id = ?
                   GROUP BY s.id ORDER BY s.departure_date", [$pkg['id']])->fetchAll();
        $minDate = min_bookable_date();
        foreach ($rows as $r) {
            $slots[] = decorate_slot($r, $minDate);
        }
        $bookingCount = (int) q('SELECT COUNT(*) FROM bookings WHERE package_id = ?', [$pkg['id']])->fetchColumn();
    }
}

director_page_start($showForm ? ($pkg ? 'Edit ' . $pkg['name'] : 'New Package') : 'Packages & Slots', 'packages', $user);

if (!$showForm): ?>
<div class="console-title">
  <div>
    <h1>Packages &amp; Slots</h1>
    <p class="muted">Prices, days and departure seats you set here are what customers see and book on the website.</p>
  </div>
  <a class="pill-btn pill-btn-gold" href="<?= e(url('director/packages.php?new=1')) ?>">+ New Package</a>
</div>
<div class="pkg-admin-grid">
  <?php foreach ($list as $p): ?>
  <article class="pkg-admin-card<?= $p['is_active'] ? '' : ' is-inactive' ?>" style="--accent: <?= e($p['accent_color']) ?>">
    <div class="pkg-admin-media">
      <img src="<?= e(url('assets/img/' . $p['hero_image'])) ?>" alt="" loading="lazy">
      <span class="badge <?= $p['is_active'] ? 'badge-open' : 'badge-closed' ?>"><?= $p['is_active'] ? 'Active' : 'Hidden' ?></span>
    </div>
    <div class="pkg-admin-body">
      <h2><?= nation_icon($p['slug']) ?> <?= e($p['name']) ?></h2>
      <p class="muted"><?= e($p['title']) ?></p>
      <dl class="mini-facts">
        <div><dt>Duration</dt><dd><?= e(duration_short((int) $p['duration_days'], (int) $p['duration_nights'])) ?></dd></div>
        <div><dt>Price</dt><dd><?= e(peso($p['price_per_person'])) ?></dd></div>
        <div><dt>Group</dt><dd><?= (int) $p['min_guests'] ?>&ndash;<?= (int) $p['max_guests'] ?></dd></div>
        <div><dt>Upcoming Dates</dt><dd><?= (int) $p['upcoming_slots'] ?></dd></div>
        <div><dt>Next Open</dt><dd><?= e($p['next_departure'] ? fmt_date($p['next_departure'], 'M j') : '—') ?></dd></div>
        <div><dt>Revenue</dt><dd><?= e(peso($p['revenue'])) ?></dd></div>
      </dl>
      <div class="pkg-admin-actions">
        <a class="pill-btn pill-btn-gold" href="<?= e(url('director/packages.php?edit=' . (int) $p['id'])) ?>">Edit Package</a>
        <a class="pill-btn pill-btn-cream" href="<?= e(url('director/packages.php?edit=' . (int) $p['id'] . '#slots')) ?>">Departures</a>
      </div>
    </div>
  </article>
  <?php endforeach; ?>
</div>

<?php else: ?>
<a class="back-link" href="<?= e(url('director/packages.php')) ?>">&larr; All Packages</a>
<div class="console-title">
  <div>
    <h1><?= $pkg ? e($pkg['name']) . ' Package' : 'New Package' ?></h1>
    <?php if ($pkg && $pkg['page_url']): ?><p class="muted"><a href="<?= e(url($pkg['page_url'])) ?>" target="_blank" rel="noopener">View Public Page &nearr;</a></p><?php endif; ?>
  </div>
</div>

<section class="panel">
  <div class="panel-head"><h2>Package Details</h2></div>
  <form method="post" action="<?= e(url('actions/director-package-save.php')) ?>" class="pkg-form" novalidate data-confirm="Changes appear on the website right away." data-confirm-title="Save This Package?" data-confirm-ok="Save Package" data-confirm-icon="save">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= e((string) $defaults['id']) ?>">
    <h3 class="form-section">Basics</h3>
    <div class="form-grid">
      <div class="field">
        <label for="pk-name">Package Name</label>
        <input class="pill-input" id="pk-name" name="name" required maxlength="60" value="<?= e($val('name')) ?>"<?= invalid_attr($err, 'name') ?>>
        <?= field_error($err, 'name') ?>
      </div>
      <div class="field">
        <label for="pk-slug">URL Key</label>
        <input class="pill-input" id="pk-slug" name="slug" required maxlength="40" pattern="[a-z0-9-]+" value="<?= e($val('slug')) ?>"<?= invalid_attr($err, 'slug') ?>>
        <p class="field-hint">Lowercase letters, numbers and hyphens, e.g. <code>liyue</code>.</p>
        <?= field_error($err, 'slug') ?>
      </div>
      <div class="field field-wide">
        <label for="pk-title">Subtitle</label>
        <input class="pill-input" id="pk-title" name="title" required maxlength="120" value="<?= e($val('title')) ?>"<?= invalid_attr($err, 'title') ?>>
        <?= field_error($err, 'title') ?>
      </div>
      <div class="field field-full">
        <label for="pk-tagline">Card Description <span class="muted">(shown on package cards)</span></label>
        <input class="pill-input" id="pk-tagline" name="tagline" required maxlength="160" value="<?= e($val('tagline')) ?>"<?= invalid_attr($err, 'tagline') ?>>
        <?= field_error($err, 'tagline') ?>
      </div>
      <div class="field field-full">
        <label for="pk-desc">Full Description <span class="muted">(shown under the title on the nation page)</span></label>
        <textarea class="pill-input" id="pk-desc" name="description" rows="3" maxlength="1000"<?= invalid_attr($err, 'description') ?>><?= e($val('description')) ?></textarea>
        <?= field_error($err, 'description') ?>
      </div>
    </div>
    <h3 class="form-section">Duration, Price &amp; Group Size</h3>
    <div class="form-grid form-grid-3">
      <div class="field">
        <label for="pk-days">Number of Days</label>
        <input class="pill-input" type="number" id="pk-days" name="duration_days" min="1" max="30" required value="<?= e($val('duration_days')) ?>"<?= invalid_attr($err, 'duration_days') ?>>
        <?= field_error($err, 'duration_days') ?>
      </div>
      <?php
      // Nights always follow days (days - 1, so a 1-day trip has 0 nights).
      $formDays = (string) $val('duration_days');
      $formNights = ctype_digit($formDays) && (int) $formDays >= 1 ? (int) $formDays - 1 : '';
      $savedNights = $pkg ? (int) $pkg['duration_nights'] : null;
      ?>
      <div class="field">
        <label for="pk-nights">Number of Nights</label>
        <input class="pill-input no-spin" type="number" id="pk-nights" name="duration_nights" min="0" max="29" readonly data-nights-from="pk-days" aria-describedby="pk-nights-hint" value="<?= e((string) $formNights) ?>">
        <p class="field-hint" id="pk-nights-hint">Calculated automatically: days minus 1.</p>
        <?php if ($savedNights !== null && $formNights !== '' && $savedNights !== $formNights): ?>
        <p class="field-hint">Currently saved as <?= $savedNights ?> night<?= $savedNights === 1 ? '' : 's' ?>; saving applies days minus 1.</p>
        <?php endif; ?>
      </div>
      <div class="field">
        <label for="pk-price">Price per Person (PHP)</label>
        <input class="pill-input no-spin" type="number" id="pk-price" name="price_per_person" min="1" max="1000000" step="0.01" required value="<?= e($val('price_per_person')) ?>"<?= invalid_attr($err, 'price_per_person') ?>>
        <?= field_error($err, 'price_per_person') ?>
      </div>
      <div class="field">
        <label for="pk-min">Minimum Guests per Booking</label>
        <input class="pill-input" type="number" id="pk-min" name="min_guests" min="1" max="50" required value="<?= e($val('min_guests')) ?>"<?= invalid_attr($err, 'min_guests') ?>>
        <?= field_error($err, 'min_guests') ?>
      </div>
      <div class="field">
        <label for="pk-max">Maximum Guests per Booking</label>
        <input class="pill-input" type="number" id="pk-max" name="max_guests" min="1" max="50" required value="<?= e($val('max_guests')) ?>"<?= invalid_attr($err, 'max_guests') ?>>
        <?= field_error($err, 'max_guests') ?>
      </div>
      <div class="field">
        <label for="pk-cap">Default Seats per Departure</label>
        <input class="pill-input" type="number" id="pk-cap" name="default_capacity" min="1" max="500" required value="<?= e($val('default_capacity')) ?>"<?= invalid_attr($err, 'default_capacity') ?>>
        <?= field_error($err, 'default_capacity') ?>
      </div>
    </div>
    <h3 class="form-section">Display on the Website</h3>
    <div class="form-grid form-grid-3">
      <div class="field">
        <label for="pk-img">Cover Image</label>
        <select class="pill-input" id="pk-img" name="hero_image"<?= invalid_attr($err, 'hero_image') ?>>
          <?php foreach ($images as $img): ?><option value="<?= e($img) ?>"<?= $val('hero_image') === $img ? ' selected' : '' ?>><?= e($img) ?></option><?php endforeach; ?>
        </select>
        <?= field_error($err, 'hero_image') ?>
      </div>
      <div class="field">
        <label for="pk-page">Nation Page</label>
        <select class="pill-input" id="pk-page" name="page_url"<?= invalid_attr($err, 'page_url') ?>>
          <option value="">None (catalog only)</option>
          <?php foreach ($pageChoices as $pc): ?><option value="<?= e($pc) ?>"<?= $val('page_url') === $pc ? ' selected' : '' ?>><?= e($pc) ?></option><?php endforeach; ?>
        </select>
        <?= field_error($err, 'page_url') ?>
      </div>
      <div class="field">
        <label for="pk-color">Accent Colour</label>
        <input class="pill-input color-input" type="color" id="pk-color" name="accent_color" value="<?= e($val('accent_color')) ?>"<?= invalid_attr($err, 'accent_color') ?>>
        <?= field_error($err, 'accent_color') ?>
      </div>
      <div class="field">
        <label for="pk-sort">Display Order</label>
        <input class="pill-input" type="number" id="pk-sort" name="sort_order" min="0" max="999" required value="<?= e($val('sort_order')) ?>"<?= invalid_attr($err, 'sort_order') ?>>
        <?= field_error($err, 'sort_order') ?>
      </div>
      <div class="field field-wide field-check">
        <label class="check-card"><input type="checkbox" name="is_active" value="1"<?= $activeChecked ? ' checked' : '' ?>>
          <span><strong>Active</strong><small>Shown on the website and open for booking</small></span></label>
      </div>
    </div>
    <div class="form-actions">
      <button type="submit" class="pill-btn pill-btn-gold"><?= $pkg ? 'Save Package' : 'Create Package' ?></button>
      <a class="link-btn" href="<?= e(url('director/packages.php')) ?>">Cancel</a>
    </div>
  </form>
</section>

<?php if ($pkg): ?>
<section class="panel" id="slots">
  <div class="panel-head">
    <h2>Departure Slots</h2>
    <span class="muted"><?= e(duration_label((int) $pkg['duration_days'], (int) $pkg['duration_nights'])) ?> &middot; bookings close <?= PAYMENT_DAYS_BEFORE_TRIP + 1 ?> days before departure</span>
  </div>

  <form method="post" action="<?= e(url('actions/director-slot-save.php')) ?>" class="slot-add" data-confirm="Customers can book this date once it is open." data-confirm-title="Add This Departure?" data-confirm-ok="Add Departure" data-confirm-tone="success">
    <?= csrf_field() ?>
    <input type="hidden" name="package_id" value="<?= (int) $pkg['id'] ?>">
    <div class="field">
      <label for="ns-date">Departure Date</label>
      <input class="pill-input" type="date" id="ns-date" name="departure_date" required min="<?= e(date('Y-m-d', strtotime('+1 day'))) ?>" max="<?= e(date('Y-m-d', strtotime('+3 years'))) ?>">
    </div>
    <div class="field">
      <label for="ns-cap">Seats</label>
      <input class="pill-input" type="number" id="ns-cap" name="capacity" min="1" max="500" required value="<?= (int) $pkg['default_capacity'] ?>">
    </div>
    <div class="field">
      <label for="ns-status">Status</label>
      <select class="pill-input" id="ns-status" name="status"><option value="open">Open</option><option value="closed">Closed</option></select>
    </div>
    <div class="field">
      <label for="ns-notes">Note <span class="muted">(optional)</span></label>
      <input class="pill-input" id="ns-notes" name="notes" maxlength="160" placeholder="e.g. Lantern Rite special">
    </div>
    <button type="submit" class="pill-btn pill-btn-gold">+ Add Departure</button>
  </form>

  <?php if (!$slots): ?>
  <div class="empty-state"><p>No departures yet. Customers can’t book this package until you add one.</p></div>
  <?php else: ?>
  <div class="table-scroll">
    <table class="data-table slot-table">
      <thead>
        <tr><th>Departure</th><th>Return</th><th>Seats</th><th>Booked</th><th>Availability</th><th>Status</th><th>Note</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php foreach ($slots as $s):
            $sid = (int) $s['id'];
            $past = $s['departure_date'] < date('Y-m-d');
            $locked = (int) $s['bookings_total'] > 0;
            $fid = 'slot-' . $sid; ?>
        <tr class="<?= $past ? 'row-past' : '' ?>">
          <?php if ($past): ?>
          <td><?= e(fmt_date($s['departure_date'])) ?></td>
          <td><?= e(fmt_date($s['return_date'])) ?></td>
          <td><?= (int) $s['capacity'] ?></td>
          <td><?= $s['seats_booked'] ?></td>
          <td><span class="muted">Departed</span></td>
          <td><?= status_badge($s['status']) ?></td>
          <td><?= e($s['notes'] ?: '—') ?></td>
          <td></td>
          <?php else: ?>
          <td>
            <label class="sr-only" for="<?= $fid ?>-date">Departure Date</label>
            <input form="<?= $fid ?>" class="cell-input" type="date" id="<?= $fid ?>-date" name="departure_date" value="<?= e($s['departure_date']) ?>"<?= $locked ? ' readonly title="Has bookings — date can’t move"' : '' ?>>
          </td>
          <td><?= e(fmt_date($s['return_date'], 'M j')) ?></td>
          <td>
            <label class="sr-only" for="<?= $fid ?>-cap">Seats</label>
            <input form="<?= $fid ?>" class="cell-input cell-num" type="number" id="<?= $fid ?>-cap" name="capacity" min="<?= max(1, $s['seats_booked']) ?>" max="500" value="<?= (int) $s['capacity'] ?>">
          </td>
          <td><?= $s['seats_booked'] ?></td>
          <td><span class="slot-chip slot-<?= e($s['state']) ?>"><?= e(slot_state_label($s)) ?></span></td>
          <td>
            <label class="sr-only" for="<?= $fid ?>-status">Status</label>
            <select form="<?= $fid ?>" class="cell-input" id="<?= $fid ?>-status" name="status">
              <option value="open"<?= $s['status'] === 'open' ? ' selected' : '' ?>>Open</option>
              <option value="closed"<?= $s['status'] === 'closed' ? ' selected' : '' ?>>Closed</option>
            </select>
          </td>
          <td>
            <label class="sr-only" for="<?= $fid ?>-notes">Note</label>
            <input form="<?= $fid ?>" class="cell-input" id="<?= $fid ?>-notes" name="notes" maxlength="160" value="<?= e((string) $s['notes']) ?>">
          </td>
          <td class="cell-actions">
            <form id="<?= $fid ?>" method="post" action="<?= e(url('actions/director-slot-save.php')) ?>" data-confirm="Seats, status and note will update on the website." data-confirm-title="Save the <?= e(fmt_date($s['departure_date'])) ?> Departure?" data-confirm-ok="Save" data-confirm-icon="save">
              <?= csrf_field() ?>
              <input type="hidden" name="package_id" value="<?= (int) $pkg['id'] ?>">
              <input type="hidden" name="id" value="<?= $sid ?>">
              <button type="submit" class="mini-btn">Save</button>
            </form>
            <?php if (!$locked): ?>
            <form method="post" action="<?= e(url('actions/director-slot-delete.php')) ?>" data-confirm="This date will disappear from the website." data-confirm-title="Delete the <?= e(fmt_date($s['departure_date'])) ?> Departure?" data-confirm-ok="Delete" data-confirm-tone="danger">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= $sid ?>">
              <button type="submit" class="mini-btn mini-btn-danger">Delete</button>
            </form>
            <?php endif; ?>
          </td>
          <?php endif; ?>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</section>

<section class="panel danger-zone">
  <div class="panel-head"><h2>Delete Package</h2></div>
  <?php if ($bookingCount > 0): ?>
  <p class="muted">This package has <?= $bookingCount ?> booking(s), so it can’t be deleted. Untick <em>Active</em> above to hide it from the website instead.</p>
  <?php else: ?>
  <form method="post" action="<?= e(url('actions/director-package-delete.php')) ?>" data-confirm="All its departures will be deleted too. This can’t be undone." data-confirm-title="Delete the <?= e($pkg['name']) ?> Package?" data-confirm-ok="Delete Package" data-confirm-tone="danger">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $pkg['id'] ?>">
    <p class="muted">No bookings yet, so this package and its departures can be removed permanently.</p>
    <button type="submit" class="pill-btn btn-danger-outline">Delete Package</button>
  </form>
  <?php endif; ?>
</section>
<?php endif; ?>
<?php endif; ?>
<?php director_page_end();
