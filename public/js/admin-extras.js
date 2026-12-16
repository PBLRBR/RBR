/* Pagination Master Buku & POS, serta tabel dashboard yang bisa diperluas. Dimuat setelah admin.js. */
(() => {
    // Helper: $ = 1 elemen, $$ = banyak elemen, esc = escape HTML, rupiah = format uang
    const $ = (s, r = document) => r.querySelector(s);
    const $$ = (s, r = document) => [...r.querySelectorAll(s)];
    const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const rupiah = n => 'Rp ' + Number(n || 0).toLocaleString('id-ID');

    // Hitung nomor halaman yang ditampilkan: halaman 1, terakhir, dan sekitar halaman aktif.
    // Celah antar nomor diisi tanda "…" (contoh: 1 … 4 5 6 … 20)
    function pageList(page, pages) {
        const keep = [...new Set([1, pages, page - 1, page, page + 1])].filter(p => p >= 1 && p <= pages).sort((a, b) => a - b);
        const out = [];
        let prev = 0;
        keep.forEach(p => { if (p - prev > 1) out.push('…'); out.push(p); prev = p; });
        return out;
    }

    // Gambar tombol pagination (‹ 1 2 3 ›) ke dalam elemen "box". go(p) dipanggil saat tombol diklik.
    function mountPager(box, page, pages, go) {
        box.replaceChildren();
        if (pages <= 1) return; // 1 halaman saja: tidak perlu pager
        const nav = document.createElement('nav');
        nav.className = 'simart-pager';
        nav.setAttribute('aria-label', 'Navigasi halaman');
        // Pembuat 1 tombol halaman
        const btn = (label, p, opts = {}) => {
            const b = document.createElement('button');
            b.type = 'button';
            b.textContent = label;
            if (opts.label) b.setAttribute('aria-label', opts.label);
            if (opts.active) { b.classList.add('active'); b.setAttribute('aria-current', 'page'); }
            b.disabled = !!opts.disabled;
            b.addEventListener('click', () => go(p));
            return b;
        };
        const info = document.createElement('span');
        info.className = 'simart-pager-info';
        info.textContent = `Halaman ${page} dari ${pages}`;
        nav.append(info, btn('‹', page - 1, { disabled: page <= 1, label: 'Sebelumnya' }));
        pageList(page, pages).forEach(p => {
            if (p === '…') {
                const gap = document.createElement('span');
                gap.className = 'simart-pager-gap';
                gap.textContent = '…';
                nav.append(gap);
            } else nav.append(btn(String(p), p, { active: p === page }));
        });
        nav.append(btn('›', page + 1, { disabled: page >= pages, label: 'Berikutnya' }));
        box.append(nav);
    }

    // Pagination sisi klien untuk daftar elemen (digabung dengan pencarian).
    // Elemen yang tidak cocok / di luar halaman aktif hanya disembunyikan (hidden).
    function paginate({ getItems, match, perPage, anchor, counter, label, search }) {
        const box = document.createElement('div');
        box.className = 'simart-pager-wrap';
        anchor.after(box); // letakkan pager tepat setelah elemen "anchor"
        let page = 1;
        const render = () => {
            const q = search ? search.value.toLowerCase().trim() : '';
            const all = getItems();
            const hit = all.filter(el => match(el, q)); // item yang cocok pencarian
            const pages = Math.max(1, Math.ceil(hit.length / perPage));
            page = Math.min(page, pages);
            const start = (page - 1) * perPage;
            const shown = new Set(hit.slice(start, start + perPage)); // item untuk halaman ini
            all.forEach(el => { el.hidden = !shown.has(el); });
            if (counter) counter.textContent = label(hit.length, hit.length ? start + 1 : 0, Math.min(start + perPage, hit.length));
            mountPager(box, page, pages, p => { page = p; render(); });
        };
        // Mengetik di kolom cari: kembali ke halaman 1
        search?.addEventListener('input', () => { page = 1; render(); });
        render();
        return render;
    }

    // Tabel dashboard: tampil 5 teratas <-> data lengkap 10 per halaman.
    // o = opsi: elemen (body, btn, pager, title), endpoint API, fungsi row(), teks tombol/judul.
    function expandable(o) {
        const body = $(o.body), btn = $(o.btn), box = $(o.pager), title = $(o.title);
        if (!body || !btn || !box || !title) return;
        // saved = HTML ringkas (5 baris) untuk dikembalikan saat tabel ditutup
        let saved = body.innerHTML, data = [], page = 1, open = false, revision = 0;
        const markup = rows => rows.length ? rows.map(o.row).join('') : `<tr><td colspan="${o.cols}">${o.empty}</td></tr>`;
        // Gambar halaman aktif dari seluruh data (10 baris per halaman)
        const draw = () => {
            const pages = Math.max(1, Math.ceil(data.length / 10));
            page = Math.min(page, pages);
            body.innerHTML = markup(data.slice((page - 1) * 10, page * 10));
            mountPager(box, page, pages, p => { page = p; draw(); });
        };
        // Ambil data terbaru dari API. "revision" mencegah respons lama menimpa respons baru.
        const refresh = async () => {
            const ticket = ++revision;
            btn.disabled = true;
            try {
                const next = await apiRequest(o.endpoint);
                if (ticket !== revision) return;
                data = next;
                saved = markup(data.slice(0, 5));
                if (open) draw(); else body.innerHTML = saved;
            } catch (error) {
                if (!error.sessionExpired && ticket === revision) {
                    body.innerHTML = `<tr><td colspan="${o.cols}">Data belum dapat diperbarui. Muat ulang halaman.</td></tr>`;
                    saved = body.innerHTML;
                    box.replaceChildren();
                    data = [];
                }
            } finally { if (ticket === revision) btn.disabled = false; }
        };
        // Tombol toggle: buka = muat semua data + pager; tutup = kembali ke 5 baris
        btn.addEventListener('click', async () => {
            if (open) {
                body.innerHTML = saved;
                box.replaceChildren();
                btn.textContent = o.openText;
                title.textContent = o.titleClosed;
                open = false;
                return;
            }
            page = 1;
            open = true;
            btn.textContent = o.closeText;
            title.textContent = o.titleOpen;
            await refresh();
        });
        // Setelah checkout POS berhasil, muat ulang data tabel
        document.addEventListener('simart:checkout-saved', refresh);
    }

    document.addEventListener('DOMContentLoaded', () => {
        // ---------------- TAB BUKU TAMU ----------------
        const visitBody = $('#visit-admin-list');
        if (visitBody) {
            let page = 1, busy = false;
            const date = $('#visit-admin-date'), status = $('#visit-admin-status');
            const prev = $('#visit-admin-prev'), next = $('#visit-admin-next'), load = $('#visit-admin-load');
            // Ambil 1 halaman buku tamu (20 per halaman) dari API
            async function getVisits(target) {
                if (busy) return;
                busy = true; prev.disabled = next.disabled = load.disabled = true;
                status.textContent = 'Memuat…';
                try {
                    const query = new URLSearchParams({halaman: String(target), limit: '20'});
                    if (date.value) query.set('tanggal', date.value);
                    // Fetch one extra page flag from the existing API envelope.
                    const response = await fetch(apiUrl('kunjungan/buku_tamu.php?' + query), {credentials:'same-origin', cache:'no-store', headers: pageUserId ? {'X-SIMART-User':pageUserId} : {}});
                    if (handleSessionUnauthorized(response.status, 'kunjungan/buku_tamu.php')) return;
                    const result = await response.json();
                    if (!response.ok || !result.success) throw new Error(result.message || 'Gagal memuat buku tamu.');
                    // Isi tabel; textContent dipakai agar aman dari XSS
                    visitBody.replaceChildren();
                    for (const row of result.data) {
                        const tr = document.createElement('tr');
                        for (const key of ['tanggal_kunjungan','jam_masuk','nama_pengunjung','no_hp','jenis_pengunjung','keperluan']) {
                            const td = document.createElement('td'); td.textContent = row[key] ?? '-'; tr.append(td);
                        }
                        visitBody.append(tr);
                    }
                    page = target; status.textContent = `Halaman ${page} · ${result.data.length} kunjungan`;
                    prev.disabled = page <= 1; next.disabled = !result.paginasi.ada_berikutnya;
                } catch (error) { visitBody.replaceChildren(); status.textContent = error.message; }
                finally { busy = false; load.disabled = false; }
            }
            load.addEventListener('click', () => getVisits(1));
            prev.addEventListener('click', () => getVisits(page - 1));
            next.addEventListener('click', () => getVisits(page + 1));
            // Muat data saat tab Buku Tamu dibuka (atau bila URL berhash #kunjungan)
            document.querySelector('[data-tab="kunjungan"]')?.addEventListener('click', () => getVisits(1));
            if (location.hash === '#kunjungan') getVisits(1);
        }

        // ---------------- EXPORT CSV PENJUALAN ----------------
        const exportButton = $('#btn-export-excel');
        exportButton?.addEventListener('click', async () => {
            if (exportButton.disabled) return;
            exportButton.disabled = true;
            try {
                const rows = await apiRequest('transaksi/transaksi.php');
                // cell(): bungkus nilai dengan tanda kutip; awalan = + @ - diberi ' agar tidak jadi rumus Excel (CSV injection)
                const cell = value => {
                    let text = String(value ?? '');
                    if (/^[\s]*[=+@-]/.test(text) || /^[\t\r\n]/.test(text)) text = "'" + text;
                    return '"' + text.replace(/"/g, '""') + '"';
                };
                // Susun CSV: header + 1 baris per transaksi
                const csv = [['Invoice','Tanggal','Jumlah buku','Total bayar','Metode'], ...rows.map(row => [row.kode_invoice,row.tanggal_transaksi,row.jumlah_item,row.total_bayar,row.metode_transaksi])].map(row => row.map(cell).join(',')).join('\r\n');
                // Buat file di memori lalu picu unduhan; "\uFEFF" (BOM) agar Excel membaca UTF-8
                const url = URL.createObjectURL(new Blob(['\uFEFF',csv], {type:'text/csv;charset=utf-8'}));
                const a = document.createElement('a'); a.href = url; a.download = 'SIMART-penjualan-semua-periode.csv'; a.click();
                setTimeout(() => URL.revokeObjectURL(url), 1000);
            } catch (error) { if (!error.sessionExpired) alert(error.message); }
            finally { exportButton.disabled = false; }
        });

        // Master Buku: 10 per halaman
        const bookList = $('#admin-book-list');
        if (bookList) {
            paginate({
                getItems: () => $$('tr', bookList),
                match: (tr, q) => `${tr.dataset.judul} ${tr.dataset.penulis}`.toLowerCase().includes(q),
                perPage: 10,
                anchor: bookList.closest('table'),
                counter: $('#book-count'),
                label: (n, a, b) => n ? `Menampilkan ${a}–${b} dari ${n} buku` : 'Tidak ada buku',
                search: $('#book-search'),
            });
        }

        // POS: 16 per halaman
        const grid = $('.pos-items-grid');
        if (grid) {
            paginate({
                getItems: () => $$('.pos-item-card', grid),
                match: (el, q) => `${$('h4', el).textContent} ${$('.pos-item-author', el).textContent}`.toLowerCase().includes(q),
                perPage: 16,
                anchor: grid,
                counter: $('#pos-count'),
                label: (n, a, b) => n ? `Menampilkan ${a}–${b} dari ${n} buku` : 'Tidak ada buku',
                search: $('#pos-search'),
            });
        }

        // Tabel dashboard "Aktivitas Transaksi Terbaru" (bisa diperluas)
        expandable({
            body: '#recent-transactions', btn: '#btn-tx-toggle', pager: '#tx-pager', title: '#tx-title',
            endpoint: 'transaksi/transaksi.php', cols: 5, empty: 'Belum ada transaksi.',
            openText: 'Lihat Data Lengkap', closeText: 'Kembali ke 5 Aktivitas Terbaru',
            titleClosed: 'Aktivitas Transaksi Terbaru', titleOpen: 'Semua Transaksi',
            row: t => `<tr data-transaksi-id="${Number(t.id_transaksi)}" data-transaksi-waktu="${esc(t.tanggal_transaksi)}">`
                + `<td><button type="button" class="btn-sm btn-secondary btn-view-transaction" data-id="${Number(t.id_transaksi)}">${esc(t.kode_invoice)}</button></td>`
                + `<td>${esc(String(t.tanggal_transaksi).slice(0, 19))}</td><td>${Number(t.jumlah_item)} buku</td>`
                + `<td>${rupiah(t.total_bayar)}</td><td>${esc(t.metode_transaksi)}</td></tr>`,
        });

        // Tabel dashboard "5 Buku Terlaris" (bisa diperluas)
        expandable({
            body: '#best-sellers', btn: '#btn-best-toggle', pager: '#best-pager', title: '#best-title',
            endpoint: 'laporan/buku_terlaris.php', cols: 3, empty: 'Belum ada penjualan.',
            openText: 'Lihat Data Lengkap', closeText: 'Kembali ke 5 Buku Terlaris',
            titleClosed: '5 Buku Terlaris (Semua Periode)', titleOpen: 'Semua Buku Terlaris (Semua Periode)',
            row: b => `<tr><td>${esc(b.judul)}</td><td>${Number(b.total_terjual)}</td><td>${rupiah(b.pendapatan)}</td></tr>`,
        });
    });
})();
