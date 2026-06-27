<?php
require_once __DIR__ . '/auth.php';
require_login();
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/nav.php';

$message = '';
$conn = db_connect();
$csrfToken = get_csrf_token();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!validate_csrf_token($csrf)) {
        $message = 'Token keamanan tidak valid. Muat ulang halaman dan coba lagi.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'delete') {
            $delId = (int)($_POST['id'] ?? 0);
            if ($delId > 0) {
                $stmt = $conn->prepare('DELETE FROM bobot_kriteria WHERE id_kriteria = ?');
                $stmt->bind_param('i', $delId);
                $stmt->execute();
                $stmt->close();

                $stmt = $conn->prepare('DELETE FROM penilaian WHERE id_kriteria = ?');
                $stmt->bind_param('i', $delId);
                $stmt->execute();
                $stmt->close();

                $stmt = $conn->prepare('DELETE FROM kriteria WHERE id = ?');
                $stmt->bind_param('i', $delId);
                $stmt->execute();
                $stmt->close();

                clear_vikor_results($conn);
                $message = 'Kriteria berhasil dihapus. Semua hasil VIKOR lama telah dibersihkan.';
            }
        } elseif ($action === 'save') {
            $kode = trim($_POST['kode'] ?? '');
            $nama = trim($_POST['nama'] ?? '');
            $tipe = $_POST['tipe'] ?? 'benefit';
            $keterangan = trim($_POST['keterangan'] ?? '');
            $id = (int)($_POST['id'] ?? 0);

            $errors = [];
            if ($kode === '' || strlen($kode) < 1 || strlen($kode) > 50) {
                $errors[] = 'Kode kriteria harus 1-50 karakter.';
            }
            if ($nama === '' || strlen($nama) < 1 || strlen($nama) > 255) {
                $errors[] = 'Nama kriteria harus 1-255 karakter.';
            }
            if (!in_array($tipe, ['benefit', 'cost'])) {
                $errors[] = 'Tipe kriteria tidak valid.';
            }
            if (strlen($keterangan) > 500) {
                $errors[] = 'Keterangan maksimal 500 karakter.';
            }

            if (!empty($errors)) {
                $message = implode(' ', $errors);
            } else {
                if ($id > 0) {
                    $check = $conn->prepare('SELECT id FROM kriteria WHERE kode = ? AND id != ? LIMIT 1');
                    $check->bind_param('si', $kode, $id);
                    $check->execute();
                    $check->store_result();
                    if ($check->num_rows > 0) {
                        $message = 'Kode kriteria sudah digunakan.';
                    } else {
                        $stmt = $conn->prepare('UPDATE kriteria SET kode = ?, nama = ?, tipe = ?, keterangan = ? WHERE id = ?');
                        $stmt->bind_param('ssssi', $kode, $nama, $tipe, $keterangan, $id);
                        $stmt->execute();
                        $stmt->close();
                        clear_vikor_results($conn);
                        $message = 'Kriteria berhasil diperbarui. Hasil VIKOR lama telah dibersihkan.';
                    }
                    $check->close();
                } else {
                    $check = $conn->prepare('SELECT id FROM kriteria WHERE kode = ? LIMIT 1');
                    $check->bind_param('s', $kode);
                    $check->execute();
                    $check->store_result();
                    if ($check->num_rows > 0) {
                        $message = 'Kode kriteria sudah digunakan.';
                    } else {
                        $stmt = $conn->prepare('INSERT INTO kriteria (kode, nama, tipe, keterangan) VALUES (?, ?, ?, ?)');
                        $stmt->bind_param('ssss', $kode, $nama, $tipe, $keterangan);
                        $stmt->execute();
                        $stmt->close();
                        clear_vikor_results($conn);
                        $message = 'Kriteria berhasil ditambahkan. Hasil VIKOR lama telah dibersihkan.';
                    }
                    $check->close();
                }
            }
        }
    }
}

