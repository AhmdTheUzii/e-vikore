<?php
function render_nav($active = '')
{
    $username = htmlspecialchars($_SESSION['nama'] ?? $_SESSION['username'] ?? 'Admin');
    $initials  = strtoupper(implode('', array_map(fn($w) => $w[0], array_slice(explode(' ', $username), 0, 2))));

    $groups = [
        'Utama' => [
            'dashboard' => ['label' => 'Dashboard', 'icon' => 'bi-speedometer2'],
        ],
        'Data Master' => [
            'kriteria'   => ['label' => 'Data Kriteria',   'icon' => 'bi-list-check'],
            'bobot'      => ['label' => 'Bobot Kriteria',  'icon' => 'bi-sliders'],
            'alternatif' => ['label' => 'Data Alternatif', 'icon' => 'bi-people-fill'],
        ],
        'Proses VIKOR' => [
            'penilaian'    => ['label' => 'Penilaian',    'icon' => 'bi-journal-check'],
            'hitung_vikor' => ['label' => 'Hitung VIKOR', 'icon' => 'bi-calculator-fill'],
        ],
        'Output' => [
            'laporan' => ['label' => 'Laporan', 'icon' => 'bi-file-earmark-text'],
        ],
    ];
    ?>

    <aside class="sidebar d-none d-lg-flex flex-column">

        <div class="sidebar-brand mb-3">
            <img src="logo.svg" alt="Logo E-Vikore"
                 style="width:2.25rem;height:2.25rem;object-fit:contain;border-radius:0.5rem;flex-shrink:0">
            <div class="sidebar-brand-text">
                <span class="brand-name">E-Vikore</span>
                <span class="brand-sub">Sistem VIKOR</span>
            </div>
            <button id="sidebarToggle" class="btn btn-icon btn-toggle-sidebar ms-auto" type="button"
                    aria-label="Toggle sidebar">
                <i class="bi bi-list"></i>
            </button>
        </div>

        <nav class="sidebar-nav flex-column mt-1">
            <?php foreach ($groups as $groupLabel => $items): ?>
                <p class="sidebar-section-label"><?php echo $groupLabel; ?></p>
                <?php foreach ($items as $key => $item): ?>
                    <a class="nav-link <?php echo $active === $key ? 'active' : ''; ?> mb-1"
                       href="<?php echo $key; ?>.php">
                        <i class="bi <?php echo $item['icon']; ?>"></i>
                        <span class="nav-text"><?php echo $item['label']; ?></span>
                    </a>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </nav>

        <div class="sidebar-footer mt-auto pt-3">
            <div class="sidebar-user mb-3">
                <div class="sidebar-avatar"><?php echo $initials; ?></div>
                <div class="sidebar-user-info nav-text">
                    <span class="sidebar-username"><?php echo $username; ?></span>
                    <span class="sidebar-role">Administrator</span>
                </div>
            </div>

            <button class="btn btn-sidebar-action w-100 mb-1 theme-toggle"
                    type="button" data-theme-toggle aria-label="Toggle dark mode">
                <i class="bi bi-moon-stars-fill"></i>
                <span class="nav-text">Dark Mode</span>
            </button>

            <button class="btn btn-sidebar-action w-100 mb-1"
                    type="button" data-bs-toggle="modal" data-bs-target="#tutorialModal">
                <i class="bi bi-question-circle"></i>
                <span class="nav-text">Cara Menggunakan</span>
            </button>

            <a class="btn btn-sidebar-action btn-sidebar-danger w-100" href="logout.php">
                <i class="bi bi-box-arrow-right"></i>
                <span class="nav-text">Logout</span>
            </a>
        </div>
    </aside>

    <div class="offcanvas offcanvas-start d-lg-none" tabindex="-1"
         id="sidebarOffcanvas" aria-labelledby="sidebarOffcanvasLabel">
        <div class="offcanvas-header border-bottom">
            <div>
                <h5 class="offcanvas-title mb-0" id="sidebarOffcanvasLabel">E-Vikore</h5>
                <small class="text-muted">Sistem VIKOR</small>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column">
            <nav class="flex-grow-1">
                <?php foreach ($groups as $groupLabel => $items): ?>
                    <p class="sidebar-section-label"><?php echo $groupLabel; ?></p>
                    <?php foreach ($items as $key => $item): ?>
                        <a class="nav-link <?php echo $active === $key ? 'active' : ''; ?> mb-1"
                           href="<?php echo $key; ?>.php">
                            <i class="bi <?php echo $item['icon']; ?>"></i>
                            <span class="nav-text"><?php echo $item['label']; ?></span>
                        </a>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            </nav>
            <div class="sidebar-footer pt-3 border-top">
                <div class="sidebar-user mb-3">
                    <div class="sidebar-avatar"><?php echo $initials; ?></div>
                    <div>
                        <div class="sidebar-username"><?php echo $username; ?></div>
                        <div class="sidebar-role">Administrator</div>
                    </div>
                </div>
                <button class="btn btn-sidebar-action w-100 mb-1 theme-toggle"
                        type="button" data-theme-toggle aria-label="Toggle dark mode">
                    <i class="bi bi-moon-stars-fill"></i>
                    <span>Dark Mode</span>
                </button>
                <button class="btn btn-sidebar-action w-100 mb-1"
                        type="button" data-bs-toggle="modal" data-bs-target="#tutorialModal">
                    <i class="bi bi-question-circle"></i>
                    <span>Cara Menggunakan</span>
                </button>
                <a class="btn btn-sidebar-action btn-sidebar-danger w-100" href="logout.php">
                    <i class="bi bi-box-arrow-right"></i>
                    <span>Logout</span>
                </a>
            </div>
        </div>
    </div>

    <button class="btn btn-icon mobile-sidebar-trigger d-lg-none"
            type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarOffcanvas"
            aria-controls="sidebarOffcanvas" aria-label="Buka menu">
        <i class="bi bi-list"></i>
    </button>
    <?php
}
?>


