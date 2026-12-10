<?php
/** Centralised translation system: lang/en.php and lang/so.php return key => text arrays. */
function lang(): string
{
    $l = $_SESSION['lang'] ?? ($_COOKIE['ccms_lang'] ?? setting('default_language', 'en'));
    return in_array($l, ['en', 'so'], true) ? $l : 'en';
}

function t(string $key, array $replace = []): string
{
    static $dict = [];
    $l = lang();
    foreach (['en', $l] as $x) {
        if (!isset($dict[$x])) {
            $dict[$x] = require __DIR__ . '/../lang/' . $x . '.php';
        }
    }
    $s = $dict[$l][$key] ?? $dict['en'][$key] ?? $key;
    foreach ($replace as $k => $v) {
        $s = str_replace(':' . $k, (string)$v, $s);
    }
    return $s;
}
