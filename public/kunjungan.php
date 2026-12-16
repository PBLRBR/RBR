<?php
require_once __DIR__ . "/_cms.php";
require_once __DIR__ . '/_data.php';
startAppSession();
$pageTitle = 'Buku Tamu | SIMART';
?>
<!doctype html>
<html lang="id">
<head>
    <link rel="icon" type="image/png" href="/images/rbr.png">
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($pageTitle) ?></title>
    <link rel="stylesheet" href="/css/style.css?v=20261216-page-color-controls">
    <link rel="stylesheet" href="/css/responsive.css?v=20261128-public-qa">
    <style>.visit-panel{max-width:600px;margin:36px auto;padding:28px;border:1px solid #ddd5c9;border-radius:16px;background:#fff}.visit-panel .form-group{margin-bottom:16px}.visit-message{margin-top:18px;padding:14px;border-radius:8px;background:#edf6ec}.visit-error{background:#ffeded;color:#8c231b}</style>
</head>
<body class="guestbook-page">
<header class="navbar"><div class="container nav-container">
    <a class="logo" href="/"><img src="<?= esc(cmsImage('logo')) ?>" alt="Logo" class="logo-image"><span class="logo-text"><?= esc(cmsSetting('nama_website')) ?></span></a>
    <nav class="nav-menu"><a href="/">Beranda</a><a href="/tentang.php">Tentang</a><a href="/katalog.php">Katalog Buku</a><a href="/karya.php">Karya Bu Ratna</a><a href="/reservasi.php">Reservasi Ruang</a></nav>
    <?php require __DIR__ . '/_nav-auth.php'; ?>
</div></header>
<main class="container page-content">
    <div class="visit-panel">
        <span class="sub-title">Kunjungan langsung</span>
        <h1>Form Buku Tamu</h1>
        <p class="subtitle">Isi saat datang ke Rumah Budaya Ratna. Form ini <strong>bukan reservasi ruang</strong>, dan tidak memerlukan akun.</p>
        <form id="visit-form" data-member-id="<?= ($_SESSION['user']['role'] ?? '') === 'member' ? (int) $_SESSION['user']['id_user'] : 0 ?>">
            <?php if (($_SESSION['user']['role'] ?? '') === 'member'): ?>
                <label style="display:block;margin-bottom:12px"><input type="checkbox" id="visit-as-member" checked> Catat kunjungan saya sebagai member (<?= esc($_SESSION['user']['nama']) ?>)</label>
                <p class="subtitle">Hapus centang bila mengisi untuk pengunjung lain.</p>
            <?php endif; ?>
            <div class="form-group"><label for="visit-name">Nama Pengunjung</label><input id="visit-name" type="text" maxlength="100" required autocomplete="name"></div>
            <div class="form-group"><label for="visit-phone">Nomor WhatsApp</label><input id="visit-phone" data-simart-phone type="tel" maxlength="20" title="Contoh 081234567890 atau +6281234567890" placeholder="081234567890" required></div>
            <div class="form-group"><label for="visit-purpose">Tujuan Kunjungan</label>
                <select id="visit-purpose" required><option value="">Pilih tujuan</option><option value="Membaca buku">Membaca buku</option><option value="Mengikuti kegiatan">Mengikuti kegiatan</option><option value="Berkunjung ke toko buku">Berkunjung ke toko buku</option><option value="Mengunjungi Rumah Budaya Ratna">Kunjungan umum</option><option value="Diskusi atau komunitas">Diskusi atau komunitas</option></select>
            </div>
            <button type="submit" class="btn-primary full-width" id="visit-submit">Catat Kunjungan</button>
        </form>
        <p id="visit-message" role="status" class="visit-message" hidden></p>
        <p class="subtitle" style="margin-top:18px">Data digunakan untuk pencatatan kunjungan. Mohon hanya mengisi untuk kunjungan yang benar-benar dilakukan.</p>
    </div>
</main>
<?php require __DIR__ . '/_footer.php'; ?>
    <?php require __DIR__ . '/_auth-modal.php'; ?>
<script src="/js/api.js?v=<?= filemtime(__DIR__ . '/js/api.js') ?>"></script><script src="/js/main.js?v=20261128-auth-modal"></script><script src="/js/kunjungan.js?v=<?= filemtime(__DIR__ . '/js/kunjungan.js') ?>"></script><script src="/js/phone-validation.js"></script>
    <script src="/js/login.js?v=<?= filemtime(__DIR__ . '/js/login.js') ?>"></script>
</body></html>
