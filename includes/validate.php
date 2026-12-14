<?php
/**
 * Server-side validation.
 *
 * Every value from a form or request passes through one of these checks
 * before it reaches the database or the session. Each validator takes the
 * raw input and returns [cleanValue, errorMessageOrNull]. Browser checks
 * are only a convenience; these are the ones that count.
 */
defined('PH_APP') or exit('No direct access.');

/** Reads a GET/POST value as a trimmed string. Arrays are rejected (treated as empty). */
function input(array $source, string $key): string
{
    $v = $source[$key] ?? '';
    return is_string($v) ? trim($v) : '';
}

/** Required text between $min and $max characters. */
function v_required_text(string $v, string $label, int $max, int $min = 1): array
{
    $len = mb_strlen($v);
    if ($len === 0 && $min > 0) {
        return [$v, "Please enter your $label."];
    }
    if ($len < $min) {
        return [$v, ucfirst($label) . " must be at least $min characters."];
    }
    if ($len > $max) {
        return [$v, ucfirst($label) . " must be $max characters or fewer."];
    }
    return [$v, null];
}

/** Optional text up to $max characters; empty becomes null. */
function v_optional_text(string $v, string $label, int $max): array
{
    if ($v === '') {
        return [null, null];
    }
    if (mb_strlen($v) > $max) {
        return [$v, ucfirst($label) . " must be $max characters or fewer."];
    }
    return [$v, null];
}

/** A person's name: letters (any language), spaces, apostrophes, hyphens and periods. */
function v_name(string $v, string $label): array
{
    [$v, $err] = v_required_text($v, $label, 60);
    if ($err) {
        return [$v, $err];
    }
    if (!preg_match("/^[\p{L}][\p{L}\p{M} .'\-]*$/u", $v)) {
        return [$v, ucfirst($label) . ' can only contain letters, spaces, apostrophes, hyphens and periods.'];
    }
    return [$v, null];
}

/** A valid email address, stored in lowercase. */
function v_email(string $v): array
{
    $v = mb_strtolower($v);
    if ($v === '') {
        return [$v, 'Please enter your email address.'];
    }
    if (mb_strlen($v) > 120 || !filter_var($v, FILTER_VALIDATE_EMAIL)) {
        return [$v, 'Please enter a valid email address, like example@email.com.'];
    }
    return [$v, null];
}

/** Converts a Philippine mobile number in any common format to 09XXXXXXXXX, or null if invalid. */
function normalize_phone(string $v): ?string
{
    $d = preg_replace('/[\s\-().]/', '', $v);
    if (preg_match('/^(?:\+?63|0)?(9\d{9})$/', $d, $m)) {
        return '0' . $m[1];
    }
    return null;
}

/** A Philippine mobile number (required unless $required is false). */
function v_phone(string $v, bool $required = true): array
{
    if ($v === '' || preg_match('/^\(\+63\)\s*9?$/', $v)) {
        return [null, $required ? 'Please enter your mobile number.' : null];
    }
    $n = normalize_phone($v);
    if ($n === null) {
        return [$v, 'Please enter a valid Philippine mobile number, like +63 912 345 6789.'];
    }
    return [$n, null];
}

/** Password rules: 8–72 characters (bcrypt's limit) with at least one letter and one number. */
function v_password(string $v): array
{
    if ($v === '') {
        return [$v, 'Please enter a password.'];
    }
    if (strlen($v) < 8) {
        return [$v, 'Password must be at least 8 characters.'];
    }
    if (strlen($v) > 72) {
        return [$v, 'Password must be 72 characters or fewer.'];
    }
    if (!preg_match('/[A-Za-z]/', $v) || !preg_match('/\d/', $v)) {
        return [$v, 'Password must include at least one letter and one number.'];
    }
    return [$v, null];
}

/** A whole number between $min and $max. */
function v_int(string $v, string $label, int $min, int $max, bool $required = true): array
{
    if ($v === '') {
        return [null, $required ? "Please enter the $label." : null];
    }
    if (!preg_match('/^-?\d+$/', $v)) {
        return [$v, ucfirst($label) . ' must be a whole number.'];
    }
    $n = (int) $v;
    if ($n < $min || $n > $max) {
        return [$n, ucfirst($label) . " must be between $min and $max."];
    }
    return [$n, null];
}

/** An amount of money between $min and $max, at most two decimals (commas allowed). */
function v_money(string $v, string $label, float $min, float $max, bool $required = true): array
{
    $v = str_replace(',', '', $v);
    if ($v === '') {
        return [null, $required ? "Please enter the $label." : null];
    }
    if (!preg_match('/^\d+(\.\d{1,2})?$/', $v)) {
        return [$v, ucfirst($label) . ' must be an amount like 15000 or 15000.50.'];
    }
    $n = (float) $v;
    if ($n < $min || $n > $max) {
        return [$n, ucfirst($label) . ' must be between ' . number_format($min, 2) . ' and ' . number_format($max, 2) . '.'];
    }
    return [round($n, 2), null];
}

