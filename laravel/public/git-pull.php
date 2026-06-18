<?php
/**
 * Script deploy sederhana — akses via browser untuk pull dari git.
 * Hapus file ini setelah selesai deploy untuk keamanan.
 */

// Proteksi sederhana dengan token
$token = $_GET['token'] ?? '';
if ($token !== 'masnur2025deploy') {
    http_response_code(403);
    die('Forbidden');
}

header('Content-Type: text/plain');

$output = [];
$base   = dirname(__DIR__); // root project Laravel

// Pull dari git
exec("cd {$base} && git pull origin main 2>&1", $output);
echo "=== git pull ===\n";
echo implode("\n", $output) . "\n\n";

// Clear cache Laravel
$output2 = [];
exec("cd {$base} && php artisan config:clear 2>&1", $output2);
echo "=== config:clear ===\n";
echo implode("\n", $output2) . "\n\n";

$output3 = [];
exec("cd {$base} && php artisan route:clear 2>&1", $output3);
echo "=== route:clear ===\n";
echo implode("\n", $output3) . "\n\n";

$output4 = [];
exec("cd {$base} && php artisan cache:clear 2>&1", $output4);
echo "=== cache:clear ===\n";
echo implode("\n", $output4) . "\n";

echo "\nDone.";
