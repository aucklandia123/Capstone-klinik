<?php
include 'koneksi.php';

$cols = [
    'nomor_antrean VARCHAR(20) NULL',
    "poli_tujuan VARCHAR(100) NULL DEFAULT 'Poli Gigi & Mulut'",
    "loket_meja VARCHAR(100) NULL DEFAULT 'Ruang Poli Gigi & Mulut - Meja 1'",
    'waktu_panggil DATETIME NULL',
    'suhu_tubuh VARCHAR(10) NULL',
    'tekanan_darah VARCHAR(20) NULL',
    'nadi VARCHAR(10) NULL',
    'berat_badan VARCHAR(10) NULL',
    'tinggi_badan VARCHAR(10) NULL',
    'skala_nyeri TINYINT NULL',
    'onset_keluhan VARCHAR(100) NULL',
    'lokasi_keluhan VARCHAR(100) NULL',
    'kualitas_nyeri VARCHAR(100) NULL',
    'faktor_pemberat TEXT NULL',
    'faktor_peringan TEXT NULL',
    'obat_sudah_diminum TEXT NULL',
    'catatan_anamnesa TEXT NULL'
];

echo "<pre>";
foreach ($cols as $col) {
    $parts = explode(' ', $col);
    $name = $parts[0];
    $cek = mysqli_query($koneksi, "SHOW COLUMNS FROM kunjungan LIKE '$name'");
    if (mysqli_num_rows($cek) == 0) {
        $r = mysqli_query($koneksi, "ALTER TABLE kunjungan ADD COLUMN $col");
        echo ($r ? "✅ OK: " : "❌ FAIL: " . mysqli_error($koneksi) . " — ") . $name . "\n";
    } else {
        echo "⚡ EXISTS: $name\n";
    }
}
echo "\nSelesai!";
echo "</pre>";
?>
