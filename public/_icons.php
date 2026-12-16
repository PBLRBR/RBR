<?php
/**
 * _icons.php: fungsi icon() untuk menyisipkan ikon SVG inline dari public/icons/<nama>.svg.
 * Warna & ukuran bawaan file (mis. fill="#e3e3e3", width="24px") diabaikan,
 * jadi file hasil download Google Fonts bisa langsung ditimpa.
 */
function icon(string $name): string
{
    // Cache per nama ikon agar file tidak dibaca berulang kali dalam 1 request
    static $cache = [];
    if (isset($cache[$name])) return $cache[$name];
    // Nama hanya huruf kecil/angka/underscore (cegah path traversal seperti ../)
    if (!preg_match('/^[a-z0-9_]+$/', $name)) return '';
    $file = __DIR__ . '/icons/' . $name . '.svg';
    if (!is_file($file)) return '';
    // Buang deklarasi <?xml ... ?> bila ada
    $svg = trim(preg_replace('/^\s*<\?xml[^>]*\?>/i', '', (string) file_get_contents($file)));
    // Ambil tag pembuka <svg ...>; bila tidak ada, file dianggap tidak valid
    if (!preg_match('/^<svg\b[^>]*>/i', $svg, $m)) return '';
    // Pertahankan viewBox asli
    preg_match('/viewBox="([^"]+)"/i', $m[0], $vb);
    $viewBox = htmlspecialchars($vb[1] ?? '0 0 24 24', ENT_QUOTES, 'UTF-8');
    // Tag pembuka baru: ukuran 20px, warna mengikuti teks (currentColor), disembunyikan dari screen reader
    $open = '<svg xmlns="http://www.w3.org/2000/svg" class="icon" viewBox="' . $viewBox
        . '" width="20" height="20" fill="currentColor" aria-hidden="true" focusable="false">';
    // Gabungkan tag baru dengan isi SVG asli (tanpa tag pembuka lama)
    return $cache[$name] = $open . substr($svg, strlen($m[0]));
}
