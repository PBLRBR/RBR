<?php
require_once __DIR__ . '/../auth/auth.php';
wajibAdmin();
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'PATCH') {
    http_response_code(405); echo json_encode(['success'=>false,'message'=>'Gunakan PATCH.']); exit;
}
try {
    $data = json_decode(file_get_contents('php://input'), true);
    $id = filter_var($data['id_buku'] ?? null, FILTER_VALIDATE_INT);
    if (!$id || $id < 1) { http_response_code(422); echo json_encode(['success'=>false,'message'=>'ID buku tidak valid.']); exit; }
    $pdo = require __DIR__ . '/../../config/database.php';
    $stmt = $pdo->prepare('UPDATE buku SET active = TRUE WHERE id_buku = :id AND active = FALSE RETURNING id_buku, judul');
    $stmt->execute(['id'=>$id]);
    $book = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$book) { http_response_code(404); echo json_encode(['success'=>false,'message'=>'Buku tidak ditemukan atau sudah aktif.']); exit; }
    echo json_encode(['success'=>true,'data'=>$book]);
} catch (Throwable $e) { error_log($e->getMessage()); http_response_code(500); echo json_encode(['success'=>false,'message'=>'Gagal memulihkan buku.']); }
