document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('reservation-request-form');
    if (!form) return;
    const message = document.getElementById('reservation-message');
    const placeInput = document.getElementById('reserve-place');
    form.querySelectorAll('.room-choice-button').forEach(button => {
        button.addEventListener('click', () => {
            placeInput.value = button.dataset.roomId;
            form.querySelectorAll('.room-choice-button').forEach(option => {
                option.setAttribute('aria-pressed', String(option === button));
            });
            showMessage('');
        });
    });
    let redirectingAfterSubmit = false;
    window.addEventListener('pageshow', event => {
        if (event.persisted) { redirectingAfterSubmit = false; form.querySelector('[type="submit"]').disabled = false; }
    });
    const showMessage = (text, success = false, needsLogin = false) => {
        if (!message) return;
        message.querySelector('.reservation-alert-text').textContent = text;
        message.querySelector('.reservation-login-link').hidden = !needsLogin;
        message.querySelector('#reservation-message-title').textContent = success ? 'Berhasil' : 'Perhatian';
        message.classList.toggle('reservation-alert-success', success);
        message.hidden = !text;
    };
    const closeMessage = () => { if (message) message.hidden = true; };
    message?.querySelector('.reservation-alert-close').addEventListener('click', closeMessage);
    message?.querySelector('.reservation-login-link').addEventListener('click', closeMessage);
    message?.addEventListener('click', event => { if (event.target === message) closeMessage(); });
    document.addEventListener('keydown', event => { if (event.key === 'Escape' && message && !message.hidden) closeMessage(); });
    if (form.dataset.loginRequired === 'true') {
        showMessage('Silakan login terlebih dahulu sebelum mengisi formulir reservasi.', false, true);
    }
    form.addEventListener('input', () => showMessage(''));
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        showMessage('');
        if (!placeInput.value) {
            showMessage('Pilih ruangan terlebih dahulu.');
            return;
        }
        const button = form.querySelector('[type="submit"]');
        button.disabled = true;
        try {
            const data = {
                id_tempat: Number(document.getElementById('reserve-place').value),
                tanggal_acara: document.getElementById('reserve-date').value,
                jam_mulai: document.getElementById('reserve-start').value,
                jam_selesai: document.getElementById('reserve-end').value,
                nama_acara: document.getElementById('reserve-name').value.trim(),
                penanggung_jawab: document.getElementById('reserve-pic').value.trim(),
                kontak_wa: document.getElementById('reserve-phone').value.trim(),
                deskripsi_acara: document.getElementById('reserve-desc').value.trim()
            };
            if (data.jam_selesai <= data.jam_mulai) throw new Error('Jam selesai harus setelah jam mulai.');
            const room = form.querySelector('.room-choice-button[aria-pressed="true"] span')?.textContent.trim() || '-';
            const result = await apiRequest('reservasi/tambah_reservasi.php', { method: 'POST', body: data });
            const whatsappText = [
                'Halo Rumah Budaya Ratna, saya baru saja mengajukan reservasi ruang melalui SIMART.',
                `ID pengajuan: ${result?.id_reservasi ?? '-'}`,
                `Ruangan: ${room}`,
                `Tanggal: ${data.tanggal_acara}`,
                `Waktu: ${data.jam_mulai}–${data.jam_selesai}`,
                `Nama acara: ${data.nama_acara}`,
                `Penanggung jawab: ${data.penanggung_jawab}`,
                `Nomor WhatsApp: ${data.kontak_wa}`,
                ...(data.deskripsi_acara ? [`Deskripsi: ${data.deskripsi_acara}`] : [])
            ].join('\n');
            redirectingAfterSubmit = true;
            form.reset();
            placeInput.value = '';
            form.querySelectorAll('.room-choice-button').forEach(option => option.setAttribute('aria-pressed', 'false'));
            showMessage('Reservasi berhasil dicatat. Silakan lanjutkan konfirmasi melalui WhatsApp.', true);
            const target = form.dataset.whatsapp;
            if (/^628[0-9]{8,11}$/.test(target || '')) {
                location.assign(`https://wa.me/${target}?text=${encodeURIComponent(whatsappText)}`);
            } else {
                redirectingAfterSubmit = false;
                showMessage('Reservasi berhasil dicatat. Nomor konfirmasi WhatsApp belum tersedia; cek Riwayat Reservasi.', true);
            }
        } catch (error) {
            const needsLogin = error.status === 401;
            showMessage(error.message, false, needsLogin);
        }
        finally { if (!redirectingAfterSubmit) button.disabled = false; }
    });
});
