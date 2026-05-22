<?php
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/../includes/csrf.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify(($_POST['csrf_token'] ?? ''))) {
        die('Invalid CSRF token');
    }

    $id = (int) ($_POST['id'] ?? 0);
    if ($id <= 0) {
        header('Location: dashboard.php');
        exit;
    }

    $stmt = db()->prepare("SELECT filename FROM laporan WHERE id = ?");
    $stmt->execute([$id]);
    $laporan = $stmt->fetch();

    if ($laporan) {
        // Hapus dari database
        $delStmt = db()->prepare("DELETE FROM laporan WHERE id = ?");
        $delStmt->execute([$id]);
    }

    header('Location: dashboard.php?msg=deleted');
    exit;
}

header('Location: dashboard.php');
exit;
