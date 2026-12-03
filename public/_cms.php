<?php
require_once __DIR__ . '/_data.php';
require_once __DIR__ . '/../backend/helpers/cms.php';
function cmsPublicData(): array {
    static $data;
    if ($data !== null) return $data;
    $defaults = cmsDefaults();
    $data = ['blocks'=>array_column($defaults['blocks'],null,'kode_konten'), 'settings'=>array_map(fn($s)=>$s[1],$defaults['settings'])];
    try {
        $live = cmsRead(db());
        $data['blocks'] = array_replace($data['blocks'], $live['blocks']);
        $data['settings'] = array_replace($data['settings'], $live['settings']);
    } catch (Throwable $e) { error_log('SIMART CMS fallback: '.$e->getMessage()); }
    return $data;
}
function cmsBlock(string $key): array { return cmsPublicData()['blocks'][$key] ?? []; }
function cmsText(string $key, string $field = 'judul'): string { return esc(cmsBlock($key)[$field] ?? ''); }
function cmsSetting(string $key): string {
    $value = (string)(cmsPublicData()['settings'][$key] ?? '');
    if (in_array($key,['maps_embed','instagram','whatsapp_reservasi'],true)) {
        try { return cmsSettingValue($key,$value); }
        catch (InvalidArgumentException $e) { return ''; }
    }
    return $value;
}
function cmsImage(string $key): string {
    $b = cmsBlock($key);
    return cmsMediaUrl($b['id_media'] ?? null, $b['asset_path'] ?? null);
}
function cmsParagraphs(string $key): string {
    $parts = preg_split('/\R\s*\R/u', (string)(cmsBlock($key)['deskripsi'] ?? '')) ?: [];
    return implode('',array_map(fn($p)=>'<p>'.nl2br(esc($p)).'</p>', $parts));
}
function cmsPublicRooms(PDO $pdo): array {
    try { return cmsRooms($pdo); }
    catch (PDOException $e) {
        if (!in_array($e->getCode(),['42P01','42703'],true)) throw $e;
        return $pdo->query("SELECT id_tempat,nama_tempat,deskripsi,kapasitas FROM public.tempat WHERE status='aktif' ORDER BY id_tempat")->fetchAll();
    }
}
