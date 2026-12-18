<?php
require __DIR__ . '/inc/boot.php';
$u = need_user(); $m = row('SELECT * FROM mechanics WHERE id = ? AND active = 1', [(int)query('mechanic')]); if (!$m) not_found();
$dx = row('SELECT * FROM diagnoses WHERE id = ? AND user_id = ?', [(int)query('dx'), $u['id']]);
$cars = rows('SELECT * FROM vehicles WHERE user_id = ? ORDER BY id DESC', [$u['id']]);
$slots = ['10 am to 12 pm', '12 pm to 2 pm', '2 pm to 4 pm', '4 pm to 6 pm']; $min = date('Y-m-d', strtotime('+1 day')); $max = date('Y-m-d', strtotime('+60 days')); $er = [];
if (is_post()) {
    check_csrf();
    $on = post('visit_on'); $slot = post('slot'); $place = $m['home_visit'] && post('place') === 'home' ? 'home' : 'workshop'; $ph = clip(post('phone'), 30); $ad = clip(post('address'), 255);
    if (!is_date($on) || $on < $min || $on > $max) $er['visit_on'] = 'Choose a date from tomorrow to ' . nice_date($max) . '.';
    if (!in_array($slot, $slots, true)) $er['slot'] = 'Choose a time.';
    elseif (!$er && val("SELECT COUNT(*) FROM bookings WHERE mechanic_id = ? AND visit_on = ? AND slot = ? AND status IN ('requested','confirmed')", [$m['id'], $on, $slot])) $er['slot'] = 'That time is already taken. Choose another.';
    if (!preg_match('~^[0-9+()\-\s]{7,30}$~', $ph)) $er['phone'] = 'Enter a phone number the mechanic can call.';
    if ($place === 'home' && $ad === '') $er['address'] = 'Enter the address where the car is.';
    if (!$er) {
        $car = my_vehicle((int)post('vehicle'));
        insert('bookings', ['user_id' => $u['id'], 'mechanic_id' => $m['id'], 'vehicle_id' => $car['id'] ?? null, 'diagnosis_id' => $dx['id'] ?? null, 'visit_on' => $on, 'slot' => $slot, 'place' => $place, 'address' => $place === 'home' ? $ad : '', 'phone' => $ph, 'notes' => clip(post('notes'), 500), 'created' => now()]);
        flash("Booking requested with $m[name] for " . nice_date($on) . ", $slot. You’ll see here when it’s confirmed."); go('dashboard.php');
    }
}
page_top('Book ' . $m['name']);
?>
<div class="wrap page"><h1>Book <?= e($m['name']) ?></h1><p><?= e("$m[area], $m[city]. $m[hours]") ?></p>
<?php if ($m['sample']): ?><p class="warn calm">This is an example listing. The booking is saved, but no real workshop will receive it.</p><?php endif ?>
<?php if ($dx): ?><p class="warn calm">Sent with your booking: <strong><?= e(faults()[$dx['fault']]['t']) ?></strong><?= $dx['body'] !== '' ? ', “' . e($dx['body']) . '”' : '' ?></p><?php endif ?>
<form method="post" class="grid" novalidate><?= csrf_field() ?>
  <label>Date<input type="date" name="visit_on" min="<?= $min ?>" max="<?= $max ?>" value="<?= e(post('visit_on', $min)) ?>"><?= err($er, 'visit_on') ?></label>
  <label>Time<select name="slot"><?= options($slots, post('slot')) ?></select><?= err($er, 'slot') ?></label>
  <?php if ($cars): ?><label>Car<select name="vehicle"><?php foreach ($cars as $c) echo '<option value="' . $c['id'] . '"' . ($c['id'] == (post('vehicle') ?: ($dx['vehicle_id'] ?? 0)) ? ' selected' : '') . '>' . e("$c[make] $c[model] $c[made]") . '</option>'; ?><option value="0">Another car</option></select></label><?php endif ?>
  <label>Your phone<input type="tel" name="phone" autocomplete="tel" value="<?= e(post('phone')) ?>"><?= err($er, 'phone') ?></label>
  <?php if ($m['home_visit']): ?><label>Where<select name="place" id="place"><?= options(['workshop' => 'I’ll go to the workshop', 'home' => 'Come to my address'], post('place', 'workshop')) ?></select></label>
  <label id="address">Address<input name="address" autocomplete="street-address" maxlength="255" value="<?= e(post('address')) ?>"><?= err($er, 'address') ?></label><?php endif ?>
  <label class="wide">Anything else they should know (optional)<textarea name="notes" rows="3" maxlength="500"><?= e(post('notes')) ?></textarea></label>
  <button class="btn big">Request booking</button></form></div>
<?php page_bottom();
