document.addEventListener('DOMContentLoaded', () => {
    const loginForm = document.getElementById('form-login');
    const registerForm = document.getElementById('form-register');
    const loginWarning = document.getElementById('login-warning');
    const showLoginWarning = (message) => {
        if (!loginWarning) return;
        loginWarning.textContent = message;
        loginWarning.hidden = !message;
    };
    if (loginForm) loginForm.addEventListener('input', () => showLoginWarning(''));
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
        if (button.disabled) return;
        button.disabled = true;
        showLoginWarning('');
        try {
            const { identifier, password } = Object.fromEntries(new FormData(loginForm));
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
        } catch (error) { if (!error.sessionExpired) showLoginWarning(error.message); }
        finally { button.disabled = false; }
    });
    if (registerForm) registerForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const { nama: rawNama, email: rawEmail, no_hp: rawPhone, password } = Object.fromEntries(new FormData(registerForm));
        const nama = rawNama.trim(), email = rawEmail.trim();
        const no_hp = window.simartNormalizePhone(rawPhone);
        if (!nama || !email || !no_hp || password.length < 8) {
            showRegisterWarning('Nama, email, dan nomor HP seluler valid (10–13 digit awalan 08), serta password minimal 8 karakter wajib diisi.');
            return;
        }
        showRegisterWarning('');
        const button = registerForm.querySelector('[type="submit"]');
        if (button.disabled) return;
        button.disabled = true;
        try {
            await apiRequest('auth/register.php', { method: 'POST', body: { nama, email, no_hp, password } });
            showRegisterWarning('Akun berhasil dibuat. Silakan masuk.', true);
        } catch (error) { if (!error.sessionExpired) showRegisterWarning(error.message); }
        finally { button.disabled = false; }
    });
});
