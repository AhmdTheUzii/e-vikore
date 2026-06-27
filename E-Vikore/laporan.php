<?php
require_once __DIR__ . '/auth.php';
require_login();
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/nav.php';

$conn = db_connect();

$dataAlternatif = [];
$result = $conn->query('SELECT id, kode, nama, jenis_energi FROM alternatif ORDER BY id');
while ($row = $result->fetch_assoc()) {
    $dataAlternatif[] = $row;
}

$dataKriteria = [];
$result = $conn->query('SELECT k.kode, k.nama, k.tipe, COALESCE(b.bobot, 0) AS bobot FROM kriteria k LEFT JOIN bobot_kriteria b ON b.id_kriteria = k.id ORDER BY k.id');
while ($row = $result->fetch_assoc()) {
    $dataKriteria[] = $row;
}

$hasilRanking = [];
$result = $conn->query('SELECT p.peringkat, a.kode, a.nama, a.jenis_energi, h.nilai_s AS S, h.nilai_r AS R, h.nilai_q AS Q, p.rekomendasi FROM hasil_perankingan p JOIN alternatif a ON a.id = p.id_alternatif JOIN hasil_vikor h ON h.id = p.id_hasil_vikor ORDER BY p.peringkat');
while ($row = $result->fetch_assoc()) {
    $hasilRanking[] = $row;
}

$totalAlt      = count($dataAlternatif);
$totalKriteria = count($dataKriteria);
$adaHasil      = !empty($hasilRanking);

$terbaik = $adaHasil ? $hasilRanking[0] : null;
$top10   = array_slice($hasilRanking, 0, 10);
$distribusiTop = [];
foreach ($top10 as $r) {
    $distribusiTop[$r['jenis_energi']] = ($distribusiTop[$r['jenis_energi']] ?? 0) + 1;
}
arsort($distribusiTop);

$benefitKrit = array_filter($dataKriteria, fn($k) => $k['tipe'] === 'benefit');
$costKrit    = array_filter($dataKriteria, fn($k) => $k['tipe'] === 'cost');
$sortedBobot = $dataKriteria;
usort($sortedBobot, fn($a, $b) => $b['bobot'] <=> $a['bobot']);
$bobotTertinggi = $sortedBobot[0] ?? null;

$tanggal = date('d F Y', time());
$bulan_id = ['January'=>'Januari','February'=>'Februari','March'=>'Maret','April'=>'April','May'=>'Mei','June'=>'Juni','July'=>'Juli','August'=>'Agustus','September'=>'September','October'=>'Oktober','November'=>'November','December'=>'Desember'];
$tanggal = str_replace(array_keys($bulan_id), array_values($bulan_id), $tanggal);

// Data JSON untuk PDF
$jsonAlternatif = json_encode($dataAlternatif, JSON_UNESCAPED_UNICODE);
$jsonKriteria   = json_encode($dataKriteria,   JSON_UNESCAPED_UNICODE);
$jsonRanking    = json_encode($hasilRanking,   JSON_UNESCAPED_UNICODE);
$tanggalJs      = $tanggal;

// Konversi logo ke base64 agar bisa dipakai jsPDF di browser
$logoPath   = __DIR__ . '/logo.png';
$logoBase64 = file_exists($logoPath)
    ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath))
    : '';
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan E-Vikore</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/style.css" rel="stylesheet">
    <style>
        @media print {
            .no-print { display: none !important; }
            .card { break-inside: avoid; }
        }
    </style>