$editData = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $stmt = $conn->prepare('SELECT id, kode, nama, tipe, keterangan FROM kriteria WHERE id = ?');
    $stmt->bind_param('i', $editId);
    $stmt->execute();
    $result = $stmt->get_result();
    $editData = $result->fetch_assoc();
    $stmt->close();
}

$result = $conn->query('SELECT id, kode, nama, tipe, keterangan FROM kriteria ORDER BY id');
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
    <title>Data Kriteria - E-Vikore</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/style.css" rel="stylesheet">
</head>
<body>
<?php render_nav('kriteria'); ?>
<main class="main-content">
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h1 class="h4 mb-0">Data Kriteria</h1>
            <p class="text-muted mb-0">Kelola kriteria, tipe, dan keterangan untuk perhitungan VIKOR.</p>
        </div>
    </div>
    <?php if ($message): ?>
        <div class="alert alert-info"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>
    <div class="row gy-4">
        <div class="col-lg-5">
            <div class="card shadow-sm">
                <div class="card-header"><?php echo $editData ? 'Ubah Kriteria' : 'Tambah Kriteria'; ?></div>
                <div class="card-body">
                    <form method="post">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                    <input type="hidden" name="action" value="save">
                        <input type="hidden" name="id" value="<?php echo htmlspecialchars($editData['id'] ?? ''); ?>">
                        <div class="mb-3">
                            <label class="form-label">Kode Kriteria</label>
                            <input type="text" name="kode" class="form-control" required maxlength="50" pattern="[A-Za-z0-9_-]+" title="Hanya huruf, angka, dash, underscore" value="<?php echo htmlspecialchars($editData['kode'] ?? ''); ?>">
                            <small class="form-text text-muted">1-50 karakter</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Nama Kriteria</label>
                            <input type="text" name="nama" class="form-control" required maxlength="255" value="<?php echo htmlspecialchars($editData['nama'] ?? ''); ?>">
                            <small class="form-text text-muted">1-255 karakter</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Tipe</label>
                            <select name="tipe" class="form-select">
                                <option value="benefit" <?php echo (isset($editData['tipe']) && $editData['tipe'] === 'benefit') ? 'selected' : ''; ?>>Benefit</option>
                                <option value="cost" <?php echo (isset($editData['tipe']) && $editData['tipe'] === 'cost') ? 'selected' : ''; ?>>Cost</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Keterangan</label>
                            <textarea name="keterangan" class="form-control" rows="3" maxlength="500"><?php echo htmlspecialchars($editData['keterangan'] ?? ''); ?></textarea>
                            <small class="form-text text-muted">Maksimal 500 karakter</small>
                        </div>
                        <button type="submit" class="btn btn-primary"><?php echo $editData ? 'Perbarui' : 'Simpan'; ?></button>
                        <?php if ($editData): ?>
                            <a href="kriteria.php" class="btn btn-link">Batal</a>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="card shadow-sm">
                <div class="card-header">Daftar Kriteria</div>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped datatable mb-0 align-middle">
                        <thead>
                        <tr>
                            <th>No</th>
                            <th>Kode</th>
                            <th>Nama</th>
                            <th>Tipe</th>
                            <th>Keterangan</th>
                            <th>Aksi</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($kriteria as $index => $row): ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <td><?php echo htmlspecialchars($row['kode']); ?></td>
                                <td><?php echo htmlspecialchars($row['nama']); ?></td>
                                <td><?php echo htmlspecialchars($row['tipe']); ?></td>
                                <td><?php echo htmlspecialchars($row['keterangan']); ?></td>
                        <td>
                                    <a href="kriteria.php?edit=<?php echo $row['id']; ?>" class="btn btn-sm btn-warning">Edit</a>
                                    <form method="post" style="display:inline;" onsubmit="return confirm('Hapus kriteria ini? Ini akan menghapus semua data terkait.')">
                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($kriteria)): ?>
                            <tr><td colspan="6" class="text-center">Belum ada kriteria.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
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
