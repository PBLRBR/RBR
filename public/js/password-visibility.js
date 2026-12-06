// Progressive enhancement: form tetap menggunakan input password jika script gagal dimuat.
document.addEventListener('DOMContentLoaded', () => {
    const eye = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>';
    const eyeOff = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 3l18 18M10.6 10.6a2 2 0 0 0 2.8 2.8M9.9 5.2C10.6 5.1 11.3 5 12 5c6.5 0 10 7 10 7a17 17 0 0 1-3 3.8M6.3 6.3C3.5 8.5 2 12 2 12s3.5 7 10 7c1.4 0 2.6-.3 3.7-.8"/></svg>';
    document.querySelectorAll('input[data-password-field]').forEach(input => {
        if (input.closest('.simart-password-field')) return;
        const wrapper = document.createElement('div');
        wrapper.className = 'simart-password-field';
        input.before(wrapper);
        wrapper.append(input);
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'simart-password-toggle';
        button.setAttribute('aria-controls', input.id);
        const setVisible = visible => {
            input.type = visible ? 'text' : 'password';
            const label = visible ? 'Sembunyikan password' : 'Tampilkan password';
            button.setAttribute('aria-label', label);
            button.title = label;
            button.innerHTML = visible ? eyeOff : eye;
        };
        setVisible(false);
        button.addEventListener('click', () => setVisible(input.type === 'password'));
        wrapper.append(button);
        input.form?.addEventListener('submit', () => setVisible(false));
        const modal = input.closest('#modal-auth');
        if (modal && input.form) {
            const maskIfHidden = () => {
                if (!input.form.classList.contains('active') || getComputedStyle(modal).display === 'none') {
                    setVisible(false);
                }
            };
            const observer = new MutationObserver(maskIfHidden);
            observer.observe(modal, { attributes: true, attributeFilter: ['style', 'class'] });
            observer.observe(input.form, { attributes: true, attributeFilter: ['class'] });
        }
    });
});
