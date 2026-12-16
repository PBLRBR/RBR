<?php
require_once __DIR__ . "/_cms.php";
require_once __DIR__ . '/_icons.php';
startAppSession();
require_once __DIR__ . '/_data.php';
function renderBookNotFound(): void {
    http_response_code(404);
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
    <link rel="icon" type="image/png" href="/images/rbr.png">
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Buku tidak ditemukan | SIMART</title>
        <link rel="stylesheet" href="/css/style.css?v=20261216-page-color-controls">
        <link rel="stylesheet" href="/css/responsive.css?v=20261210-book-back-chevron">
    </head>
    <body class="book-detail-page">
        <header class="navbar">
            <div class="container nav-container">
                <a class="logo" href="/"><img src="<?= esc(cmsImage('logo')) ?>" alt="Logo" class="logo-image"><span class="logo-text"><?= esc(cmsSetting('nama_website')) ?></span></a>
                <nav class="nav-menu"><a href="/">Beranda</a><a href="/tentang.php">Tentang</a><a class="active" href="/katalog.php">Katalog Buku</a><a href="/karya.php">Karya Bu Ratna</a><a href="/reservasi.php">Reservasi Ruang</a></nav>
                <?php require __DIR__ . '/_nav-auth.php'; ?>
            </div>
        </header>
        <main class="container page-content">
            <a href="/katalog.php" class="book-back-link"><?= icon('chevron_left') ?><span>Kembali ke katalog</span></a>
            <section class="editorial-hero">
                <span class="eyebrow">Katalog buku</span>
                <h1>Buku tidak ditemukan.</h1>
                <p>Buku yang Anda cari tidak tersedia atau tautannya sudah tidak berlaku.</p>
                <a class="btn-primary" href="/katalog.php">Lihat katalog buku</a>
            </section>
        </main>
        <?php require __DIR__ . '/_footer.php'; ?>
        <?php require __DIR__ . '/_auth-modal.php'; ?>
        <script src="/js/api.js?v=<?= filemtime(__DIR__ . '/js/api.js') ?>"></script>
        <script src="/js/main.js?v=20261128-public-qa"></script>
        <script src="/js/login.js?v=<?= filemtime(__DIR__ . '/js/login.js') ?>"></script>
        <script src="/js/phone-validation.js"></script>
    </body>
    </html>
    <?php
    exit;
}
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) renderBookNotFound();
$stmt = db()->prepare('SELECT *, COALESCE(nama_kategori, \'Tanpa Kategori\') AS kategori_tampil FROM v_katalog_buku WHERE id_buku = :id');
$stmt->execute(['id' => $id]);
$b = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$b) renderBookNotFound();
$judul = $b['judul']; $penulis = $b['penulis']; $kategori = $b['kategori_tampil'];
$jenis = boolPg($b['bisa_dijual']) ? 'dijual' : 'koleksi';
$harga = (float)($b['harga'] ?? 0); $stok = $b['stok'];
$deskripsi = $b['deskripsi'] ?? ''; $fotoSampul = $b['foto_sampul'];
$pageTitle = $judul . ' | SIMART';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <link rel="icon" type="image/png" href="/images/rbr.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <link rel="stylesheet" href="/css/style.css?v=20261216-page-color-controls">
    <link rel="stylesheet" href="/css/responsive.css?v=20261210-book-back-chevron">
</head>

<body class="book-detail-page">
    <!-- navbar -->
    <header class="navbar">
        <div class="container nav-container">
            <a class="logo" href="/"><img src="<?= esc(cmsImage('logo')) ?>" alt="Logo" class="logo-image"><span class="logo-text"><?= esc(cmsSetting('nama_website')) ?></span></a>
            <nav class="nav-menu">
                <a href="/">Beranda</a>
                <a href="/tentang.php">Tentang</a>
                <!-- <a href="/infoevent.php">Info Event</a> -->
                <a class="active" href="/katalog.php">Katalog Buku</a>
                <a href="/karya.php">Karya Bu Ratna</a>
                <a href="/reservasi.php">Reservasi Ruang</a>
            </nav>
            <?php require __DIR__ . '/_nav-auth.php'; ?>
        </div>
    </header>

    <main class="container page-content">
        <a href="/katalog.php" class="book-back-link"><?= icon('chevron_left') ?><span>Kembali ke katalog</span></a>

        <!-- detail buku -->
        <section class="book-detail-layout">
            <div class="book-detail-cover<?= $fotoSampul ? ' has-image' : '' ?>" aria-label="Sampul <?= htmlspecialchars($judul) ?>">
                <?php if ($fotoSampul): ?>
                    <img onerror="this.onerror=null;this.src='/images/book-placeholder.svg'" src="<?= htmlspecialchars($fotoSampul, ENT_QUOTES, 'UTF-8') ?>" alt="Sampul buku <?= htmlspecialchars($judul, ENT_QUOTES, 'UTF-8') ?>">
                <?php else: ?>
                    <span class="cover-kicker">Koleksi SIMART</span><strong><?= htmlspecialchars($judul) ?></strong><span class="cover-author"><?= htmlspecialchars($penulis) ?></span>
                <?php endif; ?>
            </div>
            <div class="book-detail-content">
                <span class="category-badge"><?= htmlspecialchars($kategori) ?></span>
                <p class="book-detail-eyebrow">Detail buku</p>
                <h1><?= htmlspecialchars($judul) ?></h1>
                <p class="book-author">oleh <?= htmlspecialchars($penulis) ?></p>
                <p class="book-price"><?= $jenis === 'dijual' ? 'Rp ' . number_format($harga, 0, ',', '.') . ' · Stok ' . (int)$stok : 'Baca di tempat' ?></p>
                <p class="book-description"><?= htmlspecialchars($deskripsi) ?></p>
                <div class="book-facts"><div><span>Status</span><strong><?= $jenis === 'dijual' ? 'Dijual di kasir' : 'Koleksi Rumah Budaya Ratna' ?></strong></div><div><span>Kategori</span><strong><?= htmlspecialchars($kategori) ?></strong></div></div>
                <?php if ($jenis === 'dijual'): ?>
                <p class="book-note">Pembelian buku dilayani langsung oleh kasir di Rumah Budaya Ratna.</p>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <!-- footer -->
    <?php require __DIR__ . '/_footer.php'; ?>
    <?php require __DIR__ . '/_auth-modal.php'; ?>
    <script src="/js/api.js?v=<?= filemtime(__DIR__ . '/js/api.js') ?>"></script>
    <script src="/js/main.js?v=20261128-auth-modal"></script>
    <script src="/js/login.js?v=<?= filemtime(__DIR__ . '/js/login.js') ?>"></script>
    <script src="/js/phone-validation.js"></script>
</body>
</html>
