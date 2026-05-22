<?php
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/../includes/csrf.php';

$user = current_user();
if (!$user) {
    header('Location: logout.php');
    exit;
}

$success_msg = '';
$error_msg   = '';

// --- PROSES ACTION (POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $error_msg = 'Invalid CSRF token.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'create') {
            $nama      = trim($_POST['nama'] ?? '');
            $nip       = trim($_POST['nip'] ?? '');
            $pangkat   = trim($_POST['pangkat'] ?? '');
            $pin       = $_POST['pin'] ?? '';
            $role      = $_POST['role'] ?? 'user';

            if (!$nama || !$pin) {
                $error_msg = 'Nama dan PIN wajib diisi.';
            } else {
                try {
                    db()->beginTransaction();
                    
                    // Gunakan NIP sebagai username internal agar unik, atau random jika NIP kosong
                    $internal_username = $nip ? $nip : 'user_' . bin2hex(random_bytes(4));

                    $stmt = db()->prepare("INSERT INTO users (username, password_hash, nama_lengkap, role) VALUES (?, ?, ?, ?)");
                    $stmt->execute([
                        $internal_username,
                        password_hash($pin, PASSWORD_DEFAULT),
                        $nama,
                        $role
                    ]);
                    $userId = db()->lastInsertId();

                    $stmt = db()->prepare("INSERT INTO stafs (user_id, nama, nip, pangkat_golongan) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$userId, $nama, $nip, $pangkat]);

                    db()->commit();
                    $success_msg = 'Staf berhasil ditambahkan.';
                } catch (Throwable $e) {
                    db()->rollBack();
                    $error_msg = 'Error: ' . $e->getMessage();
                    if (strpos($error_msg, 'Duplicate entry') !== false) {
                        $error_msg = 'NIP sudah terdaftar.';
                    }
                }
            }
        } elseif ($action === 'update') {
            $id      = (int) ($_POST['id'] ?? 0);
            $nama    = trim($_POST['nama'] ?? '');
            $nip     = trim($_POST['nip'] ?? '');
            $pangkat = trim($_POST['pangkat'] ?? '');
            $pin     = $_POST['pin'] ?? ''; // Opsional
            $role    = $_POST['role'] ?? 'user';

            if (!$id || !$nama) {
                $error_msg = 'ID dan Nama wajib diisi.';
            } else {
                try {
                    db()->beginTransaction();
                    
                    $stmt = db()->prepare("SELECT user_id FROM stafs WHERE id = ?");
                    $stmt->execute([$id]);
                    $staf = $stmt->fetch();

                    if ($staf) {
                        $sqlUser = "UPDATE users SET nama_lengkap = ?, role = ?";
                        $paramsUser = [$nama, $role];
                        
                        if ($pin) {
                            $sqlUser .= ", password_hash = ?";
                            $paramsUser[] = password_hash($pin, PASSWORD_DEFAULT);
                        }
                        
                        if ($nip) {
                            $sqlUser .= ", username = ?";
                            $paramsUser[] = $nip;
                        }

                        $sqlUser .= " WHERE id = ?";
                        $paramsUser[] = $staf['user_id'];
                        
                        $stmt = db()->prepare($sqlUser);
                        $stmt->execute($paramsUser);

                        $stmt = db()->prepare("UPDATE stafs SET nama = ?, nip = ?, pangkat_golongan = ? WHERE id = ?");
                        $stmt->execute([$nama, $nip, $pangkat, $id]);

                        db()->commit();
                        $success_msg = 'Data staf berhasil diperbarui.';
                    } else {
                        $error_msg = 'Data tidak ditemukan.';
                    }
                } catch (Throwable $e) {
                    db()->rollBack();
                    $error_msg = 'Error: ' . $e->getMessage();
                }
            }
        } elseif ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            try {
                $staf = db()->prepare("SELECT user_id FROM stafs WHERE id = ?");
                $staf->execute([$id]);
                $s = $staf->fetch();
                if ($s && $s['user_id']) {
                    db()->prepare("DELETE FROM users WHERE id = ?")->execute([$s['user_id']]);
                } else {
                    db()->prepare("DELETE FROM stafs WHERE id = ?")->execute([$id]);
                }
                $success_msg = 'Data berhasil dihapus.';
            } catch (Throwable $e) {
                $error_msg = 'Error: ' . $e->getMessage();
            }
        }
    }
}

