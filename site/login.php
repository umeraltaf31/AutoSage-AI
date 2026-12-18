<?php
require __DIR__ . '/inc/boot.php';
$next = safe_next(query('next', 'dashboard.php')); if (user()) go($next);
$er = [];
if (is_post()) {
    check_csrf();
    $email = strtolower(post('email')); $pass = is_string($_POST['pass'] ?? null) ? $_POST['pass'] : '';
    $who = hash('sha256', $email . '|' . ($_SERVER['REMOTE_ADDR'] ?? ''));
    run('DELETE FROM login_attempts WHERE at_time < ?', [time() - 900]);
    if (val('SELECT COUNT(*) FROM login_attempts WHERE who = ?', [$who]) >= 8) $er['pass'] = 'Too many attempts. Wait 15 minutes, then try again.';
    else {
        $r = row('SELECT * FROM users WHERE email = ?', [$email]);
        if ($r && password_verify($pass, $r['pass'])) { run('DELETE FROM login_attempts WHERE who = ?', [$who]); login_as($r['id']); go($next); }
        insert('login_attempts', ['who' => $who, 'at_time' => time()]);
        $er['pass'] = 'That email and password don’t match. Check both and try again.';
    }
}
page_top('Log in');
?>
<div class="wrap narrow"><h1>Log in</h1>
<form method="post" class="stack" novalidate><?= csrf_field() ?>
  <label>Email<input type="email" name="email" autocomplete="email" value="<?= e(post('email')) ?>" required></label>
  <label>Password<input type="password" name="pass" autocomplete="current-password" required><?= err($er, 'pass') ?></label>
  <button class="btn big">Log in</button>
</form><p>New here? <a href="register.php?next=<?= rawurlencode($next) ?>">Create an account</a></p></div>
<?php page_bottom();
