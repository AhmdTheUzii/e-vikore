<?php
require_once __DIR__ . '/auth.php';
require_login();
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/nav.php';

$message = '';
$conn = db_connect();
$csrfToken = get_csrf_token();

$alternatif = [];
$result = $conn->query('SELECT id, kode, nama FROM alternatif ORDER BY id');
while ($row = $result->fetch_assoc()) {
    $alternatif[$row['id']] = $row;
}

$kriteria = [];
$result = $conn->query('SELECT k.id, k.kode, k.nama, k.tipe, COALESCE(b.bobot, 0) AS bobot FROM kriteria k LEFT JOIN bobot_kriteria b ON b.id_kriteria = k.id ORDER BY k.id');
while ($row = $result->fetch_assoc()) {
    $kriteria[$row['id']] = $row;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!validate_csrf_token($csrf)) {
        $message = 'Token keamanan tidak valid. Muat ulang halaman dan coba lagi.';
    } else {
        $id_alternatif = (int)($_POST['id_alternatif'] ?? 0);
        $id_kriteria = (int)($_POST['id_kriteria'] ?? 0);
        $nilai_input = trim($_POST['nilai'] ?? '');
        $nilai = (float)str_replace(',', '.', $nilai_input);

        $errors = [];
        if ($id_alternatif <= 0) {
            $errors[] = 'Pilih alternatif yang valid.';
        }
        if ($id_kriteria <= 0) {
            $errors[] = 'Pilih kriteria yang valid.';
        }
        if ($nilai_input === '' || !is_numeric($nilai)) {
            $errors[] = 'Nilai harus berupa angka.';
        } elseif ($nilai < 0) {
            $errors[] = 'Nilai tidak boleh negatif.';
        } elseif ($nilai > 999999.99) {
            $errors[] = 'Nilai terlalu besar.';
        }

        if (!empty($errors)) {
            $message = implode(' ', $errors);
        } elseif ($id_alternatif > 0 && $id_kriteria > 0) {
            $check = $conn->prepare('SELECT id FROM penilaian WHERE id_alternatif = ? AND id_kriteria = ?');
            $check->bind_param('ii', $id_alternatif, $id_kriteria);
            $check->execute();
            $check->store_result();
            if ($check->num_rows > 0) {
                $update = $conn->prepare('UPDATE penilaian SET nilai = ? WHERE id_alternatif = ? AND id_kriteria = ?');
                $update->bind_param('dii', $nilai, $id_alternatif, $id_kriteria);
                $update->execute();
                $update->close();
                $message = 'Nilai penilaian berhasil diperbarui. Hasil VIKOR lama telah dibersihkan.';
            } else {
                $insert = $conn->prepare('INSERT INTO penilaian (id_alternatif, id_kriteria, nilai) VALUES (?, ?, ?)');
                $insert->bind_param('iid', $id_alternatif, $id_kriteria, $nilai);
                $insert->execute();
                $insert->close();
                $message = 'Nilai penilaian berhasil disimpan. Hasil VIKOR lama telah dibersihkan.';
            }
            $check->close();
            clear_vikor_results($conn);
        }
    }
}

$nilaiPenilaian = [];
$result = $conn->query('SELECT id_alternatif, id_kriteria, nilai FROM penilaian');
while ($row = $result->fetch_assoc()) {
    $nilaiPenilaian[$row['id_alternatif']][$row['id_kriteria']] = $row['nilai'];
}

$missingCount = 0;
foreach ($alternatif as $altId => $alt) {
    foreach ($kriteria as $kritId => $krit) {
        if (!isset($nilaiPenilaian[$altId][$kritId])) {
            $missingCount++;
        }
    }
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Data Penilaian - E-Vikore</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/style.css" rel="stylesheet">
</head>
<body>
<?php render_nav('penilaian'); ?>
<main class="main-content">
<div class="container py-4">
    <div class="mb-3">
        <h1 class="h4">Data Penilaian</h1>
        <p class="text-muted">Masukkan nilai alternatif pada setiap kriteria.</p>
    </div>
    <?php if ($message): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>
    <?php if (empty($alternatif) || empty($kriteria)): ?>
        <div class="alert alert-warning">Tambahkan data alternatif dan kriteria terlebih dahulu sebelum memasukkan penilaian.</div>
    <?php else: ?>
        <?php if ($missingCount > 0): ?>
            <div class="alert alert-info">Masih ada <?php echo $missingCount; ?> nilai penilaian yang belum diisi. Lengkapi semua kombinasi alternatif-kriteria untuk hasil VIKOR yang valid.</div>
        <?php endif; ?>
        <div class="card mb-4 shadow-sm">
            <div class="card-body">
                <form method="post" class="row gy-3">
                    <div class="col-md-4">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                        <label class="form-label">Alternatif</label>
                        <select name="id_alternatif" class="form-select" required>
                            <option value="">Pilih Alternatif</option>
                            <?php foreach ($alternatif as $row): ?>
                                <option value="<?php echo $row['id']; ?>"><?php echo htmlspecialchars($row['kode'] . ' - ' . $row['nama']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Kriteria</label>
                        <select name="id_kriteria" class="form-select" required>
                            <option value="">Pilih Kriteria</option>
                            <?php foreach ($kriteria as $row): ?>
                                <option value="<?php echo $row['id']; ?>"><?php echo htmlspecialchars($row['kode'] . ' - ' . $row['nama']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Nilai</label>
                        <input type="number" step="0.01" min="0" max="999999.99" name="nilai" class="form-control" required>
                        <small class="form-text text-muted">0 - 999999.99</small>
                    </div>
                    <div class="col-md-1 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
        <div class="card shadow-sm">
            <div class="card-header">Matriks Penilaian</div>
            <div class="table-responsive">
                <table class="table table-bordered table-sm datatable mb-0 text-center align-middle">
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
                            <?php foreach ($kriteria as $krit): ?>
                                <td><?php echo isset($nilaiPenilaian[$alt['id']][$krit['id']]) ? htmlspecialchars(number_format($nilaiPenilaian[$alt['id']][$krit['id']], 2, ',', '.')) : '<span class="text-danger">NA</span>'; ?></td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/app.js"></script>
</body>
</html>
