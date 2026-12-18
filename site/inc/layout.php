<?php
function page_top($title, $class = '') {
    $u = user(); $n = $u ? due_count() : 0; $here = basename($_SERVER['SCRIPT_NAME']);
    $link = function ($href, $text, $extra = '') use ($here) {
        return '<a href="' . $href . '"' . ($here === $href ? ' aria-current="page"' : '') . '>' . $text . $extra . '</a>';
    };
    $v = filemtime(__DIR__ . '/../assets/style.css');
    ?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> | AutoSage AI</title>
<meta name="description" content="Describe a car problem in your own words. AutoSage AI suggests the likely fault, how urgent it is, what it may cost and what to try before visiting a workshop.">
<meta name="theme-color" content="#FFC917">
<link rel="icon" href="assets/icon.svg" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@100..125,400..800&display=swap">
<link rel="stylesheet" href="assets/style.css?v=<?= $v ?>">
<script src="assets/app.js?v=<?= $v ?>" defer></script>
</head>
<body class="<?= e($class) ?>">
<a class="skip" href="#main">Skip to content</a>
<header class="bar"><div class="wrap">
  <a class="logo" href="index.php">AutoSage AI</a>
  <button class="menu" type="button" aria-expanded="false" aria-controls="nav">Menu</button>
  <nav id="nav">
    <?= $link('index.php', 'Diagnose') ?>
    <?= $link('mechanics.php', 'Find a mechanic') ?>
    <?php if ($u): ?>
      <?= $link('dashboard.php', 'My garage', $n ? ' <span class="count" title="Maintenance due">' . $n . '<span class="vh"> maintenance items due</span></span>' : '') ?>
      <?php if ($u['role'] === 'admin') echo $link('admin.php', 'Admin'); ?>
      <form method="post" action="logout.php"><?= csrf_field() ?><button class="link">Log out</button></form>
    <?php else: ?>
      <?= $link('login.php', 'Log in') ?>
      <a class="btn small" href="register.php">Create account</a>
    <?php endif ?>
  </nav>
</div></header>
<main id="main">
<?php if ($m = flash()): ?><div class="wrap"><p class="flash" role="status"><?= e($m) ?></p></div><?php endif;
}
function page_bottom() { ?>
</main>
<footer><div class="wrap">
  <p><strong>AutoSage AI</strong> gives suggestions, not a guarantee. If the car feels unsafe, don’t drive it.</p>
  <p>Repair costs are rough estimates. Ask the workshop for a quote before work starts.</p>
</div></footer>
</body></html>
<?php }

function lamp($u, $big = false) {
    $d = ['stop' => '<path d="M24 11v16M24 33.5v.5"/>', 'soon' => '<path d="M24 13v12l7 5"/>', 'wait' => '<path d="m15 25 6.5 6.5L34 18"/>'][$u];
    return '<svg class="lamp ' . $u . ($big ? ' big' : '') . '" viewBox="0 0 48 48" aria-hidden="true"><circle cx="24" cy="24" r="22"/>' . $d . '</svg>';
}
function err($errors, $k) { return isset($errors[$k]) ? '<span class="err" id="e-' . $k . '">' . e($errors[$k]) . '</span>' : ''; }
function options($list, $sel) {
    $h = '';
    foreach ($list as $k => $v) { $val = is_int($k) ? $v : $k; $h .= '<option value="' . e($val) . '"' . ((string)$val === (string)$sel ? ' selected' : '') . '>' . e($v) . '</option>'; }
    return $h;
}

