<?php
require_once __DIR__ . "/_cms.php";
require_once __DIR__ . '/_icons.php';
startAppSession();
require_once __DIR__ . '/_data.php';
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if ($id === false || $id === null || $id < 1) {
    http_response_code(404);
    exit('Karya tidak ditemukan.');
}
$stmt = db()->prepare(
    'SELECT k.id_karya, k.judul_karya, k.tahun_publikasi, k.deskripsi,
            k.isi_karya, k.id_kategori, c.nama_kategori
     FROM karya k
     LEFT JOIN kategori c ON c.id_kategori = k.id_kategori
     WHERE k.id_karya = :id'
);
$stmt->execute(['id' => $id]);
$work = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$work) {
    http_response_code(404);
    exit('Karya tidak ditemukan.');
}
$pageTitle = $work['judul_karya'] . ' | Karya Bu Ratna';
$category = trim((string) ($work['nama_kategori'] ?? '')) ?: 'Karya';
$description = trim((string) ($work['deskripsi'] ?? '')) ?: 'Baca karya lengkap dari arsip Rumah Budaya Ratna.';
$paragraphs = preg_split('/\R\s*\R/u', trim((string) ($work['isi_karya'] ?? '')), -1, PREG_SPLIT_NO_EMPTY) ?: [];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <link rel="icon" type="image/png" href="/images/rbr.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="/css/style.css?v=20261216-page-color-controls">
    <link rel="stylesheet" href="/css/responsive.css?v=20261210-karya-chevron">
</head>
<body class="work-detail-page">
    <header class="navbar">
        <div class="container nav-container">
            <a class="logo" href="/"><img src="<?= esc(cmsImage('logo')) ?>" alt="Logo" class="logo-image"><span class="logo-text"><?= esc(cmsSetting('nama_website')) ?></span></a>
            <nav class="nav-menu">
                <a href="/">Beranda</a>
                <a href="/tentang.php">Tentang</a>
                <a href="/katalog.php">Katalog Buku</a>
                <a class="active" href="/karya.php">Karya Bu Ratna</a>
                <a href="/reservasi.php">Reservasi Ruang</a>
            </nav>
            <?php require __DIR__ . '/_nav-auth.php'; ?>
        </div>
    </header>

    <main class="container page-content">
        <a href="/karya.php" class="book-back-link"><?= icon('chevron_left') ?><span>Kembali ke karya</span></a>

        <section class="book-detail-layout story-detail-layout">
            <div class="book-detail-content">
                <span class="category-badge"><?= esc($category) ?></span>
                <p class="book-detail-eyebrow">Detail karya</p>
                <h1><?= esc($work['judul_karya']) ?></h1>
                <p class="book-author">oleh Ratna Indraswari Ibrahim</p>
                <p class="book-description"><?= esc($description) ?></p>
                <div class="book-facts">
                    <div><span>Kategori</span><strong><?= esc($category) ?></strong></div>
                    <?php if (!empty($work['tahun_publikasi'])): ?>
                    <div><span>Tahun publikasi</span><strong><?= (int) $work['tahun_publikasi'] ?></strong></div>
                    <?php endif; ?>
                    <div><span>Arsip</span><strong>Rumah Budaya Ratna</strong></div>
                </div>
            </div>
        </section>

        <article class="story-full-text">
            <h2><?= esc($work['judul_karya']) ?></h2>
            <?php foreach ($paragraphs as $paragraph): ?>
                <p><?= nl2br(htmlspecialchars($paragraph, ENT_QUOTES, 'UTF-8')) ?></p>
            <?php endforeach; ?>
        </article>
    </main>

    <?php require __DIR__ . '/_footer.php'; ?>
    <?php require __DIR__ . '/_auth-modal.php'; ?>
    <script src="/js/api.js?v=<?= filemtime(__DIR__ . '/js/api.js') ?>"></script>
    <script src="/js/main.js?v=20261128-auth-modal"></script>
    <script src="/js/login.js?v=<?= filemtime(__DIR__ . '/js/login.js') ?>"></script>
    <script src="/js/phone-validation.js"></script>
</body>
</html>
