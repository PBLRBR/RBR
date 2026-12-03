document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('visit-form');
    if (!form) return;
    const msg = document.getElementById('visit-message');
    const button = document.getElementById('visit-submit');
    const asMember = document.getElementById('visit-as-member');
    const name = document.getElementById('visit-name');
    const phone = document.getElementById('visit-phone');
    const syncIdentity = () => {
        [name, phone].forEach(input => {
            input.disabled = Boolean(asMember?.checked);
            input.required = !input.disabled;
            input.closest('.form-group').hidden = input.disabled;
        });
    };
    asMember?.addEventListener('change', syncIdentity);
    syncIdentity();
    const visitStorageKey = form.dataset.memberId && form.dataset.memberId !== '0'
        ? `simart:guestbook:pending:${form.dataset.memberId}` : 'simart:guestbook:pending';
    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (button.disabled || !form.reportValidity()) return;
        button.disabled = true;
        msg.hidden = true;
        try {
            if (
                typeof globalThis.crypto?.randomUUID !== 'function' ||
                !globalThis.crypto?.subtle
            ) {
                throw new Error('Buka SIMART melalui HTTPS atau localhost untuk mencatat kunjungan.');
            }

            const payload = {
                use_member: Boolean(asMember?.checked),
                ...(asMember?.checked ? {} : {nama_pengunjung: name.value.trim(), no_hp: phone.value.trim()}),
                keperluan: document.getElementById('visit-purpose').value,
            };

            // Payload nonmember lama tidak memuat use_member; pertahankan signature agar retry lama tetap idempotent.
            const signaturePayload = payload.use_member ? payload : {nama_pengunjung:payload.nama_pengunjung,no_hp:payload.no_hp,keperluan:payload.keperluan};
            const hash = await crypto.subtle.digest(
                'SHA-256',
                new TextEncoder().encode(JSON.stringify(signaturePayload))
            );
            const signature = Array.from(new Uint8Array(hash), byte =>
                byte.toString(16).padStart(2, '0')
            ).join('');

            const pending = JSON.parse(sessionStorage.getItem(visitStorageKey) ?? 'null');

            if (pending && pending.signature !== signature && !confirm(
                'Ada kiriman sebelumnya yang belum terkonfirmasi. Mulai catatan kunjungan baru dengan isian ini?'
            )) {
                return;
            }

            const requestId = pending?.signature === signature
                ? pending.id
                : crypto.randomUUID();

            sessionStorage.setItem(visitStorageKey, JSON.stringify({ id: requestId, signature }));

            const result = await apiRequest('kunjungan/daftar_kunjungan.php', {
                method: 'POST',
                body: { ...payload, idempotency_key: requestId },
            });

            sessionStorage.removeItem(visitStorageKey);
            // Header CSRF dikirim otomatis oleh apiRequest(), bukan dari atribut form terpisah.
            msg.classList.remove('visit-error');
            msg.textContent = `Kunjungan dicatat pada ${result.tanggal_kunjungan} pukul ${result.jam_masuk}.`;
            form.reset();
            syncIdentity();
        } catch (error) {
            if (error.status === 422) {
                sessionStorage.removeItem(visitStorageKey);
            }
            msg.classList.add('visit-error');
            msg.textContent = error.message;
        } finally {
            msg.hidden = false;
            button.disabled = false;
        }
    });
});
