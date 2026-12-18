<?php
require __DIR__ . '/inc/boot.php';
$cats = categories(); $skill = isset($cats[query('skill')]) ? query('skill') : ''; $city = clip(query('city'), 50); $home = query('home') === '1'; $dx = (int)query('dx');
$cities = array_column(rows('SELECT DISTINCT city FROM mechanics WHERE active = 1 ORDER BY city'), 'city');
$list = array_filter(rows('SELECT * FROM mechanics WHERE active = 1 ORDER BY sample, name'), function ($m) use ($skill, $city, $home) {
    return ($skill === '' || in_array($skill, explode(',', $m['skills']), true)) && ($city === '' || $m['city'] === $city) && (!$home || $m['home_visit']);
});
page_top('Find a mechanic');
?>
<div class="wrap page"><h1>Find a mechanic</h1>
<form class="filters"><?php if ($dx): ?><input type="hidden" name="dx" value="<?= $dx ?>"><?php endif ?>
  <label>Problem with<select name="skill"><option value="">Anything</option><?= options($cats, $skill) ?></select></label>
  <label>City<select name="city"><option value="">All cities</option><?= options($cities, $city) ?></select></label>
  <label class="check"><input type="checkbox" name="home" value="1"<?= $home ? ' checked' : '' ?>><span>Comes to me</span></label>
  <button class="btn ghost">Show mechanics</button></form>
<?php if (!$list): ?><p class="empty">No mechanic matches all of that. Try another city or choose “Anything”.</p><?php endif ?>
<ul class="mechs"><?php foreach ($list as $m): ?><li>
  <div><h2><?= e($m['name']) ?></h2><p><?= e("$m[area], $m[city]") ?><?= $m['sample'] ? ' <span class="tag">Example listing</span>' : '' ?></p></div>
  <p><?= e(implode(', ', array_map(function ($k) use ($cats) { return $cats[$k]; }, array_filter(explode(',', $m['skills']), function ($k) use ($cats) { return isset($cats[$k]); })))) ?></p>
  <p><?= e($m['hours']) ?><?= $m['home_visit'] ? '<br>Can come to you' : '' ?><?= $m['phone'] ? '<br><a href="tel:' . e(preg_replace('~[^0-9+]~', '', $m['phone'])) . '">' . e($m['phone']) . '</a>' : '' ?></p>
  <a class="btn" href="book.php?mechanic=<?= $m['id'] ?><?= $dx ? '&amp;dx=' . $dx : '' ?>">Book<span class="vh"> <?= e($m['name']) ?></span></a></li><?php endforeach ?></ul></div>
<?php page_bottom();
