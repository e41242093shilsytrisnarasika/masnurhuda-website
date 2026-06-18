<?php
try {
    $pdo = new PDO('mysql:host=127.0.0.1;port=3306;dbname=masjid_nurul_huda', 'root', '');
    // Ganti 6285808441941 dengan nomor yang benar
    $pdo->exec("UPDATE profil_masjid SET whatsapp = '6285808441941' WHERE id = 1");
    $row = $pdo->query("SELECT whatsapp FROM profil_masjid LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    echo "Nomor WA sekarang: " . $row['whatsapp'] . "\n";
    echo "Link WA: https://wa.me/" . $row['whatsapp'] . "\n";
} catch (Exception $e) {
    echo 'Error: ' . $e->getMessage();
}
