<?php require_once __DIR__ . "/_cms.php"; ?>
<footer class="footer">
    <div class="container footer-container">
        <div class="footer-col brand-col">
            <h3>SIMART</h3>
            <p><?= esc(cmsSetting('deskripsi_footer')) ?></p>
        </div>
        <div class="footer-col">
            <h4>Tautan Cepat</h4>
            <ul>
                <li><a href="/">Beranda</a></li>
                <li><a href="/katalog.php">Katalog Buku</a></li>
                <li><a href="/reservasi.php">Reservasi Ruang</a></li>
                <li><a href="/tentang.php">Tentang</a></li>
            </ul>
        </div>
        <div class="footer-col">
            <h4>Hubungi Kami</h4>
            <p><?= esc(cmsSetting('alamat')) ?></p>
            <p><?= esc(cmsSetting('whatsapp_kontak')) ?></p>
            <?php if (cmsSetting('email_kontak') !== ''): ?><p><?= esc(cmsSetting('email_kontak')) ?></p><?php endif; ?>
            <?php if (cmsSetting('jam_operasional') !== ''): ?><p><?= esc(cmsSetting('jam_operasional')) ?></p><?php endif; ?>
            <?php if (cmsSetting('instagram') !== ''): ?><p><a href="<?= esc(cmsSetting('instagram')) ?>" target="_blank" rel="noopener noreferrer">Instagram</a></p><?php endif; ?>
        </div>
        <div class="footer-col map-col">
            <h4>Lokasi Kami</h4>
            <?php if (cmsSetting('maps_embed') !== ''): ?>
            <div class="map-wrapper">
                <iframe src="<?= esc(cmsSetting('maps_embed')) ?>" allowfullscreen loading="lazy" title="Lokasi Rumah Budaya Ratna"></iframe>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <div class="footer-bottom"><p>&copy; 2026 SIMART <?= esc(cmsSetting('nama_website')) ?>.</p></div>
</footer>
