<?php
/**
 * Endpoint: koreksi typo/ejaan teks laporan menggunakan AI (OpenRouter, model gratis).
 * Menerima JSON: { "teks": "..." }
 * Mengembalikan JSON: { "ok": true, "hasil": "..." }
 */

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../config/ai_config.php';

set_time_limit(100);

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
    exit;
}

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Silakan login terlebih dahulu.']);
    exit;
}

$body = json_decode(file_get_contents('php://input'), true);
$teks = trim($body['teks'] ?? '');

if ($teks === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Teks tidak boleh kosong.']);
    exit;
}

if (mb_strlen($teks) > 6000) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Teks terlalu panjang untuk dikoreksi sekaligus.']);
    exit;
}

$systemPrompt = 'Kamu adalah editor bahasa Indonesia untuk laporan resmi instansi pemerintah. '
    . 'Perbaiki HANYA typo, ejaan (sesuai EYD/PUEBI), dan tata bahasa pada teks yang diberikan. '
    . 'Jangan mengubah makna, jangan menambah atau menghapus poin, jangan mengubah urutan baris, '
    . 'dan pertahankan format baris-per-baris apa adanya (jumlah baris harus sama persis dengan input). '
    . 'Balas HANYA dengan teks hasil koreksi, tanpa penjelasan, tanpa tanda kutip, tanpa markdown.';

$modelsToTry = array_merge([OPENROUTER_MODEL], OPENROUTER_FALLBACK_MODELS);

$hasil = null;
$lastError = 'Tidak diketahui.';

foreach ($modelsToTry as $model) {
    $payload = json_encode([
        'model' => $model,
        'messages' => [
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user', 'content' => $teks],
        ],
        'temperature' => 0.2,
    ]);

    $ch = curl_init(OPENROUTER_ENDPOINT);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT        => 25, // per model dibuat lebih pendek karena ada beberapa model cadangan
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . OPENROUTER_API_KEY,
            'HTTP-Referer: https://diskominfo.kedirikab.go.id',
            'X-Title: SPP-DISKOMINFO',
        ],
    ]);
    $response = curl_exec($ch);
    $httpCode  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($response === false) {
        $lastError = "Model $model: $curlError";
        continue; // coba model berikutnya
    }

    $data = json_decode($response, true);

    if ($httpCode !== 200 || !isset($data['choices'][0]['message']['content'])) {
        $lastError = "Model $model: " . ($data['error']['message'] ?? "HTTP $httpCode");
        continue; // coba model berikutnya
    }

    $hasil = trim($data['choices'][0]['message']['content']);
    break; // berhasil, tidak perlu coba model lain
}

if ($hasil === null) {
    http_response_code(502);
    echo json_encode(['ok' => false, 'error' => 'Semua model AI gagal/timeout. Detail terakhir: ' . $lastError]);
    exit;
}

echo json_encode(['ok' => true, 'hasil' => $hasil]);
