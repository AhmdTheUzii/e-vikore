<?php
require_once __DIR__ . '/auth.php';
require_login();
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/nav.php';

$message = '';
$conn = db_connect();
$csrfToken = get_csrf_token();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bobot'])) {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!validate_csrf_token($csrf)) {
        $message = 'Token keamanan tidak valid. Muat ulang halaman dan coba lagi.';
    } else {
        $errors = [];
        $totalBobot = 0;
        $validBobots = [];

        foreach ($_POST['bobot'] as $kritId => $value) {
            $kritId = (int)$kritId;
            $value_trimmed = trim($value);
            
            if ($value_trimmed === '') {
                continue;
            }

            $bobot = (float)str_replace(',', '.', $value_trimmed);

            if (!is_numeric($bobot)) {
                $errors[] = "Bobot untuk kriteria ID $kritId harus berupa angka.";
                continue;
            }

            if ($bobot < 0) {
                $errors[] = "Bobot tidak boleh negatif.";
                continue;
            }

            if ($bobot > 1) {
                $errors[] = "Bobot maksimal 1 (100%).";
                continue;
            }

            if ($bobot > 0) {
                $validBobots[$kritId] = $bobot;
                $totalBobot += $bobot;
            }
        }

        if (!empty($errors)) {
            $message = implode(' ', $errors);
        } else {
            $stmtInsert = $conn->prepare('INSERT INTO bobot_kriteria (id_kriteria, bobot) VALUES (?, ?)');
            $stmtUpdate = $conn->prepare('UPDATE bobot_kriteria SET bobot = ? WHERE id_kriteria = ?');
            $stmtDelete = $conn->prepare('DELETE FROM bobot_kriteria WHERE id_kriteria = ?');
            $changed = false;

            foreach ($_POST['bobot'] as $kritId => $value) {
                $kritId = (int)$kritId;
                $bobot = (float)str_replace(',', '.', trim($value));
                
                $check = $conn->prepare('SELECT id FROM bobot_kriteria WHERE id_kriteria = ?');
                $check->bind_param('i', $kritId);
                $check->execute();
                $check->store_result();
                $exists = $check->num_rows > 0;
                $check->close();

                if ($bobot <= 0) {
                    if ($exists) {
                        $stmtDelete->bind_param('i', $kritId);
                        $stmtDelete->execute();
                        $changed = true;
                    }
                    continue;
                }

                if ($exists) {
                    $stmtUpdate->bind_param('di', $bobot, $kritId);
                    $stmtUpdate->execute();
                } else {
                    $stmtInsert->bind_param('id', $kritId, $bobot);
                    $stmtInsert->execute();
                }
                $changed = true;
            }

            $stmtInsert->close();
            $stmtUpdate->close();
            $stmtDelete->close();

            if ($changed) {
                clear_vikor_results($conn);
            }

            $msg = 'Bobot kriteria berhasil disimpan. Hasil VIKOR lama telah dibersihkan.';
            if (count($validBobots) > 0) {
                if (abs($totalBobot - 1.0) > 0.01) {
                    $msg .= ' ⚠️ Total bobot adalah ' . number_format($totalBobot, 2, ',', '.') . ', bukan 1.0.';
                }
            }
            $message = $msg;
        }
    }
}

$sql = 'SELECT k.id, k.kode, k.nama, k.tipe, COALESCE(b.bobot, 0) AS bobot FROM kriteria k LEFT JOIN bobot_kriteria b ON b.id_kriteria = k.id ORDER BY k.id';
$result = $conn->query($sql);
$kriteria = [];
while ($row = $result->fetch_assoc()) {
    $kriteria[] = $row;
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Bobot Kriteria - E-Vikore</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/style.css" rel="stylesheet">
</head>
<body>
<?php render_nav('bobot'); ?>
<main class="main-content">
<div class="container py-4">
    <div class="mb-3">
        <h1 class="h4">Bobot Kriteria</h1>
        <p class="text-muted">Atur bobot setiap kriteria agar perhitungan VIKOR dapat dilakukan secara akurat.</p>
    </div>
    <?php if ($message): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>
    <div class="card shadow-sm">
        <div class="card-body">
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                <div class="table-responsive">
                    <table class="table table-bordered table-sm datatable mb-0 align-middle text-center">
                        <thead class="table-light">
                        <tr>
                            <th>No</th>
                            <th>Kode</th>
                            <th>Kriteria</th>
                            <th>Tipe</th>
                            <th>Bobot</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($kriteria as $index => $row): ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <td><?php echo htmlspecialchars($row['kode']); ?></td>
                                <td class="text-start"><?php echo htmlspecialchars($row['nama']); ?></td>
                                <td><?php echo htmlspecialchars($row['tipe']); ?></td>
                                <td>
                                    <input type="number" step="0.0001" min="0" max="1" name="bobot[<?php echo $row['id']; ?>]" class="form-control text-end" value="<?php echo htmlspecialchars(number_format($row['bobot'], 4, '.', '')); ?>" title="Masukkan nilai antara 0 dan 1" placeholder="0.0000">
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($kriteria)): ?>
                            <tr><td colspan="5" class="text-center">Tidak ada kriteria. Tambahkan kriteria terlebih dahulu.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <div class="mt-3">
                    <button type="submit" class="btn btn-primary">Simpan Bobot</button>
                </div>
            </form>
        </div>
    </div>
</div>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/app.js"></script>
</body>
</html>
