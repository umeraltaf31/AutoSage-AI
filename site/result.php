<?php
require __DIR__ . '/inc/boot.php';
$u = user(); $id = (int)query('id');
$d = row('SELECT * FROM diagnoses WHERE id = ?', [$id]);
$mine = $d && (($u && $d['user_id'] == $u['id']) || (!$d['user_id'] && in_array($id, $_SESSION['guest_dx'] ?? [], true)));
if (!$mine) not_found();
if (is_post()) {
    check_csrf();
    if (in_array(post('outcome'), ['fixed', 'unfixed'], true)) run('UPDATE diagnoses SET outcome = ? WHERE id = ?', [post('outcome'), $id]);
    go('result.php?id=' . $id . '#next');
}
$v = $d['vehicle_id'] ? row('SELECT * FROM vehicles WHERE id = ?', [$d['vehicle_id']]) : null;
$res = json_decode($d['results'], true); $top = $res[0]; $f = faults()[$top['fault']]; $ur = urgency($f['u']);
$risk = null;
if ($f['u'] !== 'stop') foreach (array_slice($res, 1) as $r) if ($r['p'] >= 0.2 && faults()[$r['fault']]['u'] === 'stop') { $risk = faults()[$r['fault']]; break; }
$book = 'mechanics.php?skill=' . $f['c'] . '&dx=' . $id;
$needMech = !$f['diy'] || $f['u'] === 'stop' || $d['outcome'] === 'unfixed';
page_top($f['t']);
?>
<section class="verdict <?= $f['u'] ?>"><div class="wrap">
  <div>
    <p class="quote"><?= $d['body'] !== '' ? '“' . e($d['body']) . '”' : e(categories()[$d['category']]) . ' problem, no description given' ?><?= $v ? '<br>' . e("$v[make] $v[model] $v[made]") : '' ?></p>
    <h1><?= e($f['t']) ?></h1>
    <p class="lead"><?= e($f['why']) ?></p>
  </div>
  <?= car_svg($f['c']) ?>
</div></section>
<div class="wrap facts">
  <div class="urg"><?= lamp($f['u'], true) ?><div><h2><?= $ur[0] ?></h2><p><?= $ur[1] ?></p></div></div>
  <div><h2><?= money($top['cost'][0]) ?> to <?= money($top['cost'][1]) ?></h2><p>Estimated repair cost, parts and labour<?= $v ? ' for a ' . e(strtolower($v['body']) === 'suv' ? 'SUV' : strtolower($v['body'])) : '' ?></p></div>
  <div><h2><?= match_word($top['p']) ?></h2><p><?= round($top['p'] * 100) ?>% match with your description</p></div>
</div>
<?php if ($risk): ?><div class="wrap"><p class="warn"><strong>Don’t drive until you rule this out:</strong> it could also be “<?= e($risk['t']) ?>”. <?= e($risk['why']) ?></p></div><?php endif ?>
<div class="wrap split">
  <section>
    <h2><?= $f['u'] === 'stop' ? 'Do this now' : ($f['diy'] ? 'Try this first' : 'Check this before the workshop') ?></h2>
    <ol class="steps"><?php foreach ($f['steps'] as $i => $s): ?><li><label><input type="checkbox"><span><?= e($s) ?></span></label></li><?php endforeach ?></ol>
    <div id="next" class="next">
    <?php if ($d['outcome'] === 'fixed'): ?>
      <h2>Good, it’s sorted</h2><p>Saved as fixed<?= $u ? ' in your history' : '' ?>. <?= $v ? '<a href="vehicle.php?id=' . $v['id'] . '#log">Log the work</a> so your reminders stay right.' : '' ?></p>
    <?php elseif ($needMech): ?>
      <h2><?= $d['outcome'] === 'unfixed' ? 'Time for a mechanic' : 'This one needs a mechanic' ?></h2>
      <p>We’ll show workshops that handle <?= lcfirst_safe(categories()[$f['c']]) === 'air conditioning' ? 'air conditioning' : strtolower(categories()[$f['c']]) ?>. Your description goes with the booking.</p>
      <p class="row"><a class="btn big" href="<?= e($book) ?>">Find a mechanic</a></p>
    <?php else: ?><h2>Did that fix it?</h2><?php endif ?>
    <?php if ($d['outcome'] === 'open'): ?>
      <form method="post" class="row"><?= csrf_field() ?><button class="btn ghost" name="outcome" value="fixed">It’s fixed</button><button class="btn ghost" name="outcome" value="unfixed">Still not fixed</button></form>
    <?php endif ?>
    </div>
  </section>
  <aside>
    <h2>What usually causes it</h2>
    <ul><?php foreach ($f['causes'] as $c) echo '<li>' . e($c) . '</li>'; ?></ul>
    <?php if ($top['why']): ?><h2>Why this fits your car</h2><ul><?php foreach ($top['why'] as $w) echo '<li>' . e($w) . '</li>'; ?></ul>
    <?php elseif (!$v): ?><h2>Get a closer answer</h2><p><a href="<?= $u ? 'vehicle.php' : 'register.php' ?>">Add your car</a> and we’ll use its age, gearbox and service history too.</p><?php endif ?>
    <?php if (count($res) > 1): ?><h2>It could also be</h2>
    <?php foreach (array_slice($res, 1) as $r): $o = faults()[$r['fault']]; ?>
      <details><summary><?= lamp($o['u']) ?><span><?= e($o['t']) ?></span><span class="pct"><?= round($r['p'] * 100) ?>%</span></summary>
      <p><?= e($o['why']) ?></p><p><?= urgency($o['u'])[0] ?>. <?= money($r['cost'][0]) ?> to <?= money($r['cost'][1]) ?>.</p><?php foreach ($r['why'] as $w) echo '<p>' . e($w) . '</p>'; ?></details>
    <?php endforeach; endif ?>
    <p><a href="index.php">Describe a different problem</a></p>
  </aside>
</div>
<?php if (!$u): ?><div class="wrap"><p class="warn calm"><a href="register.php?next=<?= rawurlencode("result.php?id=$id") ?>">Create an account</a> to keep this result. Otherwise it’s gone when you close the browser.</p></div><?php endif;
page_bottom();
