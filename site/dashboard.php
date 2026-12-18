<?php
require __DIR__ . '/inc/boot.php';
$u = need_user();
if (is_post()) {
    check_csrf();
    if (post('do') === 'cancel') { run("UPDATE bookings SET status = 'cancelled' WHERE id = ? AND user_id = ? AND status IN ('requested','confirmed')", [(int)post('id'), $u['id']]); flash('Booking cancelled.'); }
    if (post('do') === 'email') { run('UPDATE users SET email_on = ? WHERE id = ?', [post('on') ? 1 : 0, $u['id']]); flash('Reminder setting saved.'); }
    go('dashboard.php');
}
$cars = rows('SELECT * FROM vehicles WHERE user_id = ? ORDER BY id DESC', [$u['id']]);
$due = []; $unknown = 0;
foreach ($cars as $c) foreach (reminders_for($c) as $r) { if ($r['state'] === 'unknown') $unknown++; elseif ($r['state'] !== 'ok') $due[] = $r; }
$books = rows('SELECT b.*, m.name, m.area, m.city, m.phone AS mphone FROM bookings b JOIN mechanics m ON m.id = b.mechanic_id WHERE b.user_id = ? ORDER BY b.visit_on DESC, b.id DESC LIMIT 20', [$u['id']]);
$dx = rows('SELECT d.*, v.make, v.model FROM diagnoses d LEFT JOIN vehicles v ON v.id = d.vehicle_id WHERE d.user_id = ? ORDER BY d.id DESC LIMIT 20', [$u['id']]);
$out = ['open' => 'Not marked yet', 'fixed' => 'Fixed', 'unfixed' => 'Not fixed'];
page_top('My garage');
?>
<div class="wrap page">
<div class="head"><h1>My garage</h1><a class="btn" href="vehicle.php">Add a car</a></div>
<?php if (!$cars): ?><p class="empty">No cars yet. Add yours to get service reminders and a diagnosis that fits it.</p><?php else: ?>
<section><h2>Needs attention</h2>
<?php if ($due): ?><ul class="due"><?php foreach ($due as $r): $c = $r['vehicle']; ?>
  <li><?= lamp($r['state'] === 'overdue' ? 'stop' : 'soon') ?><div><strong><?= $r['name'] ?></strong><span><?= e("$c[make] $c[model]") ?>. <?= due_text($r) ?></span></div><a class="btn ghost small" href="vehicle.php?id=<?= $c['id'] ?>&item=<?= $r['item'] ?>#log">Mark as done</a></li><?php endforeach ?></ul>
<?php else: ?><p><?= $unknown ? 'Nothing is due from what you’ve logged so far. Log past services to fill the gaps.' : 'Nothing is due. You’re up to date.' ?></p><?php endif ?></section>
<section><h2>Cars</h2><ul class="cars"><?php foreach ($cars as $c): ?>
  <li><a href="vehicle.php?id=<?= $c['id'] ?>"><strong><?= e("$c[make] $c[model]") ?></strong></a><span><?= e("$c[made] $c[body], $c[fuel], $c[gearbox]") ?></span><span>About <?= km(est_odo($c)) ?></span><?php if ($c['plate']): ?><span class="plate"><?= e($c['plate']) ?></span><?php endif ?></li><?php endforeach ?></ul></section>
<?php endif ?>
<section><h2>Bookings</h2>
<?php if ($books): ?><div class="scroll"><table><thead><tr><th scope="col">Visit</th><th scope="col">Mechanic</th><th scope="col">Where</th><th scope="col">Status</th><th scope="col"><span class="vh">Action</span></th></tr></thead><tbody><?php foreach ($books as $b): ?>
  <tr><td><?= nice_date($b['visit_on']) ?><br><?= e($b['slot']) ?></td><td><?= e($b['name']) ?><?= $b['mphone'] ? '<br>' . e($b['mphone']) : '' ?></td><td><?= $b['place'] === 'home' ? 'At your address' : e("$b[area], $b[city]") ?></td><td><span class="tag <?= $b['status'] ?>"><?= ucfirst($b['status']) ?></span></td>
  <td><?php if (in_array($b['status'], ['requested', 'confirmed'], true)): ?><form method="post" data-ask="Cancel this booking?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $b['id'] ?>"><button class="link" name="do" value="cancel">Cancel booking</button></form><?php endif ?></td></tr><?php endforeach ?></tbody></table></div>
<?php else: ?><p>No bookings. <a href="mechanics.php">Find a mechanic</a> when you need one.</p><?php endif ?></section>
<section><h2>Past diagnoses</h2>
<?php if ($dx): ?><div class="scroll"><table><thead><tr><th scope="col">Date</th><th scope="col">Likely fault</th><th scope="col">Car</th><th scope="col">Result</th></tr></thead><tbody><?php foreach ($dx as $d): ?>
  <tr><td><?= nice_date($d['created']) ?></td><td><a href="result.php?id=<?= $d['id'] ?>"><?= e(faults()[$d['fault']]['t']) ?></a></td><td><?= e($d['make'] ? "$d[make] $d[model]" : 'Not chosen') ?></td><td><?= $out[$d['outcome']] ?></td></tr><?php endforeach ?></tbody></table></div>
<?php else: ?><p>Nothing here yet. <a href="index.php">Describe a problem</a> to get your first diagnosis.</p><?php endif ?></section>
<?php if (MAIL_FROM !== ''): ?><section><h2>Reminder emails</h2><form method="post" class="row"><?= csrf_field() ?><input type="hidden" name="do" value="email"><label class="check"><input type="checkbox" name="on" value="1"<?= $u['email_on'] ? ' checked' : '' ?>><span>Email me when something is due</span></label><button class="btn ghost small">Save</button></form></section><?php endif ?>
</div>
<?php page_bottom();
