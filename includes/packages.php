<?php
/**
 * Package and departure queries.
 *
 * Shared by the public pages, the booking form and both portals. Seats are
 * counted from pending and confirmed bookings, so cancelling a booking
 * releases its seats automatically.
 */
defined('PH_APP') or exit('No direct access.');

// Booking statuses that hold seats on a departure (used inside SQL).
const SEAT_HOLDING = "('pending','confirmed')";

/** All packages in display order (active ones only by default). */
function all_packages(bool $activeOnly = true): array
{
    $sql = 'SELECT * FROM packages' . ($activeOnly ? ' WHERE is_active = 1' : '') . ' ORDER BY sort_order, name';
    return q($sql)->fetchAll();
}

/** One package by its URL key, or null. */
function package_by_slug(string $slug): ?array
{
    $row = q('SELECT * FROM packages WHERE slug = ?', [$slug])->fetch();
    return $row ?: null;
}

/** One package by ID, or null. */
function package_by_id(int $id): ?array
{
    $row = q('SELECT * FROM packages WHERE id = ?', [$id])->fetch();
    return $row ?: null;
}

/**
 * Package for a nation page. If the Director deleted it, returns a
 * placeholder so the page still renders, with booking turned off.
 */
function page_package(string $slug): array
{
    $p = package_by_slug($slug);
    if ($p) {
        $p['missing'] = false;
        return $p;
    }
    return [
        'missing' => true, 'is_active' => 0, 'slug' => $slug, 'name' => ucfirst($slug), 'id' => 0,
        'duration_days' => 0, 'duration_nights' => 0, 'price_per_person' => 0, 'min_guests' => 1, 'max_guests' => 1,
    ];
}

/** "4 Days, 3 Nights" for a package row. */
function pkg_duration(array $p): string
{
    return duration_label((int) $p['duration_days'], (int) $p['duration_nights']);
}

/** "4 Days / 3 Nights" for a package row. */
function pkg_duration_slash(array $p): string
{
    return str_replace(', ', ' / ', pkg_duration($p));
}

/** True when the package exists and is active (open for booking). */
function pkg_bookable(array $p): bool
{
    return empty($p['missing']) && (int) $p['is_active'] === 1;
}

/** Earliest departure date that can still be booked (payment must fall due before the trip). */
function min_bookable_date(): string
{
    return date('Y-m-d', strtotime('+' . (PAYMENT_DAYS_BEFORE_TRIP + 1) . ' days'));
}

/**
 * Departures from today onwards, with seats booked and seats left.
 * Pass a package ID for one package. With $bookableOnly, returns only
 * open, not-full departures that are far enough ahead to book.
 */
function upcoming_slots(?int $packageId = null, bool $bookableOnly = false, ?int $limit = null): array
{
    $sql = 'SELECT s.*, p.name AS package_name, p.slug, p.duration_nights,
                   COALESCE(SUM(CASE WHEN b.status IN ' . SEAT_HOLDING . ' THEN b.guests END), 0) AS seats_booked
            FROM package_slots s
            JOIN packages p ON p.id = s.package_id
            LEFT JOIN bookings b ON b.slot_id = s.id
            WHERE s.departure_date >= CURDATE()';
    $params = [];
    if ($packageId !== null) {
        $sql .= ' AND s.package_id = ?';
        $params[] = $packageId;
    }
    $sql .= ' GROUP BY s.id ORDER BY s.departure_date';
    $rows = q($sql, $params)->fetchAll();

    $minDate = min_bookable_date();
    $out = [];
    foreach ($rows as $r) {
        $r = decorate_slot($r, $minDate);
        if ($bookableOnly && !$r['bookable']) {
            continue;
        }
        $out[] = $r;
        if ($limit !== null && count($out) >= $limit) {
            break;
        }
    }
    return $out;
}

