<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/csrf.php';
require_login();
$user = current_user();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Laporan - Diskominfo Kabupaten Kediri</title>
    <link rel="icon" href="logo.png">
    <link rel="stylesheet" href="style.css?v=<?= @filemtime(__DIR__ . '/style.css') ?: time() ?>">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
    <script>
        if (window['pdfjsLib']) {
            window['pdfjsLib'].GlobalWorkerOptions.workerSrc =
                'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
        }
    </script>
</head>
<body>
    <div class="admin-layout">
        <div class="sidebar-overlay" id="sidebar-overlay"></div>

        <!-- SIDEBAR -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <img src="logo.png" alt="Logo">
                <span>DISKOMINFO</span>
            </div>
            <nav class="sidebar-nav">
                <a href="../admin/dashboard.php" class="nav-item">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="9"/><rect x="14" y="3" width="7" height="5"/><rect x="14" y="12" width="7" height="9"/><rect x="3" y="16" width="7" height="5"/></svg>
                    <span>Monitoring</span>
                </a>
                <a href="index.php" class="nav-item active">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                    <span>Buat Laporan</span>
                </a>
                <a href="../admin/users.php" class="nav-item">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    <span>Kelola User</span>
                </a>
            </nav>
            <div class="sidebar-footer">
                <form method="POST" action="../admin/logout.php" style="margin:0;" onsubmit="return confirm('Yakin ingin keluar?');">
                    <?= csrf_field() ?>
                    <button type="submit" class="nav-item nav-item-btn">
                        <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                        <span>Logout</span>
                    </button>
                </form>
            </div>
        </aside>

    <div class="main-content" id="main-content">
    <header class="topbar">
        <button class="toggle-btn" id="toggle-btn" aria-label="Toggle sidebar" style="color: var(--primary); margin-right:8px;">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
        </button>
<div class="topbar-brand">
    <div class="topbar-brand-text">
        <h1>Diskominfo Kabupaten Kediri</h1>
        <span>Sistem Pembuatan Laporan Otomatis</span>
    </div>