</head>
<body>
<?php render_nav('laporan'); ?>
<main class="main-content">
<div class="container py-4">

    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h4 mb-0">Laporan E-Vikore</h1>
            <p class="text-muted mb-0">Cetak PDF hasil perhitungan, data kriteria, dan ranking alternatif.</p>
        </div>
        <div class="no-print d-flex gap-2">
            <button class="btn btn-primary" onclick="window.print();">
                <i class="bi bi-printer me-1"></i>Cetak Halaman
            </button>
        </div>
    </div>

    <!-- BAGIAN 1: Data Alternatif -->
    <div class="row gy-4 mb-4">
        <div class="col-lg-6">
            <div class="card shadow-sm">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-people-fill me-2"></i>Data Alternatif <span class="badge bg-primary ms-2"><?php echo $totalAlt; ?></span></span>
                    <button class="btn btn-sm btn-danger no-print" onclick="cetakPDF('alternatif')">
                        <i class="bi bi-file-earmark-pdf me-1"></i>Cetak PDF
                    </button>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered table-sm datatable mb-0 align-middle" id="tabel-alternatif">
                        <thead>
                        <tr><th>No</th><th>Kode</th><th>Alternatif</th><th>Jenis Energi</th></tr>
                        </thead>
                        <tbody>
                        <?php foreach ($dataAlternatif as $index => $row): ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <td><?php echo htmlspecialchars($row['kode']); ?></td>
                                <td><?php echo htmlspecialchars($row['nama']); ?></td>
                                <td><?php echo htmlspecialchars($row['jenis_energi']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($dataAlternatif)): ?>
                            <tr><td colspan="4" class="text-center">Belum ada data alternatif.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- BAGIAN 2: Data Kriteria -->
        <div class="col-lg-6">
            <div class="card shadow-sm">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-list-check me-2"></i>Data Kriteria &amp; Bobot <span class="badge bg-primary ms-2"><?php echo $totalKriteria; ?></span></span>
                    <button class="btn btn-sm btn-danger no-print" onclick="cetakPDF('kriteria')">
                        <i class="bi bi-file-earmark-pdf me-1"></i>Cetak PDF
                    </button>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered table-sm datatable mb-0 align-middle" id="tabel-kriteria">
                        <thead>
                        <tr><th>No</th><th>Kode</th><th>Kriteria</th><th>Tipe</th><th>Bobot</th></tr>
                        </thead>
                        <tbody>
                        <?php foreach ($dataKriteria as $index => $row): ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <td><?php echo htmlspecialchars($row['kode']); ?></td>
                                <td><?php echo htmlspecialchars($row['nama']); ?></td>
                                <td>
                                    <span class="badge <?php echo $row['tipe'] === 'benefit' ? 'bg-success' : 'bg-danger'; ?>">
                                        <?php echo htmlspecialchars($row['tipe']); ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars(number_format($row['bobot'], 4, ',', '.')); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($dataKriteria)): ?>
                            <tr><td colspan="5" class="text-center">Belum ada data kriteria.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- BAGIAN 3: Ranking Akhir -->
    <div class="card shadow-sm mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span><i class="bi bi-trophy-fill me-2"></i>Ranking Akhir VIKOR</span>
            <button class="btn btn-sm btn-danger no-print" onclick="cetakPDF('ranking')">
                <i class="bi bi-file-earmark-pdf me-1"></i>Cetak PDF
            </button>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered table-sm datatable mb-0 align-middle" id="tabel-ranking">
                <thead>
                <tr>
                    <th>Peringkat</th><th>Kode</th><th>Alternatif</th><th>Jenis Energi</th>
                    <th>S<sub>i</sub></th><th>R<sub>i</sub></th><th>Q<sub>i</sub></th><th>Rekomendasi</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($hasilRanking as $row): ?>
                    <tr <?php echo $row['peringkat'] == 1 ? 'class="table-success"' : ''; ?>>
                        <td>
                            <?php if ($row['peringkat'] == 1): ?>
                                <i class="bi bi-trophy-fill text-warning me-1"></i>
                            <?php endif; ?>
                            <?php echo htmlspecialchars($row['peringkat']); ?>
                        </td>
                        <td><?php echo htmlspecialchars($row['kode']); ?></td>
                        <td><?php echo htmlspecialchars($row['nama']); ?></td>
                        <td><?php echo htmlspecialchars($row['jenis_energi']); ?></td>
                        <td><?php echo number_format($row['S'], 6, ',', '.'); ?></td>
                        <td><?php echo number_format($row['R'], 6, ',', '.'); ?></td>
                        <td><?php echo number_format($row['Q'], 6, ',', '.'); ?></td>
                        <td><?php echo htmlspecialchars($row['rekomendasi']); ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($hasilRanking)): ?>
                    <tr><td colspan="8" class="text-center">Belum ada hasil perankingan.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- BAGIAN 4: Detail Nilai S, R, Q -->
    <?php if ($adaHasil): ?>
    <div class="card shadow-sm mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span><i class="bi bi-table me-2"></i>Detail Nilai S<sub>i</sub>, R<sub>i</sub>, Q<sub>i</sub> per Alternatif</span>
            <button class="btn btn-sm btn-danger no-print" onclick="cetakPDF('detail')">
                <i class="bi bi-file-earmark-pdf me-1"></i>Cetak PDF
            </button>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered table-sm datatable mb-0 align-middle text-center" id="tabel-detail">
                <thead>
                <tr>
                    <th>Peringkat</th>
                    <th class="text-start">Kode</th>
                    <th class="text-start">Alternatif</th>
                    <th>S<sub>i</sub> (Utility)</th>
                    <th>R<sub>i</sub> (Regret)</th>
                    <th>Q<sub>i</sub> (Kompromi)</th>
                    <th>S Normal</th>
                    <th>R Normal</th>
                </tr>
                </thead>
                <tbody>
                <?php
                $allS = array_column($hasilRanking, 'S');
                $allR = array_column($hasilRanking, 'R');
                $Smin = min($allS); $Smax = max($allS);
                $Rmin = min($allR); $Rmax = max($allR);
                foreach ($hasilRanking as $row):
                    $Snorm = ($Smax - $Smin) < 0.000001 ? 0 : ($row['S'] - $Smin) / ($Smax - $Smin);
                    $Rnorm = ($Rmax - $Rmin) < 0.000001 ? 0 : ($row['R'] - $Rmin) / ($Rmax - $Rmin);
                ?>
                <tr <?php echo $row['peringkat'] == 1 ? 'class="table-success"' : ''; ?>>
                    <td><?php echo $row['peringkat']; ?></td>
                    <td class="text-start"><?php echo htmlspecialchars($row['kode']); ?></td>
                    <td class="text-start"><?php echo htmlspecialchars($row['nama']); ?></td>
                    <td><?php echo number_format($row['S'], 6, ',', '.'); ?></td>
                    <td><?php echo number_format($row['R'], 6, ',', '.'); ?></td>
                    <td><strong><?php echo number_format($row['Q'], 6, ',', '.'); ?></strong></td>
                    <td><?php echo number_format($Snorm, 6, ',', '.'); ?></td>
                    <td><?php echo number_format($Rnorm, 6, ',', '.'); ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr style="background:var(--surface-alt);font-size:.83rem;color:var(--text-muted);">
                        <td colspan="3" class="text-end">Min / Max</td>
                        <td><?php echo number_format($Smin,6,',','.'); ?> / <?php echo number_format($Smax,6,',','.'); ?></td>
                        <td><?php echo number_format($Rmin,6,',','.'); ?> / <?php echo number_format($Rmax,6,',','.'); ?></td>
                        <td><?php echo number_format(min(array_column($hasilRanking,'Q')),6,',','.'); ?> / <?php echo number_format(max(array_column($hasilRanking,'Q')),6,',','.'); ?></td>
                        <td>0 / 1</td>
                        <td>0 / 1</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
    <?php endif; ?>

