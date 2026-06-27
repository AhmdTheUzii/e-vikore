<?php
require_once __DIR__ . '/auth.php';
require_login();
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/nav.php';

function format_number($value)
{
    return number_format((float)$value, 6, ',', '.');
}

$csrfToken = get_csrf_token();

$conn = db_connect();
$message = '';
$warnings = [];

// Ambil data kriteria dan bobot
$kriteria = [];
$result = $conn->query('SELECT k.id, k.kode, k.nama, k.tipe, COALESCE(b.bobot, 0) AS bobot FROM kriteria k LEFT JOIN bobot_kriteria b ON b.id_kriteria = k.id ORDER BY k.id');
while ($row = $result->fetch_assoc()) {
    $kriteria[$row['id']] = [
        'id' => (int)$row['id'],
        'kode' => $row['kode'],
        'nama' => $row['nama'],
        'tipe' => $row['tipe'],
        'bobot' => (float)$row['bobot'],
    ];
}

// Ambil data alternatif
$alternatif = [];
$result = $conn->query('SELECT id, kode, nama FROM alternatif ORDER BY id');
while ($row = $result->fetch_assoc()) {
    $alternatif[$row['id']] = $row;
}

// Ambil data penilaian
$nilaiPenilaian = [];
$result = $conn->query('SELECT id_alternatif, id_kriteria, nilai FROM penilaian');
while ($row = $result->fetch_assoc()) {
    $nilaiPenilaian[(int)$row['id_alternatif']][(int)$row['id_kriteria']] = (float)$row['nilai'];
}

$hasData = count($kriteria) > 0 && count($alternatif) > 0;
if (!$hasData) {
    $warnings[] = 'Data kriteria atau alternatif belum lengkap. Tambahkan data terlebih dahulu.';
}

if ($hasData) {
    $sumBobot = array_sum(array_column($kriteria, 'bobot'));
    if ($sumBobot <= 0) {
        $warnings[] = 'Jumlah bobot kriteria harus lebih besar dari nol. Periksa kembali bobot kriteria.';
    } else {
        foreach ($kriteria as &$krit) {
            $krit['bobot_norm'] = $krit['bobot'] / $sumBobot;
        }
        unset($krit);
    }
}

$missingCount = 0;
foreach ($alternatif as $altId => $alt) {
    foreach ($kriteria as $kritId => $krit) {
        if (!isset($nilaiPenilaian[$altId][$kritId])) {
            $missingCount++;
        }
    }
}
if ($missingCount > 0) {
    $warnings[] = 'Masih ada ' . $missingCount . ' nilai penilaian yang belum diisi. Lengkapi semua kombinasi alternatif-kriteria.';
}

$nilaiIdeal = [];
$terms = [];
if (empty($warnings)) {
    foreach ($kriteria as $kritId => $krit) {
        $values = [];
        foreach ($alternatif as $altId => $alt) {
            $values[] = $nilaiPenilaian[$altId][$kritId] ?? 0.0;
        }
        if ($krit['tipe'] === 'benefit') {
            $fStar = max($values);
            $fMinus = min($values);
        } else {
            $fStar = min($values);
            $fMinus = max($values);
        }
        $nilaiIdeal[$kritId] = [
            'kode' => $krit['kode'],
            'nama' => $krit['nama'],
            'tipe' => $krit['tipe'],
            'f_star' => $fStar,
            'f_minus' => $fMinus,
            'bobot' => $krit['bobot'],
            'bobot_norm' => $krit['bobot_norm'],
        ];
        $denom = $fStar - $fMinus;
        if (abs($denom) < 0.000001) {
            $denom = 1.0;
        }
        foreach ($alternatif as $altId => $alt) {
            $nilai = $nilaiPenilaian[$altId][$kritId] ?? 0.0;
            $termValue = $krit['bobot_norm'] * (($fStar - $nilai) / $denom);
            $terms[$altId][$kritId] = $termValue;
        }
    }
}

