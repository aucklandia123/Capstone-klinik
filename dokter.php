<?php
include 'koneksi.php';
include 'helper_antrean.php';

$pesan = "";
$pasien_diperiksa = null;

// 🔍 AMBIL KATA KUNCI PENCARIAN
$search_keyword = "";
if (isset($_GET['search'])) {
    $search_keyword = mysqli_real_escape_string($koneksi, $_GET['search']);
}

// 🔵 AKSI: MASUKKAN PASIEN LAMA KE ANTREAN
if (isset($_GET['aksi']) && $_GET['aksi'] == 'antreskan') {
    $id_pasien_pilih = mysqli_real_escape_string($koneksi, $_GET['id_pasien']);
    $tanggal_hari_ini = date('Y-m-d');
    $cek_antrean = mysqli_query($koneksi, "SELECT id_kunjungan FROM kunjungan WHERE id_pasien = '$id_pasien_pilih' AND DATE(tanggal_kunjungan) = '$tanggal_hari_ini' AND status_antrean NOT IN ('Selesai','Batal')");
    if (mysqli_num_rows($cek_antrean) == 0) {
        $nomor_baru = generate_nomor_antrean($koneksi, 'Poli Gigi & Mulut', $tanggal_hari_ini);
        mysqli_query($koneksi, "INSERT INTO kunjungan (id_pasien, nomor_antrean, poli_tujuan, loket_meja, tanggal_kunjungan, keluhan, status_antrean) VALUES ('$id_pasien_pilih', '$nomor_baru', 'Poli Gigi & Mulut', 'Ruang Poli Gigi & Mulut - Meja 1', '$tanggal_hari_ini', 'Kunjungan Ulang', 'Menunggu')");
        $pesan = "✅ Pasien lama berhasil dimasukkan ke antrean dengan No: <strong>$nomor_baru</strong>!";
    } else {
        $pesan = "⚠️ Pasien sudah ada di antrean hari ini!";
    }
}

// 🟢 AKSI: PANGGIL PASIEN (SET DIPERIKSA)
if (isset($_GET['aksi']) && $_GET['aksi'] == 'periksa') {
    $id_kunjungan_pilih = mysqli_real_escape_string($koneksi, $_GET['id']);
    $waktu_sekarang = date('Y-m-d H:i:s');
    mysqli_query($koneksi, "UPDATE kunjungan SET status_antrean = 'Menunggu' WHERE status_antrean = 'Diperiksa'");
    mysqli_query($koneksi, "UPDATE kunjungan SET status_antrean = 'Diperiksa', waktu_panggil = '$waktu_sekarang' WHERE id_kunjungan = '$id_kunjungan_pilih'");
}

// 🔴 AKSI: BATAL
if (isset($_GET['aksi']) && $_GET['aksi'] == 'batal') {
    $id_kunjungan_batal = mysqli_real_escape_string($koneksi, $_GET['id']);
    mysqli_query($koneksi, "UPDATE kunjungan SET status_antrean = 'Batal' WHERE id_kunjungan = '$id_kunjungan_batal'");
}

