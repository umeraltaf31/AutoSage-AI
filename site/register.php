<?php
require __DIR__ . '/inc/boot.php';
$next = safe_next(query('next', 'vehicle.php')); if (user()) go($next);
$er = [];
if (is_post()) {
    check_csrf();
    $name = clip(post('name'), 80); $email = strtolower(post('email')); $pass = is_string($_POST['pass'] ?? null) ? $_POST['pass'] : '';
    if ($name === '') $er['name'] = 'Enter your name.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 160) $er['email'] = 'Enter a full email address, like name@example.com.';
    elseif (row('SELECT id FROM users WHERE email = ?', [$email])) $er['email'] = 'This email already has an account. Log in instead.';
    if (strlen($pass) < 8) $er['pass'] = 'Use at least 8 characters.'; elseif (strlen($pass) > 72) $er['pass'] = 'Use 72 characters or fewer.';
    if (!$er) { login_as(insert('users', ['name' => $name, 'email' => $email, 'pass' => password_hash($pass, PASSWORD_DEFAULT), 'created' => now()])); flash('Account created. ' . ($next === 'vehicle.php' ? 'Now add your car.' : '')); go($next); }
}
page_top('Create account');
?>
<div class="wrap narrow"><h1>Create your account</h1>
<form method="post" class="stack" novalidate><?= csrf_field() ?>
  <label>Your name<input name="name" autocomplete="name" value="<?= e(post('name')) ?>" required><?= err($er, 'name') ?></label>
  <label>Email<input type="email" name="email" autocomplete="email" value="<?= e(post('email')) ?>" required><?= err($er, 'email') ?></label>
  <label>Password<input type="password" name="pass" autocomplete="new-password" required><small>At least 8 characters</small><?= err($er, 'pass') ?></label>
  <button class="btn big">Create account</button>
</form><p>Already have one? <a href="login.php?next=<?= rawurlencode($next) ?>">Log in</a></p></div>
<?php page_bottom();