</div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/app.js"></script>

<!-- jsPDF + AutoTable dari CDN -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.2/jspdf.plugin.autotable.min.js"></script>

<script>
// Data dari PHP
const DATA_ALTERNATIF = <?php echo $jsonAlternatif; ?>;
const DATA_KRITERIA   = <?php echo $jsonKriteria; ?>;
const DATA_RANKING    = <?php echo $jsonRanking; ?>;
const TANGGAL_CETAK   = "<?php echo $tanggalJs; ?>";
const LOGO_BASE64     = "<?php echo $logoBase64; ?>";

// =====================================================
// KONFIGURASI PERUSAHAAN
// =====================================================
const PERUSAHAAN = {
    nama:    "E-Vikore",
    alamat:  "Jl. Pulorida, Kel. Pondok Terong, Kec. Cipayung, RT 004/RW 003",
    kota:    "Kota Depok",
    telp:    "085891633934",
    manajer: "Fahrurozi"
};

// =====================================================
// KONFIGURASI TABEL
// ratio = bobot proporsional, akan dikonversi ke mm otomatis
// =====================================================
const TABEL_CONFIG = {
    alternatif: {
        judul:   "Data Alternatif",
        head:    [["No", "Kode", "Nama Alternatif", "Jenis Energi"]],
        getData: () => DATA_ALTERNATIF.map((r, i) => [i+1, r.kode, r.nama, r.jenis_energi]),
        ratio:   [1, 2, 5, 3]
    },
    kriteria: {
        judul:   "Data Kriteria & Bobot",
        head:    [["No", "Kode", "Nama Kriteria", "Tipe", "Bobot"]],
        getData: () => DATA_KRITERIA.map((r, i) => [
            i+1, r.kode, r.nama, r.tipe,
            parseFloat(r.bobot).toFixed(4).replace('.', ',')
        ]),
        ratio:   [1, 2, 6, 2, 2]
    },
    ranking: {
        judul:   "Ranking Akhir VIKOR",
        head:    [["Peringkat", "Kode", "Alternatif", "Jenis Energi", "Si", "Ri", "Qi", "Rekomendasi"]],
        getData: () => DATA_RANKING.map(r => [
            r.peringkat, r.kode, r.nama, r.jenis_energi,
            parseFloat(r.S).toFixed(4).replace('.', ','),
            parseFloat(r.R).toFixed(4).replace('.', ','),
            parseFloat(r.Q).toFixed(4).replace('.', ','),
            r.rekomendasi
        ]),
        ratio:   [2, 2, 4, 3, 2, 2, 2, 4]
    },
    detail: {
        judul:   "Detail Nilai Si, Ri, Qi per Alternatif",
        head:    [["Rank", "Kode", "Alternatif", "Si", "Ri", "Qi", "S Norm", "R Norm"]],
        getData: () => {
            const allS = DATA_RANKING.map(r => parseFloat(r.S));
            const allR = DATA_RANKING.map(r => parseFloat(r.R));
            const Smin = Math.min(...allS), Smax = Math.max(...allS);
            const Rmin = Math.min(...allR), Rmax = Math.max(...allR);
            return DATA_RANKING.map(r => {
                const Si = parseFloat(r.S), Ri = parseFloat(r.R);
                const Snorm = (Smax - Smin) < 0.000001 ? 0 : (Si - Smin) / (Smax - Smin);
                const Rnorm = (Rmax - Rmin) < 0.000001 ? 0 : (Ri - Rmin) / (Rmax - Rmin);
                return [
                    r.peringkat, r.kode, r.nama,
                    Si.toFixed(4).replace('.', ','),
                    Ri.toFixed(4).replace('.', ','),
                    parseFloat(r.Q).toFixed(4).replace('.', ','),
                    Snorm.toFixed(4).replace('.', ','),
                    Rnorm.toFixed(4).replace('.', ',')
                ];
            });
        },
        ratio:   [1.5, 2, 4, 2.5, 2.5, 2.5, 2.5, 2.5]
    }
};

