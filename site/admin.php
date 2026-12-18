<?php
require __DIR__ . '/inc/boot.php';
need_admin(); $cats = categories(); $st = ['requested', 'confirmed', 'completed', 'cancelled']; $er = [];
$edit = row('SELECT * FROM mechanics WHERE id = ?', [(int)query('edit')]);
$f = $edit ?: ['name' => '', 'city' => '', 'area' => '', 'phone' => '', 'skills' => '', 'home_visit' => 0, 'hours' => ''];
if (is_post()) {
    check_csrf(); $id = (int)post('id');
    if (post('do') === 'status' && in_array(post('status'), $st, true)) { run('UPDATE bookings SET status = ? WHERE id = ?', [post('status'), $id]); flash('Booking updated.'); go('admin.php'); }
    if (post('do') === 'hide') { run('UPDATE mechanics SET active = 1 - active WHERE id = ?', [$id]); flash('Listing updated.'); go('admin.php#mechanics'); }
    if (post('do') === 'mech') {
        $sk = array_values(array_intersect(array_keys($cats), is_array($_POST['skills'] ?? null) ? $_POST['skills'] : []));
        $f = ['name' => clip(post('name'), 100), 'city' => clip(post('city'), 50), 'area' => clip(post('area'), 80), 'phone' => clip(post('phone'), 30), 'skills' => implode(',', $sk), 'home_visit' => post('home_visit') ? 1 : 0, 'hours' => clip(post('hours'), 60)];
        if ($f['name'] === '' || $f['city'] === '' || $f['area'] === '' || !$sk) $er['mech'] = 'Fill in the name, city and area, and tick at least one skill.';
        elseif ($edit) { run('UPDATE mechanics SET name=?, city=?, area=?, phone=?, skills=?, home_visit=?, hours=?, sample=0 WHERE id=?', array_merge(array_values($f), [$edit['id']])); flash('Mechanic saved.'); go('admin.php#mechanics'); }
        else { insert('mechanics', $f); flash('Mechanic added.'); go('admin.php#mechanics'); }
    }
}
$n = function ($q) { return (int)val($q); };
$books = rows('SELECT b.*, m.name AS mech, u.name AS who, d.fault, d.body, v.make, v.model, v.made FROM bookings b JOIN mechanics m ON m.id=b.mechanic_id JOIN users u ON u.id=b.user_id LEFT JOIN diagnoses d ON d.id=b.diagnosis_id LEFT JOIN vehicles v ON v.id=b.vehicle_id ORDER BY b.id DESC LIMIT 100');
$top = rows('SELECT fault, COUNT(*) AS n, SUM(CASE WHEN outcome=\'fixed\' THEN 1 ELSE 0 END) AS ok, SUM(CASE WHEN outcome=\'unfixed\' THEN 1 ELSE 0 END) AS bad FROM diagnoses GROUP BY fault ORDER BY n DESC LIMIT 10');
$ev = nb_load()['eval'];
page_top('Admin');
?>
<div class="wrap page"><h1>Admin</h1>
<p><?= $n("SELECT COUNT(*) FROM users WHERE role='owner'") ?> car owners, <?= $n('SELECT COUNT(*) FROM vehicles') ?> cars, <?= $n('SELECT COUNT(*) FROM diagnoses') ?> diagnoses, <?= $n("SELECT COUNT(*) FROM bookings WHERE status='requested'") ?> bookings waiting for you.</p>
<section><h2>Bookings</h2><?php if (!$books): ?><p>No bookings yet.</p><?php else: ?><div class="scroll"><table><thead><tr><th scope="col">Visit</th><th scope="col">Customer</th><th scope="col">Mechanic</th><th scope="col">Problem</th><th scope="col">Status</th></tr></thead><tbody><?php foreach ($books as $b): ?>
<tr><td><?= nice_date($b['visit_on']) ?><br><?= e($b['slot']) ?></td><td><?= e($b['who']) ?><br><?= e($b['phone']) ?><?= $b['address'] ? '<br>' . e($b['address']) : '' ?></td><td><?= e($b['mech']) ?></td><td><?= $b['make'] ? e("$b[make] $b[model] $b[made]") . '<br>' : '' ?><?= $b['fault'] ? '<strong>' . e(faults()[$b['fault']]['t']) . '</strong><br>' : '' ?><?= e($b['body']) ?><?= $b['notes'] ? '<br>Note: ' . e($b['notes']) : '' ?></td>
<td><form method="post" class="row"><?= csrf_field() ?><input type="hidden" name="do" value="status"><input type="hidden" name="id" value="<?= $b['id'] ?>"><select name="status" aria-label="Status"><?php foreach ($st as $s) echo '<option value="' . $s . '"' . ($s === $b['status'] ? ' selected' : '') . '>' . ucfirst($s) . '</option>'; ?></select><button class="btn ghost small">Save</button></form></td></tr><?php endforeach ?></tbody></table></div><?php endif ?></section>
<section><h2>Most common faults</h2><?php if (!$top): ?><p>No diagnoses yet.</p><?php else: ?><div class="scroll"><table><thead><tr><th scope="col">Fault</th><th scope="col">Times</th><th scope="col">Marked fixed</th><th scope="col">Marked not fixed</th></tr></thead><tbody><?php foreach ($top as $t): ?><tr><th scope="row"><?= e(faults()[$t['fault']]['t']) ?></th><td><?= $t['n'] ?></td><td><?= $t['ok'] ?></td><td><?= $t['bad'] ?></td></tr><?php endforeach ?></tbody></table></div><?php endif ?>
<p>Model trained <?= nice_date($ev['trained']) ?> on <?= $ev['samples'] ?> sentences. Five-fold test: right fault first <?= $ev['top1'] * 100 ?>%, in the top three <?= $ev['top3'] * 100 ?>%, right part of the car <?= $ev['category'] * 100 ?>%.</p></section>
<section id="mechanics"><h2>Mechanics</h2><div class="scroll"><table><thead><tr><th scope="col">Name</th><th scope="col">Place</th><th scope="col">Phone</th><th scope="col">Listing</th><th scope="col"><span class="vh">Actions</span></th></tr></thead><tbody><?php foreach (rows('SELECT * FROM mechanics ORDER BY name') as $m): ?><tr><th scope="row"><?= e($m['name']) ?></th><td><?= e("$m[area], $m[city]") ?></td><td><?= e($m['phone'] ?: 'None') ?></td><td><?= $m['active'] ? 'Shown' : 'Hidden' ?><?= $m['sample'] ? ', example' : '' ?></td><td><form method="post" class="row"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $m['id'] ?>"><a href="admin.php?edit=<?= $m['id'] ?>#form">Edit</a><button class="link" name="do" value="hide"><?= $m['active'] ? 'Hide' : 'Show' ?></button></form></td></tr><?php endforeach ?></tbody></table></div>
<h2 id="form"><?= $edit ? 'Edit ' . e($edit['name']) : 'Add a mechanic' ?></h2><form method="post" action="admin.php<?= $edit ? '?edit=' . $edit['id'] : '' ?>#form" class="grid"><?= csrf_field() ?><input type="hidden" name="do" value="mech">
<?php foreach (['name' => 'Workshop name', 'city' => 'City', 'area' => 'Area', 'phone' => 'Phone', 'hours' => 'Opening hours'] as $k => $l): ?><label><?= $l ?><input name="<?= $k ?>" value="<?= e($f[$k]) ?>"></label><?php endforeach ?>
<label class="check"><input type="checkbox" name="home_visit" value="1"<?= $f['home_visit'] ? ' checked' : '' ?>><span>Goes to customers</span></label>
<fieldset class="wide checks"><legend>Skills</legend><?php foreach ($cats as $k => $c): ?><label class="check"><input type="checkbox" name="skills[]" value="<?= $k ?>"<?= in_array($k, explode(',', $f['skills']), true) ? ' checked' : '' ?>><span><?= $c ?></span></label><?php endforeach ?></fieldset>
<?= err($er, 'mech') ?><button class="btn"><?= $edit ? 'Save mechanic' : 'Add mechanic' ?></button></form></section></div>
<?php page_bottom();