/** Cutaway car. Each group with data-part belongs to a problem category and can be lit. */
function car_svg($lit = '', $cls = '') {
    $g = function ($cat, $inner) use ($lit) { return '<g class="part' . ($lit === $cat ? ' lit' : '') . '" data-part="' . $cat . '">' . $inner . '</g>'; };
    $wheel = function ($x) { return "<circle class=\"tyre\" cx=\"$x\" cy=\"303\" r=\"49\"/><circle cx=\"$x\" cy=\"303\" r=\"36\"/>"; };
    $disc = function ($x) { return "<circle class=\"solid\" cx=\"$x\" cy=\"303\" r=\"24\"/><circle class=\"hole\" cx=\"$x\" cy=\"303\" r=\"8\"/><path class=\"solid\" d=\"M" . ($x + 15) . " 281a27 27 0 0 1 12 32l-10-4a17 17 0 0 0-8-20z\"/>"; };
    $coil = function ($x, $y, $h) { $p = "M$x " . ($y - 12) . "v12"; $s = $h / 5; for ($i = 0; $i < 5; $i++) $p .= 'M' . ($x - 13) . ' ' . ($y + $i * $s) . 'L' . ($x + 13) . ' ' . ($y + ($i + .6) * $s); return "<path class=\"hit\" d=\"M" . ($x - 16) . ' ' . ($y - 12) . 'h32v' . ($h + 14) . "h-32z\"/><path d=\"$p\"/>"; };
    return '<svg class="car ' . $cls . '" viewBox="50 55 890 310" role="img" aria-label="Cutaway drawing of a car' . ($lit ? ' with the ' . strtolower(categories()[$lit]) . ' highlighted' : '') . '">'
    . '<path class="ground" d="M52 354H938"/>'
    . '<path class="body" d="M167 305H100Q78 303 76 280L78 240Q80 212 112 202Q200 176 318 164Q370 110 420 88Q470 72 600 72Q730 74 780 100Q840 140 872 186Q905 196 910 230L914 280Q912 304 890 305H833A68 68 0 0 0 697 305H303A68 68 0 0 0 167 305Z"/>'
    . '<path class="glass" d="M345 164Q388 118 432 102Q460 95 555 95L560 164ZM578 95Q700 94 760 116Q795 138 815 164H582Z"/>'
    . '<path class="seam" d="M571 95V290M340 172 332 262Q332 290 352 290H690M690 290Q694 240 740 222L815 164M590 190h34M352 190"/>'
    . $g('fuel', '<path class="solid" d="M590 262h84q10 0 10 10v12q0 10-10 10h-84q-8 0-8-8v-16q0-8 8-8z"/><path d="M684 270q40-16 70-50l60-8"/><path class="pipe" d="M330 309H838"/><rect class="solid" x="836" y="297" width="58" height="20" rx="9"/><path class="pipe" d="M894 309h30"/>')
    . $g('transmission', '<path class="solid" d="M306 246h34l34 12v26l-34 8h-34z"/><path d="M374 271h46l10-48"/><circle class="solid" cx="431" cy="217" r="8"/>')
    . $g('cooling', '<rect class="hit" x="92" y="218" width="36" height="66"/><rect class="solid" x="94" y="220" width="12" height="62" rx="3"/><path d="M116 226v50M112 232h8M112 270h8"/><circle class="solid" cx="116" cy="251" r="6"/>')
    . $g('engine', '<path class="solid" d="M138 206h62v10h10v24q-26 2-42 24h-18l-12-12z"/><path d="M146 198h46M152 206v-8M169 206v-8M186 206v-8"/>')
    . $g('battery', '<rect class="solid" x="268" y="190" width="50" height="34" rx="3"/><path d="M278 190v-7M308 190v-7"/><path class="cut" d="M275 206h8M302 206h8M306 202v8"/>')
    . $g('suspension', $coil(236, 198, 44) . $coil(765, 190, 46) . '<path d="M300 236 388 198"/><ellipse class="wheel3" cx="394" cy="194" rx="7" ry="25" transform="rotate(-24 394 194)"/>')
    . $g('ac', '<rect class="hit" x="335" y="168" width="40" height="30"/><path class="solid" d="M340 170h28l-5 22h-25z"/><path d="M420 136q12-9 24 0t24 0M416 152q12-9 24 0t24 0M420 168q12-9 24 0t24 0"/>')
    . $g('electrical', '<path class="solid" d="M80 226q4-16 30-20l8 4q-6 16-36 24zM880 196q20 4 26 34l-14 2q-12-12-12-36z"/><path d="M68 212 56 206M66 224H52M68 236l-12 6"/>')
    . $g('tyres', $wheel(235) . $wheel(765))
    . $g('brakes', $disc(235) . $disc(765))
    . '</svg>';
}
