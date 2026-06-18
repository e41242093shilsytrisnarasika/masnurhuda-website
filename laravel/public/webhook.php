<?php
/**
 * GitHub Webhook Auto-Deploy
 * URL: https://masnurhudanganjuk.pbltifnganjuk.com/webhook.php
 * Secret: masnur_webhook_2025
 */

$secret  = 'masnur_webhook_2025';
$logFile = __DIR__ . '/../storage/logs/deploy.log';
$base    = dirname(__DIR__);

// Verifikasi signature dari GitHub
$payload   = file_get_contents('php://input');
$signature = $_SERVER['HTTP_X_HUB_SIGNATURE_256'] ?? '';
$expected  = 'sha256=' . hash_hmac('sha256', $payload, $secret);

if (!hash_equals($expected, $signature)) {
    http_response_code(403);
    file_put_contents($logFile, date('[Y-m-d H:i:s] ') . "Unauthorized webhook\n", FILE_APPEND);
    die('Forbidden');
}

// Hanya proses push ke branch main
$data   = json_decode($payload, true);
$branch = $data['ref'] ?? '';
if ($branch !== 'refs/heads/main') {
    http_response_code(200);
    die('Not main branch, skipped');
}

// Jalankan deploy
$output = [];
exec("cd {$base} && git pull origin main 2>&1", $output);
exec("cd {$base} && php artisan route:clear 2>&1", $output);
exec("cd {$base} && php artisan config:clear 2>&1", $output);
exec("cd {$base} && php artisan cache:clear 2>&1", $output);

$log = date('[Y-m-d H:i:s] ') . "Deploy triggered\n" . implode("\n", $output) . "\n---\n";
file_put_contents($logFile, $log, FILE_APPEND);

http_response_code(200);
echo json_encode(['status' => 'deployed', 'output' => $output]);