$nilaiSR = [];
if (empty($warnings)) {
    foreach ($alternatif as $altId => $alt) {
        $s = 0.0;
        $r = 0.0;
        foreach ($kriteria as $kritId => $krit) {
            $termValue = $terms[$altId][$kritId] ?? 0.0;
            $s += $termValue;
            if ($termValue > $r) {
                $r = $termValue;
            }
        }
        $nilaiSR[$altId] = ['S' => $s, 'R' => $r];
    }
}

$nilaiAkhir = [];
if (empty($warnings)) {
    $allS = array_column($nilaiSR, 'S');
    $allR = array_column($nilaiSR, 'R');
    $Smin = min($allS);
    $Smax = max($allS);
    $Rmin = min($allR);
    $Rmax = max($allR);
    $v = 0.5;
    foreach ($alternatif as $altId => $alt) {
        $Si = $nilaiSR[$altId]['S'];
        $Ri = $nilaiSR[$altId]['R'];
        $Snorm = ($Smax - $Smin) < 0.000001 ? 0.0 : ($Si - $Smin) / ($Smax - $Smin);
        $Rnorm = ($Rmax - $Rmin) < 0.000001 ? 0.0 : ($Ri - $Rmin) / ($Rmax - $Rmin);
        $Qi = $v * $Snorm + (1 - $v) * $Rnorm;
        $nilaiAkhir[$altId] = [
            'id' => $altId,
            'kode' => $alt['kode'],
            'nama' => $alt['nama'],
            'S' => $Si,
            'R' => $Ri,
            'Q' => $Qi,
            'Snorm' => $Snorm,
            'Rnorm' => $Rnorm,
        ];
    }
    usort($nilaiAkhir, function ($a, $b) {
        return $a['Q'] <=> $b['Q'];
    });
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_result']) && empty($warnings)) {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!validate_csrf_token($csrf)) {
        $warnings[] = 'Token keamanan tidak valid. Muat ulang halaman dan coba lagi.';
    } else {
        $conn->begin_transaction();
        try {
        $conn->query('DELETE FROM hasil_perankingan');
        $conn->query('DELETE FROM hasil_vikor');
        $insertH = $conn->prepare('INSERT INTO hasil_vikor (id_alternatif, nilai_s, nilai_r, nilai_q, v) VALUES (?, ?, ?, ?, ?)');
        $insertP = $conn->prepare('INSERT INTO hasil_perankingan (id_alternatif, id_hasil_vikor, peringkat, keterangan, rekomendasi) VALUES (?, ?, ?, ?, ?)');
        foreach ($nilaiAkhir as $rank => $row) {
            $peringkat = $rank + 1;
            $keterangan = 'Peringkat ' . $peringkat;
            $rekomendasi = '';
            if ($peringkat <= 3) {
                $rekomendasi = 'Sangat Direkomendasikan';
            } elseif ($peringkat <= 5) {
                $rekomendasi = 'Direkomendasikan';
            } elseif ($peringkat <= 8) {
                $rekomendasi = 'Cukup Direkomendasikan';
            } else {
                $rekomendasi = 'Kurang Direkomendasikan';
            }
            $insertH->bind_param('iddds', $row['id'], $row['S'], $row['R'], $row['Q'], $v);
            $insertH->execute();
            $idHasil = $conn->insert_id;
            $insertP->bind_param('iiiss', $row['id'], $idHasil, $peringkat, $keterangan, $rekomendasi);
            $insertP->execute();
        }
        $insertH->close();
        $insertP->close();
        $conn->commit();
        $message = 'Hasil VIKOR berhasil disimpan ke database.';
    } catch (Exception $e) {
        $conn->rollback();
        $warnings[] = 'Gagal menyimpan hasil: ' . $e->getMessage();
    }
    }
}

