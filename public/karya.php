<?php
require_once __DIR__ . "/_cms.php";
require_once __DIR__ . '/_icons.php';
startAppSession();
require_once __DIR__ . '/_data.php';
$pageTitle = 'Karya Bu Ratna | SIMART';
$stmt = db()->query(
    'SELECT k.id_karya, k.judul_karya, k.tahun_publikasi, k.deskripsi,
            k.isi_karya, k.id_kategori, c.nama_kategori
     FROM karya k
     LEFT JOIN kategori c ON c.id_kategori = k.id_kategori
     ORDER BY k.id_karya DESC'
);
$works = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <link rel="icon" type="image/png" href="/images/rbr.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <link rel="stylesheet" href="/css/style.css?v=20261216-page-color-controls">
    <link rel="stylesheet" href="/css/responsive.css?v=20261210-karya-chevron">
</head>

<body class="works-page">
    <!-- navbar -->
    <header class="navbar">
        <div class="container nav-container">
            <a class="logo" href="/"><img src="<?= esc(cmsImage('logo')) ?>" alt="Logo" class="logo-image"><span class="logo-text"><?= esc(cmsSetting('nama_website')) ?></span></a>
            <nav class="nav-menu">
                <a href="/">Beranda</a>
                <a href="/tentang.php">Tentang</a>
                <!-- <a href="/infoevent.php">Info Event</a> -->
                <a href="/katalog.php">Katalog Buku</a>
                <a class="active" href="/karya.php">Karya Bu Ratna</a>
                <a href="/reservasi.php">Reservasi Ruang</a>
            </nav>
            <?php require __DIR__ . '/_nav-auth.php'; ?>
        </div>
    </header>

    <main class="container page-content">
        <!-- hero -->
        <section class="editorial-hero">
            <span class="eyebrow"><?= cmsText('karya_intro', 'subjudul') ?></span>
            <h1><?= cmsText('karya_intro') ?></h1>
            <p><?= cmsText('karya_intro', 'deskripsi') ?></p>
        </section>

        <!-- daftar karya -->
        <div class="story-grid">
            <?php foreach ($works as $work): ?>
            <?php
                $description = trim((string) ($work['deskripsi'] ?? ''));
                if ($description === '') $description = trim((string) ($work['isi_karya'] ?? ''));
                $excerpt = preg_match('/^.{1,220}/us', $description, $excerptMatch) ? $excerptMatch[0] : $description;
                if ($excerpt !== $description) $excerpt .= '…';
                $category = trim((string) ($work['nama_kategori'] ?? '')) ?: 'Karya';
            ?>
            <a class="story-card story-card-link" href="/detail-karya.php?id=<?= (int) $work['id_karya'] ?>" aria-label="Baca karya: <?= esc($work['judul_karya']) ?>">
                <span class="category-badge"><?= esc($category) ?></span>
                <h2><?= esc($work['judul_karya']) ?></h2>
                <p><?= htmlspecialchars($excerpt, ENT_QUOTES, 'UTF-8') ?></p>
                <span class="story-card-action" aria-hidden="true"><span class="story-card-chevron"><?= icon('chevron_right') ?></span></span>
            </a>
            <?php endforeach; ?>
            <?php if (!$works): ?>
                <p class="story-empty">Belum ada karya yang tersedia.</p>
            <?php endif; ?>
        </div>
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
