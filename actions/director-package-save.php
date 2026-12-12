<?php
/**
 * Action: Director creates a package (no id) or updates one.
 *
 * POST only, CSRF-protected, Director only. Changes appear on the website
 * immediately: home cards, nation page, catalog and booking form.
 */
$PH_ROOT = '../';
require __DIR__ . '/../includes/bootstrap.php';

// Guards: POST only, valid CSRF token, Director only.
require_post();
verify_csrf();
require_director();

// Editing: the package must exist.
$id = input($_POST, 'id');
$existing = null;
if ($id !== '') {
    $existing = ctype_digit($id) ? package_by_id((int) $id) : null;
    if (!$existing) {
        flash('error', 'That package could not be found.');
        redirect('director/packages.php');
    }
}

// Validate every field.
$f = new Fields();
$name    = $f->add('name', v_required_text(input($_POST, 'name'), 'package name', 60, 2));
$slug    = $f->add('slug', v_slug(input($_POST, 'slug')));
$title   = $f->add('title', v_required_text(input($_POST, 'title'), 'subtitle', 120, 3));
$tagline = $f->add('tagline', v_required_text(input($_POST, 'tagline'), 'card description', 160, 3));
$desc    = $f->add('description', v_optional_text(input($_POST, 'description'), 'description', 1000));
$days    = $f->add('duration_days', v_int(input($_POST, 'duration_days'), 'number of days', 1, 30));
$nights  = $f->add('duration_nights', v_int(input($_POST, 'duration_nights'), 'number of nights', 0, 30));
$price   = $f->add('price_per_person', v_money(input($_POST, 'price_per_person'), 'price per person', 1, 1000000));
$min     = $f->add('min_guests', v_int(input($_POST, 'min_guests'), 'minimum guests', 1, 50));
$max     = $f->add('max_guests', v_int(input($_POST, 'max_guests'), 'maximum guests', 1, 50));
$cap     = $f->add('default_capacity', v_int(input($_POST, 'default_capacity'), 'default seats per departure', 1, 500));
$color   = $f->add('accent_color', v_hex_color(input($_POST, 'accent_color')));
$sort    = $f->add('sort_order', v_int(input($_POST, 'sort_order'), 'display order', 0, 999));
$image   = $f->add('hero_image', v_enum(input($_POST, 'hero_image'), hero_image_choices(), 'cover image'));
$active  = input($_POST, 'is_active') === '1' ? 1 : 0;

// The nation page must be one of the existing page files.
$pageChoices = ['mondstadt.php', 'liyue.php', 'inazuma.php', 'sumeru.php', 'fontaine.php', 'natlan.php', 'snezhnaya.php'];
$page = $f->add('page_url', v_enum(input($_POST, 'page_url'), $pageChoices, 'nation page', false));

// Cross-field rules, and unique URL key and nation page.
if (is_int($days) && is_int($nights) && $nights > $days) {
    $f->error('duration_nights', 'Nights cannot be more than days.');
}
if (is_int($min) && is_int($max) && $max < $min) {
    $f->error('max_guests', 'Maximum guests must be at least the minimum.');
}
if (!isset($f->errors['slug'])) {
    $dupe = q('SELECT id FROM packages WHERE slug = ? AND id <> ?', [$slug, $existing ? $existing['id'] : 0])->fetchColumn();
    if ($dupe) {
        $f->error('slug', 'Another package already uses this URL key.');
    }
}
if (!isset($f->errors['page_url']) && $page !== null) {
    $dupe = q('SELECT name FROM packages WHERE page_url = ? AND id <> ?', [$page, $existing ? $existing['id'] : 0])->fetchColumn();
    if ($dupe) {
        $f->error('page_url', 'That nation page is already linked to the ' . $dupe . ' package.');
    }
}

// On errors, return to the form with the input and messages kept.
$formPage = 'director/packages.php?' . ($existing ? 'edit=' . (int) $existing['id'] : 'new=1');
if (!$f->ok()) {
    remember_form('package', $_POST, $f->errors);
    flash('error', 'Please check the highlighted fields.');
    redirect($formPage);
}

// Save: update the existing package, or create a new one.
$values = [$slug, $name, $title, $tagline, $desc, $days, $nights, $price, $min, $max, $cap, $image, $color, $page, $active, $sort];
if ($existing) {
    q('UPDATE packages SET slug = ?, name = ?, title = ?, tagline = ?, description = ?, duration_days = ?, duration_nights = ?,
              price_per_person = ?, min_guests = ?, max_guests = ?, default_capacity = ?, hero_image = ?, accent_color = ?,
              page_url = ?, is_active = ?, sort_order = ? WHERE id = ?', array_merge($values, [$existing['id']]));
    flash('success', $name . ' package saved. The website now shows the new details.');
    redirect('director/packages.php?edit=' . (int) $existing['id']);
}

q('INSERT INTO packages (slug, name, title, tagline, description, duration_days, duration_nights, price_per_person, min_guests,
                         max_guests, default_capacity, hero_image, accent_color, page_url, is_active, sort_order)
   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', $values);
$newId = (int) db()->lastInsertId();
flash('success', $name . ' package created. Add departure dates below so customers can book it.');
redirect('director/packages.php?edit=' . $newId . '#slots');
