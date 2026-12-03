<?php
require_once __DIR__ . '/_data.php';
$id = filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
if (!$id) { http_response_code(404); exit; }
try {
    $stmt = db()->prepare("SELECT mime_type, ukuran_file, encode(data_gambar,'base64') AS encoded FROM public.media WHERE id_media=:id AND data_gambar IS NOT NULL");
    $stmt->execute(['id'=>$id]);
    $row = $stmt->fetch();
    if (!$row || !in_array($row['mime_type'],['image/jpeg','image/png','image/webp'],true)) { http_response_code(404); exit; }
    $bytes = base64_decode($row['encoded'],true);
    if ($bytes === false || strlen($bytes)!==(int)$row['ukuran_file']) { http_response_code(404); exit; }
    header('Content-Type: '.$row['mime_type']);
    header('X-Content-Type-Options: nosniff');
    header('Content-Security-Policy: default-src \'none\'; sandbox');
    header('Cache-Control: public, max-age=86400');
    header('Content-Length: '.strlen($bytes));
    echo $bytes;
} catch (Throwable $e) { error_log('CMS image: '.$e->getMessage()); http_response_code(503); }