$result = $conn->query('SELECT COUNT(*) AS total FROM hasil_perankingan');
$existingSaved = false;
if ($result) {
    $row = $result->fetch_assoc();
    $existingSaved = ((int)$row['total'] > 0);
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Hitung VIKOR - E-Vikore</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/style.css" rel="stylesheet">
</head>
<body>
<?php render_nav('hitung_vikor'); ?>
<main class="main-content">
<div class="container py-4">
    <div class="mb-4">
        <h1 class="h4">Perhitungan VIKOR</h1>
        <p class="text-muted">Proses perhitungan VIKOR lengkap dengan langkah verifikasi dan perankingan akhir.</p>
    </div>
    <?php if ($message): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>
    <?php foreach ($warnings as $warning): ?>
        <div class="alert alert-warning"><?php echo htmlspecialchars($warning); ?></div>
    <?php endforeach; ?>
    <div class="card mb-4 shadow-sm">
        <div class="card-body">
            <h5 class="card-title">Ringkasan Data</h5>
            <div class="row gy-2">
                <div class="col-md-3"><strong>Kriteria:</strong> <?php echo count($kriteria); ?></div>
                <div class="col-md-3"><strong>Alternatif:</strong> <?php echo count($alternatif); ?></div>
                <div class="col-md-3"><strong>Bobot terisi:</strong> <?php echo array_sum(array_map(fn($krit) => $krit['bobot'] > 0 ? 1 : 0, $kriteria)); ?></div>
                <div class="col-md-3"><strong>Nilai penilaian:</strong> <?php echo array_sum(array_map('count', $nilaiPenilaian)); ?></div>
            </div>
        </div>
    </div>

    <?php if (empty($warnings)): ?>
        <div class="card mb-4 shadow-sm">
            <div class="card-header">Tabel Matriks Awal</div>
            <div class="table-responsive">
                <table class="table table-bordered table-sm datatable mb-0 align-middle text-center">
                    <thead class="table-light">
                    <tr>
                        <th>Alternatif</th>
                        <?php foreach ($kriteria as $krit): ?>
                            <th><?php echo htmlspecialchars($krit['kode']); ?></th>
                        <?php endforeach; ?>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($alternatif as $alt): ?>
                        <tr>
                            <td class="text-start"><?php echo htmlspecialchars($alt['kode'] . ' - ' . $alt['nama']); ?></td>
                            <?php foreach ($kriteria as $kritId => $krit): ?>
                                <td><?php echo htmlspecialchars(number_format($nilaiPenilaian[$alt['id']][$kritId] ?? 0, 2, ',', '.')); ?></td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card mb-4 shadow-sm">
            <div class="card-header">Tabel Nilai Solusi Ideal</div>
            <div class="table-responsive">
                <table class="table table-bordered table-sm datatable mb-0 align-middle text-center">
                    <thead class="table-light">
                    <tr>
                        <th>Kode</th>
                        <th>Kriteria</th>
                        <th>Tipe</th>
                        <th>Bobot</th>
                        <th>Bobot Normal</th>
                        <th>f<sub>j</sub><sup>*</sup></th>
                        <th>f<sub>j</sub><sup>-</sup></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($nilaiIdeal as $krit): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($krit['kode']); ?></td>
                            <td class="text-start"><?php echo htmlspecialchars($krit['nama']); ?></td>
                            <td><?php echo htmlspecialchars($krit['tipe']); ?></td>
                            <td><?php echo htmlspecialchars(number_format($krit['bobot'], 4, ',', '.')); ?></td>
                            <td><?php echo htmlspecialchars(number_format($krit['bobot_norm'], 4, ',', '.')); ?></td>
                            <td><?php echo htmlspecialchars(format_number($krit['f_star'])); ?></td>
                            <td><?php echo htmlspecialchars(format_number($krit['f_minus'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card mb-4 shadow-sm">
            <div class="card-header">Tabel Perhitungan S dan R</div>
            <div class="table-responsive">
                <table class="table table-bordered table-sm datatable mb-0 align-middle text-center">
                    <thead>
                    <tr>
                        <th>Alternatif</th>
                        <?php foreach ($kriteria as $krit): ?>
                            <th><?php echo htmlspecialchars($krit['kode']); ?></th>
                        <?php endforeach; ?>
                        <th>S<sub>i</sub></th>
                        <th>R<sub>i</sub></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($alternatif as $alt): ?>
                        <tr>
                            <td class="text-start"><?php echo htmlspecialchars($alt['kode'] . ' - ' . $alt['nama']); ?></td>
                            <?php foreach ($kriteria as $kritId => $krit): ?>
                                <td><?php echo htmlspecialchars(format_number($terms[$alt['id']][$kritId] ?? 0.0)); ?></td>
                            <?php endforeach; ?>
                            <td><?php echo htmlspecialchars(format_number($nilaiSR[$alt['id']]['S'])); ?></td>
                            <td><?php echo htmlspecialchars(format_number($nilaiSR[$alt['id']]['R'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card mb-4 shadow-sm">
            <div class="card-header">Tabel Hasil Akhir Q dan Ranking</div>
            <div class="table-responsive">
                <table class="table table-bordered table-sm datatable mb-0 align-middle text-center">
                    <thead>
                    <tr>
                        <th>Ranking</th>
                        <th>Alternatif</th>
                        <th>S<sub>i</sub></th>
                        <th>R<sub>i</sub></th>
                        <th>Q<sub>i</sub></th>
                        <th>Keterangan</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($nilaiAkhir as $index => $row): ?>
                        <tr>
                            <td><?php echo $index + 1; ?></td>
                            <td class="text-start"><?php echo htmlspecialchars($row['kode'] . ' - ' . $row['nama']); ?></td>
                            <td><?php echo htmlspecialchars(format_number($row['S'])); ?></td>
                            <td><?php echo htmlspecialchars(format_number($row['R'])); ?></td>
                            <td><?php echo htmlspecialchars(format_number($row['Q'])); ?></td>
                            <td><?php echo htmlspecialchars('Peringkat ' . ($index + 1)); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mb-4">
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                <button type="submit" name="save_result" class="btn btn-success" <?php echo count($nilaiAkhir) === 0 ? 'disabled' : ''; ?>>Simpan Hasil Akhir</button>
            </form>
        </div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-body">
            <h5 class="card-title">Detail Perhitungan</h5>
            <p class="mb-1">Formula S<sub>i</sub>:</p>
            <p><code style="background:transparent; color: inherit; padding:0">S<sub>i</sub> = &Sigma;<sub>j</sub> w<sub>j</sub> * (f<sub>j</sub><sup>*</sup> - f<sub>ij</sub>) / (f<sub>j</sub><sup>*</sup> - f<sub>j</sub><sup>-</sup>)</code></p>
            <p class="mb-1">Formula R<sub>i</sub>:</p>
            <p><code style="background:transparent; color: inherit; padding:0">R<sub>i</sub> = max<sub>j</sub> [ w<sub>j</sub> * (f<sub>j</sub><sup>*</sup> - f<sub>ij</sub>) / (f<sub>j</sub><sup>*</sup> - f<sub>j</sub><sup>-</sup>) ]</code></p>
            <p class="mb-1">Formula Q<sub>i</sub>:</p>
            <p><code style="background:transparent; color: inherit; padding:0">Q<sub>i</sub> = 0.5 * (S<sub>i</sub> - S<sup>*</sup>) / (S<sup>-</sup> - S<sup>*</sup>) + 0.5 * (R<sub>i</sub> - R<sup>*</sup>) / (R<sup>-</sup> - R<sup>*</sup>)</code></p>
        </div>
    </div>
</div>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/app.js"></script>
</body>
</html>
