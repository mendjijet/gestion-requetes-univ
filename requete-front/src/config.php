<?php
declare(strict_types=1);

function loadEnv(string $file): void {
    if (!is_file($file)) return;
    $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) continue;
        [$k, $v] = array_pad(explode('=', $line, 2), 2, '');
        $_ENV[trim($k)] = trim($v, " \t\n\r\0\x0B\"'");
    }
}

loadEnv(__DIR__ . '/../.env');

define('API_URL',  $_ENV['API_URL']  ?? 'http://localhost:8080');
define('APP_NAME', $_ENV['APP_NAME'] ?? 'UD Requêtes');

// Détecte automatiquement le sous-dossier public (ex: /requete-front/public ou "")
$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/login.php');
$scriptDir  = rtrim(dirname($scriptName), '/');
if ($scriptDir === '.' || $scriptDir === '\\') $scriptDir = '';
define('BASE_PATH', $scriptDir);

date_default_timezone_set('Africa/Douala');