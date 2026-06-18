<?php
/**
 * Deploy script — upload file ini ke server via Hostinger File Manager
 * Path: public_html/public/deploy.php  (atau sesuai struktur server)
 * Akses: https://masnurhudanganjuk.pbltifnganjuk.com/deploy.php?token=masnur2025
 * HAPUS file ini setelah selesai deploy!
 */

$token = $_GET['token'] ?? '';
if ($token !== 'masnur2025') {
    http_response_code(403);
    die(json_encode(['status' => 'error', 'message' => 'Forbidden']));
}

header('Content-Type: application/json');

// Cari root Laravel (satu level di atas public/)
$base = dirname(__DIR__);

$results = [];

// 1. git pull
exec("cd " . escapeshellarg($base) . " && git pull origin main 2>&1", $out1, $code1);
$results['git_pull'] = ['code' => $code1, 'output' => implode("\n", $out1)];

// 2. route:clear
exec("cd " . escapeshellarg($base) . " && php artisan route:clear 2>&1", $out2, $code2);
$results['route_clear'] = ['code' => $code2, 'output' => implode("\n", $out2)];

// 3. config:clear
exec("cd " . escapeshellarg($base) . " && php artisan config:clear 2>&1", $out3, $code3);
$results['config_clear'] = ['code' => $code3, 'output' => implode("\n", $out3)];

// 4. cache:clear
exec("cd " . escapeshellarg($base) . " && php artisan cache:clear 2>&1", $out4, $code4);
$results['cache_clear'] = ['code' => $code4, 'output' => implode("\n", $out4)];

echo json_encode(['status' => 'done', 'results' => $results], JSON_PRETTY_PRINT);
