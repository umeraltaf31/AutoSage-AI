<?php
require __DIR__ . '/inc/boot.php';
$u = need_user(); $id = (int)query('id'); $v = $id ? my_vehicle($id) : null;
if ($id && !$v) not_found();
$er = []; $bodies = ['Hatchback', 'Sedan', 'SUV', 'Van or pickup']; $fuels = ['Petrol', 'Diesel', 'Hybrid', 'CNG']; $boxes = ['Manual', 'Automatic']; $sched = schedule(); $today = date('Y-m-d');
$names = []; foreach ($sched as $k => $s) $names[$k] = $s[0];
$d = $v ?: ['make' => '', 'model' => '', 'made' => '', 'body' => 'Hatchback', 'fuel' => 'Petrol', 'gearbox' => 'Manual', 'plate' => '', 'odo' => '', 'monthly' => 1000];
if (is_post()) {
    check_csrf(); $do = post('do');
    if ($do === 'save') {
        $d = array_merge($d, ['make' => clip(post('make'), 40), 'model' => clip(post('model'), 60), 'made' => post('made'), 'body' => post('body'), 'fuel' => post('fuel'), 'gearbox' => post('gearbox'), 'plate' => clip(post('plate'), 20), 'odo' => str_replace([',', ' '], '', post('odo')), 'monthly' => str_replace([',', ' '], '', post('monthly'))]);
        if ($d['make'] === '') $er['make'] = 'Enter the make, like Suzuki.';
        if ($d['model'] === '') $er['model'] = 'Enter the model, like Cultus.';
        if (!ctype_digit((string)$d['made']) || $d['made'] < 1950 || $d['made'] > date('Y') + 1) $er['made'] = 'Enter a year between 1950 and ' . (date('Y') + 1) . '.';
        if (!ctype_digit((string)$d['odo']) || $d['odo'] > 2000000) $er['odo'] = 'Enter the reading in km, numbers only.';
        if (!ctype_digit((string)$d['monthly']) || $d['monthly'] > 30000) $er['monthly'] = 'Enter km per month, numbers only.';
        if (!in_array($d['body'], $bodies, true) || !in_array($d['fuel'], $fuels, true) || !in_array($d['gearbox'], $boxes, true)) $er['make'] = 'Choose the type, fuel and gearbox from the lists.';
        if (!$er) {
            $set = [$d['make'], $d['model'], (int)$d['made'], $d['body'], $d['fuel'], $d['gearbox'], $d['plate'], (int)$d['odo'], $today, (int)$d['monthly']];
            if ($v) run('UPDATE vehicles SET make=?, model=?, made=?, body=?, fuel=?, gearbox=?, plate=?, odo=?, odo_date=?, monthly=? WHERE id=?', array_merge($set, [$id]));
            else $id = insert('vehicles', array_combine(['make', 'model', 'made', 'body', 'fuel', 'gearbox', 'plate', 'odo', 'odo_date', 'monthly'], $set) + ['user_id' => $u['id'], 'created' => now()]);
            flash($v ? 'Car details saved.' : 'Car added. Log its past services below so reminders are accurate.'); go('vehicle.php?id=' . $id);
        }
    } elseif ($v && $do === 'log') {
        $it = post('item'); $on = post('done_on'); $o = str_replace([',', ' '], '', post('at'));
        if (!isset($sched[$it])) $er['item'] = 'Choose what was done.';
        if (!is_date($on) || $on > $today) $er['done_on'] = 'Enter a date that isn’t in the future.';
        if (!ctype_digit($o) || $o > 2000000) $er['at'] = 'Enter the reading at the time, in km.';
        if (!$er) {
            insert('services', ['vehicle_id' => $id, 'item' => $it, 'done_on' => $on, 'odo' => (int)$o, 'notes' => clip(post('notes'), 255)]);
            if ($on === $today || (int)$o > est_odo($v)) run('UPDATE vehicles SET odo = ?, odo_date = ? WHERE id = ?', [(int)$o, $on, $id]);
            flash($sched[$it][0] . ' logged.'); go('vehicle.php?id=' . $id);
        }
    } elseif ($v && $do === 'unlog') { run('DELETE FROM services WHERE id = ? AND vehicle_id = ?', [(int)post('sid'), $id]); flash('Service entry removed.'); go('vehicle.php?id=' . $id);
    } elseif ($v && $do === 'delete') {
        run('DELETE FROM services WHERE vehicle_id = ?', [$id]); run('DELETE FROM reminder_log WHERE vehicle_id = ?', [$id]);
        run('UPDATE diagnoses SET vehicle_id = NULL WHERE vehicle_id = ?', [$id]); run('UPDATE bookings SET vehicle_id = NULL WHERE vehicle_id = ?', [$id]);
        run('DELETE FROM vehicles WHERE id = ?', [$id]); flash('Car removed.'); go('dashboard.php');
    }
}
page_top($v ? "$v[make] $v[model]" : 'Add a car');
$log = $v ? rows('SELECT * FROM services WHERE vehicle_id = ? ORDER BY done_on DESC, id DESC', [$id]) : [];
$lamp = ['overdue' => 'stop', 'due' => 'soon', 'ok' => 'wait'];
?>
<div class="wrap page">
<div class="head"><h1><?= $v ? e("$v[make] $v[model]") : 'Add a car' ?></h1><?php if ($v): ?><a class="btn" href="index.php?vehicle=<?= $id ?>">Diagnose this car</a><?php endif ?></div>
<?php if ($v): ?>
<section><h2>Maintenance</h2><div class="scroll"><table class="maint"><thead><tr><th scope="col">Item</th><th scope="col">Last done</th><th scope="col">Next</th></tr></thead><tbody>
<?php foreach (reminders_for($v) as $r): ?><tr><th scope="row"><?= isset($lamp[$r['state']]) ? lamp($lamp[$r['state']]) : '<span class="lamp none"></span>' ?><?= $r['name'] ?></th><td><?= $r['last'] ? nice_date($r['last']['done_on']) . ', ' . km($r['last']['odo']) : 'Not logged' ?></td><td><?= due_text($r) ?></td></tr><?php endforeach ?></tbody></table></div></section>
<section id="log"><h2>Log a service</h2><form method="post" action="vehicle.php?id=<?= $id ?>#log" class="grid" novalidate><?= csrf_field() ?><input type="hidden" name="do" value="log">
  <label>What was done<select name="item"><?= options($names, post('item', query('item', 'oil'))) ?></select><?= err($er, 'item') ?></label>
  <label>Date<input type="date" name="done_on" max="<?= $today ?>" value="<?= e(post('done_on', $today)) ?>"><?= err($er, 'done_on') ?></label>
  <label>Mileage then (km)<input name="at" inputmode="numeric" value="<?= e(post('at', est_odo($v))) ?>"><?= err($er, 'at') ?></label>
  <label>Notes (optional)<input name="notes" maxlength="255" value="<?= e(post('notes')) ?>"></label>
  <button class="btn">Log service</button></form>
