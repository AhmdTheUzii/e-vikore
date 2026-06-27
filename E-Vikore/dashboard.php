<?php
require_once __DIR__ . '/auth.php';
require_login();
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/nav.php';

$conn = db_connect();
$stats = [];
$tables = ['kriteria', 'bobot_kriteria', 'alternatif', 'penilaian'];
foreach ($tables as $table) {
    $result = $conn->query("SELECT COUNT(*) AS count FROM $table");
    $row = $result->fetch_assoc();
    $stats[$table] = (int)$row['count'];
}
$totalEntries = $stats['kriteria'] + $stats['alternatif'] + $stats['penilaian'];
$expectedPenilaian = max(1, $stats['kriteria'] * $stats['alternatif']);
$completeness = $stats['kriteria'] > 0 && $stats['alternatif'] > 0 ? min(100, round(($stats['penilaian'] / $expectedPenilaian) * 100)) : 0;
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard - E-Vikore</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/style.css" rel="stylesheet">
</head>
<body>
<?php render_nav('dashboard'); ?>
    <main class="main-content">
        <div class="container-fluid px-0">
        <div class="row g-4">
            <div class="col-12">
                <div class="page-header d-flex flex-column flex-md-row align-items-start align-items-md-center justify-content-between gap-3">
                    <div>
                        <h1 class="page-title">Dashboard</h1>
                        <p class="page-subtitle">Overview ringkas data dan langkah cepat untuk menjalankan alur E-Vikore.</p>
                    </div>
                    <div class="d-flex gap-2 flex-wrap">
                        <a href="kriteria.php" class="btn btn-outline-secondary"><i class="bi bi-list-check me-1"></i> Kriteria</a>
                        <a href="hitung_vikor.php" class="btn btn-primary"><i class="bi bi-calculator-fill me-1"></i> Mulai Perhitungan</a>
                    </div>
                </div>
            </div>

            <div class="col-12">
                <div class="row g-3">
                    <div class="col-sm-6 col-xl-3">
                        <div class="card card-stat">
                            <div class="card-body">
                                <div class="icon"><i class="bi bi-card-list fs-4"></i></div>
                                <div class="stat-title">Kriteria</div>
                                <div class="stat-value"><?php echo $stats['kriteria']; ?></div>
                                <p class="text-muted mb-0">Kelola kriteria benefit dan cost.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <div class="card card-stat">
                            <div class="card-body">
                                <div class="icon"><i class="bi bi-sliders fs-4"></i></div>
                                <div class="stat-title">Bobot Terisi</div>
                                <div class="stat-value"><?php echo $stats['bobot_kriteria']; ?></div>
                                <p class="text-muted mb-0">Bobot untuk setiap kriteria.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <div class="card card-stat">
                            <div class="card-body">
                                <div class="icon"><i class="bi bi-people-fill fs-4"></i></div>
                                <div class="stat-title">Alternatif</div>
                                <div class="stat-value"><?php echo $stats['alternatif']; ?></div>
                                <p class="text-muted mb-0">Jumlah pilihan yang dibandingkan.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <div class="card card-stat">
                            <div class="card-body">
                                <div class="icon"><i class="bi bi-journal-check fs-4"></i></div>
                                <div class="stat-title">Penilaian</div>
                                <div class="stat-value"><?php echo $stats['penilaian']; ?></div>
                                <p class="text-muted mb-0">Nilai yang telah dimasukkan.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-xl-8">
                <div class="card shadow-sm">
                    <div class="card-header">Kesiapan Data</div>
                    <div class="card-body">
                        <p class="mb-3">Perkiraan kelengkapan data untuk proses VIKOR. Pastikan semua kombinasi alternatif dan kriteria sudah terisi agar perhitungan optimal.</p>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between mb-1">
                                <span class="text-muted">Kriteria tersedia</span>
                                <strong><?php echo $stats['kriteria']; ?></strong>
                            </div>
                            <div class="progress" style="height: 10px;">
                                <div class="progress-bar bg-primary" role="progressbar" style="width: <?php echo min(100, $stats['kriteria'] * 10); ?>%;" aria-valuenow="<?php echo min(100, $stats['kriteria'] * 10); ?>" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between mb-1">
                                <span class="text-muted">Alternatif tersedia</span>
                                <strong><?php echo $stats['alternatif']; ?></strong>
                            </div>
                            <div class="progress" style="height: 10px;">
                                <div class="progress-bar bg-success" role="progressbar" style="width: <?php echo min(100, $stats['alternatif'] * 10); ?>%;" aria-valuenow="<?php echo min(100, $stats['alternatif'] * 10); ?>" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between mb-1">
                                <span class="text-muted">Kelengkapan penilaian</span>
                                <strong><?php echo $completeness; ?>%</strong>
                            </div>
                            <div class="progress" style="height: 10px;">
                                <div class="progress-bar bg-warning" role="progressbar" style="width: <?php echo $completeness; ?>%;" aria-valuenow="<?php echo $completeness; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                        </div>
                        <div class="d-flex gap-2 flex-wrap">
                            <a href="alternatif.php" class="btn btn-outline-secondary">Kelola Alternatif</a>
                            <a href="penilaian.php" class="btn btn-outline-secondary">Masukkan Penilaian</a>
                            <a href="hitung_vikor.php" class="btn btn-primary">Lihat Perhitungan</a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-xl-4">
                <div class="card shadow-sm h-100">
                    <div class="card-header">Catatan Cepat</div>
                    <div class="card-body">
                        <ul class="list-unstyled mb-0">
                            <li class="mb-3"><i class="bi bi-check-circle-fill text-primary me-2"></i>Pastikan semua kriteria diberi bobot.</li>
                            <li class="mb-3"><i class="bi bi-check-circle-fill text-success me-2"></i>Isi semua penilaian alternatif-kriteria.</li>
                            <li class="mb-3"><i class="bi bi-check-circle-fill text-warning me-2"></i>Jalankan hitung VIKOR saat data sudah lengkap.</li>
                            <li><i class="bi bi-check-circle-fill text-secondary me-2"></i>Cetak laporan setelah hasil tersimpan.</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
    </main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/app.js"></script>
</body>
</html>
