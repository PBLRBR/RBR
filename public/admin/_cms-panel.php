<?php // _cms-panel.php: kerangka tab "Kelola Website". Isi form digambar oleh js/cms-admin.js. ?>
<section id="tab-cms" class="tab-content">
    <div class="section-header"><div><h2>Kelola Website</h2><p>Ubah teks, foto dan informasi website tanpa mengedit kode.</p></div></div>
    <div id="cms-editor" class="cms-panel">
        <!-- Sub-tab bagian website; data-cms-group dibaca cms-admin.js -->
        <div class="cms-tabs" role="group" aria-label="Bagian website">
            <?php foreach (['Beranda','Tentang','Katalog','Karya','Reservasi','Ruangan','Kontak','Identitas','Media'] as $group): ?>
                <button type="button" class="cms-tab" data-cms-group="<?= esc($group) ?>" aria-pressed="false"><?= esc($group) ?></button>
            <?php endforeach; ?>
        </div>
        <!-- Baris status (pesan proses/error) + tombol muat ulang data -->
        <div class="cms-toolbar">
            <p id="cms-status" role="status" aria-live="polite">Pilih bagian yang ingin diedit.</p>
            <button type="button" class="btn-secondary" id="cms-reload">Muat ulang data</button>
        </div>
        <!-- Area form: dikosongkan & diisi ulang oleh JS tiap sub-tab berganti -->
        <div id="cms-fields"></div>
        <p class="cms-hint">Perubahan langsung tampil di website setelah disimpan dan halaman publik dimuat ulang. Gunakan gambar yang memang boleh dipublikasikan.</p>
    </div>
</section>
