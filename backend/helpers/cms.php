<?php
function cmsDefaults(): array {
    static $defaults;
    return $defaults ??= require __DIR__ . '/../config/cms_defaults.php';
}
function cmsMediaUrl($id, $asset = null): string {
    if (is_string($asset) && in_array($asset, cmsDefaults()['assets'], true)) return $asset;
    return $id && !$asset ? '/cms-image.php?id=' . (int) $id : '/images/book-placeholder.svg';
}
function cmsRead(PDO $pdo): array {
    $blocks = $pdo->query('SELECT k.*, m.asset_path FROM public.konten_website k LEFT JOIN public.media m USING(id_media) ORDER BY k.id_konten')->fetchAll();
    $settings = $pdo->query('SELECT kode_pengaturan, nilai_pengaturan FROM public.pengaturan_website')->fetchAll(PDO::FETCH_KEY_PAIR);
    return ['blocks'=>array_column($blocks,null,'kode_konten'), 'settings'=>$settings];
}
function cmsRooms(PDO $pdo, bool $activeOnly = true): array {
    return $pdo->query('SELECT t.id_tempat, t.nama_tempat, t.deskripsi, t.kapasitas, t.status, t.id_media, m.asset_path FROM public.tempat t LEFT JOIN public.media m USING(id_media)' . ($activeOnly ? " WHERE t.status='aktif'" : '') . ' ORDER BY t.id_tempat')->fetchAll();
}
function cmsRoomImage(array $room): string {
    if (!empty($room['id_media'])) return cmsMediaUrl($room['id_media'], $room['asset_path'] ?? null);
    $name = strtolower($room['nama_tempat']);
    if (str_contains($name,'anno')) return '/images/ruang-anno.png';
    if (str_contains($name,'diskusi')) return '/images/ruang-diskusi.png';
    if (str_contains($name,'halaman')) return '/images/halaman-rumah.png';
    return '/images/book-placeholder.svg';
}
function cmsString($v, int $max, bool $required = false): string {
    if (!is_string($v) || !preg_match('//u', $v) || str_contains($v,"\0")) throw new InvalidArgumentException('Teks tidak valid.');
    $v = trim($v);
    // Hitung karakter Unicode tanpa bergantung pada ekstensi mbstring.
    if (($required && $v === '') || preg_match('/^.{0,'.$max.'}$/usD', $v) !== 1) throw new InvalidArgumentException('Kolom wajib diisi atau panjang teks melebihi batas '.$max.' karakter.');
    return $v;
}
function cmsSettingValue(string $key, $value): string {
    $v = cmsString($value, $key === 'maps_embed' ? 2000 : ($key === 'deskripsi_footer' ? 2000 : 255), !in_array($key,['email_kontak','jam_operasional','instagram','maps_embed'],true));
    if (in_array($key,['whatsapp_kontak','whatsapp_reservasi'],true)) {
        if (!preg_match('/^[+0-9() .-]+$/D',$v)) throw new InvalidArgumentException('Nomor WhatsApp tidak valid.');
        require_once __DIR__.'/phone.php';
        $phone = normalizeIndonesianMobile($v);
        if ($phone === null) throw new InvalidArgumentException('Gunakan nomor seluler Indonesia yang valid.');
        return '62'.substr($phone,1);
    }
    if ($key === 'email_kontak' && $v !== '' && !filter_var($v,FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('Email tidak valid.');
    if (in_array($key,['maps_embed','instagram'],true) && $v !== '') {
        $url = parse_url($v);
        $hosts = $key === 'maps_embed' ? ['www.google.com','maps.google.com'] : ['instagram.com','www.instagram.com'];
        if (!is_array($url) || ($url['scheme']??'') !== 'https' || !in_array(strtolower($url['host']??''),$hosts,true) || isset($url['user']) || isset($url['pass']) || isset($url['port']) || !filter_var($v,FILTER_VALIDATE_URL) || ($key==='maps_embed' && !str_starts_with($url['path']??'', '/maps/embed'))) throw new InvalidArgumentException('Gunakan URL HTTPS resmi '.($key==='maps_embed'?'Google Maps embed.':'Instagram.'));
    }
    return $v;
}
function cmsImageData($encoded): array {
    if (!is_string($encoded) || strlen($encoded)>2796204) throw new InvalidArgumentException('Ukuran gambar maksimal 2 MB.');
    $bytes = base64_decode($encoded,true);
    if ($bytes === false || strlen($bytes)<1 || strlen($bytes)>2097152) throw new InvalidArgumentException('Data gambar tidak valid atau terlalu besar.');
    $info = @getimagesizefromstring($bytes);
    if (!$info || !in_array($info['mime']??'', ['image/jpeg','image/png','image/webp'],true) || $info[0]<1 || $info[1]<1 || $info[0]>4096 || $info[1]>4096 || $info[0]*$info[1]>12000000) throw new InvalidArgumentException('Gunakan JPG, PNG atau WebP, maksimal 4096 piksel per sisi dan 12 megapiksel.');
    return ['encoded'=>base64_encode($bytes),'size'=>strlen($bytes),'mime'=>$info['mime'],'hash'=>hash('sha256',$bytes)];
}
