<?php
// Simple GitHub webhook deployment script

// Load DEPLOY_SECRET from .env
$envFile = dirname(__DIR__) . '/.env';
foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
    if ($line[0] === '#' || !str_contains($line, '=')) continue;
    [$k, $v] = explode('=', $line, 2);
    $_ENV[trim($k)] = trim($v, " \t\"'");
}
define('SECRET', $_ENV['DEPLOY_SECRET'] ?? '');

$payload   = file_get_contents('php://input');
$signature = $_SERVER['HTTP_X_HUB_SIGNATURE_256'] ?? '';

if (!hash_equals('sha256=' . hash_hmac('sha256', $payload, SECRET), $signature)) {
    http_response_code(403);
    exit('Unauthorized');
}

$data = json_decode($payload, true);
if (($data['ref'] ?? '') !== 'refs/heads/main') {
    exit('Not main branch — skipped');
}

$root = dirname(__DIR__, 2); // /home/fastgoko/fast-net-laravel
$api  = $root . '/api';

$commands = [
    "cd {$root} && git pull origin main 2>&1",
    "cd {$api}  && php artisan migrate --force 2>&1",
    "cd {$api}  && php artisan config:cache 2>&1",
    "cd {$api}  && php artisan route:cache 2>&1",
];

$log = date('Y-m-d H:i:s') . " — Deploy triggered\n";
foreach ($commands as $cmd) {
    $output = shell_exec($cmd);
    $log   .= "$ {$cmd}\n{$output}\n";
}

file_put_contents($api . '/storage/logs/deploy.log', $log, FILE_APPEND);
echo "Deployed\n";
