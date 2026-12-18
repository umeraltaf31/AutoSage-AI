<?php
/**
 * Full diagnosis = language model + chosen category + the vehicle's own details and history.
 * Returns null when the description gives the model too little to work with.
 */
function diagnose($text, $category = '', $v = null) {
    $faults = faults();
    $score = [];
    $usable = false;
    if ($text !== '') {
        $p = nb_predict(nb_load(), $text);
        $usable = $p['hits'] > 0 && $p['known'] >= 0.34;
        if ($usable) $score = $p['scores'];
    }
    if (!$usable) {
        if ($category === '') return null;
        $m = nb_load();
        foreach ($faults as $k => $f) $score[$k] = $m['docs'][$k] / $m['n'];
    }
    if ($category !== '') foreach ($score as $k => $s) $score[$k] *= $faults[$k]['c'] === $category ? 1 : ($usable ? 0.12 : 0);

    $why = [];
    if ($v) {
        $age = (int)date('Y') - (int)$v['made'];
        $odo = est_odo($v);
        $rem = [];
        foreach (reminders_for($v) as $r) $rem[$r['item']] = $r;
        $past = [];
        foreach (rows('SELECT fault, outcome FROM diagnoses WHERE vehicle_id = ? ORDER BY id', [$v['id']]) as $d) $past[$d['fault']] = $d['outcome'];
        $wear = ['shock_absorbers', 'suspension_bushes', 'clutch', 'timing_belt', 'oil_burning', 'engine_mounts', 'wheel_bearing', 'water_pump'];
        foreach ($score as $k => $s) {
            $f = $faults[$k];
            if (isset($f['only']['fuel']) && !in_array($v['fuel'], $f['only']['fuel'], true)) { $score[$k] = 0; continue; }
            if (isset($f['only']['gearbox']) && !in_array($v['gearbox'], $f['only']['gearbox'], true)) { $score[$k] = 0; continue; }
            if (isset($f['service'])) {
                $r = $rem[$f['service']];
                if ($r['state'] === 'overdue') { $score[$k] *= 1.6; $why[$k][] = 'More likely: ' . lcfirst_safe($r['name']) . ' is overdue on this car.'; }
                elseif ($r['last'] && strtotime($r['last']['done_on']) > time() - 60 * 86400) { $score[$k] *= 0.65; $why[$k][] = 'Less likely: ' . lcfirst_safe($r['name']) . ' was done on ' . nice_date($r['last']['done_on']) . '.'; }
            }
            if (in_array($k, $wear, true) && ($age >= 10 || $odo >= 120000)) { $score[$k] *= 1.35; $why[$k][] = "More likely: this part wears with age, and the car is $age years old with about " . km($odo) . '.'; }
            if (($past[$k] ?? '') === 'unfixed') { $score[$k] *= 1.4; $why[$k][] = 'More likely: the same fault was not fixed last time.'; }
        }
    }
    $sum = array_sum($score);
    if ($sum <= 0) return null;
    arsort($score);
    $size = ['Hatchback' => 1, 'Sedan' => 1.1, 'SUV' => 1.5, 'Van or pickup' => 1.3][$v['body'] ?? 'Hatchback'] ?? 1;
    $out = [];
    foreach (array_slice($score, 0, 3, true) as $k => $s) {
        $pct = $s / $sum;
        if ($out && $pct < 0.04) break;
        $c = $faults[$k]['cost'];
        $out[] = ['fault' => $k, 'p' => round(min($pct, 0.95), 3), 'why' => $why[$k] ?? [], 'cost' => [round($c[0] * $size, -2), round($c[1] * $size, -2)]];
    }
    return $out;
}
function lcfirst_safe($s) { return substr($s, 0, 2) === 'AC' ? $s : lcfirst($s); }
function urgency($u) {
    return [
        'stop' => ['Stop driving', 'Driving on could be dangerous or cause serious damage.'],
        'soon' => ['Fix this week', 'You can usually drive gently for now, but don’t leave it.'],
        'wait' => ['Can wait', 'Not urgent. Sort it at your next convenient time.'],
    ][$u];
}
function match_word($p) { return $p >= 0.6 ? 'Strong match' : ($p >= 0.3 ? 'Good match' : 'Possible'); }