<?php if ($log): ?><div class="scroll"><table><caption>Service history</caption><thead><tr><th scope="col">Date</th><th scope="col">Work</th><th scope="col">Mileage</th><th scope="col">Notes</th><th scope="col"><span class="vh">Action</span></th></tr></thead><tbody><?php foreach ($log as $s): ?><tr><td><?= nice_date($s['done_on']) ?></td><td><?= $sched[$s['item']][0] ?></td><td><?= km($s['odo']) ?></td><td><?= e($s['notes']) ?></td><td><form method="post" data-ask="Remove this service entry?"><?= csrf_field() ?><input type="hidden" name="sid" value="<?= $s['id'] ?>"><button class="link" name="do" value="unlog">Remove</button></form></td></tr><?php endforeach ?></tbody></table></div><?php endif ?></section>
<?php endif ?>
<section><?php if ($v): ?><h2>Car details</h2><?php endif ?><form method="post" class="grid" novalidate><?= csrf_field() ?><input type="hidden" name="do" value="save">
  <label>Make<input name="make" value="<?= e($d['make']) ?>" placeholder="Suzuki"><?= err($er, 'make') ?></label>
  <label>Model<input name="model" value="<?= e($d['model']) ?>" placeholder="Cultus"><?= err($er, 'model') ?></label>
  <label>Year<input name="made" inputmode="numeric" value="<?= e($d['made']) ?>" placeholder="2018"><?= err($er, 'made') ?></label>
  <label>Type<select name="body"><?= options($bodies, $d['body']) ?></select></label>
  <label>Fuel<select name="fuel"><?= options($fuels, $d['fuel']) ?></select></label>
  <label>Gearbox<select name="gearbox"><?= options($boxes, $d['gearbox']) ?></select></label>
  <label>Mileage now (km)<input name="odo" inputmode="numeric" value="<?= e($er ? $d['odo'] : ($v ? est_odo($v) : '')) ?>"><?= err($er, 'odo') ?></label>
  <label>Km you drive per month<input name="monthly" inputmode="numeric" value="<?= e($d['monthly']) ?>"><?= err($er, 'monthly') ?></label>
  <label>Number plate (optional)<input name="plate" value="<?= e($d['plate']) ?>"></label>
  <button class="btn"><?= $v ? 'Save details' : 'Add car' ?></button></form>
<?php if ($v): ?><form method="post" data-ask="Remove this car and its service history? This can’t be undone."><?= csrf_field() ?><button class="link danger" name="do" value="delete">Remove this car</button></form><?php endif ?></section>
</div>
<?php page_bottom();