// 💾 AKSI: SIMPAN REKAM MEDIS + ANAMNESA
if (isset($_POST['simpan_rekam_medis'])) {
    $id_kunjungan  = mysqli_real_escape_string($koneksi, $_POST['id_kunjungan']);
    $id_pasien     = mysqli_real_escape_string($koneksi, $_POST['id_pasien']);
    $nama_edit     = mysqli_real_escape_string($koneksi, $_POST['nama_lengkap']);
    $tgl_lahir_edit= mysqli_real_escape_string($koneksi, $_POST['tanggal_lahir']);
    $gender_edit   = mysqli_real_escape_string($koneksi, $_POST['gender']);
    $alamat_edit   = mysqli_real_escape_string($koneksi, $_POST['alamat']);
    $keluhan_edit  = mysqli_real_escape_string($koneksi, $_POST['keluhan']);
    $diagnosa      = mysqli_real_escape_string($koneksi, $_POST['diagnosa']);
    $terapi        = mysqli_real_escape_string($koneksi, $_POST['terapi_penanganan']);
    $riwayat_baru  = mysqli_real_escape_string($koneksi, $_POST['riwayat_penyakit']);

    // Anamnesa Gigi
    $td            = mysqli_real_escape_string($koneksi, $_POST['tekanan_darah'] ?? '');
    $nadi          = mysqli_real_escape_string($koneksi, $_POST['nadi'] ?? '');
    $skala         = intval($_POST['skala_nyeri'] ?? 0);
    $onset         = mysqli_real_escape_string($koneksi, $_POST['onset_keluhan'] ?? '');
    $lokasi        = mysqli_real_escape_string($koneksi, $_POST['lokasi_keluhan'] ?? '');
    $kualitas      = mysqli_real_escape_string($koneksi, $_POST['kualitas_nyeri'] ?? '');
    $pemberat      = mysqli_real_escape_string($koneksi, $_POST['faktor_pemberat'] ?? '');
    $peringan      = mysqli_real_escape_string($koneksi, $_POST['faktor_peringan'] ?? '');
    $obat_sdh      = mysqli_real_escape_string($koneksi, $_POST['obat_sudah_diminum'] ?? '');
    $catatan       = mysqli_real_escape_string($koneksi, $_POST['catatan_anamnesa'] ?? '');

    mysqli_query($koneksi, "UPDATE pasien SET nama_lengkap='$nama_edit', tanggal_lahir='$tgl_lahir_edit', gender='$gender_edit', alamat='$alamat_edit', riwayat_penyakit='$riwayat_baru' WHERE id_pasien='$id_pasien'");
    mysqli_query($koneksi, "UPDATE kunjungan SET
        keluhan='$keluhan_edit', diagnosa='$diagnosa', terapi_penanganan='$terapi', status_antrean='Selesai',
        tekanan_darah='$td', nadi='$nadi',
        skala_nyeri=$skala, onset_keluhan='$onset', lokasi_keluhan='$lokasi', kualitas_nyeri='$kualitas',
        faktor_pemberat='$pemberat', faktor_peringan='$peringan', obat_sudah_diminum='$obat_sdh', catatan_anamnesa='$catatan'
        WHERE id_kunjungan='$id_kunjungan'");
    $pesan = "✅ Rekam medis & anamnesa berhasil disimpan!";
}

// QUERY PASIEN DIPERIKSA
$cek_diperiksa = mysqli_query($koneksi, "SELECT k.*, p.nama_lengkap, p.tanggal_lahir, p.gender, p.alamat, p.riwayat_penyakit FROM kunjungan k JOIN pasien p ON k.id_pasien = p.id_pasien WHERE k.status_antrean = 'Diperiksa' LIMIT 1");
if ($cek_diperiksa && mysqli_num_rows($cek_diperiksa) > 0) {
    $pasien_diperiksa = mysqli_fetch_assoc($cek_diperiksa);
    $id_p_aktif = $pasien_diperiksa['id_pasien'];
    $hitung_kunjungan = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM kunjungan WHERE id_pasien='$id_p_aktif' AND status_antrean='Selesai'");
    $data_hitung = mysqli_fetch_assoc($hitung_kunjungan);
    $status_pasien_label = ($data_hitung['total'] > 0) ? "Pasien Lama" : "Pasien Baru";
}

// QUERY ANTREAN AKTIF
$daftar_antrean = mysqli_query($koneksi, "SELECT k.id_kunjungan, k.nomor_antrean, p.nama_lengkap, p.tanggal_lahir, k.keluhan FROM kunjungan k JOIN pasien p ON k.id_pasien = p.id_pasien WHERE k.status_antrean = 'Menunggu' ORDER BY k.id_kunjungan ASC");

// QUERY MASTER DATA PASIEN
if (!empty($search_keyword)) {
    $query_master_pasien = "SELECT * FROM pasien WHERE nama_lengkap LIKE '%$search_keyword%' ORDER BY nama_lengkap ASC";
} else {
    $query_master_pasien = "SELECT * FROM pasien ORDER BY id_pasien DESC LIMIT 5";
}
$master_pasien = mysqli_query($koneksi, $query_master_pasien);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ruang Dokter - Praktek Mandiri drg. Azwari</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --bg: #f0f4f8;
            --white: #ffffff;
            --blue: #2563eb;
            --blue-light: #eff6ff;
            --green: #16a34a;
            --green-light: #f0fdf4;
            --red: #dc2626;
            --red-light: #fef2f2;
            --amber: #d97706;
            --amber-light: #fffbeb;
            --teal: #0d9488;
            --teal-light: #f0fdfa;
            --purple: #7c3aed;
            --purple-light: #f5f3ff;
            --text: #1e293b;
            --text-mid: #475569;
            --text-light: #94a3b8;
            --border: #e2e8f0;
            --radius: 12px;
            --shadow: 0 1px 3px rgba(0,0,0,0.07), 0 4px 16px rgba(0,0,0,0.04);
        }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* ===== TOPBAR ===== */
        .topbar {
            background: var(--white);
            border-bottom: 1px solid var(--border);
            padding: 12px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            box-shadow: 0 1px 4px rgba(0,0,0,0.05);
        }
        .topbar-brand { display: flex; align-items: center; gap: 10px; }
        .topbar-icon {
            width: 38px; height: 38px;
            background: linear-gradient(135deg,#16a34a,#15803d);
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-size: 18px;
        }
        .topbar-title { font-size: 15px; font-weight: 800; color: var(--text); }
        .topbar-sub { font-size: 11px; color: var(--text-light); font-weight: 500; }
        .topbar-nav { display: flex; gap: 8px; align-items: center; }
        .nav-btn {
            padding: 7px 14px; border-radius: 8px; font-size: 12px; font-weight: 700;
            text-decoration: none; border: 1px solid var(--border); color: var(--text-mid);
            background: var(--white); display: flex; align-items: center; gap: 5px;
            transition: all 0.15s;
        }
        .nav-btn:hover { background: var(--blue-light); color: var(--blue); border-color: #bfdbfe; }
        .nav-btn.active { background: var(--green); color: white; border-color: var(--green); }

        /* ===== LAYOUT ===== */
        .main-wrap {
            display: grid;
            grid-template-columns: 320px 1fr;
            gap: 20px;
            padding: 20px;
            flex: 1;
        }

        .sidebar { display: flex; flex-direction: column; gap: 16px; }

        .card {
            background: var(--white);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            border: 1px solid var(--border);
            overflow: hidden;
        }
        .card-header {
            padding: 14px 18px;
            border-bottom: 1px solid var(--border);
            display: flex; align-items: center; justify-content: space-between;
        }
        .card-title { font-size: 13px; font-weight: 700; display: flex; align-items: center; gap: 7px; }
        .card-body { padding: 16px 18px; }

        /* ===== ANTREAN LIST ===== */
        .antrean-item {
            display: flex; align-items: center; justify-content: space-between;
            padding: 10px 12px; border-radius: 8px; border: 1px solid var(--border);
            margin-bottom: 8px; background: #fafafa;
            gap: 8px;
        }
        .antrean-item:last-child { margin-bottom: 0; }
        .antrean-no {
            background: var(--blue); color: white;
            font-size: 11px; font-weight: 800; padding: 3px 8px;
            border-radius: 6px; min-width: 44px; text-align: center;
        }
        .antrean-nama { font-size: 13px; font-weight: 600; }
        .antrean-keluhan { font-size: 11px; color: var(--text-mid); margin-top: 2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 120px; }
        .btn-sm {
            padding: 5px 10px; font-size: 11px; font-weight: 700; border-radius: 6px;
            border: none; cursor: pointer; text-decoration: none; white-space: nowrap;
            display: inline-flex; align-items: center; gap: 4px;
        }
        .btn-green { background: var(--green); color: white; }
        .btn-red { background: var(--red); color: white; }
        .btn-blue { background: var(--blue); color: white; }

        /* ===== SEARCH ===== */
        .search-row { display: flex; gap: 6px; margin-bottom: 12px; }
        .search-input {
            flex: 1; padding: 8px 12px; font-size: 12px;
            border: 1px solid var(--border); border-radius: 8px; outline: none;
            font-family: inherit;
        }
        .search-input:focus { border-color: var(--blue); }

        /* ===== MASTER PASIEN ===== */
        .pasien-item {
            display: flex; align-items: center; justify-content: space-between;
            padding: 8px 10px; border-radius: 8px; border: 1px solid var(--border);
            margin-bottom: 6px; gap: 8px;
        }
        .pasien-nama { font-size: 12px; font-weight: 600; }
        .pasien-info { font-size: 11px; color: var(--text-mid); }

        /* ===== RUANG PERIKSA ===== */
        .periksa-wrap {
            display: flex; flex-direction: column; gap: 16px;
        }

        .periksa-header {
            display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;
        }
        .periksa-title { font-size: 16px; font-weight: 800; display: flex; align-items: center; gap: 8px; }
        .badge {
            font-size: 11px; font-weight: 700; padding: 3px 10px; border-radius: 20px;
        }
        .badge-baru { background: #dcfce7; color: #15803d; }
        .badge-lama { background: #dbeafe; color: #1d4ed8; }

        /* Pasien info strip */
        .pasien-strip {
            display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 10px;
        }
        .strip-field label {
            display: block; font-size: 10px; font-weight: 700; color: var(--text-light);
            text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 3px;
        }
        .strip-input {
            width: 100%; padding: 8px 10px; font-size: 13px;
            border: 1px solid var(--border); border-radius: 8px; outline: none;
            font-family: inherit; color: var(--text); background: white;
        }
        .strip-input:focus { border-color: var(--blue); box-shadow: 0 0 0 3px rgba(37,99,235,0.08); }
        select.strip-input { cursor: pointer; }

        /* Section divider */
        .section-label {
            font-size: 12px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.8px;
            color: var(--text-mid); padding: 8px 14px;
            background: var(--bg); border-radius: 8px;
            border-left: 3px solid var(--blue);
            margin: 4px 0;
        }

        /* Vital signs grid */
        .vitals-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
        }

        /* Anamnesa grid */
        .anamnesa-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }

        /* Skala nyeri slider */
        .skala-wrap { display: flex; align-items: center; gap: 10px; }
        .skala-slider {
            flex: 1; -webkit-appearance: none; height: 6px;
            border-radius: 4px; outline: none; cursor: pointer;
            background: linear-gradient(to right, #22c55e 0%, #facc15 50%, #ef4444 100%);
        }
        .skala-slider::-webkit-slider-thumb {
            -webkit-appearance: none; width: 18px; height: 18px;
            border-radius: 50%; background: white;
            border: 2px solid var(--blue); cursor: pointer;
            box-shadow: 0 1px 4px rgba(0,0,0,0.2);
        }
        .skala-val {
            width: 32px; height: 32px; border-radius: 50%;
            background: var(--blue); color: white;
            font-size: 13px; font-weight: 800;
            display: flex; align-items: center; justify-content: center;
        }

        /* Textarea */
        .rm-textarea {
            width: 100%; padding: 10px 12px; font-size: 13px;
            border: 1px solid var(--border); border-radius: 8px; outline: none;
            font-family: inherit; resize: vertical; color: var(--text);
        }
        .rm-textarea:focus { border-color: var(--blue); box-shadow: 0 0 0 3px rgba(37,99,235,0.08); }

        /* Submit btn */
        .btn-simpan {
            width: 100%; padding: 14px; background: var(--green);
            color: white; border: none; border-radius: 10px;
            font-size: 15px; font-weight: 800; cursor: pointer;
            display: flex; align-items: center; justify-content: center; gap: 8px;
            transition: background 0.15s;
        }
        .btn-simpan:hover { background: #15803d; }

        /* Alert */
        .alert-success {
            padding: 12px 16px; background: #dcfce7; color: #15803d;
            border-radius: 10px; font-weight: 700; font-size: 13px;
            border: 1px solid #bbf7d0; display: flex; align-items: center; gap: 8px;
        }
        .alert-warning {
            padding: 12px 16px; background: #fffbeb; color: #92400e;
            border-radius: 10px; font-weight: 700; font-size: 13px;
            border: 1px solid #fde68a;
        }

        /* Empty state */
        .empty-state {
            text-align: center; padding: 60px 20px; color: var(--text-light);
        }
        .empty-state .icon { font-size: 48px; margin-bottom: 12px; }
        .empty-state p { font-size: 14px; font-weight: 600; }
        .empty-state small { font-size: 12px; }

        /* Responsive */
        @media (max-width: 1024px) {
            .main-wrap { grid-template-columns: 280px 1fr; }
            .vitals-grid { grid-template-columns: repeat(3, 1fr); }
        }
        @media (max-width: 768px) {
            .main-wrap { grid-template-columns: 1fr; }
            .topbar-nav { display: none; }
            .vitals-grid { grid-template-columns: repeat(2, 1fr); }
            .anamnesa-grid { grid-template-columns: 1fr; }
            .pasien-strip { grid-template-columns: 1fr 1fr; }
        }
        @media (max-width: 480px) {
            .main-wrap { padding: 12px; gap: 12px; }
            .vitals-grid { grid-template-columns: 1fr 1fr; }
            .pasien-strip { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<!-- TOPBAR -->
<div class="topbar">
    <div class="topbar-brand">
        <div class="topbar-icon">🩺</div>
        <div>
            <div class="topbar-title">Ruang Dokter</div>
            <div class="topbar-sub">Praktek Mandiri drg. Azwari</div>
        </div>
    </div>
    <div class="topbar-nav">
        <a href="dashboard_admin.php" class="nav-btn">🏠 Dashboard</a>
        <a href="pengumuman_antrean.php" class="nav-btn">📢 Antrean</a>
        <a href="monitor_antrean.php" target="_blank" class="nav-btn">📺 Monitor TV</a>
        <a href="laporan.php" target="_blank" class="nav-btn">📥 Laporan</a>
        <a href="dokter.php" class="nav-btn active">🩺 Ruang Dokter</a>
    </div>
</div>

<div class="main-wrap">

    <!-- ===== SIDEBAR KIRI ===== -->
    <div class="sidebar">

        <?php if ($pesan): ?>
            <div class="<?php echo strpos($pesan,'✅') !== false ? 'alert-success' : 'alert-warning'; ?>">
                <?php echo $pesan; ?>
            </div>
        <?php endif; ?>

        <!-- BOX: ANTREAN AKTIF -->
        <div class="card">
            <div class="card-header">
                <div class="card-title">📋 Antrean Menunggu</div>
                <span style="font-size:11px;color:var(--text-light);font-weight:600;">
                    <?php
                    $cnt = $daftar_antrean ? mysqli_num_rows($daftar_antrean) : 0;
                    echo $cnt . ' pasien';
                    ?>
                </span>
            </div>
            <div class="card-body" style="padding:12px;">
                <?php if (!$daftar_antrean || mysqli_num_rows($daftar_antrean) == 0): ?>
                    <p style="color:var(--text-light);font-size:12px;text-align:center;padding:16px 0;">
                        Belum ada pasien dalam antrean aktif.
                    </p>
                <?php else: ?>
                    <?php while($row = mysqli_fetch_assoc($daftar_antrean)): ?>
                        <div class="antrean-item">
                            <div class="antrean-no"><?php echo htmlspecialchars($row['nomor_antrean'] ?: '#'); ?></div>
                            <div style="flex:1;min-width:0;">
                                <div class="antrean-nama"><?php echo htmlspecialchars($row['nama_lengkap']); ?></div>
                                <div class="antrean-keluhan"><?php echo htmlspecialchars($row['keluhan']); ?></div>
                            </div>
                            <div style="display:flex;gap:4px;flex-shrink:0;">
                                <a href="dokter.php?aksi=periksa&id=<?php echo $row['id_kunjungan']; ?>" class="btn-sm btn-green">▶ Panggil</a>
                                <a href="dokter.php?aksi=batal&id=<?php echo $row['id_kunjungan']; ?>" class="btn-sm btn-red" onclick="return confirm('Batalkan antrean ini?')">✕</a>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- BOX: BUKU REGISTRASI -->
        <div class="card">
            <div class="card-header">
                <div class="card-title">🔍 Buku Registrasi Pasien</div>
            </div>
            <div class="card-body">
                <form action="dokter.php" method="GET" class="search-row">
                    <input type="text" name="search" class="search-input" placeholder="Ketik nama pasien..." value="<?php echo htmlspecialchars($search_keyword); ?>">
                    <button type="submit" class="btn-sm btn-blue" style="padding:8px 12px;">Cari</button>
                    <?php if(!empty($search_keyword)): ?>
                        <a href="dokter.php" class="btn-sm" style="background:#e2e8f0;color:#333;padding:8px 10px;">✕</a>
                    <?php endif; ?>
                </form>

                <?php if (!$master_pasien || mysqli_num_rows($master_pasien) == 0): ?>
                    <p style="color:var(--text-light);font-size:12px;text-align:center;padding:12px 0;">Pasien tidak ditemukan.</p>
                <?php else: ?>
                    <?php while($p = mysqli_fetch_assoc($master_pasien)): ?>
                        <div class="pasien-item">
                            <div style="min-width:0;">
                                <div class="pasien-nama"><?php echo htmlspecialchars($p['nama_lengkap']); ?></div>
                                <div class="pasien-info"><?php echo date('d M Y', strtotime($p['tanggal_lahir'])); ?> · <?php echo htmlspecialchars(substr($p['alamat'],0,30)); ?>…</div>
                            </div>
                            <a href="dokter.php?aksi=antreskan&id_pasien=<?php echo $p['id_pasien']; ?>" class="btn-sm btn-blue" style="flex-shrink:0;">+ Antrean</a>
                        </div>
                    <?php endwhile; ?>
                <?php endif; ?>
            </div>
        </div>

    </div><!-- end sidebar -->

    <!-- ===== RUANG PERIKSA ===== -->
    <div class="card" style="height:fit-content;">
        <div class="card-header" style="border-left: 4px solid var(--green); padding:16px 20px;">
            <div class="periksa-title">
                🩺 Ruang Pemeriksaan
                <?php if($pasien_diperiksa): ?>
                    <span class="badge <?php echo ($status_pasien_label == 'Pasien Lama') ? 'badge-lama' : 'badge-baru'; ?>">
                        <?php echo $status_pasien_label; ?>
                    </span>
                <?php endif; ?>
            </div>
            <?php if($pasien_diperiksa): ?>
                <div style="font-size:11px;color:var(--text-light);font-weight:600;">
                    No. <?php echo htmlspecialchars($pasien_diperiksa['nomor_antrean'] ?? '-'); ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="card-body">
            <?php if ($pasien_diperiksa == null): ?>
                <div class="empty-state">
                    <div class="icon">🪑</div>
                    <p>Belum ada pasien yang dipanggil</p>
                    <small>Pilih pasien dari antrean di sebelah kiri, lalu klik <strong>▶ Panggil</strong></small>
                </div>

            <?php else: ?>
            <form action="" method="POST">
                <input type="hidden" name="id_kunjungan" value="<?php echo $pasien_diperiksa['id_kunjungan']; ?>">
                <input type="hidden" name="id_pasien" value="<?php echo $pasien_diperiksa['id_pasien']; ?>">

                <div class="periksa-wrap">

                    <!-- ── BAGIAN 1: DATA PASIEN ── -->
                    <div class="section-label">👤 Data Identitas Pasien</div>
                    <div class="pasien-strip">
                        <div class="strip-field">
                            <label>Nama Lengkap</label>
                            <input type="text" name="nama_lengkap" class="strip-input" value="<?php echo htmlspecialchars($pasien_diperiksa['nama_lengkap']); ?>" required>
                        </div>
                        <div class="strip-field">
                            <label>Tanggal Lahir</label>
                            <input type="date" name="tanggal_lahir" class="strip-input" value="<?php echo $pasien_diperiksa['tanggal_lahir']; ?>" required>
                        </div>
                        <div class="strip-field">
                            <label>Jenis Kelamin</label>
                            <select name="gender" class="strip-input" required>
                                <option value="Laki-laki" <?php echo $pasien_diperiksa['gender']=='Laki-laki'?'selected':''; ?>>Laki-laki</option>
                                <option value="Perempuan" <?php echo $pasien_diperiksa['gender']=='Perempuan'?'selected':''; ?>>Perempuan</option>
                                <option value="-" <?php echo $pasien_diperiksa['gender']=='-'?'selected':''; ?>>-</option>
                            </select>
                        </div>
                        <div class="strip-field" style="grid-column: span 2;">
                            <label>Alamat Tinggal</label>
                            <input type="text" name="alamat" class="strip-input" value="<?php echo htmlspecialchars($pasien_diperiksa['alamat']); ?>" required>
                        </div>
                        <div class="strip-field">
                            <label>Riwayat Alergi & Penyakit</label>
                            <input type="text" name="riwayat_penyakit" class="strip-input" value="<?php echo htmlspecialchars($pasien_diperiksa['riwayat_penyakit']); ?>" placeholder="Contoh: Alergi amoxicillin">
                        </div>
                    </div>

                    <!-- ── BAGIAN 2: KELUHAN UTAMA ── -->
                    <div class="section-label">🗣️ Keluhan Utama</div>
                    <div>
                        <label style="font-size:11px;font-weight:700;color:var(--text-light);text-transform:uppercase;letter-spacing:.5px;display:block;margin-bottom:4px;">Keluhan yang Disampaikan Pasien</label>
                        <textarea name="keluhan" class="rm-textarea" rows="2" required placeholder="Contoh: Gigi geraham bawah kiri terasa nyeri saat dikunyah"><?php echo htmlspecialchars($pasien_diperiksa['keluhan']); ?></textarea>
                    </div>

                    <!-- ── BAGIAN 3: ANAMNESA GIGI ── -->
                    <div class="section-label">🦷 Anamnesa Gigi</div>

                    <div class="anamnesa-grid">
                        <div class="strip-field">
                            <label>Onset / Sejak Kapan</label>
                            <input type="text" name="onset_keluhan" class="strip-input" value="<?php echo htmlspecialchars($pasien_diperiksa['onset_keluhan'] ?? ''); ?>" placeholder="Contoh: 3 hari yang lalu, sejak kemarin">
                        </div>
                        <div class="strip-field">
                            <label>Lokasi Gigi yang Sakit</label>
                            <select name="lokasi_keluhan" class="strip-input">
                                <?php
                                $lokasi_options = [
                                    '' => '-- Pilih Lokasi --',
                                    'RA Anterior (gigi depan atas)' => 'RA Anterior (gigi depan atas)',
                                    'RA Posterior Kanan (gigi belakang kanan atas)' => 'RA Posterior Kanan (gigi belakang kanan atas)',
                                    'RA Posterior Kiri (gigi belakang kiri atas)' => 'RA Posterior Kiri (gigi belakang kiri atas)',
                                    'RB Anterior (gigi depan bawah)' => 'RB Anterior (gigi depan bawah)',
                                    'RB Posterior Kanan (gigi belakang kanan bawah)' => 'RB Posterior Kanan (gigi belakang kanan bawah)',
                                    'RB Posterior Kiri (gigi belakang kiri bawah)' => 'RB Posterior Kiri (gigi belakang kiri bawah)',
                                    'Gusi / Jaringan Lunak' => 'Gusi / Jaringan Lunak',
                                    'Beberapa Area' => 'Beberapa Area',
                                ];
                                $savedLokasi = $pasien_diperiksa['lokasi_keluhan'] ?? '';
                                foreach ($lokasi_options as $val => $label) {
                                    $sel = ($savedLokasi === $val) ? 'selected' : '';
                                    echo "<option value=\"$val\" $sel>$label</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div class="strip-field">
                            <label>Sifat / Kualitas Nyeri</label>
                            <select name="kualitas_nyeri" class="strip-input">
                                <?php
                                $nyeri_opts = [
                                    '' => '-- Pilih Sifat Nyeri --',
                                    'Spontan (nyeri tanpa sebab)' => 'Spontan (nyeri tanpa sebab)',
                                    'Saat dikunyah / ditekan' => 'Saat dikunyah / ditekan',
                                    'Terhadap rangsang dingin' => 'Terhadap rangsang dingin',
                                    'Terhadap rangsang panas' => 'Terhadap rangsang panas',
                                    'Terhadap rangsang manis' => 'Terhadap rangsang manis',
                                    'Berdenyut-denyut' => 'Berdenyut-denyut',
                                    'Nyeri tajam / menusuk' => 'Nyeri tajam / menusuk',
                                    'Ngilu ringan' => 'Ngilu ringan',
                                    'Tidak nyeri (kontrol / tambal)' => 'Tidak nyeri (kontrol / tambal)',
                                ];
                                $savedKualitas = $pasien_diperiksa['kualitas_nyeri'] ?? '';
                                foreach ($nyeri_opts as $val => $label) {
                                    $sel = ($savedKualitas === $val) ? 'selected' : '';
                                    echo "<option value=\"$val\" $sel>$label</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div class="strip-field">
                            <label>Skala Nyeri (0 = tidak sakit, 10 = sangat sakit)</label>
                            <div class="skala-wrap">
                                <input type="range" name="skala_nyeri" class="skala-slider" min="0" max="10" value="<?php echo $pasien_diperiksa['skala_nyeri'] ?? 0; ?>" oninput="document.getElementById('skalaVal').textContent=this.value">
                                <div class="skala-val" id="skalaVal"><?php echo $pasien_diperiksa['skala_nyeri'] ?? 0; ?></div>
                            </div>
                        </div>
                        <div class="strip-field">
                            <label>Faktor Pemberat</label>
                            <input type="text" name="faktor_pemberat" class="strip-input" value="<?php echo htmlspecialchars($pasien_diperiksa['faktor_pemberat'] ?? ''); ?>" placeholder="Contoh: Minum dingin, dikunyah, malam hari">
                        </div>
                        <div class="strip-field">
                            <label>Faktor Peringan</label>
                            <input type="text" name="faktor_peringan" class="strip-input" value="<?php echo htmlspecialchars($pasien_diperiksa['faktor_peringan'] ?? ''); ?>" placeholder="Contoh: Setelah minum obat, berkumur">
                        </div>
                        <div class="strip-field" style="grid-column: span 2;">
                            <label>Obat yang Sudah Diminum</label>
                            <input type="text" name="obat_sudah_diminum" class="strip-input" value="<?php echo htmlspecialchars($pasien_diperiksa['obat_sudah_diminum'] ?? ''); ?>" placeholder="Contoh: Paracetamol 500mg, Asam Mefenamat, belum minum obat">
                        </div>
                        <div class="strip-field" style="grid-column: span 2;">
                            <label>Catatan Anamnesa Tambahan</label>
                            <textarea name="catatan_anamnesa" class="rm-textarea" rows="2" placeholder="Contoh: Pasien pernah tambal gigi yang sama 1 tahun lalu, tambalan lepas..."><?php echo htmlspecialchars($pasien_diperiksa['catatan_anamnesa'] ?? ''); ?></textarea>
                        </div>
                    </div>

                    <!-- ── BAGIAN 4: TANDA VITAL (Penting sebelum tindakan/anestesi) ── -->
                    <div class="section-label">💓 Tanda Vital <span style="font-size:10px;font-weight:500;color:var(--text-light);">(Penting sebelum tindakan / anestesi lokal)</span></div>
                    <div class="vitals-grid">
                        <div class="strip-field">
                            <label>Tekanan Darah</label>
                            <input type="text" name="tekanan_darah" class="strip-input" value="<?php echo htmlspecialchars($pasien_diperiksa['tekanan_darah'] ?? ''); ?>" placeholder="120/80">
                        </div>
                        <div class="strip-field">
                            <label>Nadi (x/menit)</label>
                            <input type="text" name="nadi" class="strip-input" value="<?php echo htmlspecialchars($pasien_diperiksa['nadi'] ?? ''); ?>" placeholder="80">
                        </div>
                    </div>

                    <!-- ── BAGIAN 5: REKAM MEDIS ── -->
                    <div class="section-label">📝 Rekam Medis & Tindakan</div>
                    <div style="display:flex;flex-direction:column;gap:10px;">
                        <div>
                            <label style="font-size:11px;font-weight:700;color:var(--text-light);text-transform:uppercase;letter-spacing:.5px;display:block;margin-bottom:4px;">Diagnosa</label>
                            <textarea name="diagnosa" class="rm-textarea" rows="2" placeholder="Contoh: Karies dentin gigi 36 / Pulpitis reversibel"><?php echo htmlspecialchars($pasien_diperiksa['diagnosa'] ?? ''); ?></textarea>
                        </div>
                        <div>
                            <label style="font-size:11px;font-weight:700;color:var(--text-light);text-transform:uppercase;letter-spacing:.5px;display:block;margin-bottom:4px;">Terapi Tindakan & Resep Obat</label>
                            <textarea name="terapi_penanganan" class="rm-textarea" rows="3" placeholder="Contoh: Tambal komposit gigi 36 / Amoxicillin 500mg 3x1"><?php echo htmlspecialchars($pasien_diperiksa['terapi_penanganan'] ?? ''); ?></textarea>
                        </div>
                    </div>

                    <!-- TOMBOL SIMPAN -->
                    <button type="submit" name="simpan_rekam_medis" class="btn-simpan">
                        ✓ Simpan Rekam Medis & Selesaikan Kunjungan
                    </button>

                </div><!-- end periksa-wrap -->
            </form>
            <?php endif; ?>
        </div>
    </div><!-- end card ruang periksa -->

</div><!-- end main-wrap -->

</body>
</html>
