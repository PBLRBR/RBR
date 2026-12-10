<?php
require_once __DIR__ . "/_cms.php";
startAppSession();
require_once __DIR__ . '/_data.php';
$pageTitle = 'Katalog Buku | SIMART';
$rows = db()->query("SELECT id_buku, judul, penulis, bisa_dijual, harga, stok, deskripsi, foto_sampul, COALESCE(nama_kategori, 'Tanpa Kategori') AS nama_kategori
    FROM v_katalog_buku
    ORDER BY CASE WHEN NULLIF(BTRIM(foto_sampul), '') IS NULL THEN 1 ELSE 0 END, id_buku DESC")->fetchAll(PDO::FETCH_ASSOC);
$books = [];
foreach ($rows as $r) {
    $books[(int)$r['id_buku']] = [$r['judul'], $r['penulis'], $r['nama_kategori'], boolPg($r['bisa_dijual']) ? 'dijual' : 'koleksi', (float)($r['harga'] ?? 0), $r['deskripsi'] ?? '', $r['foto_sampul'], $r['stok']];
}
$categories = array_unique(array_column($books, 2));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <link rel="icon" type="image/png" href="/images/rbr.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <link rel="stylesheet" href="/css/style.css?v=20261210-larger-covers-smaller-text">
    <link rel="stylesheet" href="/css/responsive.css?v=20261128-public-qa">
</head>

<body class="catalog-page">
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
        <h2><?= cmsText('katalog_intro') ?></h2>
        <p class="subtitle"><?= cmsText('katalog_intro', 'deskripsi') ?></p>

        <!-- pencarian & filter kategori -->
        <div class="filter-panel">
            <div class="catalog-search">
                <img class="catalog-search-icon" src="/images/search-icon.svg" alt="" aria-hidden="true">
                <input type="text" id="search-input" class="search-input" placeholder="Cari judul buku atau penulis...">
            </div>
            <div class="filter-tags" id="filter-tags">
                <button class="tag active" data-category="semua">Semua</button>
                <?php foreach ($categories as $kategori): ?>
                <button class="tag" data-category="<?= htmlspecialchars($kategori) ?>"><?= htmlspecialchars($kategori) ?></button>
                <?php endforeach; ?>
            </div>
            <label class="catalog-page-size" for="books-per-page">
                Tampilkan
                <select id="books-per-page">
                    <option value="12">12</option>
                    <option value="24" selected>24</option>
                    <option value="36">36</option>
                    <option value="48">48</option>
                    <option value="all">Semua</option>
                </select>
                buku per halaman
            </label>
        </div>

        <!-- daftar buku -->
        <div class="book-grid">
            <?php foreach ($books as $id => [$judul, $penulis, $kategori, $jenis, $harga, $deskripsi, $fotoSampul, $stok]): ?>
            <article class="book-card book-card-link" data-category="<?= htmlspecialchars($kategori) ?>" tabindex="0" role="link" aria-label="Lihat detail buku: <?= htmlspecialchars($judul, ENT_QUOTES, 'UTF-8') ?>" onclick="if (!event.target.closest('a')) window.location.href='/detail-buku.php?id=<?= $id ?>'" onkeydown="if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); window.location.href='/detail-buku.php?id=<?= $id ?>'; }">
                <div class="book-cover<?= $fotoSampul ? ' has-image' : '' ?>">
                    <?php if ($fotoSampul): ?>
                        <img onerror="this.onerror=null;this.src='/images/book-placeholder.svg'" src="<?= htmlspecialchars($fotoSampul, ENT_QUOTES, 'UTF-8') ?>" alt="Sampul buku <?= htmlspecialchars($judul, ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
                    <?php else: ?><span>Sampul belum tersedia</span><?php endif; ?>
                </div>
                <div class="book-info">
                    <span class="category-badge"><?= htmlspecialchars($kategori) ?></span>
                    <h3 class="book-title"><?= htmlspecialchars($judul) ?></h3>
                    <p class="author"><?= htmlspecialchars($penulis) ?></p>
                    <div class="book-footer">
                        <span class="price"><?= $jenis === 'dijual' ? ($stok > 0 ? 'Rp ' . number_format($harga, 0, ',', '.') . ' · Stok ' . (int)$stok : 'Habis') : 'Koleksi baca' ?></span>

                    </div>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
        <nav id="book-pagination" class="book-pagination" aria-label="Halaman katalog buku" hidden></nav>
        <p id="no-result" class="text-center margin-top-30" style="display:none;color:var(--color-text-muted)">Buku tidak ditemukan.</p>
    </main>

    <!-- footer -->
    <?php require __DIR__ . '/_footer.php'; ?>
    <?php require __DIR__ . '/_auth-modal.php'; ?>
    <script src="/js/api.js?v=<?= filemtime(__DIR__ . '/js/api.js') ?>"></script>
    <script src="/js/main.js?v=20261202-katalog-pagination-v2"></script>
    <script src="/js/login.js?v=<?= filemtime(__DIR__ . '/js/login.js') ?>"></script>
    <script src="/js/phone-validation.js"></script>
</body>
</html>
