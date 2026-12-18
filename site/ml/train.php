<?php
/** Run from a terminal:  php ml/train.php   Rebuilds data/model.json from ml/dataset.csv. */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../inc/model.php';
require __DIR__ . '/../inc/faults.php';
$rows = [];
$fh = fopen(__DIR__ . '/dataset.csv', 'r');
fgetcsv($fh, 0, ',', '"', '');
while ($r = fgetcsv($fh, 0, ',', '"', '')) $rows[] = [$r[0], $r[2], $r[1]];
// The fault names and causes from the knowledge base are extra training text, never test text.
$kb = [];
foreach (faults() as $k => $f) foreach (array_merge([$f['t']], $f['causes']) as $t) $kb[] = [$k, $t, $f['c']];

// 5-fold cross-validation: every sentence is tested by a model that never saw it.
$by = [];
foreach ($rows as $r) $by[$r[0]][] = $r;
mt_srand(7);
$folds = array_fill(0, 5, []);
$n = 0;
foreach ($by as $list) { shuffle($list); foreach ($list as $r) $folds[$n++ % 5][] = $r; }
$top1 = $top3 = $catOk = 0; $miss = [];
for ($k = 0; $k < 5; $k++) {
    $train = $kb;
    foreach ($folds as $i => $f) if ($i !== $k) $train = array_merge($train, $f);
    $m = nb_train($train);
    foreach ($folds[$k] as $r) {
        $rank = array_keys(nb_predict($m, $r[1])['scores']);
        if ($rank[0] === $r[0]) $top1++; else $miss[] = "$r[0] <- $rank[0]: $r[1]";
        if (faults()[$rank[0]]['c'] === $r[2]) $catOk++;
        if (in_array($r[0], array_slice($rank, 0, 3), true)) $top3++;
    }
}
$m = nb_train(array_merge($rows, $kb));
$m['eval'] = ['top1' => round($top1 / count($rows), 3), 'top3' => round($top3 / count($rows), 3), 'category' => round($catOk / count($rows), 3), 'samples' => count($rows), 'faults' => count($by), 'trained' => date('Y-m-d')];
file_put_contents(__DIR__ . '/../data/model.json', json_encode($m));
echo json_encode($m['eval']), "\n";
if (in_array('-v', $argv, true)) echo implode("\n", $miss), "\n";