// =====================================================
// FUNGSI UTAMA CETAK PDF
// =====================================================
function cetakPDF(tipeTable) {
    const cfg  = TABEL_CONFIG[tipeTable];
    if (!cfg) return;

    const rows = cfg.getData();
    if (!rows || rows.length === 0) {
        alert('Tidak ada data untuk dicetak.');
        return;
    }

    const { jsPDF } = window.jspdf;
    const doc = new jsPDF({ orientation: 'portrait', unit: 'mm', format: 'a4' });

    const pageW = doc.internal.pageSize.getWidth();   // 210
    const pageH = doc.internal.pageSize.getHeight();  // 297
    const marginL = 20, marginR = 20;
    const contentW = pageW - marginL - marginR;       // 170

    // ------------------------------------------------
    // HEADER PERUSAHAAN
    // ------------------------------------------------
    const logoSize = 18;
    const logoX    = marginL;
    const logoY    = 12;

    // Logo dari logo.png (fallback lingkaran jika file tidak ditemukan)
    if (LOGO_BASE64) {
        doc.addImage(LOGO_BASE64, 'PNG', logoX, logoY, logoSize, logoSize);
    } else {
        doc.setFillColor(22, 163, 74);
        doc.circle(logoX + logoSize / 2, logoY + logoSize / 2, logoSize / 2, 'F');
        doc.setTextColor(255, 255, 255);
        doc.setFontSize(9);
        doc.setFont('helvetica', 'bold');
        doc.text('V', logoX + logoSize / 2, logoY + logoSize / 2 + 1, { align: 'center', baseline: 'middle' });
    }

    // Nama & info perusahaan (di sebelah kanan logo)
    const textX = logoX + logoSize + 5;
    doc.setTextColor(15, 23, 42);
    doc.setFontSize(13);
    doc.setFont('helvetica', 'bold');
    doc.text(PERUSAHAAN.nama, textX, logoY + 5);

    doc.setFontSize(7.5);
    doc.setFont('helvetica', 'normal');
    doc.setTextColor(80, 80, 80);
    doc.text(PERUSAHAAN.alamat, textX, logoY + 10);
    doc.text(PERUSAHAAN.kota,   textX, logoY + 14.5);
    doc.text(PERUSAHAAN.telp,   textX, logoY + 19);

    // Garis pemisah header
    const headerLineY = logoY + logoSize + 5;
    doc.setDrawColor(22, 163, 74);
    doc.setLineWidth(0.8);
    doc.line(marginL, headerLineY, pageW - marginR, headerLineY);
    doc.setLineWidth(0.3);
    doc.setDrawColor(200, 200, 200);
    doc.line(marginL, headerLineY + 1.2, pageW - marginR, headerLineY + 1.2);

    // ------------------------------------------------
    // JUDUL LAPORAN
    // ------------------------------------------------
    let cursorY = headerLineY + 10;
    doc.setTextColor(15, 23, 42);
    doc.setFontSize(11);
    doc.setFont('helvetica', 'bold');
    doc.text(cfg.judul, pageW / 2, cursorY, { align: 'center' });
    cursorY += 7;

    // ------------------------------------------------
    // TABEL DATA — lebar kolom proporsional otomatis
    // ------------------------------------------------
    const colStyles = buildColStyles(cfg.ratio, contentW);

    doc.autoTable({
        head:       cfg.head,
        body:       rows,
        startY:     cursorY,
        margin:     { left: marginL, right: marginR, bottom: 15 },
        tableWidth: contentW,
        styles: {
            font:        'helvetica',
            fontSize:    8,
            cellPadding: { top: 2, right: 3, bottom: 2, left: 3 },
            lineColor:   [100, 100, 100],
            lineWidth:   0.25,
            textColor:   [15, 23, 42],
            overflow:    'linebreak',
            halign:      'left',
            valign:      'top',
            minCellHeight: 6
        },
        headStyles: {
            fillColor:  [22, 163, 74],
            textColor:  [255, 255, 255],
            fontStyle:  'bold',
            fontSize:   8,
            halign:     'center',
            valign:     'middle'
        },
        alternateRowStyles: {
            fillColor: [240, 253, 244]
        },
        columnStyles: colStyles,
        showHead:    'everyPage',
        didDrawPage: (data) => {
            addPageNumber(doc, data.pageNumber, pageW, pageH);
        }
    });

    // ------------------------------------------------
    // BAGIAN TANDA TANGAN (setelah tabel selesai)
    // ------------------------------------------------
    let finalY = doc.lastAutoTable.finalY + 12;

    // Pastikan ada cukup ruang, jika tidak buat halaman baru
    const signH = 42; // tinggi area tanda tangan
    if (finalY + signH > pageH - 20) {
        doc.addPage();
        finalY = 20;
        addPageNumber(doc, doc.internal.getNumberOfPages(), pageW, pageH);
    }

    // Tanda tangan (posisi kanan, teks rata kiri)
    const sigX = pageW / 2 + 40;
    doc.setFontSize(9);
    doc.setFont('helvetica', 'normal');
    doc.setTextColor(15, 23, 42);
    const kota   = 'Depok';
    const tglStr = kota + ', ' + TANGGAL_CETAK;
    doc.text(tglStr, sigX, finalY);

    finalY += 7;

    doc.setFont('helvetica', 'normal');
    doc.setFontSize(9);
    doc.text('Mengetahui,', sigX, finalY);

    finalY += 6;

    doc.setFont('helvetica', 'bold');
    doc.setFontSize(9);
    doc.text('Manajer', sigX, finalY);

    finalY += 22;

    doc.setFont('helvetica', 'bold');
    doc.setFontSize(10);
    doc.setTextColor(15, 23, 42);
    doc.text(PERUSAHAAN.manajer, sigX, finalY);

    // ------------------------------------------------
    // SIMPAN / UNDUH PDF
    // ------------------------------------------------
    const namaFile = 'laporan_' + tipeTable + '_evikore.pdf';
    doc.save(namaFile);
}

// ------------------------------------------------
// Helper: hitung lebar kolom proporsional dari ratio
// totalW = lebar area tabel dalam mm (contentW)
// ------------------------------------------------
function buildColStyles(ratio, totalW) {
    if (!ratio || !totalW) return {};
    const sumRatio = ratio.reduce((a, b) => a + b, 0);
    const styles   = {};
    ratio.forEach((r, i) => {
        styles[i] = {
            cellWidth: parseFloat(((r / sumRatio) * totalW).toFixed(2)),
            overflow:  'linebreak'
        };
    });
    return styles;
}

// ------------------------------------------------
// Helper: nomor halaman di tengah bawah
// ------------------------------------------------
function addPageNumber(doc, pageNum, pageW, pageH) {
    doc.setFont('helvetica', 'normal');
    doc.setFontSize(8);
    doc.setTextColor(130, 130, 130);
    doc.text('Halaman ' + pageNum, pageW / 2, pageH - 8, { align: 'center' });
}
</script>
</body>
</html>