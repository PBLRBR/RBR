document.addEventListener('DOMContentLoaded', () => {
    const homeNavbar = document.querySelector('.home-hero')?.closest('body')?.querySelector('.navbar');
    if (homeNavbar) {
        const updateHomeNavbar = () => homeNavbar.classList.toggle('home-navbar-scrolled', window.scrollY > 24);
        updateHomeNavbar();
        window.addEventListener('scroll', updateHomeNavbar, { passive: true });
    }

    // Navigasi ringkas untuk layar kecil, dipasang otomatis di semua header.
    document.querySelectorAll('.navbar .nav-container').forEach(container => {
        const nav = container.querySelector('.nav-menu');
        if (!nav || container.querySelector('.nav-toggle')) return;
        const toggle = document.createElement('button');
        toggle.className = 'nav-toggle';
        toggle.type = 'button';
        toggle.setAttribute('aria-expanded', 'false');
        toggle.setAttribute('aria-label', 'Buka menu navigasi');
        toggle.innerHTML = '<span></span><span></span><span></span>';
        toggle.addEventListener('click', () => {
            const open = toggle.getAttribute('aria-expanded') !== 'true';
            toggle.setAttribute('aria-expanded', String(open));
            toggle.setAttribute('aria-label', open ? 'Tutup menu navigasi' : 'Buka menu navigasi');
            container.classList.toggle('nav-open', open);
        });
        container.insertBefore(toggle, nav);

        const auth = container.querySelector('.nav-auth');
        if (auth) {
            const originalParent = auth.parentElement;
            const originalNext = auth.nextSibling;
            const syncAuthPlacement = () => {
                if (window.matchMedia('(max-width: 1080px)').matches) {
                    if (auth.parentElement !== nav) nav.append(auth);
                } else if (auth.parentElement !== originalParent) {
                    originalParent.insertBefore(auth, originalNext);
                    container.classList.remove('nav-open');
                    toggle.setAttribute('aria-expanded', 'false');
                    toggle.setAttribute('aria-label', 'Buka menu navigasi');
                }
            };
            syncAuthPlacement();
            window.addEventListener('resize', syncAuthPlacement);
        }

        const drawerHeader = document.createElement('div');
        drawerHeader.className = 'mobile-nav-header';
        drawerHeader.innerHTML = '<a class="mobile-nav-brand" href="/"><img src="/images/rbr.png" alt=""><span>Rumah Budaya Ratna</span></a><button type="button" class="mobile-nav-close" aria-label="Tutup menu">&times;</button>';
        nav.prepend(drawerHeader);
        drawerHeader.querySelector('.mobile-nav-close').addEventListener('click', () => {
            container.classList.remove('nav-open');
            toggle.setAttribute('aria-expanded', 'false');
            toggle.setAttribute('aria-label', 'Buka menu navigasi');
        });
    });

    document.querySelectorAll('.story-toggle').forEach(button => {
        button.addEventListener('click', () => {
            const detail = document.getElementById(button.getAttribute('aria-controls'));
            const open = button.getAttribute('aria-expanded') !== 'true';
            button.setAttribute('aria-expanded', String(open));
            detail.hidden = !open;
            button.innerHTML = `${open ? 'Tutup cerpen' : 'Baca cerpen lengkap'} <span aria-hidden="true">${open ? '↑' : '↓'}</span>`;
        });
    });
    const profileForm = document.getElementById('profile-form');

    profileForm?.addEventListener('submit', async event => {
        event.preventDefault();

        const button = profileForm.querySelector('button[type="submit"]');
        if (button.disabled) return;

        const message = document.getElementById('profile-message');
        const nameInput = profileForm.elements.namedItem('nama');
        const phoneInput = profileForm.elements.namedItem('no_hp');

        button.disabled = true;
        message.hidden = true;
        message.classList.remove('profile-message-success', 'profile-message-error');

        try {
            const profile = await apiRequest('auth/profil.php', {
                method: 'PATCH',
                body: {
                    nama: nameInput.value.trim(),
                    no_hp: phoneInput.value.trim(),
                },
            });

            nameInput.value = profile.nama;
            phoneInput.value = profile.no_hp ?? '';

            const displayName = document.getElementById('profile-display-name');
            if (displayName) displayName.textContent = profile.nama;

            document.querySelectorAll('.nav-auth a[href="/profil.php"] .nav-account-name')
                .forEach(label => {
                    label.textContent = profile.nama;
                });

            message.textContent = 'Profil berhasil disimpan.';
            message.classList.add('profile-message-success');
            message.setAttribute('role', 'status');
        } catch (error) {
            message.textContent = error.message;
            message.classList.add('profile-message-error');
            message.setAttribute('role', 'alert');
        } finally {
            message.hidden = false;
            button.disabled = false;
        }
    });

    document.querySelectorAll('form[data-dummy]').forEach(form => {
        form.addEventListener('submit', e => {
            e.preventDefault();
            alert('Tampilan saja, belum terhubung ke backend.');
        });
    });

    // Popup autentikasi bersama tanpa berpindah halaman.
    const modal = document.getElementById('modal-auth');
    if (modal) {
        const show = (tab) => {
            ['login', 'register'].forEach(name => {
                const active = name === tab;
                document.getElementById(`tab-${name}-btn`).classList.toggle('active', active);
                document.getElementById(`form-${name}`).classList.toggle('active', active);
            });
        };
        const openModal = (tab) => {
            if (!['login', 'register'].includes(tab)) return;
            show(tab);
            modal.style.display = 'flex';
        };
        const closeModal = () => { modal.style.display = 'none'; };

        document.querySelectorAll('[data-auth-open]').forEach(link => {
            link.addEventListener('click', event => {
                event.preventDefault();
                const tab = link.dataset.authOpen;
                // Tutup drawer navigasi mobile sebelum membuka popup.
                link.closest('.nav-container.nav-open')
                    ?.querySelector('.mobile-nav-close')?.click();
                openModal(tab);
            });
        });
        const auth = new URLSearchParams(location.search).get('auth');
        if (['login', 'register'].includes(auth)) openModal(auth);

        document.getElementById('tab-login-btn').addEventListener('click', () => show('login'));
        document.getElementById('tab-register-btn').addEventListener('click', () => show('register'));
        document.getElementById('close-modal').addEventListener('click', closeModal);
        modal.addEventListener('click', event => {
            if (event.target === modal) closeModal();
        });
        document.addEventListener('keydown', event => {
            if (event.key === 'Escape' && modal.style.display === 'flex') closeModal();
        });
    }

    // pencarian & filter kategori katalog buku
    const searchInput = document.getElementById('search-input');
    const filterTags = document.getElementById('filter-tags');
    const bookCards = document.querySelectorAll('.book-card');
    if (searchInput && bookCards.length) {
        let category = 'semua';
        let currentPage = 1;
        const pageSizeSelect = document.getElementById('books-per-page');
        const pagination = document.getElementById('book-pagination');
        const filterBooks = () => {
            const q = searchInput.value.toLowerCase().trim();
            const matchingBooks = [...bookCards].filter(card => {
                const text = card.querySelector('.book-title').textContent.toLowerCase()
                    + ' ' + card.querySelector('.author').textContent.toLowerCase();
                return text.includes(q) && (category === 'semua' || card.dataset.category === category);
            });
            const selectedPageSize = pageSizeSelect?.value || '24';
            const booksPerPage = selectedPageSize === 'all'
                ? Math.max(matchingBooks.length, 1)
                : Math.max(Number.parseInt(selectedPageSize, 10) || 24, 1);
            const pageCount = Math.ceil(matchingBooks.length / booksPerPage);
            currentPage = Math.min(currentPage, Math.max(pageCount, 1));
            const firstBook = (currentPage - 1) * booksPerPage;
            const visibleBooks = new Set(matchingBooks.slice(firstBook, firstBook + booksPerPage));
            bookCards.forEach(card => {
                card.style.display = visibleBooks.has(card) ? 'flex' : 'none';
            });
            document.getElementById('no-result').style.display = matchingBooks.length === 0 ? 'block' : 'none';

            if (!pagination) return;
            pagination.replaceChildren();
            pagination.classList.add('simart-pager');
            pagination.hidden = pageCount <= 1;
            if (pageCount <= 1) return;

            const addPageButton = (label, page, { current = false, disabled = false, ariaLabel = label } = {}) => {
                const button = document.createElement('button');
                button.type = 'button';
                if (current) {
                    button.classList.add('active');
                    button.setAttribute('aria-current', 'page');
                }
                button.textContent = label;
                button.disabled = disabled;
                button.setAttribute('aria-label', ariaLabel);
                button.addEventListener('click', () => {
                    currentPage = page;
                    filterBooks();
                    document.querySelector('.book-grid')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                });
                pagination.append(button);
            };
            const pageNumbers = [...new Set([1, pageCount, currentPage - 1, currentPage, currentPage + 1])]
                .filter(page => page >= 1 && page <= pageCount)
                .sort((a, b) => a - b);
            let previousPageNumber = 0;
            addPageButton('‹', currentPage - 1, { disabled: currentPage === 1, ariaLabel: 'Halaman sebelumnya' });
            pageNumbers.forEach(page => {
                if (page - previousPageNumber > 1) {
                    const gap = document.createElement('span');
                    gap.className = 'simart-pager-gap';
                    gap.textContent = '…';
                    gap.setAttribute('aria-hidden', 'true');
                    pagination.append(gap);
                }
                addPageButton(String(page), page, { current: page === currentPage, ariaLabel: `Halaman ${page}` });
                previousPageNumber = page;
            });
            addPageButton('›', currentPage + 1, { disabled: currentPage === pageCount, ariaLabel: 'Halaman berikutnya' });
        };
        searchInput.addEventListener('input', () => { currentPage = 1; filterBooks(); });
        pageSizeSelect?.addEventListener('change', () => { currentPage = 1; filterBooks(); });
        filterTags.addEventListener('click', e => {
            if (e.target.tagName !== 'BUTTON') return;
            filterTags.querySelectorAll('.tag').forEach(t => t.classList.remove('active'));
            e.target.classList.add('active');
            category = e.target.dataset.category;
            currentPage = 1;
            filterBooks();
        });
        filterBooks();
    }

    // kalender reservasi (tanggal terisi dari data-booked-dates)
    const days = document.getElementById('calendar-days');
    if (days) {
        const title = document.getElementById('calendar-month-year');
        const booked = new Set(JSON.parse(days.dataset.bookedDates || '[]'));
        const minDateString = days.dataset.minDate;
        const [minYear, minMonthNumber] = minDateString.split('-').map(Number);
        const minMonth = new Date(minYear, minMonthNumber - 1, 1);
        const month = new Date(minMonth);
        const previousMonthButton = document.getElementById('prev-month');
        const reservationDate = document.getElementById('reserve-date');

        const render = () => {
            days.replaceChildren();
            title.textContent = new Intl.DateTimeFormat('id-ID', { month: 'long', year: 'numeric' }).format(month);
            const monthKey = `${month.getFullYear()}-${String(month.getMonth() + 1).padStart(2, '0')}`;
            const scheduleItems = document.querySelectorAll('#approved-schedule-list [data-schedule-date]');
            let hasSchedule = false;
            scheduleItems.forEach(item => {
                item.hidden = !item.dataset.scheduleDate.startsWith(monthKey);
                if (!item.hidden) hasSchedule = true;
            });
            const emptySchedule = document.getElementById('approved-schedule-empty');
            if (emptySchedule) emptySchedule.hidden = hasSchedule;
            previousMonthButton.disabled = month <= minMonth;
            const first = new Date(month.getFullYear(), month.getMonth(), 1).getDay();
            const total = new Date(month.getFullYear(), month.getMonth() + 1, 0).getDate();
            for (let i = 0; i < first; i++) days.appendChild(document.createElement('span'));
            for (let d = 1; d <= total; d++) {
                const key = `${month.getFullYear()}-${String(month.getMonth() + 1).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
                const el = document.createElement('span');
                el.textContent = d;
                const isPast = key < minDateString;
                if (isPast) {
                    el.classList.add('is-past');
                    el.setAttribute('aria-disabled', 'true');
                    days.appendChild(el);
                    continue;
                }
                if (booked.has(key)) el.classList.add('has-event');
                el.addEventListener('click', () => {
                    days.querySelectorAll('span').forEach(s => s.classList.remove('selected'));
                    el.classList.add('selected');
                    if (reservationDate) {
                        reservationDate.value = key;
                        reservationDate.dispatchEvent(new Event('input', { bubbles: true }));
                        reservationDate.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                });
                days.appendChild(el);
            }
        };
        previousMonthButton.addEventListener('click', () => {
            if (month <= minMonth) return;
            month.setMonth(month.getMonth() - 1);
            render();
        });
        document.getElementById('next-month').addEventListener('click', () => { month.setMonth(month.getMonth() + 1); render(); });
        render();
    }
});
