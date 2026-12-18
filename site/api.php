<?php
/** Live guess while the visitor types. Returns only the likely category. */
require __DIR__ . '/inc/boot.php';
session_write_close();
header('Content-Type: application/json');
header('Cache-Control: no-store');
$r = diagnose(clip(query('q'), 600));
if (!$r || $r[0]['p'] < 0.18) { echo '{}'; exit; }
$f = faults()[$r[0]['fault']];
echo json_encode(['part' => $f['c'], 'name' => categories()[$f['c']]]);
