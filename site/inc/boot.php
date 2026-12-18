<?php
require __DIR__ . '/config.php';
require __DIR__ . '/faults.php';
require __DIR__ . '/model.php';
require __DIR__ . '/db.php';
require __DIR__ . '/service.php';
require __DIR__ . '/diagnose.php';
require __DIR__ . '/layout.php';

date_default_timezone_set(TIMEZONE);
ini_set('display_errors', '0');

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
define('IS_HTTPS', $https);
if (PHP_SAPI !== 'cli') {
    session_name('autosage');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: same-origin');
}

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function post($k, $d = '') { $v = $_POST[$k] ?? $d; return is_string($v) ? trim($v) : $d; }
function query($k, $d = '') { $v = $_GET[$k] ?? $d; return is_string($v) ? trim($v) : $d; }
function is_post() { return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'; }
function clip($s, $n) { return preg_match('~^.{0,' . (int)$n . '}~us', $s, $m) ? $m[0] : ''; }
function go($url) { header('Location: ' . $url); exit; }
function flash($msg = null) {
    if ($msg !== null) { $_SESSION['flash'] = $msg; return null; }
    $m = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $m;
}
function csrf() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function csrf_field() { return '<input type="hidden" name="csrf" value="' . csrf() . '">'; }
function check_csrf() {
    if (!hash_equals(csrf(), post('csrf'))) {
        flash('That page had expired. Please try again.');
        go(basename($_SERVER['SCRIPT_NAME']) . (empty($_SERVER['QUERY_STRING']) ? '' : '?' . $_SERVER['QUERY_STRING']));
    }
}
function user() {
    static $u = false;
    if ($u === false) $u = empty($_SESSION['uid']) ? null : row('SELECT * FROM users WHERE id = ?', [$_SESSION['uid']]);
    return $u;
}
/** Only ever a page of this site, never an outside address. */
function safe_next($n) { return preg_match('~^[a-z]+\.php(\?[A-Za-z0-9_=&%-]*)?$~', $n) ? $n : 'dashboard.php'; }
function need_user() {
    if (!user()) {
        $here = basename($_SERVER['SCRIPT_NAME']) . (empty($_SERVER['QUERY_STRING']) ? '' : '?' . $_SERVER['QUERY_STRING']);
        flash('Log in or create an account to continue.');
        go('login.php?next=' . rawurlencode($here));
    }
    return user();
}
function need_admin() { $u = need_user(); if ($u['role'] !== 'admin') not_found(); return $u; }
function not_found() {
    http_response_code(404);
    page_top('Page not found');
    echo '<div class="wrap narrow"><h1>We can’t find that page</h1><p>It may have been removed, or it belongs to another account.</p><p><a class="btn" href="index.php">Go to diagnosis</a></p></div>';
    page_bottom(); exit;
}
function login_as($id) {
    session_regenerate_id(true);
    $_SESSION['uid'] = (int)$id;
    // Keep diagnoses this visitor made before logging in.
    foreach ($_SESSION['guest_dx'] ?? [] as $d) run('UPDATE diagnoses SET user_id = ? WHERE id = ? AND user_id IS NULL', [$id, $d]);
    unset($_SESSION['guest_dx']);
}
function is_date($d) { $t = DateTime::createFromFormat('!Y-m-d', $d); return $t && $t->format('Y-m-d') === $d; }
function nice_date($d) { return $d ? date('j M Y', strtotime($d)) : ''; }
function money($n) { return CURRENCY . ' ' . number_format($n); }
function km($n) { return number_format($n) . ' km'; }
function my_vehicle($id) { $u = user(); return $u ? row('SELECT * FROM vehicles WHERE id = ? AND user_id = ?', [(int)$id, $u['id']]) : null; }
