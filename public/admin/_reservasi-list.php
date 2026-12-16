<?php
// _reservasi-list.php: partial daftar kartu reservasi + pagination.
// Di-include oleh index.php (tampilan awal) dan dikirim sendiri saat ?rsv_partial=1 (AJAX).
// Variabel ($h, $rsvCount, $reservations, $statusMeta, dll) berasal dari index.php,
// sehingga IDE menandainya "undefined" padahal saat runtime tersedia.
?>
<!-- Pembungkus hasil: atribut data-* membawa halaman aktif & jumlah per status ke JS (admin.js) -->
<div id="rsv-results" data-page="<?= (int) $rsvPage ?>" data-pending="<?= (int) $rsvCount['pending'] ?>"
    data-approved="<?= (int) $rsvCount['approved'] ?>" data-rejected="<?= (int) $rsvCount['rejected'] ?>">
    <div class="rsv-list">
        <?php // Satu kartu per reservasi; array di-destructure ke variabel bernama ?>
        <?php foreach ($reservations as [$pemohon, $agenda, $ruangan, $tanggal, $mulai, $selesai, $peserta, $wa, $diajukan, $status, $bentrok, $idReservasi, $idTempat, $deskripsi]): ?>
            <?php // Ubah nomor WA 08xxx menjadi format internasional 628xxx untuk tautan wa.me
            $waNum = preg_replace('/\D/', '', (string) $wa); if (str_starts_with($waNum, '0')) $waNum = '62' . substr($waNum, 1); ?>
            <!-- Kartu reservasi; kelas rsv-<status> mengatur warna & tombol yang tampil (lewat CSS) -->
            <article class="rsv-card rsv-<?= $status ?>" data-id="<?= $idReservasi ?>" data-idtempat="<?= $idTempat ?>"
                data-status="<?= $status ?>" data-pemohon="<?= $h($pemohon) ?>" data-agenda="<?= $h($agenda) ?>"
                data-ruangan="<?= $h($ruangan) ?>" data-wa="<?= $h($wa) ?>" data-deskripsi="<?= $h($deskripsi) ?>"
                data-tanggal="<?= $h($tanggal) ?>" data-mulai="<?= $h($mulai) ?>" data-selesai="<?= $h($selesai) ?>">
                <!-- Kepala kartu: nama acara, pemohon, badge status -->
                <div class="rsv-card-head">
                    <div>
                        <h3 data-f="agenda"><?= $h($agenda) ?></h3>
                        <p class="rsv-by">Oleh <strong data-f="pemohon"><?= $h($pemohon) ?></strong> </p>
                    </div>
                    <span class="badge rsv-badge <?= $statusMeta[$status][1] ?>"><?= $statusMeta[$status][0] ?></span>
                </div>
                <!-- Rincian: ruangan, tanggal, waktu, kontak WA -->
                <dl class="rsv-details">
                    <div>
                        <dt>Ruangan</dt>
                        <dd data-f="ruangan"><?= $h($ruangan) ?></dd>
                    </div>
                    <div>
                        <dt>Tanggal</dt>
                        <dd data-f="tanggal"><?= $tglLabel($tanggal) ?></dd>
                    </div>
                    <div>
                        <dt>Waktu</dt>
                        <dd data-f="waktu"><?= $mulai ?> - <?= $selesai ?> WIB</dd>
                    </div>

                    <div>
                        <dt>Kontak WA</dt>
                        <dd><?= $h($wa) ?></dd>
                    </div>
                </dl>
                <!-- Peringatan jika jadwal bentrok dengan reservasi lain yang sudah disetujui -->
                <?php if ($bentrok): ?>
                    <div class="rsv-warning"><?= icon('warning') ?> <strong>Bentrok jadwal:</strong> <?= $h($bentrok) ?> sudah disetujui di ruangan &amp; tanggal yang sama. Edit jadwalnya sebelum menyetujui.</div>
                <?php endif; ?>
                <!-- tombol tampil sesuai status kartu (diatur CSS: only-pending / only-approved / only-rejected) -->
                <div class="rsv-actions">
                    <a class="btn-sm btn-secondary btn-icon" href="https://wa.me/<?= $h($waNum) ?>"
                        target="_blank" rel="noopener" title="Chat WA" aria-label="Chat WA"><?= icon('chat') ?></a>
                    <button class="btn-sm btn-secondary btn-icon hide-rejected" data-action="edit" title="Edit" aria-label="Edit"><?= icon('edit') ?></button>
                    <button class="btn-sm btn-danger only-pending" data-action="reject">Tolak</button>
                    <button class="btn-sm btn-approve only-pending" data-action="approve"><?= icon('check') ?> Setujui</button>
                    <button class="btn-sm btn-secondary btn-icon only-approved" data-action="reset" title="Batalkan Persetujuan" aria-label="Batalkan Persetujuan"><?= icon('undo') ?></button>
                    <button class="btn-sm btn-secondary btn-icon only-rejected" data-action="reset" title="Kembalikan ke Review" aria-label="Kembalikan ke Review"><?= icon('undo') ?></button>
                </div>
            </article>
        <?php endforeach; ?>
        <!-- Pesan bila filter tidak menghasilkan kartu (ditampilkan oleh refreshRsv di admin.js) -->
        <p class="subtitle" id="rsv-empty" hidden>Tidak ada permintaan reservasi pada filter ini.</p>
    </div>
    <?php // Pagination: hanya tampil bila lebih dari 1 halaman ?>
    <?php if ($rsvTotalPages > 1): ?>
        <?php
        // Nomor yang ditampilkan: 1, terakhir, dan 2 halaman di kiri-kanan halaman aktif
        $pageNumbers = array_unique([
            1,
            ...range(max(1, $rsvPage - 2), min($rsvTotalPages, $rsvPage + 2)),
            $rsvTotalPages,
        ]);
        sort($pageNumbers, SORT_NUMERIC);
        $previousPageNumber = 0; // untuk mendeteksi celah antar nomor ("…")
        ?>

        <nav class="rsv-pagination" aria-label="Halaman reservasi">
            <!-- Tombol sebelumnya -->
            <?php if ($rsvPage > 1): ?>
                <a class="rsv-page" href="<?= $h($rsvUrl($rsvFilter, $rsvPage - 1)) ?>" aria-label="Halaman sebelumnya">‹</a>
            <?php else: ?>
                <span class="rsv-page is-disabled" aria-hidden="true">‹</span>
            <?php endif; ?>

            <!-- Nomor halaman (halaman aktif berupa span, lainnya berupa link) -->
            <?php foreach ($pageNumbers as $page): ?>
                <?php if ($page - $previousPageNumber > 1): ?>
                    <span class="rsv-page-gap" aria-hidden="true">…</span>
                <?php endif; ?>

                <?php if ($page === $rsvPage): ?>
                    <span class="rsv-page is-current" aria-current="page" aria-label="Halaman <?= $page ?>"><?= $page ?></span>
                <?php else: ?>
                    <a class="rsv-page" href="<?= $h($rsvUrl($rsvFilter, $page)) ?>"
                        aria-label="Halaman <?= $page ?>"><?= $page ?></a>
                <?php endif; ?>

                <?php $previousPageNumber = $page; ?>
            <?php endforeach; ?>

            <!-- Tombol berikutnya -->
            <?php if ($rsvHasNext): ?>
                <a class="rsv-page" href="<?= $h($rsvUrl($rsvFilter, $rsvPage + 1)) ?>" aria-label="Halaman berikutnya">›</a>
            <?php else: ?>
                <span class="rsv-page is-disabled" aria-hidden="true">›</span>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
</div>