// --- AMBIL DATA STAF ---
$stafs = db()->query("
    SELECT s.*, u.last_login, u.role 
    FROM stafs s 
    LEFT JOIN users u ON s.user_id = u.id 
    ORDER BY s.id DESC
")->fetchAll();

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola User - SPP DISKOMINFO</title>
    <link rel="stylesheet" href="assets/admin.css?v=<?= @filemtime(__DIR__ . '/assets/admin.css') ?: time() ?>">
    <style>
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            align-items: center;
            justify-content: center;
        }
        .modal.show { display: flex; }
        .modal-content {
            background: white;
            padding: 24px;
            border-radius: 12px;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
            position: relative;
        }
        .modal-header {
            margin-bottom: 20px;
            border-bottom: 1px solid #eee;
            padding-bottom: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .modal-header h3 { margin: 0; color: #003366; }
        .close-modal {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: #666;
        }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; font-size: 0.85rem; font-weight: 600; color: #4b5563; margin-bottom: 5px; }
        .form-group input { width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px; }
        .modal-footer { margin-top: 20px; text-align: right; }
        .btn-view { background: #e0f2fe; color: #0369a1; }
        .btn-edit { background: #fef3c7; color: #92400e; }
        .actions-cell { display: flex; gap: 8px; justify-content: center; }
        .actions-cell form { margin: 0; }
        .btn-action {
            border: none;
            cursor: pointer;
            padding: 6px 12px;
            border-radius: 4px;
            font-size: 0.78rem;
            font-weight: 600;
            transition: opacity 0.2s;
        }
        .btn-action:hover {
            opacity: 0.8;
        }
        .time-ago {
            font-size: 0.8rem;
            color: #6b7280;
        }
    </style>
</head>
<body>
    <div class="admin-layout">
        <div class="sidebar-overlay" id="sidebar-overlay"></div>

        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <img src="../public/logo.png" alt="Logo">
                <span>DISKOMINFO</span>
            </div>
            <nav class="sidebar-nav">
                <a href="dashboard.php" class="nav-item">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="9"/><rect x="14" y="3" width="7" height="5"/><rect x="14" y="12" width="7" height="9"/><rect x="3" y="16" width="7" height="5"/></svg>
                    <span>Monitoring</span>
                </a>
                <a href="../public/index.php" class="nav-item">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                    <span>Buat Laporan</span>
                </a>
                <a href="users.php" class="nav-item active">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    <span>Kelola User</span>
                </a>
            </nav>
            <div class="sidebar-footer">
                <form method="POST" action="logout.php" style="margin:0;">
                    <?= csrf_field() ?>
                    <button type="submit" class="nav-item nav-item-btn">
                        <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                        <span>Logout</span>
                    </button>
                </form>
            </div>
        </aside>

        <main class="main-content" id="main-content">
            <header class="top-bar">
                <button class="toggle-btn" id="toggle-btn" aria-label="Toggle sidebar">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                </button>
                <div class="top-bar-title">Kelola User & Staf</div>
                <div class="user-profile">
                    <?php
                        $namaUser = $user['nama_lengkap'] ?? 'Admin';
                        $initial  = strtoupper(mb_substr($namaUser, 0, 1, 'UTF-8'));
                    ?>
                    <div class="user-avatar" aria-hidden="true"><?= htmlspecialchars($initial, ENT_QUOTES, 'UTF-8') ?></div>
                    <div class="user-meta">
                        <span class="user-hello">Halo,</span>
                        <strong class="user-name"><?= htmlspecialchars($namaUser, ENT_QUOTES, 'UTF-8') ?></strong>
                    </div>
                </div>
            </header>

            <div class="dashboard-container">
                <section class="dashboard-greeting">
                    <h2>Manajemen User</h2>
                    <p>Atur staf dan PIN keamanan untuk akses sistem.</p>
                </section>

                <?php if ($success_msg): ?>
                    <div class="alert" style="background:#d1fae5; color:#065f46; border-left:4px solid #10b981; padding:15px; border-radius:6px; margin-bottom:24px;">
                        <?= htmlspecialchars($success_msg) ?>
                    </div>
                <?php endif; ?>

                <?php if ($error_msg): ?>
                    <div class="alert" style="background:#fee2e2; color:#991b1b; border-left:4px solid #ef4444; padding:15px; border-radius:6px; margin-bottom:24px;">
                        <?= htmlspecialchars($error_msg) ?>
                    </div>
                <?php endif; ?>

                <section class="card" style="margin-bottom:32px; border-top:4px solid #003366;">
                    <h3 style="margin-bottom:20px; color:#003366;">Tambah User Baru</h3>
                    <form method="POST" style="display:grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap:20px;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="create">
                        
                        <div>
                            <label style="display:block; font-size:0.8rem; font-weight:600; color:#4b5563; margin-bottom:6px;">Nama Lengkap</label>
                            <input type="text" name="nama" required placeholder="Contoh: Budi Santoso" style="width:100%; padding:10px 14px; border:1px solid #d1d5db; border-radius:6px; font-size:0.9rem;">
                        </div>
                        <div>
                            <label style="display:block; font-size:0.8rem; font-weight:600; color:#4b5563; margin-bottom:6px;">NIP</label>
                            <input type="text" name="nip" placeholder="Masukkan NIP (Opsional)" style="width:100%; padding:10px 14px; border:1px solid #d1d5db; border-radius:6px; font-size:0.9rem;">
                        </div>
                        <div>
                            <label style="display:block; font-size:0.8rem; font-weight:600; color:#4b5563; margin-bottom:6px;">Pangkat / Golongan</label>
                            <input type="text" name="pangkat" placeholder="Contoh: Penata / IIIc" style="width:100%; padding:10px 14px; border:1px solid #d1d5db; border-radius:6px; font-size:0.9rem;">
                        </div>
                        <div>
                            <label style="display:block; font-size:0.8rem; font-weight:600; color:#4b5563; margin-bottom:6px;">PIN Keamanan (6 Angka)</label>
                            <input type="password" name="pin" required maxlength="6" pattern="[0-9]*" inputmode="numeric" placeholder="Contoh: 123456" style="width:100%; padding:10px 14px; border:1px solid #d1d5db; border-radius:6px; font-size:0.9rem;">
                        </div>
                        <div>
                            <label style="display:block; font-size:0.8rem; font-weight:600; color:#4b5563; margin-bottom:6px;">Role</label>
                            <select name="role" required style="width:100%; padding:10px 14px; border:1px solid #d1d5db; border-radius:6px; font-size:0.9rem; background: white;">
                                <option value="user">User</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                        <div style="display:flex; align-items:flex-end;">
                            <button type="submit" class="btn-primary" style="margin:0; height:42px; border-radius:6px;">Simpan User</button>
                        </div>
                    </form>
                </section>

                <div class="table-wrapper">
                    <table class="laporan-table">
                        <thead>
                            <tr>
                                <th>Nama / NIP</th>
                                <th>Pangkat/Gol</th>
                                <th>Role</th>
                                <th>Login Terakhir</th>
                                <th style="text-align:center;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!$stafs): ?>
                                <tr><td colspan="5" class="empty-row">Belum ada data staf.</td></tr>
                            <?php else: ?>
                                <?php foreach ($stafs as $s): ?>
                                    <tr>
                                        <td>
                                            <div class="cell-title"><?= htmlspecialchars($s['nama'], ENT_QUOTES, 'UTF-8') ?></div>
                                            <div class="cell-sub">NIP: <?= htmlspecialchars($s['nip'] ?: '-', ENT_QUOTES, 'UTF-8') ?></div>
                                        </td>
                                        <td><?= htmlspecialchars($s['pangkat_golongan'] ?: '-', ENT_QUOTES, 'UTF-8') ?></td>
                                        <td>
                                            <span style="padding: 4px 8px; border-radius: 4px; font-size: 0.75rem; font-weight: 600; text-transform: uppercase; background: <?= $s['role'] === 'admin' ? '#dcfce7' : '#f3f4f6' ?>; color: <?= $s['role'] === 'admin' ? '#166534' : '#374151' ?>;">
                                                <?= htmlspecialchars($s['role'], ENT_QUOTES, 'UTF-8') ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="time-ago" data-time="<?= $s['last_login'] ?>">
                                                <?= $s['last_login'] ?: 'Belum pernah' ?>
                                            </span>
                                        </td>
                                        <td style="text-align:center;">
                                            <div class="actions-cell">
                                                <button type="button" class="btn-action btn-view" onclick="viewUser(<?= htmlspecialchars(json_encode($s)) ?>)">Lihat</button>
                                                <button type="button" class="btn-action btn-edit" onclick="editUser(<?= htmlspecialchars(json_encode($s)) ?>)">Edit</button>
                                                <form method="POST" onsubmit="return confirm('Hapus user ini?');">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                                                    <button type="submit" class="btn-action" style="background:#fee2e2; color:#b91c1c; border:none; cursor:pointer; padding:6px 12px; border-radius:4px;">Hapus</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <!-- MODAL EDIT -->
    <div id="modal-edit" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Edit Data Staf</h3>
                <button class="close-modal" onclick="closeModal('modal-edit')">&times;</button>
            </div>
            <form method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="id" id="edit-id">
                
                <div class="form-group">
                    <label>Nama Lengkap</label>
                    <input type="text" name="nama" id="edit-nama" required>
                </div>
                <div class="form-group">
                    <label>NIP</label>
                    <input type="text" name="nip" id="edit-nip">
                </div>
                <div class="form-group">
                    <label>Pangkat / Golongan</label>
                    <input type="text" name="pangkat" id="edit-pangkat">
                </div>
                <div class="form-group">
                    <label>PIN Baru (Kosongkan jika tidak ganti)</label>
                    <input type="password" name="pin" maxlength="6" pattern="[0-9]*" inputmode="numeric">
                </div>
                <div class="form-group">
                    <label>Role</label>
                    <select name="role" id="edit-role" required style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px; background: white;">
                        <option value="user">User</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn-action" onclick="closeModal('modal-edit')">Batal</button>
                    <button type="submit" class="btn-primary" style="margin:0;">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL VIEW -->
    <div id="modal-view" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Detail Staf</h3>
                <button class="close-modal" onclick="closeModal('modal-view')">&times;</button>
            </div>
            <div style="line-height: 1.6;">
                <p><strong>Nama:</strong> <span id="view-nama"></span></p>
                <p><strong>NIP:</strong> <span id="view-nip"></span></p>
                <p><strong>Pangkat/Gol:</strong> <span id="view-pangkat"></span></p>
                <p><strong>Role:</strong> <span id="view-role"></span></p>
                <p><strong>Login Terakhir:</strong> <span id="view-login-detail"></span></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-primary" onclick="closeModal('modal-view')">Tutup</button>
            </div>
        </div>
    </div>

    <script>
        // Time Ago Realtime Function
        function timeAgo(dateString) {
            if (!dateString) return 'Belum pernah';
            
            const date = new Date(dateString);
            const now = new Date();
            const seconds = Math.floor((now - date) / 1000);

            if (seconds < 5) return 'Baru saja';
            if (seconds < 60) return seconds + ' detik yang lalu';
            
            const minutes = Math.floor(seconds / 60);
            if (minutes < 60) return minutes + ' menit yang lalu';
            
            const hours = Math.floor(minutes / 60);
            if (hours < 24) return hours + ' jam yang lalu';
            
            const days = Math.floor(hours / 24);
            if (days < 30) return days + ' hari yang lalu';
            
            return date.toLocaleString('id-ID', { 
                day: '2-digit', 
                month: 'short', 
                year: 'numeric', 
                hour: '2-digit', 
                minute: '2-digit' 
            });
        }

        function updateAllTimes() {
            document.querySelectorAll('.time-ago').forEach(el => {
                const timestamp = el.getAttribute('data-time');
                if (timestamp) {
                    el.textContent = timeAgo(timestamp);
                }
            });
        }

        // Update every 30 seconds
        setInterval(updateAllTimes, 30000);
        updateAllTimes();

        function openModal(id) {
            document.getElementById(id).classList.add('show');
        }
        function closeModal(id) {
            document.getElementById(id).classList.remove('show');
        }

        function viewUser(data) {
            document.getElementById('view-nama').textContent = data.nama;
            document.getElementById('view-nip').textContent = data.nip || '-';
            document.getElementById('view-pangkat').textContent = data.pangkat_golongan || '-';
            document.getElementById('view-role').textContent = (data.role || 'user').toUpperCase();
            document.getElementById('view-login-detail').textContent = data.last_login ? timeAgo(data.last_login) + ' (' + data.last_login + ')' : 'Belum pernah';
            openModal('modal-view');
        }

        function editUser(data) {
            document.getElementById('edit-id').value = data.id;
            document.getElementById('edit-nama').value = data.nama;
            document.getElementById('edit-nip').value = data.nip || '';
            document.getElementById('edit-pangkat').value = data.pangkat_golongan || '';
            document.getElementById('edit-role').value = data.role || 'user';
            openModal('modal-edit');
        }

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
</body>
</html>