/** Adds seats left, the return date and an availability state to a departure row. */
function decorate_slot(array $r, ?string $minDate = null): array
{
    $minDate = $minDate ?? min_bookable_date();
    $r['seats_booked'] = (int) $r['seats_booked'];
    $r['seats_left'] = max(0, (int) $r['capacity'] - $r['seats_booked']);
    $r['return_date'] = date('Y-m-d', strtotime($r['departure_date'] . ' +' . (int) $r['duration_nights'] . ' days'));
    if ($r['status'] === 'closed') {
        $r['state'] = 'closed';
    } elseif ($r['seats_left'] === 0) {
        $r['state'] = 'soldout';
    } elseif ($r['departure_date'] < $minDate) {
        $r['state'] = 'cutoff';
    } elseif ($r['seats_left'] <= 4) {
        $r['state'] = 'few';
    } else {
        $r['state'] = 'open';
    }
    $r['bookable'] = in_array($r['state'], ['open', 'few'], true);
    return $r;
}

/** Readable availability, e.g. "Only 3 seats left" or "Sold Out". */
function slot_state_label(array $slot): string
{
    switch ($slot['state']) {
        case 'closed':  return 'Closed';
        case 'soldout': return 'Sold Out';
        case 'cutoff':  return 'Booking Closed';
        case 'few':     return 'Only ' . $slot['seats_left'] . ' seat' . ($slot['seats_left'] === 1 ? '' : 's') . ' left';
        default:        return $slot['seats_left'] . ' seats left';
    }
}

/** Packages and departures as plain data for the booking and inquiry forms (window.PH_PACKAGES). */
function packages_for_js(): array
{
    $slotsByPkg = [];
    foreach (upcoming_slots(null, false) as $s) {
        if ($s['state'] === 'closed') {
            continue;
        }
        $slotsByPkg[(int) $s['package_id']][] = [
            'id'         => (int) $s['id'],
            'date'       => $s['departure_date'],
            'label'      => fmt_date($s['departure_date'], 'D, M j, Y'),
            'returnDate' => $s['return_date'],
            'returnLabel'=> fmt_date($s['return_date'], 'D, M j, Y'),
            'seatsLeft'  => $s['seats_left'],
            'state'      => $s['state'],
            'bookable'   => $s['bookable'],
        ];
    }
    $out = [];
    foreach (all_packages(true) as $p) {
        $out[] = [
            'slug'      => $p['slug'],
            'name'      => $p['name'],
            'label'     => $p['name'] . ' Package',
            'duration'  => pkg_duration($p),
            'days'      => (int) $p['duration_days'],
            'nights'    => (int) $p['duration_nights'],
            'price'     => (float) $p['price_per_person'],
            'minGuests' => (int) $p['min_guests'],
            'maxGuests' => (int) $p['max_guests'],
            'image'     => 'assets/img/' . $p['hero_image'],
            'slots'     => $slotsByPkg[(int) $p['id']] ?? [],
        ];
    }
    return $out;
}

/** Active add-ons as plain data for the booking form (window.PH_ADDONS). */
function addons_for_js(): array
{
    $out = [];
    foreach (q('SELECT id, name, description, price, pricing FROM addons WHERE is_active = 1 ORDER BY id')->fetchAll() as $a) {
        $out[] = [
            'id' => (int) $a['id'], 'name' => $a['name'], 'description' => $a['description'],
            'price' => (float) $a['price'], 'perPerson' => $a['pricing'] === 'per_person',
        ];
    }
    return $out;
}

/** Cover images the Director can choose from (assets/img/*-hero.*). */
function hero_image_choices(): array
{
    $files = glob(__DIR__ . '/../assets/img/*-hero.*') ?: [];
    $out = array_values(array_filter(array_map('basename', $files), function ($f) {
        return (bool) preg_match('/^[a-z0-9-]+-hero\.(png|jpe?g|webp)$/', $f);
    }));
    sort($out);
    return $out;
}