<div class="modal fade" id="tutorialModal" tabindex="-1"
     aria-labelledby="tutorialModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="tutorialModalLabel">Cara Menggunakan E-Vikore</h5>
                <button type="button" class="btn-close btn-close-white"
                        data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <p>Selamat datang! Berikut panduan singkat untuk menggunakan aplikasi E-Vikore.
                   Ikuti langkah demi langkah untuk menjalankan proses pengambilan keputusan dengan mudah.</p>

                <div class="list-group list-group-flush">

                    <div class="list-group-item mb-2">
                        <h6>1. Login</h6>
                        <p>Masuk dengan username dan password yang valid. Jika berhasil, Anda akan diarahkan ke dashboard utama.</p>
                    </div>

                    <div class="list-group-item mb-2">
                        <h6>2. Dashboard</h6>
                        <p>Dashboard menampilkan ringkasan jumlah kriteria, bobot, alternatif, dan penilaian,
                           serta tautan cepat ke halaman utama.</p>
                    </div>

                    <p class="fw-semibold text-muted small mt-3 mb-1 text-uppercase" style="letter-spacing:.05em">Data Master</p>

                    <div class="list-group-item mb-2">
                        <h6>3. Data Kriteria</h6>
                        <p>Tambahkan, ubah, atau hapus kriteria penilaian. Setiap kriteria memiliki tipe
                           <strong>Benefit</strong> atau <strong>Cost</strong> beserta keterangan.</p>
                    </div>

                    <div class="list-group-item mb-2">
                        <h6>4. Bobot Kriteria</h6>
                        <p>Masukkan nilai bobot untuk setiap kriteria. Pastikan semua kriteria memiliki bobot
                           sebelum menjalankan perhitungan VIKOR.</p>
                    </div>

                    <div class="list-group-item mb-2">
                        <h6>5. Data Alternatif</h6>
                        <p>Tambahkan alternatif sumber energi yang akan dibandingkan. Setiap alternatif akan
                           dinilai berdasarkan seluruh kriteria yang tersedia.</p>
                    </div>

                    <p class="fw-semibold text-muted small mt-3 mb-1 text-uppercase" style="letter-spacing:.05em">Proses VIKOR</p>

                    <div class="list-group-item mb-2">
                        <h6>6. Penilaian</h6>
                        <p>Isi nilai setiap alternatif pada setiap kriteria. Pastikan seluruh kombinasi
                           alternatif–kriteria terisi agar perhitungan dapat berjalan dengan benar.</p>
                    </div>

                    <div class="list-group-item mb-2">
                        <h6>7. Hitung VIKOR</h6>
                        <p>Tampilkan matriks penilaian, nilai solusi ideal, nilai S, R, Q, dan ranking akhir.
                           Klik <strong>Simpan Hasil Akhir</strong> untuk menyimpan hasil ke database.</p>
                    </div>

                    <p class="fw-semibold text-muted small mt-3 mb-1 text-uppercase" style="letter-spacing:.05em">Output</p>

                    <div class="list-group-item mb-2">
                        <h6>8. Laporan</h6>
                        <p>Lihat hasil ranking, cetak laporan PDF, dan ekspor data CSV untuk keperluan dokumentasi.</p>
                    </div>

                    <div class="list-group-item mb-2">
                        <h6>9. Cara Menggunakan</h6>
                        <p>Tombol <strong>Cara Menggunakan</strong> di sidebar tersedia kapan saja tanpa harus meninggalkan halaman.</p>
                    </div>

                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>