</div>
        <div class="topbar-user">
            <?php if ($user): ?>
                <div class="user-info">
                    <strong><?= htmlspecialchars($user['nama_lengkap']) ?></strong>
                    <small><?= htmlspecialchars(ucfirst($user['role'])) ?></small>
                </div>
            <?php endif; ?>
            <form method="POST" action="../admin/logout.php" style="margin:0;"
                  onsubmit="return confirm('Yakin ingin keluar?');">
                <?= csrf_field() ?>
                <button type="submit" class="btn-logout" title="Keluar">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                         stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                        <polyline points="16 17 21 12 16 7"/>
                        <line x1="21" y1="12" x2="9" y2="12"/>
                    </svg>
                    <span>Logout</span>
                </button>
            </form>
        </div>
    </header>

    <main class="page">
        <div class="page-header">
            <h2>Formulir Laporan Hasil Kegiatan</h2>
            <p>Lengkapi data berikut untuk menghasilkan dokumen laporan resmi dalam format PDF.</p>
        </div>

        <div class="card">
            <div class="card-body">
                <form id="laporanForm" autocomplete="off">

                    <div class="form-section">
                        <div class="form-section-title">Identitas Surat</div>
                        <div class="form-group">
                            <label>Kepada <span class="req">*</span></label>
                            <input type="text" id="kepada" placeholder="Yth. presiden republik indonesia" required>
                        </div>
                        <div class="form-group">
                            <label>Perihal Surat <span class="req">*</span></label>
                            <input type="text" id="perihalSurat" placeholder="Contoh: Laporan Hasil Kegiatan PKL" required>
                        </div>
                    </div>

                    <div class="form-section">
                        <div class="form-section-title">I. Pendahuluan</div>
                        <div class="form-group">
                            <label>Latar Belakang / Dasar Pelaksanaan <span class="req">*</span></label>
                            <textarea id="pendahuluan" placeholder="Tulis latar belakang kegiatan dan dasar pelaksanaannya dalam bentuk paragraf" rows="4" required></textarea>
                        </div>
                    </div>

                    <div class="form-section">
                        <div class="form-section-title">II. Pelaksanaan Tugas</div>
                        <div class="form-group">
                            <label>Hari <span class="req">*</span></label>
                            <div style="display:flex; flex-wrap:wrap; gap:14px;">
                                <label style="display:flex; align-items:center; gap:6px; font-weight:normal; cursor:pointer;"><input type="checkbox" class="hari-opt" value="Senin" style="width:auto; margin:0;"> Senin</label>
                                <label style="display:flex; align-items:center; gap:6px; font-weight:normal; cursor:pointer;"><input type="checkbox" class="hari-opt" value="Selasa" style="width:auto; margin:0;"> Selasa</label>
                                <label style="display:flex; align-items:center; gap:6px; font-weight:normal; cursor:pointer;"><input type="checkbox" class="hari-opt" value="Rabu" style="width:auto; margin:0;"> Rabu</label>
                                <label style="display:flex; align-items:center; gap:6px; font-weight:normal; cursor:pointer;"><input type="checkbox" class="hari-opt" value="Kamis" style="width:auto; margin:0;"> Kamis</label>
                                <label style="display:flex; align-items:center; gap:6px; font-weight:normal; cursor:pointer;"><input type="checkbox" class="hari-opt" value="Jumat" style="width:auto; margin:0;"> Jumat</label>
                                <label style="display:flex; align-items:center; gap:6px; font-weight:normal; cursor:pointer;"><input type="checkbox" class="hari-opt" value="Sabtu" style="width:auto; margin:0;"> Sabtu</label>
                                <label style="display:flex; align-items:center; gap:6px; font-weight:normal; cursor:pointer;"><input type="checkbox" class="hari-opt" value="Minggu" style="width:auto; margin:0;"> Minggu</label>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Tanggal <span class="req">*</span></label>
                            <div id="tanggalKegiatanList"></div>
                            <button type="button" class="btn btn-secondary btn-sm" id="tambahTanggalBtn">+ Tambah Tanggal</button>
                            <template id="tanggalKegiatanTemplate">
                                <div style="display:flex; gap:8px; align-items:center; margin-bottom:8px;">
                                    <input type="date" class="tanggal-kegiatan-input" style="flex:1;">
                                    <button type="button" class="btn-hapus-hari btn-hapus-tanggal" style="padding:8px 12px; flex:none;">Hapus</button>
                                </div>
                            </template>
                        </div>
                        <div class="form-grid">
                            <div class="form-group">
                                <label>Jam Mulai <span class="req">*</span></label>
                                <input type="time" id="jamMulai" required>
                            </div>
                            <div class="form-group">
                                <label>Jam Selesai</label>
                                <input type="time" id="jamSelesai">
                                <div style="margin-top: 8px; display: flex; align-items: center; gap: 8px;">
                                    <input type="checkbox" id="sdSelesai" style="width: auto; margin: 0;" checked>
                                    <label for="sdSelesai" style="margin: 0; font-weight: normal; cursor: pointer;">s.d Selesai</label>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Tempat <span class="req">*</span></label>
                            <input type="text" id="tempatRapat" placeholder="Contoh: Auditorium Sekolah Tinggi Multi Media MMTC Yogyakarta" required>
                        </div>
                        <div class="form-grid">
                            <div class="form-group">
                                <label>Acara <span class="req">*</span></label>
                                <input type="text" id="acara" placeholder="Nama kegiatan/acara" required>
                            </div>
                            <div class="form-group">
                                <label>Pimpinan Acara <span class="req">*</span></label>
                                <input type="text" id="pimpinanAcara" placeholder="Nama dan jabatan pimpinan acara" required>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Ringkasan Agenda <span class="req">*</span></label>
                            <textarea id="agendaPembahasan" placeholder="Tulis ringkasan agenda pembahasan dalam bentuk paragraf" rows="3" required></textarea>

                        </div>
                    </div>

                    <div class="form-section">
                        <div class="form-section-title">III. Peserta Rapat</div>
                        <div class="form-group">
                            <label>Peserta <span class="req">*</span></label>
                            <textarea id="pesertaRapat" placeholder="Tulis peserta kegiatan dalam bentuk paragraf" rows="3" required></textarea>
                   
                        </div>
                    </div>

                    <div class="form-section">
                        <div class="form-section-title">IV &amp; V. Hasil yang Dicapai / Kesimpulan-Saran-RTL</div>
                        <div class="form-group">
                            <label>Hasil yang Dicapai <span class="req">*</span></label>
                            <textarea id="hasilPembahasan" placeholder="Satu baris per poin. Judul topik diawali angka, mis. &quot;1. Satu Data Indonesia (SDI)&quot;. Sub-poin diawali huruf, mis. &quot;a. Implementasi...&quot;" rows="8" required></textarea>
   
                        </div>
                        <div class="form-group">
                            <label>Kesimpulan / Saran / RTL <span class="req">*</span></label>
                            <textarea id="kesimpulanSaranRTL" placeholder="Format sama seperti Hasil yang Dicapai (angka untuk topik, huruf untuk sub-poin)" rows="8" required></textarea>
                            
                        </div>
                    </div>

                    <div class="form-section">
                        <div class="form-section-title">VI. Penutup</div>
                        <div class="form-group">
                            <label>Kalimat Penutup <span class="req">*</span></label>
                            <textarea id="penutupText" placeholder="Contoh: Demikian untuk menjadikan periksa." rows="2" required>Demikian untuk menjadikan periksa.</textarea>
                       
                        </div>
                    </div>

                    <div class="form-section">
                        <div class="form-section-title">Penandatangan Laporan</div>
                        <div class="form-group" style="max-width:260px;">
                            <label>Tanggal Pembuatan Laporan <span class="req">*</span></label>
                            <input type="date" id="tanggalPembuatan" required>
                        </div>
                        <div style="display:flex; gap:20px; margin-bottom:14px;">
                            <label style="display:flex; align-items:center; gap:8px; font-weight:normal; cursor:pointer;">
                                <input type="checkbox" id="ttdSertakanNomor" style="width:auto; margin:0;" checked>
                                Sertakan nomor urut
                            </label>
                            <label style="display:flex; align-items:center; gap:8px; font-weight:normal; cursor:pointer;">
                                <input type="checkbox" id="ttdSertakanJabatan" style="width:auto; margin:0;" checked>
                                Sertakan jabatan
                            </label>
                        </div>
                        <div id="penandatanganList"></div>
                        <button type="button" class="btn btn-secondary" id="tambahTtdBtn">+ Tambah Penandatangan</button>

                        <template id="ttdTemplate">
                            <div class="dok-hari ttd-item">
                                <div class="form-grid">
                                    <div class="form-group">
                                        <label>Nama <span class="req">*</span></label>
                                        <input type="text" class="ttd-nama" placeholder="Contoh: Ferdyan s.kom">
                                    </div>
                                    <div class="form-group">
                                        <label>NIP</label>
                                        <input type="text" class="ttd-nip" placeholder="Contoh: 082176588656">
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label>Jabatan</label>
                                    <input type="text" class="ttd-jabatan" placeholder="Contoh:Anak magang ">
                                </div>
                                <button type="button" class="btn-hapus-hari btn-hapus-ttd">Hapus Penandatangan Ini</button>
                            </div>
                        </template>
                    </div>

                    <div class="form-section">
                        <div class="form-section-title">Dokumentasi Kegiatan</div>
                        <p style="margin:-6px 0 12px; color:#888; font-size:13px;">Opsional. Tambahkan foto kegiatan per hari, akan disisipkan sebagai lampiran dokumentasi di PDF.</p>
                        <div id="dokumentasiList"></div>
                        <button type="button" class="btn btn-secondary" id="tambahHariBtn">+ Tambah Hari</button>

                        <template id="dokHariTemplate">
                            <div class="dok-hari">
                                <div class="form-group">
                                    <label>Label Hari</label>
                                    <input type="text" class="dok-label" placeholder="Contoh: Hari Pertama (Senin, 6 Juli 2026)">
                                </div>
                                <div class="dok-foto-grid"></div>
                                <div class="dok-foto-actions">
                                    <label class="btn btn-secondary btn-sm">+ Tambah Foto
                                        <input type="file" accept="image/*" multiple class="dok-foto-input" hidden>
                                    </label>
                                    <button type="button" class="btn-hapus-hari">Hapus Hari Ini</button>
                                </div>
                            </div>
                        </template>
                    </div>

                    <div class="form-section">
                        <div class="form-section-title">Opsi Tampilan PDF</div>
                        <div style="display:flex; flex-direction:column; gap:10px;">
                            <label style="display:flex; align-items:center; gap:8px; font-weight:normal; cursor:pointer;">
                                <input type="checkbox" id="opsiHalaman" style="width:auto; margin:0;">
                                Tampilkan nomor halaman
                            </label>
                            <label style="display:flex; align-items:center; gap:8px; font-weight:normal; cursor:pointer;">
                                <input type="checkbox" id="opsiJustify" style="width:auto; margin:0;">
                                Rata kanan-kiri (justify) untuk paragraf
                            </label>
                        </div>
                    </div>

                    <div class="button-group">
                        <button type="button" class="btn btn-secondary" id="viewReportBtn">Pratinjau Laporan</button>
                        <button type="button" class="btn btn-primary" id="exportPdfBtn" style="display: none;">Export PDF</button>
                    </div>

                    <div id="reportPreview" style="display: none;">
                        <div id="previewContent" style="width:100%;"></div>
                    </div>
                </form>
            </div>
        </div>

        <div class="page-footer">
            <p>&copy; 2026 Dinas Komunikasi dan Informatika Kabupaten Kediri</p>
        </div>
    </main>
    </div>
    </div>

    <script>
        const toggleBtn = document.getElementById('toggle-btn');
        const sidebar = document.getElementById('sidebar');
        const mainContent = document.getElementById('main-content');
        const overlay = document.getElementById('sidebar-overlay');
        const isMobile = () => window.matchMedia('(max-width: 768px)').matches;

        toggleBtn.addEventListener('click', () => {
            if (isMobile()) {
                sidebar.classList.toggle('open');
                overlay.classList.toggle('show');
            } else {
                sidebar.classList.toggle('collapsed');
                mainContent.classList.toggle('expanded');
                localStorage.setItem('sidebarCollapsed', sidebar.classList.contains('collapsed'));
            }
        });

        overlay.addEventListener('click', () => {
            sidebar.classList.remove('open');
            overlay.classList.remove('show');
        });

        if (!isMobile() && localStorage.getItem('sidebarCollapsed') === 'true') {
            sidebar.classList.add('collapsed');
            mainContent.classList.add('expanded');
        }

        window.addEventListener('resize', () => {
            if (!isMobile()) {
                sidebar.classList.remove('open');
                overlay.classList.remove('show');
            }
        });
    </script>

    <script>
        document.write('<script src="script.js?v=' + new Date().getTime() + '"><\/script>');
    </script>
</body>
</html>