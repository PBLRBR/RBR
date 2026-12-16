<?php
require_once __DIR__ . "/_cms.php";
require_once __DIR__ . '/_icons.php';
require_once __DIR__ . '/_data.php';
startAppSession();
$pageTitle = 'Reservasi Ruang | SIMART';
$pdo = db();
$hariIniWib = (new DateTimeImmutable('today', new DateTimeZone('Asia/Jakarta')))
    ->format('Y-m-d');

$kalender = $pdo->prepare("
    SELECT r.tanggal_acara, r.jam_mulai, r.jam_selesai, r.nama_acara, t.nama_tempat
    FROM reservasi r
    JOIN tempat t ON r.id_tempat = t.id_tempat
    WHERE r.status_reservasi = 'disetujui'
    AND r.tanggal_acara >= :hari_ini
    ORDER BY r.tanggal_acara, r.jam_mulai");
$kalender->execute(['hari_ini' => $hariIniWib]);
$approved = $kalender->fetchAll(PDO::FETCH_ASSOC);
$bookedDates = array_values(array_unique(array_column($approved, 'tanggal_acara')));

$schedule = [];
foreach ($approved as $r)
    $schedule[] = [$r['nama_tempat'], $r['nama_acara'], $r['tanggal_acara'], substr($r['jam_mulai'], 0, 5) . '–' . substr($r['jam_selesai'], 0, 5) . ' (' . $r['tanggal_acara'] . ')'];
$rooms = cmsPublicRooms($pdo);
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

<body class="reservation-page">
    <!-- navbar (tampilan anggota, dummy) -->
    <header class="navbar">
        <div class="container nav-container">
            <a class="logo" href="/"><img src="<?= esc(cmsImage('logo')) ?>" alt="Logo" class="logo-image"><span class="logo-text"><?= esc(cmsSetting('nama_website')) ?></span></a>
            <nav class="nav-menu">
                <a href="/">Beranda</a>
                <a href="/tentang.php">Tentang</a>
                <!-- <a href="/infoevent.php">Info Event</a> -->
                <a href="/katalog.php">Katalog Buku</a>
                <a href="/karya.php">Karya Bu Ratna</a>
                <a class="active" href="/reservasi.php">Reservasi Ruang</a>
            </nav>
            <?php require __DIR__ . '/_nav-auth.php'; ?>
        </div>
    </header>

    <main class="container page-content">
        <h2><?= cmsText('reservasi_intro') ?></h2>
        <p class="subtitle"><?= cmsText('reservasi_intro', 'deskripsi') ?></p>

        <div class="reservation-layout">
            <!-- kolom kiri: kalender & jadwal -->
            <div class="calendar-section">
                <div class="calendar-card">
                    <div class="calendar-header">
                        <button type="button" id="prev-month" class="btn-sm btn-secondary calendar-nav-arrow" aria-label="Bulan sebelumnya"><?= icon('chevron_left') ?></button>
                        <h3 id="calendar-month-year"></h3>
                        <button type="button" id="next-month" class="btn-sm btn-secondary calendar-nav-arrow" aria-label="Bulan berikutnya"><?= icon('chevron_right') ?></button>
                    </div>
                    <div class="calendar-weekdays">
                        <span>Min</span><span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span>
                    </div>
                    <div class="calendar-days" id="calendar-days" data-booked-dates='<?= json_encode($bookedDates) ?>' data-min-date="<?= htmlspecialchars($hariIniWib, ENT_QUOTES, 'UTF-8') ?>"></div>
                    <div class="calendar-legend">
                        <span class="legend-item"><span class="dot available"></span>Tersedia</span>
                        <span class="legend-item"><span class="dot booked"></span>Ada jadwal disetujui</span>
                    </div>
                </div>
                <div class="schedule-info-box">
                    <h4>Jadwal yang Disetujui:</h4>
                    <ul id="approved-schedule-list">
                        <?php foreach ($schedule as [$ruang, $acara, $tanggal, $jam]): ?>
                        <li data-schedule-date="<?= htmlspecialchars($tanggal, ENT_QUOTES, 'UTF-8') ?>"><strong><?= htmlspecialchars($ruang) ?>:</strong> <?= htmlspecialchars($acara) ?> (<?= $jam ?>)</li>
                        <?php endforeach; ?>
                        <li id="approved-schedule-empty" hidden>Belum ada jadwal disetujui pada bulan ini.</li>
                    </ul>
                </div>
            </div>

            <!-- kolom kanan: form reservasi -->
            <div class="form-section">
                <div class="reservation-form">
                    <h3>Ajukan Reservasi Ruangan</h3>
                    <p class="subtitle">Permintaan berstatus menunggu sampai disetujui admin. <a href="/riwayat.php">Lihat riwayat</a></p>
                    <?php if (empty($_SESSION['user'])): ?>
                    <p class="reservation-login-notice" role="note">Pastikan login terlebih dahulu sebelum mengisi formulir reservasi.</p>
                    <?php endif; ?>
                    <form id="reservation-request-form" data-whatsapp="<?= esc(preg_replace('/[^0-9]/', '', cmsSetting('whatsapp_reservasi'))) ?>" data-login-required="<?= empty($_SESSION['user']) ? 'true' : 'false' ?>">
                        <div class="reservation-alert-overlay" id="reservation-message" role="alertdialog" aria-modal="true" aria-labelledby="reservation-message-title" hidden>
                            <div class="reservation-alert-box">
                                <button type="button" class="reservation-alert-close" aria-label="Tutup">&times;</button>
                                <span class="reservation-alert-icon" aria-hidden="true">!</span>
                                <h3 id="reservation-message-title">Perhatian</h3>
                                <p class="reservation-alert-text"></p>
                                <a class="btn-primary reservation-login-link" href="/?auth=login&amp;next=%2Freservasi.php" data-auth-open="login" hidden>Masuk</a>
                            </div>
                        </div>
                        <div class="form-group">
                            <label id="reserve-place-label">Pilih Ruangan</label>
                            <input type="hidden" id="reserve-place" value="">
                            <div class="room-choice-list" role="group" aria-labelledby="reserve-place-label" aria-required="true">
                                <?php foreach ($rooms as $room): $image = cmsRoomImage($room); ?>
                                    <div class="room-choice">
                                        <button type="button" class="room-choice-button" data-room-id="<?= (int) $room['id_tempat'] ?>" aria-pressed="false">
                                            <span><?= esc($room['nama_tempat']) ?></span>
                                            <small><?= (int) $room['kapasitas'] ?> orang</small>
                                        </button>
                                        <span class="room-preview" role="tooltip">
                                            <img src="<?= esc($image) ?>" alt="Foto <?= esc($room['nama_tempat']) ?>">
                                            <span><?= esc($room['nama_tempat']) ?></span>
                                        </span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Tanggal acara</label>
                            <input id="reserve-date" type="date" min="<?= $hariIniWib ?>" required>
                        </div>
                        <div class="form-group row-time">
                            <div><label>Jam mulai</label><input id="reserve-start" type="time" required></div>
                            <div><label>Jam selesai</label><input id="reserve-end" type="time" required></div>
                        </div>
                        <div class="form-group"><label>Nama acara</label><input id="reserve-name" type="text"
                                maxlength="150" required></div>
                        <div class="form-group"><label>Penanggung jawab</label><input id="reserve-pic" type="text"
                                maxlength="100" required></div>
                        <div class="form-group"><label>Nomor WhatsApp</label><input id="reserve-phone" type="tel"
                                data-simart-phone maxlength="16" required></div>
                        <div class="form-group"><label>Deskripsi acara (opsional)</label><textarea id="reserve-desc"
                                rows="4"></textarea></div>
                        <button type="submit" class="btn-primary full-width btn-large">Simpan permintaan
                            reservasi</button>
                    </form>
                </div>
            </div>
        </div>
    </main>

    <!-- footer -->
    <?php require __DIR__ . '/_footer.php'; ?>
    <?php require __DIR__ . '/_auth-modal.php'; ?>
    <script src="/js/api.js?v=<?= filemtime(__DIR__ . '/js/api.js') ?>"></script>
    <script src="/js/main.js?v=20261210-approved-month-schedule"></script>
    <script src="/js/reservasi.js?v=<?= filemtime(__DIR__ . '/js/reservasi.js') ?>"></script>
    <script src="/js/phone-validation.js"></script>
    <script src="/js/login.js?v=<?= filemtime(__DIR__ . '/js/login.js') ?>"></script>
</body>
</html>
