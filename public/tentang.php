<?php
require_once __DIR__ . "/_cms.php";
startAppSession();
// Halaman Tentang Kami (PHP + HTML dalam 1 file).
$pageTitle = 'Tentang Kami | SIMART';

// Tiga kartu nilai menggunakan slot CMS yang tetap.
$values = ['about_nilai_1','about_nilai_2','about_nilai_3'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <link rel="icon" type="image/png" href="/images/rbr.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <link rel="stylesheet" href="/css/style.css?v=20261216-page-color-controls">
    <link rel="stylesheet" href="/css/responsive.css?v=20261128-public-qa">
</head>

<body class="about-page">
    <!-- navbar -->
    <header class="navbar">
        <div class="container nav-container">
            <a class="logo" href="/"><img src="<?= esc(cmsImage('logo')) ?>" alt="Logo" class="logo-image"><span class="logo-text"><?= esc(cmsSetting('nama_website')) ?></span></a>
            <nav class="nav-menu">
                <a href="/">Beranda</a>
                <a class="active" href="/tentang.php">Tentang</a>
                <!-- <a href="/infoevent.php">Info Event</a> -->
                <a href="/katalog.php">Katalog Buku</a>
                <a href="/karya.php">Karya Bu Ratna</a>
                <a href="/reservasi.php">Reservasi Ruang</a>
            </nav>
            <?php require __DIR__ . '/_nav-auth.php'; ?>
        </div>
    </header>

    <main class="container page-content">
        <!-- hero -->
        <section class="editorial-hero">
            <span class="eyebrow"><?= cmsText('about_hero', 'subjudul') ?></span>
            <h1><?= cmsText('about_hero') ?></h1>
            <p><?= cmsText('about_hero', 'deskripsi') ?></p>
        </section>

        <!-- sosok di balik Rumah Budaya Ratna -->
        <section class="tentang-container">
            <div class="tentang-image">
                <img src="<?= esc(cmsImage('about_bio')) ?>" alt="Ratna Indraswari Ibrahim bersama buku-bukunya" loading="lazy" style="width:100%;height:480px;object-fit:cover;object-position:center 38%;border-radius:16px">
            </div>
            <div class="tentang-content">
                <span class="sub-title"><?= cmsText('about_bio', 'subjudul') ?></span>
                <h2><?= cmsText('about_bio') ?></h2>
                <?= cmsParagraphs('about_bio') ?>
            </div>
        </section>

        <!-- yang dirawat -->
        <section style="padding:64px 0">
            <div class="section-header">
                <div>
                    <span class="sub-title"><?= cmsText('about_nilai', 'subjudul') ?></span>
                    <h2><?= cmsText('about_nilai') ?></h2>
                </div>
            </div>
            <div class="story-grid">
                <?php foreach ($values as $i => $key): ?>
                <article class="story-card">
                    <span class="story-mark"><?= sprintf('%02d', $i + 1) ?></span>
                    <h3><?= cmsText($key) ?></h3>
                    <p><?= cmsText($key, 'deskripsi') ?></p>
                </article>
                <?php endforeach; ?>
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
