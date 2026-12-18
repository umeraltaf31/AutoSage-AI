<?php
/** Creates the first admin. Stops working as soon as one exists. */
require __DIR__ . '/inc/boot.php';
if (row("SELECT id FROM users WHERE role = 'admin'")) not_found();
$er = [];
if (is_post()) {
    check_csrf();
    $email = strtolower(post('email')); $pass = is_string($_POST['pass'] ?? null) ? $_POST['pass'] : '';
    if (!hash_equals(SETUP_KEY, post('key'))) { sleep(1); $er['key'] = 'That key is wrong. Copy SETUP_KEY from inc/config.php.'; }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $er['email'] = 'Enter a full email address.';
    elseif (row('SELECT id FROM users WHERE email = ?', [$email])) $er['email'] = 'This email already has an account. Use another one.';
    if (strlen($pass) < 10 || strlen($pass) > 72) $er['pass'] = 'Use 10 to 72 characters.';
    if (!$er) { login_as(insert('users', ['name' => 'Admin', 'email' => $email, 'pass' => password_hash($pass, PASSWORD_DEFAULT), 'role' => 'admin', 'created' => now()])); go('admin.php'); }
}
page_top('Set up admin');
?>
<div class="wrap narrow"><h1>Set up the admin account</h1>
<form method="post" class="stack" novalidate><?= csrf_field() ?>
  <label>Setup key<input name="key" autocomplete="off" value="<?= e(post('key')) ?>"><small>SETUP_KEY in inc/config.php</small><?= err($er, 'key') ?></label>
  <label>Admin email<input type="email" name="email" autocomplete="email" value="<?= e(post('email')) ?>"><?= err($er, 'email') ?></label>
  <label>Password<input type="password" name="pass" autocomplete="new-password"><small>At least 10 characters</small><?= err($er, 'pass') ?></label>
  <button class="btn big">Create admin</button>
</form></div>
<?php page_bottom();
