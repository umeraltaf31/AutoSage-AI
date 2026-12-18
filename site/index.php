<?php
require __DIR__ . '/inc/boot.php';
$cats = categories(); $u = user(); $errors = [];
$cars = $u ? rows('SELECT * FROM vehicles WHERE user_id = ? ORDER BY id DESC', [$u['id']]) : [];
$text = ''; $cat = isset($cats[query('part')]) ? query('part') : ''; $vid = (int)query('vehicle', $cars[0]['id'] ?? 0);
if (is_post()) {
    check_csrf();
    $text = clip(post('text'), 600); $cat = isset($cats[post('part')]) ? post('part') : ''; $vid = (int)post('vehicle');
    $v = $vid ? my_vehicle($vid) : null;
    if ($text === '' && $cat === '') $errors['text'] = 'Describe the problem, or choose a part of the car.';
    else {
        $r = diagnose($text, $cat, $v);
        if (!$r) $errors['text'] = 'That isn’t enough to go on. Say what you hear, feel, see or smell and when it happens, or choose a part of the car.';
        else {
            $id = insert('diagnoses', ['user_id' => $u['id'] ?? null, 'vehicle_id' => $v['id'] ?? null, 'category' => $cat, 'body' => $text, 'fault' => $r[0]['fault'], 'results' => json_encode($r), 'created' => now()]);
            if (!$u) $_SESSION['guest_dx'][] = $id;
            go('result.php?id=' . $id);
        }
    }
}
$ev = nb_load()['eval'];
page_top('Car problem diagnosis', 'home');
?>
<section class="hero"><div class="wrap">
  <form method="post" action="index.php" class="ask" id="ask">
    <?= csrf_field() ?>
    <h1><label for="text">Tell us what your car is doing</label></h1>
    <textarea id="text" name="text" rows="3" maxlength="600" placeholder="It grinds when I press the brake, mostly in the morning" aria-describedby="hint"<?= $errors ? ' aria-invalid="true"' : '' ?>><?= e($text) ?></textarea>
    <p id="hint" class="hint" aria-live="polite"><?= $errors ? err($errors, 'text') : 'Write it your own way. English or Roman Urdu both work.' ?></p>
    <?php if ($cars): ?><label class="inline">Which car?
      <select name="vehicle"><?php foreach ($cars as $c) echo '<option value="' . $c['id'] . '"' . ($c['id'] == $vid ? ' selected' : '') . '>' . e("$c[make] $c[model] $c[made]") . '</option>'; ?><option value="0"<?= $vid ? '' : ' selected' ?>>Another car</option></select></label><?php endif ?>
    <button class="btn big">Find the problem</button>
  </form>
  <div class="stage">
    <?= car_svg($cat, 'pick') ?>
    <fieldset class="parts" form="ask"><legend>Or choose the part that worries you</legend>
      <?php foreach ($cats as $k => $n): ?><label><input type="radio" name="part" form="ask" value="<?= $k ?>"<?= $cat === $k ? ' checked' : '' ?>><span><?= $n ?></span></label><?php endforeach ?>
    </fieldset>
  </div>
</div></section>

<section class="answer"><div class="wrap">
  <div>
    <h2>You get an answer you can act on</h2>
    <p>Not a list of scary possibilities. The likely fault, whether you can keep driving, what a fair repair might cost, and steps to try at home first.</p>
    <p>If the steps don’t fix it, book a mechanic who handles that part of the car. They see your description, so you don’t have to explain it twice.</p>
  </div>
  <?php $x = diagnose('grinding noise when I press the brake'); $f = faults()[$x[0]['fault']]; ?>
  <figure class="sample">
    <figcaption>Example: “Grinding noise when I press the brake”</figcaption>
    <div class="sample-head"><?= lamp($f['u'], true) ?><div><strong><?= e($f['t']) ?></strong><span><?= urgency($f['u'])[0] ?></span></div></div>
    <p><?= e($f['why']) ?></p>
    <p class="cost"><?= money($x[0]['cost'][0]) ?> to <?= money($x[0]['cost'][1]) ?></p>
    <p><?= e($f['steps'][1]) ?></p>
  </figure>
</div></section>

<section class="care"><div class="wrap">
  <div>
    <h2>It remembers your car’s services for you</h2>
    <p>Add your car once. AutoSage works out what is due from the date, your mileage and what you’ve already had done, then reminds you.</p>
    <p>That history also sharpens the diagnosis. A car with an overdue battery check gets a different answer from one checked last month.</p>
    <p><a class="btn" href="<?= $u ? 'vehicle.php' : 'register.php' ?>">Add your car</a></p>
  </div>
  <table><caption>When things are usually due</caption><thead><tr><th scope="col">Item</th><th scope="col">Distance</th><th scope="col">Time</th></tr></thead><tbody>
  <?php foreach (schedule() as $s): ?><tr><th scope="row"><?= $s[0] ?></th><td><?= $s[1] ? km($s[1]) : 'Any' ?></td><td><?= $s[2] ?> months</td></tr><?php endforeach ?>
  </tbody></table>
</div></section>

<section class="how"><div class="wrap">
  <h2>How the diagnosis works</h2>
  <div class="cols">
    <p>AutoSage learned from <?= number_format($ev['samples']) ?> example complaints covering <?= $ev['faults'] ?> common faults. A machine learning method called Naive Bayes compares your words with those examples and ranks the most likely causes. Your car’s fuel type, gearbox, age and service history then adjust the ranking.</p>
    <p>Tested on sentences it had not seen, it named the right fault first <?= round($ev['top1'] * 100) ?>% of the time, and had it in the top three <?= round($ev['top3'] * 100) ?>% of the time. That is why you always see other possibilities, and why a mechanic should confirm anything serious.</p>
  </div>
</div></section>
<?php page_bottom();
