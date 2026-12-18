<?php
/**
 * AutoSage diagnosis model: multinomial Naive Bayes over word and word-pair counts.
 * Trained by ml/train.php from ml/dataset.csv. Weights are stored in data/model.json.
 */
const NB_STOP = ['a','an','the','my','i','is','are','was','it','its','this','that','and','or','of','to','in','on','at','with','when','while','car','vehicle','gari','hai','ho','ka','ki','ke','se','me','mein','par','there','has','have','very','please','some','for','from','be','been','am','also','hi','hello','problem','issue','he','hain','raha','rahi','rahe','ye','come','came','out','there','all','even','after','whole','very','bohat','now','does','do','after','then','just','you','meri','mera','if','as','get','gets','going','so'];

// Too vague to diagnose from on their own.
const NB_VAGUE = ['nois','noise','mak','make','weird','strange','bad','work','not','nahi','light','loud','driv','drive','speed','high','low','kharab','up','down','old','new','som','some'];

function nb_stem($w) {
    foreach (['ing' => 5, 'ed' => 5, 'es' => 6, 's' => 4] as $suf => $min) {
        $n = strlen($suf);
        if (strlen($w) >= $min && substr($w, -$n) === $suf && substr($w, -2) !== 'ss') {
            $w = substr($w, 0, -$n);
            break;
        }
    }
    $n = strlen($w);
    if ($n > 3 && $w[$n-1] === $w[$n-2] && !in_array($w[$n-1], ['l','s','e','o'], true)) $w = substr($w, 0, -1);
    if (strlen($w) > 4 && substr($w, -1) === 'e') $w = substr($w, 0, -1);
    return $w;
}

/** Text to features. Returns [all features, single words only]. */
function nb_features($text) {
    $t = strtolower($text);
    $t = preg_replace(
        ['~\ba\s*[/.]\s*c\b\.?~', "~n['’]t\b~", '~\bwont\b~', '~\bcant\b|\bcannot\b~', '~\b(dont|doesnt|isnt)\b~', '~\btires?\b~', '~\bhood\b~', '~\b(gas pedal|accelerator|race)\b~', '~\bhand brake\b~', '~\b(air ?con|air conditioner|air conditioning)\b~', '~\b(noises?|sounds?|awaaz|awaz)\b~', '~\b(nahin|nhi|nai)\b~'],
        ['ac', ' not', 'will not', 'can not', 'not', 'tyre', 'bonnet', 'accelerate', 'handbrake', 'ac', 'noise', 'nahi'], $t);
    preg_match_all('~[a-z0-9]+~', $t, $m);
    $words = [];
    foreach ($m[0] as $w) {
        if (in_array($w, NB_STOP, true)) continue;
        $words[] = nb_stem($w);
    }
    $f = $words;
    for ($i = 1; $i < count($words); $i++) $f[] = $words[$i-1] . '_' . $words[$i];
    return [$f, $words];
}

/**
 * $rows: list of [fault, text, category].
 * Each word's weight for a fault is smoothed towards how common the word is in that fault's
 * category, so related faults share evidence when a word is rare.
 */
function nb_train(array $rows, $beta = 6) {
    $counts = []; $tot = []; $docs = []; $vocab = []; $cat = []; $cc = []; $ct = [];
    foreach ($rows as $r) {
        list($label, $text, $c) = $r;
        $cat[$label] = $c;
        $docs[$label] = ($docs[$label] ?? 0) + 1;
        foreach (array_unique(nb_features($text)[0]) as $f) {
            $counts[$label][$f] = ($counts[$label][$f] ?? 0) + 1;
            $tot[$label] = ($tot[$label] ?? 0) + 1;
            $cc[$c][$f] = ($cc[$c][$f] ?? 0) + 1;
            $ct[$c] = ($ct[$c] ?? 0) + 1;
            $vocab[$f] = ($vocab[$f] ?? 0) + 1;
        }
    }
    return ['beta' => $beta, 'cat' => $cat, 'cc' => $cc, 'ct' => $ct, 'all' => array_sum($vocab), 'n' => count($rows), 'v' => count($vocab), 'docs' => $docs, 'tot' => $tot, 'counts' => $counts, 'vocab' => $vocab];
}

/** Returns ['scores' => fault => probability (sorted), 'known' => share of words the model has seen]. */
function nb_predict(array $m, $text) {
    list($features, $words) = nb_features($text);
    $features = array_unique($features);
    $words = array_unique($words);
    $known = $clear = 0;
    foreach ($words as $w) if (isset($m['vocab'][$w])) { $known++; if (!in_array($w, NB_VAGUE, true)) $clear++; }
    $log = [];
    foreach ($m['docs'] as $label => $d) {
        $s = log($d / $m['n']);
        $c = $m['cat'][$label];
        $den = $m['tot'][$label] + $m['beta'];
        foreach ($features as $f) {
            if (!isset($m['vocab'][$f])) continue;
            $base = $m['vocab'][$f] / $m['all'];
            $catp = (($m['cc'][$c][$f] ?? 0) + 8 * $base) / ($m['ct'][$c] + 8);
            $s += log((($m['counts'][$label][$f] ?? 0) + $m['beta'] * $catp) / $den);
        }
        $log[$label] = $s;
    }
    return ['scores' => nb_softmax($log, 1.6 + 0.12 * count($features)), 'known' => $words ? $known / count($words) : 0, 'hits' => $clear];
}

function nb_softmax(array $log, $temp = 1.6) {
    $max = max($log); $sum = 0; $p = [];
    foreach ($log as $k => $v) { $p[$k] = exp(($v - $max) / $temp); $sum += $p[$k]; }
    foreach ($p as $k => $v) $p[$k] = $v / $sum;
    arsort($p);
    return $p;
}

function nb_load() {
    static $m = null;
    if ($m === null) $m = json_decode(file_get_contents(__DIR__ . '/../data/model.json'), true);
    return $m;
}
