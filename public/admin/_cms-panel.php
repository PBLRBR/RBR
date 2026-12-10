<section id="tab-cms" class="tab-content">
    <div class="section-header"><div><h2>Kelola Website</h2><p>Ubah teks, foto dan informasi website tanpa mengedit kode.</p></div></div>
    <div id="cms-editor" class="cms-panel">
        <div class="cms-tabs" role="group" aria-label="Bagian website">
            <?php foreach (['Beranda','Tentang','Katalog','Karya','Reservasi','Ruangan','Kontak','Identitas','Media'] as $group): ?>
                <button type="button" class="cms-tab" data-cms-group="<?= esc($group) ?>" aria-pressed="false"><?= esc($group) ?></button>
            <?php endforeach; ?>
        </div>
        <div class="cms-toolbar">
            <p id="cms-status" role="status" aria-live="polite">Pilih bagian yang ingin diedit.</p>
            <button type="button" class="btn-secondary" id="cms-reload">Muat ulang data</button>
        </div>
        <div id="cms-fields"></div>
        <p class="cms-hint">Perubahan langsung tampil di website setelah disimpan dan halaman publik dimuat ulang. Gunakan gambar yang memang boleh dipublikasikan.</p>
    </div>
</section>
