<?php
/** Daily reminder emails. Each due item is emailed once. Address: cron.php?key=CRON_KEY */
require __DIR__ . '/inc/boot.php';
if (PHP_SAPI !== 'cli' && !hash_equals(CRON_KEY, query('key'))) not_found();
header('Content-Type: text/plain; charset=utf-8');
if (MAIL_FROM === '') exit("Emails are off. Set MAIL_FROM in inc/config.php.\n");
$sent = 0; $failed = 0;
foreach (rows('SELECT * FROM users WHERE email_on = 1') as $u) {
    $lines = []; $marks = [];
    foreach (rows('SELECT * FROM vehicles WHERE user_id = ?', [$u['id']]) as $v) foreach (reminders_for($v) as $r) {
        if (!in_array($r['state'], ['due', 'overdue'], true)) continue;
        $mark = $r['state'] . ':' . $r['last']['id'];
        if (val('SELECT COUNT(*) FROM reminder_log WHERE vehicle_id = ? AND item = ? AND due_mark = ?', [$v['id'], $r['item'], $mark])) continue;
        $lines[] = "- $v[make] $v[model]: $r[name]. " . due_text($r) . '.';
        $marks[] = [$v['id'], $r['item'], $mark];
    }
    if (!$lines) continue;
    $body = 'Hello ' . $u['name'] . ",\n\nYour car needs some attention:\n\n" . implode("\n", $lines) . "\n\nLog in to AutoSage AI to mark these as done or to turn these emails off.\n";
    if (@mail($u['email'], 'Car maintenance is due', $body, "From: AutoSage AI <" . MAIL_FROM . ">\r\nContent-Type: text/plain; charset=utf-8")) {
        foreach ($marks as $m) insert('reminder_log', ['vehicle_id' => $m[0], 'item' => $m[1], 'due_mark' => $m[2], 'sent' => now()]);
        $sent++;
    } else $failed++;
}
echo "Sent $sent, failed $failed\n";