/** A real calendar date in YYYY-MM-DD format (what date inputs send). */
function v_date(string $v, string $label, bool $required = true): array
{
    if ($v === '') {
        return [null, $required ? "Please enter the $label." : null];
    }
    $d = DateTime::createFromFormat('!Y-m-d', $v);
    if (!$d || $d->format('Y-m-d') !== $v) {
        return [$v, ucfirst($label) . ' must be a real date.'];
    }
    return [$v, null];
}

/** The value must be one of the allowed options. */
function v_enum(string $v, array $allowed, string $label, bool $required = true): array
{
    if ($v === '') {
        return [null, $required ? "Please choose a $label." : null];
    }
    if (!in_array($v, $allowed, true)) {
        return [$v, 'Please choose a valid ' . $label . '.'];
    }
    return [$v, null];
}

/** A URL key: lowercase letters, numbers and single hyphens. */
function v_slug(string $v): array
{
    $v = mb_strtolower($v);
    if ($v === '') {
        return [$v, 'Please enter a URL key.'];
    }
    if (!preg_match('/^[a-z][a-z0-9-]{1,38}$/', $v)) {
        return [$v, 'URL key: 2–39 lowercase letters, numbers or hyphens, starting with a letter.'];
    }
    return [$v, null];
}

/** A colour in #RRGGBB format. */
function v_hex_color(string $v): array
{
    if (!preg_match('/^#[0-9a-fA-F]{6}$/', $v)) {
        return [$v, 'Color must look like #a4302a.'];
    }
    return [strtolower($v), null];
}

const PASSENGER_GENDERS = ['female', 'male', 'other', 'prefer_not'];

/**
 * Validates one passenger record (customer and Director forms).
 * Names are required; the other fields are optional but must be valid
 * when filled in. Returns [values, errors].
 */
function validate_passenger(array $row, string $prefix = ''): array
{
    $f = new Fields();
    $f->add('first_name', v_name(input($row, 'first_name'), $prefix . 'first name'));
    $f->add('last_name', v_name(input($row, 'last_name'), $prefix . 'last name'));
    [$birth, $err] = v_date(input($row, 'birthdate'), $prefix . 'birthdate', false);
    if (!$err && $birth !== null && ($birth > date('Y-m-d') || $birth < '1900-01-01')) {
        $err = ucfirst($prefix . 'birthdate') . ' must be between 1900 and today.';
    }
    $f->add('birthdate', [$birth, $err]);
    $f->add('gender', v_enum(input($row, 'gender'), PASSENGER_GENDERS, 'gender', false));
    $nat = input($row, 'nationality');
    [$nat, $err] = v_optional_text($nat, $prefix . 'nationality', 60);
    if (!$err && $nat !== null && !preg_match("/^[\p{L} .'\-]+$/u", $nat)) {
        $err = ucfirst($prefix . 'nationality') . ' can only contain letters, spaces and hyphens.';
    }
    $f->add('nationality', [$nat, $err]);
    $idNo = mb_strtoupper(input($row, 'id_number'));
    [$idNo, $err] = v_optional_text($idNo, $prefix . 'ID number', 40);
    if (!$err && $idNo !== null && !preg_match('/^[A-Z0-9\-]{4,40}$/', $idNo)) {
        $err = ucfirst($prefix . 'ID number') . ': 4–40 letters, numbers or hyphens.';
    }
    $f->add('id_number', [$idNo, $err]);
    $f->add('special_needs', v_optional_text(input($row, 'special_needs'), $prefix . 'special needs', 200));
    return [$f->values, $f->errors];
}

/** Readable label for a stored gender value. */
function gender_label(?string $g): string
{
    $map = ['female' => 'Female', 'male' => 'Male', 'other' => 'Other', 'prefer_not' => 'Prefer Not to Say'];
    return $map[$g] ?? '—';
}

/**
 * Collects validated values and their errors for one form.
 * Usage: $f = new Fields(); $name = $f->add('firstName', v_name(...));
 */
class Fields
{
    public $errors = [];
    public $values = [];

    /** Stores a validator's error (if any) under $key and returns the clean value. */
    public function add(string $key, array $result)
    {
        [$value, $error] = $result;
        $this->values[$key] = $value;
        if ($error !== null) {
            $this->errors[$key] = $error;
        }
        return $value;
    }

    /** Adds a custom error, e.g. for rules that compare two fields. */
    public function error(string $key, string $message): void
    {
        $this->errors[$key] = $message;
    }

    /** True when no field has an error. */
    public function ok(): bool
    {
        return !$this->errors;
    }
}
