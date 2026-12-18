<?php
function db() {
    static $db = null;
    if ($db) return $db;
    $o = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC];
    try {
        if (DB_DRIVER === 'mysql') {
            $db = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, $o);
        } else {
            // AUTOSAGE_DB lets tests use a throwaway file.
            $db = new PDO('sqlite:' . (getenv('AUTOSAGE_DB') ?: DB_FILE), null, null, $o);
            $db->exec('PRAGMA busy_timeout = 5000');
        }
        install($db);
    } catch (PDOException $x) {
        error_log('AutoSage database: ' . $x->getMessage());
        http_response_code(500);
        exit('<!doctype html><meta charset="utf-8"><title>Setup needed</title><p style="font:18px sans-serif;max-width:36em;margin:4em auto">AutoSage can’t open its database. Make the <b>data</b> folder writable (permission 755 or 775), or fill in the MySQL details in <b>inc/config.php</b>.</p>');
    }
    return $db;
}
function run($sql, $p = []) { $s = db()->prepare($sql); $s->execute($p); return $s; }
function row($sql, $p = []) { return run($sql, $p)->fetch() ?: null; }
function rows($sql, $p = []) { return run($sql, $p)->fetchAll(); }
function val($sql, $p = []) { return run($sql, $p)->fetchColumn(); }
function insert($table, array $d) {
    run("INSERT INTO $table (" . implode(',', array_keys($d)) . ') VALUES (' . implode(',', array_fill(0, count($d), '?')) . ')', array_values($d));
    return (int)db()->lastInsertId();
}
function now() { return date('Y-m-d H:i:s'); }

function install(PDO $db) {
    try { $db->query('SELECT 1 FROM login_attempts LIMIT 1'); return; } catch (PDOException $x) { /* first run */ }
    $my = DB_DRIVER === 'mysql';
    $id = $my ? 'id INT AUTO_INCREMENT PRIMARY KEY' : 'id INTEGER PRIMARY KEY AUTOINCREMENT';
    $end = $my ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' : '';
    $tables = [
        "users ($id, name VARCHAR(80) NOT NULL, email VARCHAR(160) NOT NULL UNIQUE, pass VARCHAR(255) NOT NULL, role VARCHAR(10) NOT NULL DEFAULT 'owner', email_on INT NOT NULL DEFAULT 1, created VARCHAR(19) NOT NULL)",
        "vehicles ($id, user_id INT NOT NULL, make VARCHAR(40) NOT NULL, model VARCHAR(60) NOT NULL, made INT NOT NULL, body VARCHAR(20) NOT NULL, fuel VARCHAR(12) NOT NULL, gearbox VARCHAR(12) NOT NULL, plate VARCHAR(20) NOT NULL DEFAULT '', odo INT NOT NULL, odo_date VARCHAR(10) NOT NULL, monthly INT NOT NULL DEFAULT 1000, created VARCHAR(19) NOT NULL)",
        "services ($id, vehicle_id INT NOT NULL, item VARCHAR(20) NOT NULL, done_on VARCHAR(10) NOT NULL, odo INT NOT NULL, notes VARCHAR(255) NOT NULL DEFAULT '')",
        "diagnoses ($id, user_id INT NULL, vehicle_id INT NULL, category VARCHAR(20) NOT NULL DEFAULT '', body TEXT NOT NULL, fault VARCHAR(30) NOT NULL, results TEXT NOT NULL, outcome VARCHAR(10) NOT NULL DEFAULT 'open', created VARCHAR(19) NOT NULL)",
        "mechanics ($id, name VARCHAR(100) NOT NULL, city VARCHAR(50) NOT NULL, area VARCHAR(80) NOT NULL, phone VARCHAR(30) NOT NULL DEFAULT '', skills VARCHAR(255) NOT NULL DEFAULT '', home_visit INT NOT NULL DEFAULT 0, hours VARCHAR(60) NOT NULL DEFAULT '', sample INT NOT NULL DEFAULT 0, active INT NOT NULL DEFAULT 1)",
        "bookings ($id, user_id INT NOT NULL, mechanic_id INT NOT NULL, vehicle_id INT NULL, diagnosis_id INT NULL, visit_on VARCHAR(10) NOT NULL, slot VARCHAR(20) NOT NULL, place VARCHAR(10) NOT NULL DEFAULT 'workshop', address VARCHAR(255) NOT NULL DEFAULT '', phone VARCHAR(30) NOT NULL, notes VARCHAR(500) NOT NULL DEFAULT '', status VARCHAR(12) NOT NULL DEFAULT 'requested', created VARCHAR(19) NOT NULL)",
        "reminder_log ($id, vehicle_id INT NOT NULL, item VARCHAR(20) NOT NULL, due_mark VARCHAR(40) NOT NULL, sent VARCHAR(19) NOT NULL)",
        "login_attempts ($id, who VARCHAR(64) NOT NULL, at_time INT NOT NULL)",
    ];
    // Example workshops so the booking flow can be tried. Replace them from the admin page.
    foreach ($tables as $t) $db->exec("CREATE TABLE IF NOT EXISTS $t$end");
    if ($db->query('SELECT COUNT(*) FROM mechanics')->fetchColumn() > 0) return;
    $s = $db->prepare('INSERT INTO mechanics (name, city, area, phone, skills, home_visit, hours, sample) VALUES (?,?,?,?,?,?,?,1)');
    foreach ([
        ['City Auto Care', 'Lahore', 'Gulberg', '', 'engine,cooling,fuel,transmission', 0, 'Mon to Sat, 9 am to 7 pm'],
        ['Spark Auto Electric', 'Lahore', 'Johar Town', '', 'battery,electrical,ac', 1, 'Every day, 10 am to 8 pm'],
        ['Brake and Suspension Point', 'Karachi', 'Gulshan-e-Iqbal', '', 'brakes,suspension,tyres', 0, 'Mon to Sat, 10 am to 8 pm'],
        ['Coastline Car AC', 'Karachi', 'Clifton', '', 'ac,cooling,electrical', 1, 'Every day, 11 am to 9 pm'],
        ['Margalla Motors Workshop', 'Islamabad', 'I-9', '', 'engine,transmission,brakes,suspension', 0, 'Mon to Sat, 9 am to 6 pm'],
        ['Roadside Rescue Mechanic', 'Rawalpindi', 'Saddar', '', 'battery,tyres,cooling,fuel', 1, 'Every day, 8 am to 10 pm'],
    ] as $m) $s->execute($m);
}
