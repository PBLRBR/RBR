<?php
require_once __DIR__ . "/_cms.php";
require_once __DIR__ . '/_data.php';
startAppSession();
$pageTitle = 'Rumah Budaya Ratna | SIMART';
$pdo = db();
$rooms = cmsPublicRooms($pdo);
$preview = $pdo->query("SELECT id_buku, judul, penulis, bisa_dijual, harga, stok, foto_sampul, COALESCE(nama_kategori, 'Koleksi') AS kategori
    FROM v_katalog_buku
    WHERE NULLIF(BTRIM(foto_sampul), '') IS NOT NULL
    ORDER BY id_buku DESC
    LIMIT 4")->fetchAll(PDO::FETCH_ASSOC);
$books = [];
foreach ($preview as $b) {
    $books[] = [(int)$b['id_buku'], $b['judul'], $b['penulis'], $b['kategori'], boolPg($b['bisa_dijual']) ? 'dijual' : 'koleksi', (float)($b['harga'] ?? 0), (int)($b['stok'] ?? 0), $b['foto_sampul']];
}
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

<body class="home-page">
    <!-- navbar -->
    <header class="navbar">
        <div class="container nav-container">
            <a class="logo" href="/"><img src="<?= esc(cmsImage('logo_home')) ?>" alt="Logo" class="logo-image"><span class="logo-text"><?= esc(cmsSetting('nama_website')) ?></span></a>
            <nav class="nav-menu">
                <a class="active" href="/">Beranda</a>
                <a href="/tentang.php">Tentang</a>
                <!-- <a href="/infoevent.php">Info Event</a> -->
                <a href="/katalog.php">Katalog Buku</a>
                <a href="/karya.php">Karya Bu Ratna</a>
                <a href="/reservasi.php">Reservasi Ruang</a>
            </nav>
            <?php require __DIR__ . '/_nav-auth.php'; ?>
        </div>
    </header>

    <!-- hero -->
    <section class="hero home-hero" style="background-image:url('<?= esc(cmsImage('home_hero')) ?>')">
        <div class="container hero-container">
            <div class="hero-content">
                <h1><?= cmsText('home_hero') ?></h1>
                <p><?= cmsText('home_hero', 'deskripsi') ?></p>
                <div class="hero-buttons">
                    <a href="/katalog.php" class="btn-primary">Lihat Katalog</a>
                    <a href="/reservasi.php" class="btn-secondary">Cek Jadwal Ruang</a>
                    <a href="/kunjungan.php" class="btn-secondary">Isi Buku Tamu</a>
                </div>
            </div>
              <div class="home-hero-bottom"><span><?= cmsText('home_hero', 'subjudul') ?></span></div>
        </div>
    </section>

    <!-- Rumah Budaya Ratna -->
    <section id="tentang" class="tentang-section">
        <div class="container tentang-container">
            <div class="tentang-image">
                <div class="profile-frame about-slider" data-about-slider role="region" aria-roledescription="carousel" aria-label="Galeri Rumah Budaya Ratna">
                    <div class="about-slider-track">
                        <img class="about-slide is-active" src="<?= esc(cmsImage('home_profil')) ?>" alt="Suasana Rumah Budaya Ratna di kawasan Diponegoro, Malang" loading="lazy" aria-hidden="false">
                        <img class="about-slide" src="/images/rbrfront.jpeg" alt="Tampak depan Rumah Budaya Ratna" loading="lazy" aria-hidden="true">
                        <img class="about-slide" src="/images/halaman-rumah.png" alt="Kegiatan diskusi di halaman Rumah Budaya Ratna" loading="lazy" aria-hidden="true">
                        <img class="about-slide" src="/images/ruang-anno.png" alt="Kegiatan bersama di ruang Rumah Budaya Ratna" loading="lazy" aria-hidden="true">
                        <img class="about-slide" src="/images/ruang-diskusi.png" alt="Suasana membaca dan berdiskusi di Rumah Budaya Ratna" loading="lazy" aria-hidden="true">
                    </div>
                    <button class="about-slider-arrow about-slider-prev" type="button" aria-label="Gambar sebelumnya">&#10094;</button>
                    <button class="about-slider-arrow about-slider-next" type="button" aria-label="Gambar berikutnya">&#10095;</button>
                    <div class="about-slider-dots" aria-label="Pilih gambar">
                        <button class="about-slider-dot is-active" type="button" aria-label="Tampilkan gambar 1" aria-current="true"></button>
                        <button class="about-slider-dot" type="button" aria-label="Tampilkan gambar 2"></button>
                        <button class="about-slider-dot" type="button" aria-label="Tampilkan gambar 3"></button>
                        <button class="about-slider-dot" type="button" aria-label="Tampilkan gambar 4"></button>
                        <button class="about-slider-dot" type="button" aria-label="Tampilkan gambar 5"></button>
                    </div>
                </div>
            </div>
            <div class="tentang-content home-about-content">
                <span class="sub-title"><?= cmsText('home_profil', 'subjudul') ?></span>
                <h2><?= cmsText('home_profil') ?></h2>
                <?= cmsParagraphs('home_profil') ?>
                <a href="/tentang.php" class="btn-primary">Tentang Rumah Budaya Ratna</a>
            </div>
        </div>
    </section>

    <!-- preview katalog -->
    <section class="katalog-preview">
        <div class="container">
            <div class="section-header">
                <div>
                    <h2><?= cmsText('home_katalog') ?></h2>
                    <p><?= cmsText('home_katalog', 'deskripsi') ?></p>
                </div>
                <a href="/katalog.php" class="btn-outline">Lihat Semua Buku &rarr;</a>
            </div>
            <div class="book-grid">
                <?php foreach ($books as [$id, $judul, $penulis, $kategori, $jenis, $harga, $stok, $fotoSampul]): ?>
                <article class="book-card book-card-link home-book-card" tabindex="0" role="link" aria-label="Lihat detail buku: <?= htmlspecialchars($judul, ENT_QUOTES, 'UTF-8') ?>" onclick="window.location.href='/detail-buku.php?id=<?= $id ?>'" onkeydown="if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); window.location.href='/detail-buku.php?id=<?= $id ?>'; }">
                    <div class="book-cover<?= $fotoSampul ? ' has-image' : '' ?>">
                        <?php if ($fotoSampul): ?>
                            <img onerror="this.onerror=null;this.src='/images/book-placeholder.svg'" src="<?= htmlspecialchars($fotoSampul, ENT_QUOTES, 'UTF-8') ?>" alt="Sampul buku <?= htmlspecialchars($judul, ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
                        <?php else: ?><span>Sampul belum tersedia</span><?php endif; ?>
                    </div>
                    <div class="book-info">
                        <span class="category-badge"><?= esc($kategori) ?></span>
                        <h3 class="book-title"><?= htmlspecialchars($judul) ?></h3>
                        <p class="author"><?= htmlspecialchars($penulis) ?></p>
                        <div class="book-footer">
                            <span class="price"><?= $jenis === 'dijual' ? ($stok > 0 ? 'Rp ' . number_format($harga, 0, ',', '.') . ' · Stok ' . $stok : 'Habis') : 'Koleksi baca' ?></span>
                        </div>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- ruang budaya -->
    <section class="ruang-section">
        <div class="container">
            <div class="text-center">
                <h2><?= cmsText('home_ruangan') ?></h2>
                <p><?= cmsText('home_ruangan', 'deskripsi') ?></p>
            </div>
            <div class="ruang-grid-two ruang-grid-rooms">
                <?php foreach ($rooms as $room): ?>
                <div class="ruang-card">
                    <div class="ruang-image"><img src="<?= esc(cmsRoomImage($room)) ?>" alt="Foto <?= esc($room['nama_tempat']) ?>" loading="lazy" onerror="this.onerror=null;this.src='/images/book-placeholder.svg'"><span><?= esc($room['nama_tempat']) ?></span></div>
                    <div class="ruang-info">
                        <span class="capacity-tag"><img class="capacity-icon" src="/images/IconPerson.svg" alt="" aria-hidden="true"> <?= (int)$room['kapasitas'] ?> Orang</span>
                        <p><?= esc($room['deskripsi'] ?? '') ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="text-center margin-top-30">
                <a href="/reservasi.php" class="btn-primary btn-large">Ajukan Reservasi Ruang</a>
            </div>
        </div>
    </section>

    <?php require __DIR__ . '/_footer.php'; ?>

    <?php require __DIR__ . '/_auth-modal.php'; ?>

    <script src="/js/api.js?v=<?= filemtime(__DIR__ . '/js/api.js') ?>"></script>
    <script src="/js/main.js?v=20261128-auth-modal"></script>
    <script src="/js/login.js?v=<?= filemtime(__DIR__ . '/js/login.js') ?>"></script>
    <script src="/js/phone-validation.js"></script>
    <script src="/js/about-slider.js?v=<?= filemtime(__DIR__ . '/js/about-slider.js') ?>"></script>
</body>
</html>
