<?php
/**
 * Inline SVG dari public/icons/<nama>.svg.
 * Warna & ukuran bawaan file (mis. fill="#e3e3e3", width="24px") diabaikan,
 * jadi file hasil download Google Fonts bisa langsung ditimpa.
 */
function icon(string $name): string
{
    static $cache = [];
    if (isset($cache[$name])) return $cache[$name];
    if (!preg_match('/^[a-z0-9_]+$/', $name)) return '';
    $file = __DIR__ . '/icons/' . $name . '.svg';
    if (!is_file($file)) return '';
    $svg = trim(preg_replace('/^\s*<\?xml[^>]*\?>/i', '', (string) file_get_contents($file)));
    if (!preg_match('/^<svg\b[^>]*>/i', $svg, $m)) return '';
    preg_match('/viewBox="([^"]+)"/i', $m[0], $vb);
    $viewBox = htmlspecialchars($vb[1] ?? '0 0 24 24', ENT_QUOTES, 'UTF-8');
    $open = '<svg xmlns="http://www.w3.org/2000/svg" class="icon" viewBox="' . $viewBox
        . '" width="20" height="20" fill="currentColor" aria-hidden="true" focusable="false">';
    return $cache[$name] = $open . substr($svg, strlen($m[0]));
}
