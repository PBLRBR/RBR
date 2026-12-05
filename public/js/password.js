document.addEventListener('DOMContentLoaded', () => {
    const forgot = document.getElementById('forgot-password-form');
    if (forgot) forgot.addEventListener('submit', async (event) => {
        event.preventDefault();
        const button = event.currentTarget.querySelector('[type="submit"]');
        if (button?.disabled) return;
        if (button) button.disabled = true;
        try {
            await apiRequest('auth/lupa_password.php',{method:'POST',body:{email: forgot.querySelector('input[type="email"]').value}});
            alert('Jika email terdaftar, tautan reset akan dikirim.');
        } catch(error) { alert(error.message); }
        finally { if (button) button.disabled = false; }
    });
    const reset = document.getElementById('reset-password-form');
    const resetWarning = document.getElementById('reset-warning');
    const showResetWarning = (message) => {
        if (!resetWarning) return;
        resetWarning.textContent = message;
        resetWarning.hidden = !message;
    };
    if (reset) reset.addEventListener('input', () => showResetWarning(''));
    if (reset) reset.addEventListener('submit', async (event) => {
        event.preventDefault();
        const token = new URLSearchParams(location.search).get('token');
        showResetWarning('');
        if (!token) return showResetWarning('Tautan reset tidak valid.');
        const { password, konfirmasi_password } = Object.fromEntries(new FormData(reset));
        if (password !== konfirmasi_password) return showResetWarning('Konfirmasi password tidak sesuai.');
        const button = event.currentTarget.querySelector('[type="submit"]');
        if (button?.disabled) return;
        if (button) button.disabled = true;
        try {
            await apiRequest('auth/reset_password.php',{method:'POST',body:{token,password,konfirmasi_password}});
            alert('Password berhasil diganti. Silakan login.');
            location.assign('/?auth=login');
        } catch(error) { if (!error.sessionExpired) showResetWarning(error.message); }
        finally { if (button) button.disabled = false; }
    });
});
