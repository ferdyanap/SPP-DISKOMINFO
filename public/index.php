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
    <header class="topbar">
        <div class="topbar-brand">
            <img src="logo.png" alt="Logo Diskominfo">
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
                        <div class="form-grid">
                            <div class="form-group">
                                <label>Nama Pelapor <span class="req">*</span></label>
                                <input type="text" id="namaPelapor"
                                       placeholder="Nama lengkap pelapor"
                                       value="<?= $user ? htmlspecialchars($user['nama_lengkap']) : '' ?>"
                                       required>
                            </div>
                            <div class="form-group">
                                <label>Kepada <span class="req">*</span></label>
                                <input type="text" id="kepada" placeholder="Yth. Kepala Dinas Komunikasi dan Informatika" required>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Perihal Surat <span class="req">*</span></label>
                            <input type="text" id="perihalSurat" placeholder="Contoh: Laporan Rapat Koordinasi Review Pengelolaan Aduan Tahun 2025" required>
                        </div>
                    </div>

                    <div class="form-section">
                        <div class="form-section-title">Detail Kegiatan</div>
                        <div class="form-group">
                            <label>Nama Kegiatan <span class="req">*</span></label>
                            <input type="text" id="namaKegiatan" placeholder="Contoh: Rapat Koordinasi Review Pengelolaan Aduan Tahun 2025" required>
                        </div>
                        <div class="form-grid">
                            <div class="form-group">
                                <label>Tanggal &amp; Waktu Mulai <span class="req">*</span></label>
                                <input type="datetime-local" id="tanggalWaktuRapat" required>
                            </div>
                            <div class="form-group">
                                <label>Tanggal &amp; Waktu Selesai <span class="req">*</span></label>
                                <input type="datetime-local" id="tanggalWaktuSelesai" required>
                                <div style="margin-top: 8px; display: flex; align-items: center; gap: 8px;">
                                    <input type="checkbox" id="sdSelesai" style="width: auto; margin: 0;">
                                    <label for="sdSelesai" style="margin: 0; font-weight: normal; cursor: pointer;">s.d Selesai</label>
                                </div>
                            </div>
                        </div>
                        <div class="form-grid">
                            <div class="form-group">
                                <label>Tempat Rapat <span class="req">*</span></label>
                                <input type="text" id="tempatRapat" placeholder="Ruang Rapat Kepala Diskominfo" required>
                            </div>
                            <div class="form-group">
                                <label>Pimpinan Rapat <span class="req">*</span></label>
                                <input type="text" id="pimpinanRapat" placeholder="Nama dan jabatan pimpinan" required>
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <div class="form-section-title">Isi Laporan</div>
                        <div class="form-group">
                            <label>Peserta Rapat <span class="req">*</span></label>
                            <textarea id="pesertaRapat" placeholder="Tulis setiap peserta pada baris baru" rows="4" required></textarea>
                            <button type="button" class="btn-ai-fix" data-target="pesertaRapat">✨ Perbaiki Ketikan (AI)</button>
                        </div>
                        <div class="form-group">
                            <label>Hasil Pembahasan <span class="req">*</span></label>
                            <textarea id="hasilPembahasan" placeholder="Tulis setiap poin pembahasan pada baris baru" rows="6" required></textarea>
                            <button type="button" class="btn-ai-fix" data-target="hasilPembahasan">✨ Perbaiki Ketikan (AI)</button>
                        </div>
                        <div class="form-group">
                            <label>Kesimpulan / Saran / RTL <span class="req">*</span></label>
                            <textarea id="kesimpulanSaranRTL" placeholder="Tulis setiap poin kesimpulan pada baris baru" rows="6" required></textarea>
                            <button type="button" class="btn-ai-fix" data-target="kesimpulanSaranRTL">✨ Perbaiki Ketikan (AI)</button>
                        </div>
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

    <script>
        document.write('<script src="script.js?v=' + new Date().getTime() + '"><\/script>');
    </script>
</body>
</html>