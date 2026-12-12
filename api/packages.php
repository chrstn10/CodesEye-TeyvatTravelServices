<?php
/**
 * API: active packages with upcoming departures, seats left and add-ons (GET).
 *
 * Read-only. The booking form calls it each time it opens, so availability
 * is always current.
 */
$PH_ROOT = '../';
require __DIR__ . '/../includes/bootstrap.php';

require_get();

json_response([
    'ok'       => true,
    'packages' => packages_for_js(),
    'addons'   => addons_for_js(),
]);
