document.addEventListener('DOMContentLoaded', () => {
    const loginForm = document.getElementById('form-login');
    const registerForm = document.getElementById('form-register');
    const inputs = (form) => [...form.querySelectorAll('input')];
    const registerWarning = document.getElementById('register-warning');
    const showRegisterWarning = (message, success = false) => {
        if (!registerWarning) return;
        registerWarning.textContent = message;
        registerWarning.hidden = !message;
        registerWarning.classList.toggle('auth-warning-success', success);
    };
    if (registerForm) registerForm.addEventListener('input', () => showRegisterWarning(''));
    if (loginForm) loginForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const button = loginForm.querySelector('[type="submit"]');
        button.disabled = true;
        try {
            const [identifier, password] = inputs(loginForm).map(input => input.value);
            const user = await apiRequest('auth/login.php', { method: 'POST', body: { identifier, password } });
            const params = new URLSearchParams(location.search);
            const requested = params.get('return_to') || params.get('next') || location.pathname + location.search;
            const memberPages = [
                '/',
                '/index.php',
                '/tentang.php',
                '/katalog.php',
                '/detail-buku.php',
                '/karya.php',
                '/detail-karya.php',
                '/kunjungan.php',
                '/profil.php',
                '/riwayat.php',
                '/reservasi.php',
                '/infoevent.php',
                '/detail-event.php',
            ]; let target = '/';
            if (requested.startsWith('/') && !requested.startsWith('//')) {
                try {
                    const url = new URL(requested, location.origin);
                    if (url.origin === location.origin && memberPages.includes(url.pathname)) {
                        ['auth', 'next', 'return_to', 'session'].forEach(key => url.searchParams.delete(key));
                        target = url.pathname + url.search;
                    }
                } catch { /* URL tidak valid: kembali ke beranda. */ }
            }
            const destination = user.role === 'admin' ? '/admin/' : target;
            location.assign(destination);
        } catch (error) { alert(error.message); }
        finally { button.disabled = false; }
    });
    if (registerForm) registerForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const [rawNama, rawEmail, rawPhone, password] = inputs(registerForm).map(input => input.value);
        const nama = rawNama.trim(), email = rawEmail.trim();
        const no_hp = window.simartNormalizePhone(rawPhone);
        if (!nama || !email || !no_hp || password.length < 8) {
            showRegisterWarning('Nama, email, dan nomor HP seluler valid (10–13 digit awalan 08), serta password minimal 8 karakter wajib diisi.');
            return;
        }
        showRegisterWarning('');
        const button = registerForm.querySelector('[type="submit"]');
        button.disabled = true;
        try {
            await apiRequest('auth/register.php', { method: 'POST', body: { nama, email, no_hp, password } });
            showRegisterWarning('Akun berhasil dibuat. Silakan masuk.', true);
        } catch (error) { showRegisterWarning(error.message); }
        finally { button.disabled = false; }
    });
});
