<?php

declare(strict_types=1);

require_once __DIR__ . '/../auth/auth.php';
require_once __DIR__ . '/../../helpers/periode_laporan.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method harus GET.']);
    exit;
}

wajibAdmin();

try {
    $rentang = rentangPeriodeLaporan($_GET);
    $pdo = require __DIR__ . '/../../config/database.php';

    $stmt = $pdo->prepare(
        'SELECT COUNT(*)
         FROM buku_tamu
         WHERE tanggal_kunjungan BETWEEN :mulai AND :selesai'
    );
    $stmt->execute([
        'mulai' => $rentang['mulai'],
        'selesai' => $rentang['selesai'],
    ]);

    echo json_encode([
        'success' => true,
        'periode' => $rentang,
        'ringkasan' => ['total_kunjungan' => (int) $stmt->fetchColumn()],
        'data' => [],
    ]);
} catch (InvalidArgumentException $e) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
} catch (Throwable $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Gagal mengambil total kunjungan.']);
}