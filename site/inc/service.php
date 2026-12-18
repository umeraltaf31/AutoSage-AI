<?php
/** Maintenance schedule: item => [name, every km, every months]. General figures; the owner's manual wins. */
function schedule() {
    return [
        'oil'        => ['Engine oil and filter', 5000, 6],
        'battery'    => ['Battery check', 0, 6],
        'service'    => ['Full service', 10000, 12],
        'brakes'     => ['Brake check', 10000, 12],
        'tyres'      => ['Tyre rotation and alignment', 10000, 6],
        'air_filter' => ['Engine air filter', 15000, 12],
        'ac'         => ['AC service and cabin filter', 0, 12],
        'coolant'    => ['Coolant change', 40000, 24],
    ];
}
/** Odometer today, estimated from the last reading and the owner's usual monthly distance. */
function est_odo(array $v) {
    $days = max(0, round((strtotime(date('Y-m-d')) - strtotime($v['odo_date'])) / 86400));
    return (int)round($v['odo'] + $days / 30.4 * $v['monthly']);
}
/** Every item for a vehicle, most urgent first. state: overdue | due | ok | unknown */
function reminders_for(array $v) {
    $last = [];
    foreach (rows('SELECT * FROM services WHERE vehicle_id = ? ORDER BY done_on, id', [$v['id']]) as $s) $last[$s['item']] = $s;
    $odo = est_odo($v); $today = strtotime(date('Y-m-d')); $out = [];
    foreach (schedule() as $k => $s) {
        list($name, $ekm, $emo) = $s;
        $r = ['item' => $k, 'name' => $name, 'last' => $last[$k] ?? null, 'vehicle' => $v];
        if (!$r['last']) { $out[] = $r + ['state' => 'unknown', 'days' => 9999, 'date' => null, 'km_left' => null]; continue; }
        $dueDate = strtotime($r['last']['done_on'] . " +$emo months");
        $days = (int)round(($dueDate - $today) / 86400);
        $left = null;
        if ($ekm) {
            $left = $r['last']['odo'] + $ekm - $odo;
            if ($v['monthly'] > 0) $days = min($days, (int)floor($left / $v['monthly'] * 30.4));
            elseif ($left <= 0) $days = min($days, -1);
        }
        $state = $days < 0 ? 'overdue' : ($days <= 21 ? 'due' : 'ok');
        $out[] = $r + ['state' => $state, 'days' => $days, 'date' => date('Y-m-d', $today + $days * 86400), 'km_left' => $left];
    }
    usort($out, function ($a, $b) { return $a['days'] <=> $b['days']; });
    return $out;
}
function due_count() {
    static $n = null;
    if ($n !== null) return $n;
    $n = 0;
    if ($u = user()) foreach (rows('SELECT * FROM vehicles WHERE user_id = ?', [$u['id']]) as $v)
        foreach (reminders_for($v) as $r) if ($r['state'] === 'overdue' || $r['state'] === 'due') $n++;
    return $n;
}
function due_text(array $r) {
    if ($r['state'] === 'unknown') return 'No record yet';
    if ($r['days'] < 0) {
        if ($r['km_left'] !== null && $r['km_left'] < 0) return 'Overdue by about ' . km(-$r['km_left']);
        $d = -$r['days'];
        return 'Overdue by ' . ($d > 60 ? round($d / 30.4) . ' months' : $d . ' day' . ($d == 1 ? '' : 's'));
    }
    if ($r['days'] == 0) return 'Due today';
    return 'Due around ' . nice_date($r['date']);
}
