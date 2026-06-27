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
                $stmt = $conn->prepare('DELETE FROM penilaian WHERE id_alternatif = ?');
                $stmt->bind_param('i', $delId);
                $stmt->execute();
                $stmt->close();

                $stmt = $conn->prepare('DELETE FROM hasil_perankingan WHERE id_alternatif = ?');
                $stmt->bind_param('i', $delId);
                $stmt->execute();
                $stmt->close();

                $stmt = $conn->prepare('DELETE FROM hasil_vikor WHERE id_alternatif = ?');
                $stmt->bind_param('i', $delId);
                $stmt->execute();
                $stmt->close();

                $stmt = $conn->prepare('DELETE FROM alternatif WHERE id = ?');
                $stmt->bind_param('i', $delId);
                $stmt->execute();
                $stmt->close();

                clear_vikor_results($conn);
                $message = 'Alternatif berhasil dihapus. Semua hasil VIKOR lama telah dibersihkan.';
            }
        } elseif ($action === 'save') {
            $id = (int)($_POST['id'] ?? 0);
            $kode = trim($_POST['kode'] ?? '');
            $nama = trim($_POST['nama'] ?? '');
            $jenis = $_POST['jenis_energi'] ?? 'Surya';
            $deskripsi = trim($_POST['deskripsi'] ?? '');

            $errors = [];
            if ($kode === '' || strlen($kode) < 1 || strlen($kode) > 50) {
                $errors[] = 'Kode alternatif harus 1-50 karakter.';
            }
            if ($nama === '' || strlen($nama) < 1 || strlen($nama) > 255) {
                $errors[] = 'Nama alternatif harus 1-255 karakter.';
            }
            if (!in_array($jenis, ['Surya', 'Air', 'Angin', 'Biomassa'])) {
                $errors[] = 'Jenis energi tidak valid.';
            }
            if (strlen($deskripsi) > 500) {
                $errors[] = 'Deskripsi maksimal 500 karakter.';
            }

            if (!empty($errors)) {
                $message = implode(' ', $errors);
            } else {
                if ($id > 0) {
                    $check = $conn->prepare('SELECT id FROM alternatif WHERE kode = ? AND id != ? LIMIT 1');
                    $check->bind_param('si', $kode, $id);
                    $check->execute();
                    $check->store_result();
                    if ($check->num_rows > 0) {
                        $message = 'Kode alternatif sudah digunakan.';
                    } else {
                        $stmt = $conn->prepare('UPDATE alternatif SET kode = ?, nama = ?, jenis_energi = ?, deskripsi = ? WHERE id = ?');
                        $stmt->bind_param('ssssi', $kode, $nama, $jenis, $deskripsi, $id);
                        $stmt->execute();
                        $stmt->close();
                        clear_vikor_results($conn);
                        $message = 'Alternatif berhasil diperbarui. Hasil VIKOR lama telah dibersihkan.';
                    }
                    $check->close();
                } else {
                    $check = $conn->prepare('SELECT id FROM alternatif WHERE kode = ? LIMIT 1');
                    $check->bind_param('s', $kode);
                    $check->execute();
                    $check->store_result();
                    if ($check->num_rows > 0) {
                        $message = 'Kode alternatif sudah digunakan.';
                    } else {
                        $stmt = $conn->prepare('INSERT INTO alternatif (kode, nama, jenis_energi, deskripsi) VALUES (?, ?, ?, ?)');
                        $stmt->bind_param('ssss', $kode, $nama, $jenis, $deskripsi);
                        $stmt->execute();
                        $stmt->close();
                        clear_vikor_results($conn);
                        $message = 'Alternatif berhasil ditambahkan. Hasil VIKOR lama telah dibersihkan.';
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
    $stmt = $conn->prepare('SELECT id, kode, nama, jenis_energi, deskripsi FROM alternatif WHERE id = ?');
    $stmt->bind_param('i', $editId);
    $stmt->execute();
    $result = $stmt->get_result();
    $editData = $result->fetch_assoc();
    $stmt->close();
}

$result = $conn->query('SELECT id, kode, nama, jenis_energi, deskripsi FROM alternatif ORDER BY id');
$alternatif = [];
while ($row = $result->fetch_assoc()) {
    $alternatif[] = $row;
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Data Alternatif - E-Vikore</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/style.css" rel="stylesheet">
</head>
<body>
<?php render_nav('alternatif'); ?>
<main class="main-content">
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h1 class="h4 mb-0">Data Alternatif</h1>
            <p class="text-muted mb-0">Kelola alternatif skenario energi terbarukan.</p>
        </div>
    </div>
    <?php if ($message): ?>
        <div class="alert alert-info"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>
    <div class="row gy-4">
        <div class="col-lg-5">
            <div class="card shadow-sm">
                <div class="card-header"><?php echo $editData ? 'Ubah Alternatif' : 'Tambah Alternatif'; ?></div>
                <div class="card-body">
                    <form method="post">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                    <input type="hidden" name="action" value="save">
                        <input type="hidden" name="id" value="<?php echo htmlspecialchars($editData['id'] ?? ''); ?>">
                        <div class="mb-3">
                            <label class="form-label">Kode Alternatif</label>
                            <input type="text" name="kode" class="form-control" required maxlength="50" pattern="[A-Za-z0-9_-]+" title="Hanya huruf, angka, dash, underscore" value="<?php echo htmlspecialchars($editData['kode'] ?? ''); ?>">
                            <small class="form-text text-muted">1-50 karakter</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Nama Alternatif</label>
                            <input type="text" name="nama" class="form-control" required maxlength="255" value="<?php echo htmlspecialchars($editData['nama'] ?? ''); ?>">
                            <small class="form-text text-muted">1-255 karakter</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Jenis Energi</label>
                            <select name="jenis_energi" class="form-select">
                                <?php foreach (['Surya', 'Air', 'Angin', 'Biomassa'] as $jenis): ?>
                                    <option value="<?php echo $jenis; ?>" <?php echo (isset($editData['jenis_energi']) && $editData['jenis_energi'] === $jenis) ? 'selected' : ''; ?>><?php echo $jenis; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Deskripsi</label>
                            <textarea name="deskripsi" class="form-control" rows="3" maxlength="500"><?php echo htmlspecialchars($editData['deskripsi'] ?? ''); ?></textarea>
                            <small class="form-text text-muted">Maksimal 500 karakter</small>
                        </div>
                        <button type="submit" class="btn btn-primary"><?php echo $editData ? 'Perbarui' : 'Simpan'; ?></button>
                        <?php if ($editData): ?>
                            <a href="alternatif.php" class="btn btn-link">Batal</a>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="card shadow-sm">
                <div class="card-header">Daftar Alternatif</div>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped datatable mb-0 align-middle">
                        <thead>
                        <tr>
                            <th>No</th>
                            <th>Kode</th>
                            <th>Nama</th>
                            <th>Jenis Energi</th>
                            <th>Aksi</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($alternatif as $index => $row): ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <td><?php echo htmlspecialchars($row['kode']); ?></td>
                                <td><?php echo htmlspecialchars($row['nama']); ?></td>
                                <td><?php echo htmlspecialchars($row['jenis_energi']); ?></td>
                                <td>
                                    <a href="alternatif.php?edit=<?php echo $row['id']; ?>" class="btn btn-sm btn-warning">Edit</a>
                                    <form method="post" style="display:inline;" onsubmit="return confirm('Hapus alternatif ini? Ini akan menghapus semua data penilaian terkait.')">
                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($alternatif)): ?>
                            <tr><td colspan="5" class="text-center">Belum ada alternatif.</td></tr>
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
