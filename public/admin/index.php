<?php
  // ===== index.php (Admin): halaman utama dashboard admin =====
  // Alur: cek login admin -> ambil data dari DB (reservasi, buku, transaksi) -> render HTML.
  $rsvStart = hrtime(true); // penanda waktu (untuk pengukuran performa Server-Timing)
  require_once __DIR__ . '/../_data.php';   // helper: db(), esc(), requireAppUser(), dll
require_once __DIR__ . '/../_icons.php';    // helper icon() untuk ikon SVG inline
  requireAppUser(true); // true = wajib admin; selain admin diarahkan ke halaman login

  $rsvBeforeDb = hrtime(true);
  $pdo = db(); // koneksi database
  $rsvAfterDb = hrtime(true);
  $pageTitle = 'Admin Dashboard | SIMART RBR';
  // --- Helper tampilan ---
  $h = fn($v) => esc($v);                                        // escape HTML (anti-XSS)
  $rp = fn($n) => 'Rp ' . number_format((float)$n, 0, ',', '.');  // format Rupiah
  $hari = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
  $bulan = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
  // Ubah tanggal "2026-12-16" menjadi "Rabu, 16 Desember 2026"
  $tglLabel = fn($d) => $hari[date('w', strtotime($d))] . ', ' . date('j', strtotime($d)) . ' ' . $bulan[date('n', strtotime($d))-1] . ' ' . date('Y', strtotime($d));

  // --- Filter status reservasi: kunci URL -> nilai di database ---
  $rsvFilters = [
      'pending' => 'menunggu',
      'approved' => 'disetujui',
      'rejected' => 'ditolak',
      'all' => null,
  ];

  // Ambil filter dari URL (?rsv_status=...); nilai tak dikenal jatuh ke 'pending'
  $rsvFilter = $_GET['rsv_status'] ?? 'pending';
  if (!is_string($rsvFilter) || !array_key_exists($rsvFilter, $rsvFilters)) {
      $rsvFilter = 'pending';
  }

  // Pagination: 10 kartu per halaman, nomor halaman minimal 1
  $rsvPerPage = 10;
  $rsvPage = filter_var($_GET['rsv_page'] ?? 1, FILTER_VALIDATE_INT, [
      'options' => ['min_range' => 1],
  ]) ?: 1;

  // Kata kunci pencarian reservasi
  $rsvSearch = $_GET['rsv_q'] ?? '';
  $rsvSearch = is_string($rsvSearch) ? trim($rsvSearch) : '';

  // --- Bangun query reservasi secara dinamis ---
  $from = ' FROM reservasi r JOIN tempat t ON r.id_tempat = t.id_tempat';
  $conditions = []; // daftar syarat WHERE
  $params = [];     // nilai yang diikat ke query (prepared statement)

  // Syarat status (kecuali filter "Semua")
  if ($rsvFilter !== 'all') {
      $conditions[] = 'r.status_reservasi = :status';
      $params['status'] = $rsvFilters[$rsvFilter];
  }

  // Syarat pencarian: acara / penanggung jawab / ruangan dengan kata yang DIAWALI keyword
  // (~* = regex PostgreSQL tak peka huruf besar-kecil, \m = awal kata)
  if ($rsvSearch !== '') {
      $conditions[] = "(
          r.nama_acara ~* :agenda
          OR r.penanggung_jawab ~* :pemohon
          OR t.nama_tempat ~* :ruangan
      )";

      $pattern = '\m' . preg_quote($rsvSearch); // preg_quote: input user tidak dianggap regex
      $params['agenda'] = $pattern;
      $params['pemohon'] = $pattern;
      $params['ruangan'] = $pattern;
  }

  $where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';

  // Query utama (CTE): hitung hasil, total, ringkasan per status, dan potong 1 halaman.
  // - pengaturan   : nomor halaman & jumlah per halaman
  // - hasil        : reservasi terfilter + info bentrok jadwal (untuk yang berstatus menunggu)
  // - jumlah_hasil : total baris hasil (untuk hitung jumlah halaman)
  // - ringkasan    : jumlah pending/approved/rejected (tidak terpengaruh filter)
  // - halaman_hasil: 10 baris halaman aktif (halaman dibatasi agar tidak melewati halaman terakhir)
  $stmtReservasi = $pdo->prepare(
      "WITH pengaturan AS (
          SELECT CAST(:halaman AS bigint) AS halaman,
                 CAST(:per_halaman AS integer) AS per_halaman
      ),
      hasil AS (
          SELECT r.id_reservasi, r.id_tempat, r.nama_acara, r.penanggung_jawab,
                 r.kontak_wa, r.deskripsi_acara, r.tanggal_acara, r.jam_mulai,
                 r.jam_selesai, r.status_reservasi, t.nama_tempat,
                 CASE WHEN r.status_reservasi = 'menunggu' THEN (
                   SELECT c.nama_acara || ' (' || to_char(c.jam_mulai, 'HH24:MI') || ' - ' || to_char(c.jam_selesai, 'HH24:MI') || ')'
                   FROM reservasi c WHERE c.id_tempat = r.id_tempat AND c.tanggal_acara = r.tanggal_acara
                     AND c.status_reservasi = 'disetujui' AND c.id_reservasi <> r.id_reservasi
                     AND c.jam_mulai < r.jam_selesai AND c.jam_selesai > r.jam_mulai LIMIT 1) END AS bentrok_info
          {$from}{$where}
      ),
      jumlah_hasil AS (
          SELECT COUNT(*) AS total_hasil FROM hasil
      ),
      ringkasan AS (
          SELECT
              COUNT(*) FILTER (WHERE status_reservasi = 'menunggu') AS pending,
              COUNT(*) FILTER (WHERE status_reservasi = 'disetujui') AS approved,
              COUNT(*) FILTER (WHERE status_reservasi = 'ditolak') AS rejected
          FROM reservasi
      ),
      halaman_hasil AS (
          SELECT *
          FROM hasil
          ORDER BY id_reservasi DESC
          LIMIT (SELECT per_halaman FROM pengaturan)
          OFFSET (
              SELECT LEAST(halaman - 1, GREATEST(total_hasil - 1, 0) / per_halaman)
                     * per_halaman
              FROM pengaturan CROSS JOIN jumlah_hasil
          )
      )
      SELECT h.*, j.total_hasil, s.pending, s.approved, s.rejected
      FROM jumlah_hasil j
      CROSS JOIN ringkasan s
      LEFT JOIN halaman_hasil h ON TRUE
      ORDER BY h.id_reservasi DESC"
  );

  // Ikat parameter pencarian/status, lalu halaman & jumlah per halaman
  foreach ($params as $nama => $nilai) {
      $stmtReservasi->bindValue(':' . $nama, $nilai, PDO::PARAM_STR);
  }
  $stmtReservasi->bindValue(':halaman', $rsvPage, PDO::PARAM_INT);
  $stmtReservasi->bindValue(':per_halaman', $rsvPerPage, PDO::PARAM_INT);
  $stmtReservasi->execute();

  $rows = $stmtReservasi->fetchAll(PDO::FETCH_ASSOC);
  $rsvAfterList = hrtime(true);

  // Baris pertama selalu memuat total & ringkasan (walau tidak ada reservasi)
  $counts = $rows[0];
  $rsvTotal = (int) $counts['total_hasil'];
  $rsvCount = [
      'pending' => (int) $counts['pending'],
      'approved' => (int) $counts['approved'],
      'rejected' => (int) $counts['rejected'],
  ];

  // Hitung jumlah halaman; pastikan halaman tidak melewati batas
  $rsvTotalPages = max(1, (int) ceil($rsvTotal / $rsvPerPage));
  $rsvPage = min($rsvPage, $rsvTotalPages);
  $rsvHasNext = $rsvPage < $rsvTotalPages;
  // Bila tidak ada reservasi, LEFT JOIN menghasilkan 1 baris kosong -> jadikan daftar kosong
  $resRows = $counts['id_reservasi'] === null ? [] : $rows;

  // Pembuat URL halaman reservasi (dipakai tombol filter & pagination)
  $rsvUrl = static fn(string $filter, int $page): string =>
      '?' . http_build_query([
          'rsv_status' => $filter,
          'rsv_page' => $page,
          'rsv_q' => $rsvSearch,
      ]) . '#reservasi';
  // Ubah status DB (menunggu/...) ke kunci CSS (pending/...)
  $metaStatus = ['menunggu'=>'pending','disetujui'=>'approved','ditolak'=>'rejected'];
  $reservations = [];
  foreach ($resRows as $r) {
      $reservations[] = [$r['penanggung_jawab'],$r['nama_acara'],$r['nama_tempat'],$r['tanggal_acara'],substr($r['jam_mulai'],0,5),substr($r['jam_selesai'],0,5),0,$r['kontak_wa'],'—',$metaStatus[$r['status_reservasi']] ?? 'pending',($r['bentrok_info'] ?? null) ?: false,(int)$r['id_reservasi'],(int)$r['id_tempat'],$r['deskripsi_acara'] ?? ''];
  }
  // Label & kelas badge per status
  $statusMeta = ['pending'=>['Menunggu Review','badge-warning'],'approved'=>['Disetujui','badge-success'],'rejected'=>['Ditolak','badge-danger']];

  // Mode partial: bila diminta ?rsv_partial=1 (dari AJAX admin.js), kirim HANYA daftar reservasi lalu berhenti
  if (($_GET['rsv_partial'] ?? '') === '1') {
      header('Content-Type: text/html; charset=utf-8');
      header('Cache-Control: no-store');
      header(sprintf(
          'Server-Timing: db;dur=%.2f, reservations;dur=%.2f',
          ($rsvAfterDb - $rsvBeforeDb) / 1e6,
          ($rsvAfterList - $rsvAfterDb) / 1e6
      ));
      require __DIR__ . '/_reservasi-list.php';
      exit;
  }
  // --- Data untuk tab lain ---
  // Daftar kategori (dropdown form buku)
  $kategoriList = $pdo->query('SELECT id_kategori,nama_kategori FROM kategori ORDER BY nama_kategori')->fetchAll(PDO::FETCH_ASSOC);
  // Katalog buku aktif (dari view v_katalog_buku)
  $dbBooks = $pdo->query("SELECT *, COALESCE(nama_kategori,'Tanpa Kategori') AS kategori_tampil FROM v_katalog_buku ORDER BY id_buku DESC")->fetchAll(PDO::FETCH_ASSOC);
  $books = [];
  foreach ($dbBooks as $b) {
      $sale = boolPg($b['bisa_dijual']);
      $books[] = [$b['judul'],$b['penulis'],$b['kategori_tampil'],(float)($b['harga'] ?? 0),(int)($b['stok'] ?? 0),$b['kondisi'] ?? 'koleksi','bk-blue',(int)$b['id_buku'],(int)$b['id_kategori'],$b['deskripsi'] ?? '',$b['penerbit'] ?? '',$b['tahun_terbit'] ?? '',$sale,$b['foto_sampul'] ?? ''];
  }

  // Buku nonaktif (soft delete) untuk daftar "Pulihkan"
  $inactiveBooks = $pdo->query('SELECT id_buku, judul, penulis, stok FROM buku WHERE active = FALSE ORDER BY id_buku DESC')->fetchAll(PDO::FETCH_ASSOC);
  // Statistik penjualan seluruh periode (view) & bulan ini (function di database)
  $metrics = $pdo->query('SELECT total_pendapatan AS total, jumlah_transaksi AS transaksi, jumlah_buku_terjual FROM v_dashboard_penjualan')->fetch(PDO::FETCH_ASSOC);
  $terjual = (int)$metrics['jumlah_buku_terjual'];
  $bulanIni = $pdo->query("
      SELECT *
      FROM fn_ringkasan_penjualan(
          date_trunc('month', CURRENT_TIMESTAMP AT TIME ZONE 'Asia/Jakarta')::date,
          (CURRENT_TIMESTAMP AT TIME ZONE 'Asia/Jakarta')::date
      )
  ")->fetch(PDO::FETCH_ASSOC);
  // Contoh nyata CTE, JOIN, GROUP BY, dan HAVING untuk dashboard.
  // 5 buku terlaris: total terjual & pendapatan per buku
  $bukuTerlaris = $pdo->query('WITH penjualan_buku AS (
      SELECT b.id_buku, b.judul, SUM(d.jumlah_beli) AS total_terjual, SUM(d.subtotal) AS pendapatan
      FROM detail_transaksi_penjualan d
      JOIN buku b ON b.id_buku = d.id_buku
      GROUP BY b.id_buku, b.judul
      HAVING SUM(d.jumlah_beli) > 0
  ) SELECT judul, total_terjual, pendapatan FROM penjualan_buku
    ORDER BY total_terjual DESC, pendapatan DESC LIMIT 5')->fetchAll(PDO::FETCH_ASSOC);
  // 5 transaksi terbaru + jumlah buku per transaksi (LEFT JOIN LATERAL)
  $latest = $pdo->query(
      'SELECT
          t.id_transaksi,
          t.kode_invoice,
          t.tanggal_transaksi,
          t.metode_transaksi,
          t.total_bayar,
          COALESCE(item.jumlah_buku, 0) AS jumlah_buku
       FROM (
          SELECT id_transaksi, kode_invoice, tanggal_transaksi,
                 metode_transaksi, total_bayar
          FROM transaksi_penjualan
          ORDER BY tanggal_transaksi DESC, id_transaksi DESC
          LIMIT 5
       ) AS t
       LEFT JOIN LATERAL (
          SELECT SUM(d.jumlah_beli) AS jumlah_buku
          FROM detail_transaksi_penjualan d
          WHERE d.id_transaksi = t.id_transaksi
       ) AS item ON TRUE
       ORDER BY t.tanggal_transaksi DESC, t.id_transaksi DESC'
  )->fetchAll(PDO::FETCH_ASSOC);
  ?>
  <!DOCTYPE html>
  <html lang="id">
  <head>
      <meta charset="UTF-8">
      <meta name="viewport" content="width=device-width, initial-scale=1.0">
      <title><?= $h($pageTitle) ?></title>
      <!-- Stylesheet admin (urutan penting: yang terakhir menimpa yang sebelumnya) -->
      <link rel="stylesheet" href="/css/admin.css">
      <link rel="stylesheet" href="/css/simart-fe-enhancements.css">
      <link rel="stylesheet" href="/css/dashboard-analytics.css">
      <link rel="stylesheet" href="/css/admin-extras.css">
      <link rel="stylesheet" href="/css/admin-icons.css">
      <link rel="stylesheet" href="/css/cms-admin.css?v=<?= filemtime(__DIR__ . "/../css/cms-admin.css") ?>">
  </head>

  <!-- data-session-user: ID admin untuk deteksi pergantian akun/sesi di api.js -->
  <body class="admin-body" data-session-user="<?= (int) $_SESSION['user']['id_user'] ?>">
      <!-- top admin bar: logo, tombol Lihat Website, tombol logout -->
      <header class="admin-topbar">
          <div class="logo">
              <img src="/images/rbr-white.png" alt="Logo" class="logo-img">
              <span class="logo-text">RBR ADMIN</span>
          </div>
          <div class="admin-user-info">
              <a href="/" class="btn-sm btn-secondary">Lihat Website</a>
              <button class="btn-sm btn-secondary btn-icon" type="button" data-logout title="Logout" aria-label="Logout"><?= icon('logout') ?></button>
          </div>
      </header>
      <div class="admin-container">
          <!-- sidebar: tombol pindah tab (data-tab dibaca admin.js). Badge angka = reservasi menunggu -->
          <aside class="admin-sidebar">
              <nav class="sidebar-menu">
                  <button class="sidebar-btn active" data-tab="analytics"><span class="btn-label"><?= icon('analytics') ?>Analytics Dashboard</span></button>
                  <button class="sidebar-btn" data-tab="buku"><span class="btn-label"><?= icon('menu_book') ?>Master Buku</span></button>
                  <button class="sidebar-btn" data-tab="pos"><span class="btn-label"><?= icon('shopping_cart') ?>Kasir Penjualan (POS)</span></button>
                  <button class="sidebar-btn" data-tab="kunjungan"><span class="btn-label"><?= icon('contacts') ?>Buku Tamu</span></button>
                  <button class="sidebar-btn" data-tab="reservasi">
                      <span class="btn-label"><?= icon('event') ?>Persetujuan Reservasi</span>
                      <span class="nav-count"><?= $rsvCount['pending'] ?? 0 ?></span>
                  </button>
                  <button class="sidebar-btn" data-tab="cms"><span class="btn-label"><?= icon('edit') ?>Kelola Website</span></button>
              </nav>
          </aside>

          <!-- pages: konten tiap tab -->
          <main class="admin-content">
              <!-- TAB BUKU TAMU: filter tanggal + tabel (diisi lewat API oleh admin-extras.js) -->
              <section id="tab-kunjungan" class="tab-content">
                  <div class="section-header">
                      <div>
                          <h2>Daftar Buku Tamu</h2>
                          <p class="subtitle">Catatan kunjungan langsung ke Rumah Budaya Ratna.</p>
                      </div>
                  </div>
                  <div class="admin-card">
                      <div class="table-toolbar">
                          <label class="visit-filter" for="visit-admin-date">Tanggal (opsional)
                              <input type="date" id="visit-admin-date">
                          </label>
                          <button type="button" class="btn-primary btn-icon" id="visit-admin-load" title="Muat Data" aria-label="Muat Data"><?= icon('refresh') ?></button>
                      </div>
                      <div style="overflow-x:auto"><table class="data-table"><thead><tr><th>Tanggal</th><th>Jam</th><th>Nama</th><th>Nomor HP</th><th>Jenis</th><th>Keperluan</th></tr></thead><tbody id="visit-admin-list"></tbody></table></div>
                      <div class="simart-pager-wrap">
                          <nav class="simart-pager" aria-label="Navigasi halaman">
                              <span id="visit-admin-status" class="simart-pager-info" role="status"></span>
                              <button type="button" id="visit-admin-prev" aria-label="Sebelumnya" disabled><?= icon('chevron_left') ?></button>
                              <button type="button" id="visit-admin-next" aria-label="Berikutnya" disabled><?= icon('chevron_right') ?></button>
                          </nav>
                      </div>
                  </div>
              </section>
              <!-- TAB ANALYTICS: kartu statistik, grafik (disisipkan dashboard-analytics.js), tabel ringkas -->
              <section id="tab-analytics" class="tab-content active">
                  <div class="section-header">
                      <div>
                          <h2>Dashboard Analitik</h2>
                          <p class="subtitle">Ringkasan performa penjualan, reservasi, dan kunjungan Rumah Budaya Ratna.</p>
                      </div>
                      <div class="analytics-actions">
                          <!-- tombol periode: label & fungsi dipasang ulang oleh dashboard-analytics.js -->
                          <div class="period-filters" aria-label="Filter periode analitik">
                              <button class="period-filter">Hari Ini</button>
                              <button class="period-filter">7 Hari Terakhir</button>
                              <button class="period-filter active">Bulan Ini</button>
                              <button class="period-filter">Tahun Ini</button>
                          </div>
                          <button type="button" class="btn-primary" id="btn-export-excel" title="Unduh daftar transaksi seluruh periode"><?= icon('download') ?> Download Penjualan (CSV)</button>
                      </div>
                  </div>

                  <!-- 4 kartu statistik (isi awal dari server, lalu diperbarui sesuai periode oleh JS) -->
                  <div class="stats-grid">
                      <div class="stat-card">
                          <h4>Total Penjualan Buku</h4>
                          <p class="stat-number"><?= $rp($metrics['total']) ?></p>
                          <span class="stat-trend neutral">Bulan ini: <?= $rp($bulanIni['total_pendapatan']) ?> · Total seluruh periode di atas</span>
                      </div>
                      <div class="stat-card">
                          <h4>Buku Terjual</h4>
                          <p class="stat-number"><?= $terjual ?></p>
                          <span class="stat-trend neutral">Seluruh periode</span>
                      </div>
                      <div class="stat-card">
                          <h4>Pengajuan Reservasi</h4>
                          <p class="stat-number"><?= array_sum($rsvCount) ?></p>
                          <span class="stat-trend warning"><?= $rsvCount['pending'] ?? 0 ?> perlu review</span>
                      </div>
                      <div class="stat-card">
                          <h4>Total Kunjungan</h4>
                        <p class="stat-number">…</p>
                        <span class="stat-trend neutral">Memuat laporan</span>
                      </div>
                  </div>

                  <!-- tabel 5 transaksi terbaru; tombol bawah memperluas jadi data lengkap berpagination -->
                  <div class="admin-card margin-top-30">
                      <h3 id="tx-title">Aktivitas Transaksi Terbaru</h3>
                      <table class="data-table margin-top-15">
                          <thead>
                              <tr><th>ID Transaksi</th><th>Tanggal</th><th>Item</th><th>Total</th><th>Metode</th></tr>
                          </thead>
                          <tbody id="recent-transactions">
                              <?php foreach ($latest as $t): ?>
                                  <tr data-transaksi-id="<?= (int) $t['id_transaksi'] ?>"
                                      data-transaksi-waktu="<?= $h($t['tanggal_transaksi']) ?>">
                                      <td>
                                          <!-- klik kode invoice -> popup detail transaksi -->
                                          <button type="button" class="btn-sm btn-secondary btn-view-transaction"
                                              data-id="<?= (int) $t['id_transaksi'] ?>">
                                              <?= $h($t['kode_invoice']) ?>
                                          </button>
                                      </td>
                                      <td><?= $h(substr($t['tanggal_transaksi'], 0, 19)) ?></td>
                                      <td><?= (int) $t['jumlah_buku'] ?> buku</td>
                                      <td><?= $rp($t['total_bayar']) ?></td>
                                      <td><?= $h($t['metode_transaksi']) ?></td>
                                  </tr>
                              <?php endforeach; ?>
                              <?php if (!$latest): ?><tr><td colspan="5">Belum ada transaksi.</td></tr><?php endif; ?>
                          </tbody>
                      </table>
                      <div class="table-footer">
                          <button type="button" class="btn-sm btn-primary" id="btn-tx-toggle">Lihat Data Lengkap</button>
                          <div class="simart-pager-wrap" id="tx-pager"></div>
                      </div>
                  </div>
                  <!-- tabel 5 buku terlaris (bisa diperluas, sama seperti di atas) -->
                  <div class="admin-card margin-top-30">
                      <h3 id="best-title">5 Buku Terlaris (Semua Periode)</h3>
                      <table class="data-table margin-top-15">
                          <thead><tr><th>Judul Buku</th><th>Total Terjual</th><th>Nilai Penjualan</th></tr></thead>
                          <tbody id="best-sellers">
                              <?php foreach ($bukuTerlaris as $b): ?>
                              <tr><td><?= $h($b['judul']) ?></td><td><?= (int)$b['total_terjual'] ?></td><td><?= $rp($b['pendapatan']) ?></td></tr>
                              <?php endforeach; ?>
                              <?php if (!$bukuTerlaris): ?><tr><td colspan="3">Belum ada penjualan.</td></tr><?php endif; ?>
                          </tbody>
                      </table>
                      <div class="table-footer">
                          <button type="button" class="btn-sm btn-primary" id="btn-best-toggle">Lihat Data Lengkap</button>
                          <div class="simart-pager-wrap" id="best-pager"></div>
                      </div>
                  </div>
              </section>

              <!-- TAB MASTER BUKU -->
              <section id="tab-buku" class="tab-content">
                  <div class="section-header">
                      <div>
                          <h2>Kelola Master Buku</h2>
                          <p class="subtitle">Atur koleksi buku yang dijual dan dipinjamkan di Rumah Budaya Ratna.</p>
                      </div>
                  </div>

                  <!-- tabel buku: cari, tombol tambah, dan baris dengan atribut data-* (dibaca JS untuk edit/detail) -->
                  <div class="master-panel active" id="master-buku">
                      <div class="admin-card">
                          <div class="table-toolbar">
                              <div class="search-field"><?= icon('search') ?><input type="text" id="book-search" class="search-input" placeholder="Cari judul atau penulis"></div>
                              <span class="table-count" id="book-count">Menampilkan <?= count($books) ?> buku</span>
                              <button class="btn-primary btn-icon" id="btn-add-book" title="Tambah Buku Baru" aria-label="Tambah Buku Baru"><?= icon('add') ?></button>
                          </div>
                          <table class="data-table">
                              <thead>
                                  <tr><th>Judul Buku</th><th>Penulis</th><th>Kategori</th><th>Harga</th><th>Stok</th><th>Kondisi</th><th>Aksi</th></tr>
                              </thead>
                              <tbody id="admin-book-list">
                                  <?php foreach ($books as [$judul, $penulis, $kategori, $harga, $stok, $kondisi, $warna, $idBuku, $idKategori, $deskripsi, $penerbit, $tahun, $sale, $foto]): ?>
                                  <tr data-id="<?= $idBuku ?>" data-judul="<?= $h($judul) ?>" data-penulis="<?= $h($penulis) ?>" data-kategori="<?= $idKategori ?>" data-namakategori="<?= $h($kategori) ?>"
                                      data-harga="<?= $harga ?>" data-stok="<?= $stok ?>" data-kondisi="<?= $h($kondisi) ?>" data-deskripsi="<?= $h($deskripsi) ?>" data-penerbit="<?= $h($penerbit) ?>" data-tahun="<?= $h($tahun) ?>" data-sale="<?= $sale ? '1':'0' ?>" data-foto="<?= $h($foto) ?>">
                                      <td><strong><?= $h($judul) ?></strong></td>
                                      <td><?= $h($penulis) ?></td>
                                      <td><?= $h($kategori) ?></td>
                                      <td><?= $rp($harga) ?></td>
                                      <!-- stok: 0 = "Habis", <=3 = menipis, selain itu angka biasa -->
                                      <td><?php if ($stok === 0): ?><span class="stock-out">Habis</span><?php elseif ($stok <= 3): ?><span class="stock-low"><?= $stok ?></span><?php else: echo $stok; endif; ?></td>
                                      <td><span class="badge"><?= $h($kondisi) ?></span></td>
                                      <td>
                                          <button type="button" class="btn-sm btn-secondary btn-icon btn-detail-book" title="Detail" aria-label="Detail"><?= icon('visibility') ?></button>
                                          <button type="button" class="btn-sm btn-secondary btn-icon btn-edit-book" title="Edit" aria-label="Edit"><?= icon('edit') ?></button>
                                          <button class="btn-sm btn-danger btn-icon btn-delete-book" title="Hapus" aria-label="Hapus"><?= icon('delete') ?></button>
                                      </td>
                                  </tr>
                                  <?php endforeach; ?>
                              </tbody>
                          </table>
                      </div>
                  </div>
                  <!-- daftar buku nonaktif + tombol Pulihkan -->
                  <details class="admin-card" style="margin-top:20px">
                      <summary>Buku Nonaktif (<?= count($inactiveBooks) ?>)</summary>
                      <p class="subtitle">Periksa identitas dan stok fisik sebelum memulihkan buku.</p>
                      <div style="overflow-x:auto"><table class="data-table"><thead><tr><th>Judul</th><th>Penulis</th><th>Stok tersimpan</th><th>Aksi</th></tr></thead><tbody>
                      <?php foreach ($inactiveBooks as $book): ?>
                          <tr><td><?= $h($book['judul']) ?></td><td><?= $h($book['penulis']) ?></td><td><?= $h($book['stok'] ?? '-') ?></td><td><button type="button" class="btn-sm btn-secondary" data-restore-book="<?= (int) $book['id_buku'] ?>">Pulihkan</button></td></tr>
                      <?php endforeach; ?>
                      </tbody></table></div>
                  </details>
              </section>

              <!-- TAB KASIR (POS) -->
              <section id="tab-pos" class="tab-content">
                  <div class="section-header">
                      <div>
                          <h2>POS Terminal Kasir</h2>
                          <p class="subtitle">Pilih buku dari katalog, atur jumlahnya di keranjang, lalu proses pembayaran dan cetak invoice.</p>
                      </div>
                  </div>

                  <div class="pos-layout">
                      <!-- katalog: hanya buku yang bisa dijual; klik kartu = tambah ke keranjang -->
                      <div class="pos-catalog">
                          <div class="search-field"><?= icon('search') ?><input type="text" id="pos-search" class="search-input" placeholder="Cari judul atau penulis"></div>
                          <p class="pos-catalog-meta"><span id="pos-count">Menampilkan <?= count($books) ?> buku</span> · klik buku untuk menambahkan ke keranjang</p>

                          <div class="pos-items-grid">
                              <?php foreach ($books as [$judul, $penulis, $kategori, $harga, $stok, $kondisi, $warna, $idBuku, $idKategori, $desc, $penerbit, $tahun, $sale]): ?>
                              <?php if (!$sale) continue; // koleksi baca (tidak dijual) dilewati ?>
                              <div class="pos-item-card<?= $stok === 0 ? ' out-of-stock' : '' ?>" data-id="<?= $idBuku ?>" data-judul="<?= $h($judul) ?>"
                                  data-harga="<?= $harga ?>" data-stok="<?= $stok ?>" data-kondisi="<?= $h($kondisi) ?>" data-warna="<?= $warna ?>">
                                  <div class="pos-item-main">
                                      <div class="pos-item-info">
                                          <h4><?= $h($judul) ?></h4>
                                          <p class="pos-item-author"><?= $h($penulis) ?></p>
                                          <div class="pos-item-tags"><span class="badge"><?= $h($kondisi) ?></span><span class="pos-stock<?= $stok <= 3 ? ' low' : '' ?>">Stok <?= $stok ?></span></div>
                                      </div>
                                  </div>
                                  <div class="pos-item-foot">
                                      <span class="pos-item-price"><?= $rp($harga) ?></span>
                                      <?php if ($stok === 0): ?><span class="stock-pill empty">Habis</span><?php else: ?><span class="in-cart-tag" hidden></span><?php endif; ?>
                                  </div>
                              </div>
                              <?php endforeach; ?>
                          </div>
                      </div>

                      <!-- keranjang (diisi JS): daftar item, total, nama pembeli, metode bayar, tombol proses -->
                      <div class="pos-cart-panel">
                          <div class="cart-head">
                              <div>
                                  <h3>Keranjang Transaksi</h3>
                                  <span class="invoice-no">Invoice dibuat saat transaksi disimpan</span>
                              </div>
                              <button type="button" class="btn-clear" id="cart-clear">Kosongkan</button>
                          </div>

                          <div class="cart-list" id="cart-items"></div>

                          <div class="cart-summary">
                              <div class="summary-row"><span>Subtotal (<span id="cart-qty">0</span> buku)</span><span id="cart-subtotal">Rp 0</span></div>
                              <div class="summary-row summary-total">
                                  <span>Total Bayar</span>
                                  <strong id="cart-total" class="total-price">Rp 0</strong>
                              </div>
                          </div>

                          <div class="cart-payment">
                              <div class="form-group">
                                  <label for="buyer-name">Nama pembeli (opsional)</label>
                                  <input id="buyer-name" type="text" maxlength="100" placeholder="Pengunjung umum">
                              </div>
                              <span class="cart-label">Metode pembayaran</span>
                              <div class="pay-methods">
                                  <button type="button" class="pay-method active" data-method="tunai"><?= icon('payments') ?> Tunai</button>
                                  <button type="button" class="pay-method" data-method="qris"><?= icon('qr_code_2') ?> QRIS (manual)</button>
                              </div>
                              <p id="qris-instructions" class="subtitle" hidden>Pembeli memindai QRIS yang tersedia di lokasi. Kasir memeriksa bukti pembayaran dan nominal sebelum mencatat transaksi.</p>
                              <!-- kotak uang diterima + kembalian (hanya untuk pembayaran tunai) -->
                              <div class="cash-box">
                                  <label for="cash-received">Uang diterima</label>
                                  <div class="cash-input">
                                      <span class="cash-prefix">Rp</span>
                                      <input type="text" id="cash-received" inputmode="numeric" placeholder="0">
                                  </div>
                                  <div class="cash-change"><span id="cash-change-label">Kembalian</span><strong id="cash-change">Rp 0</strong></div>
                              </div>
                          </div>

                          <div class="cart-actions">
                              <!-- data-kasir-id dipakai untuk kunci penyimpanan checkout tertunda per kasir -->
                              <button id="btn-checkout"
                                  class="btn-primary full-width btn-large"
                                  type="button"
                                  data-kasir-id="<?= (int) $_SESSION['user']['id_user'] ?>">
                                  Proses Transaksi
                              </button>
                          </div>
                      </div>
                  </div>
              </section>

              <!-- TAB RESERVASI: ringkasan, filter, pencarian, daftar kartu (partial) -->
              <section id="tab-reservasi" class="tab-content">
                  <h2>Persetujuan Reservasi Ruang</h2>
                  <p class="subtitle">
                      Permintaan reservasi yang masuk dari formulir web. Diskusikan detailnya lewat WhatsApp,
                      lalu <strong>edit</strong> jika ada perubahan atau langsung <strong>setujui</strong>
                      agar jadwal tampil di kalender publik.
                  </p>

                  <!-- ringkasan jumlah per status -->
                  <div class="rsv-summary">
                      <div class="rsv-summary-item"><span class="rsv-summary-num" data-count="pending"><?= $rsvCount['pending'] ?? 0 ?></span><span class="rsv-summary-label">Menunggu review</span></div>
                      <div class="rsv-summary-item"><span class="rsv-summary-num" data-count="approved"><?= $rsvCount['approved'] ?? 0 ?></span><span class="rsv-summary-label">Disetujui</span></div>
                      <div class="rsv-summary-item"><span class="rsv-summary-num" data-count="rejected"><?= $rsvCount['rejected'] ?? 0 ?></span><span class="rsv-summary-label">Ditolak</span></div>
                  </div>

                  <!-- filter status (link biasa; dicegat JS agar dimuat tanpa reload) + kolom cari -->
                  <div class="rsv-toolbar">
                      <div class="rsv-filters">
                          <?php foreach ([
                              'pending' => 'Menunggu Review',
                              'approved' => 'Disetujui',
                              'rejected' => 'Ditolak',
                              'all' => 'Semua',
                          ] as $filter => $label): ?>
                              <a class="rsv-filter<?= $rsvFilter === $filter ? ' active' : '' ?>"
                                  data-filter="<?= $h($filter) ?>"
                                  href="<?= $h($rsvUrl($filter, 1)) ?>">
                                  <?= $h($label) ?>
                              </a>
                          <?php endforeach; ?>
                      </div>

                      <form id="rsv-search-form" class="rsv-search-form" method="get" action="/admin/#reservasi">
                          <input type="hidden" name="rsv_status" value="<?= $h($rsvFilter) ?>">
                          <input type="hidden" name="rsv_page" value="1">

                          <div class="search-field"><?= icon('search') ?><input type="search" class="search-input" name="rsv_q"
                              value="<?= $h($rsvSearch) ?>"
                              aria-label="Cari reservasi"
                              placeholder="Cari acara, pemohon, atau ruangan"></div>
                      </form>
                  </div>
                  <p id="rsv-loading" class="subtitle" role="status"></p>
                  <!-- daftar kartu reservasi (file terpisah; juga dipakai mode partial di atas) -->
                  <?php require __DIR__ . '/_reservasi-list.php'; ?>
              </section>
              <!-- TAB KELOLA WEBSITE (CMS) -->
              <?php require __DIR__ . '/_cms-panel.php'; ?>
          </main>
      </div>

      <!-- Modal detail transaksi: juga dipakai untuk cetak struk dan penanganan konflik checkout -->
      <div class="popup-overlay" id="transaction-popup" hidden>
          <div class="popup-box" role="dialog" aria-modal="true" aria-labelledby="transaction-title" style="max-width:700px">
              <div class="popup-header">
                  <h3 id="transaction-title">Detail Transaksi</h3>
                  <button type="button" class="popup-close" data-popup-close aria-label="Tutup"><?= icon('close') ?></button>
              </div>
              <div id="transaction-details"></div>
              <p id="checkout-conflict-note" class="subtitle" hidden>Invoice sudah tercatat dengan kunci checkout ini. Periksa detail sebelum mengakhiri checkout tertunda.</p>
              <div class="popup-actions">
                  <button type="button" class="btn-secondary" data-popup-close>Tutup</button>
                  <button type="button" class="btn-secondary" id="btn-resolve-checkout" hidden>Akhiri Checkout Tertunda</button>
                  <button type="button" class="btn-primary" id="btn-print-transaction">Cetak Struk</button>
              </div>
          </div>
      </div>
      <!-- Modal detail buku -->
      <div class="popup-overlay" id="book-detail-popup" hidden>
          <div class="popup-box" role="dialog" aria-modal="true" aria-labelledby="book-detail-title">
              <div class="popup-header">
                  <h3 id="book-detail-title">Detail Buku</h3>
                  <button type="button" class="popup-close" data-popup-close aria-label="Tutup"><?= icon('close') ?></button>
              </div>
              <div id="book-detail-content"></div>
              <div class="popup-actions"><button type="button" class="btn-primary" data-popup-close>Tutup</button></div>
          </div>
      </div>

      <!-- popup tambah / edit buku (satu form dipakai untuk dua mode) -->
      <div class="popup-overlay" id="book-popup" hidden>
          <div class="popup-box" role="dialog" aria-modal="true" aria-labelledby="book-popup-title">
              <div class="popup-header">
                  <h3 id="book-popup-title">Tambah Buku Baru</h3>
                  <button type="button" class="popup-close" data-popup-close aria-label="Tutup"><?= icon('close') ?></button>
              </div>
              <form id="form-add-book">
                  <div class="form-group">
                      <label for="book-judul">Judul Buku</label>
                      <input type="text" id="book-judul" placeholder="Contoh: Bumi Manusia" required>
                  </div>
                  <div class="form-group">
                      <label for="book-penulis">Penulis</label>
                      <input type="text" id="book-penulis" placeholder="Contoh: Pramoedya Ananta Toer" required>
                  </div>
                  <div class="form-group row-time">
                      <div>
                          <label for="book-kategori">Kategori</label>
                          <select id="book-kategori" required>
                              <option value="">Pilih kategori</option>
                              <?php foreach ($kategoriList as $kategori): ?>
                              <option value="<?= (int)$kategori['id_kategori'] ?>"><?= $h($kategori['nama_kategori']) ?></option>
                              <?php endforeach; ?>
                          </select>
                      </div>
                      <div>
                          <label for="book-kondisi">Kondisi</label>
                          <select id="book-kondisi" required><option value="baru">Baru</option><option value="bekas">Bekas</option></select>
                      </div>
                  </div>
                  <!-- bila tidak dicentang: buku hanya koleksi baca (kondisi/harga/stok dinonaktifkan oleh JS) -->
                  <div class="form-group"><label><input id="book-sale" type="checkbox" checked> Buku untuk dijual</label></div>
                  <div class="form-group row-time">
                      <div><label for="book-penerbit">Penerbit (opsional)</label><input id="book-penerbit" type="text"></div>
                      <div><label for="book-tahun">Tahun terbit (opsional)</label><input id="book-tahun" type="number" min="0" max="9999"></div>
                  </div>
                  <div class="form-group row-time">
                      <div><label for="book-harga">Harga (Rp)</label><input type="number" id="book-harga" min="0" placeholder="85000" required></div>
                      <div><label for="book-stok">Stok</label><input type="number" id="book-stok" min="0" placeholder="10" required></div>
                  </div>
                  <div class="form-group">
                      <label for="book-deskripsi">Deskripsi Singkat <span class="label-optional">(opsional)</span></label>
                      <textarea id="book-deskripsi" rows="3" placeholder="Sinopsis atau catatan kondisi buku"></textarea>
                  </div>
                  <div class="form-group">
                      <label for="book-cover">URL Foto Sampul (opsional)</label>
                      <input type="url" id="book-cover" placeholder="https://...">
                  </div>
                  <div class="popup-actions">
                      <button type="button" class="btn-secondary" data-popup-close>Batal</button>
                      <button type="submit" class="btn-primary">Simpan Buku</button>
                  </div>
              </form>
          </div>
      </div>

      <!-- popup edit reservasi: ubah ruangan/jadwal/pemohon/agenda, boleh langsung disetujui -->
      <div class="popup-overlay" id="rsv-popup" hidden>
          <div class="popup-box" role="dialog" aria-modal="true" aria-labelledby="rsv-popup-title">
              <div class="popup-header">
                  <h3 id="rsv-popup-title">Edit Permintaan Reservasi</h3>
                  <button type="button" class="popup-close" data-popup-close aria-label="Tutup"><?= icon('close') ?></button>
              </div>
              <form id="form-edit-reservation">
                  <div class="form-group row-time">
                      <div>
                          <label for="edit-ruangan">Ruangan</label>
                          <select id="edit-ruangan" required>
                              <?php foreach ($pdo->query('SELECT id_tempat,nama_tempat FROM tempat ORDER BY nama_tempat') as $tempat): ?>
                              <option value="<?= (int)$tempat['id_tempat'] ?>"><?= $h($tempat['nama_tempat']) ?></option>
                              <?php endforeach; ?>
                          </select>
                      </div>
                      <div><label for="edit-tanggal">Tanggal</label><input type="date" id="edit-tanggal" required></div>
                  </div>
                  <div class="form-group row-time">
                      <div><label for="edit-jam-mulai">Jam Mulai</label><input type="time" id="edit-jam-mulai" required></div>
                      <div><label for="edit-jam-selesai">Jam Selesai</label><input type="time" id="edit-jam-selesai" required></div>
                  </div>
                  <div class="form-group"><label for="edit-pemohon">Nama Pemohon / Komunitas</label><input type="text" id="edit-pemohon" required></div>
                  <div class="form-group"><label for="edit-agenda">Agenda / Keperluan</label><input type="text" id="edit-agenda" required></div>

                  <div class="popup-actions">
                      <button type="button" class="btn-secondary" data-popup-close>Batal</button>
                      <button type="submit" class="btn-secondary btn-outline-primary">Simpan Perubahan</button>
                      <button type="button" class="btn-primary" id="btn-save-approve">Simpan &amp; Setujui</button>
                  </div>
              </form>
          </div>
      </div>

      <!-- popup konfirmasi umum (hapus buku, setujui & tolak reservasi); isinya diatur askConfirm() di admin.js -->
      <div class="popup-overlay" id="confirm-popup" hidden>
          <div class="popup-box popup-sm" role="alertdialog" aria-modal="true" aria-labelledby="confirm-title">
              <div class="popup-header">
                  <h3 id="confirm-title">Konfirmasi</h3>
                  <button type="button" class="popup-close" data-popup-close aria-label="Tutup"><?= icon('close') ?></button>
              </div>
              <p class="confirm-message" id="confirm-message"></p>
              <div class="popup-actions">
                  <button type="button" class="btn-secondary" data-popup-close>Batal</button>
                  <button type="button" class="btn-primary" id="confirm-ok">Ya</button>
              </div>
          </div>
      </div>

      <!-- Skrip: api.js (request + CSRF + sesi) dimuat lebih dulu; ?v=filemtime = cache-busting otomatis -->
      <script src="/js/api.js?v=<?= filemtime(__DIR__ . '/../js/api.js') ?>"></script>
      <script src="/js/admin.js?v=<?= filemtime(__DIR__ . '/../js/admin.js') ?>"></script>
      <script src="/js/admin-extras.js?v=<?= filemtime(__DIR__ . '/../js/admin-extras.js') ?>"></script>
      <script src="/js/dashboard-analytics.js?v=<?= filemtime(__DIR__ . '/../js/dashboard-analytics.js') ?>" defer></script>
      <script src="/js/cms-admin.js?v=<?= filemtime(__DIR__ . '/../js/cms-admin.js') ?>" defer></script>
  </body>
  </html>
