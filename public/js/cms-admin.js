// cms-admin.js - Editor "Kelola Website" (CMS) di halaman admin.
// Semua data diambil/disimpan lewat API cms/kelola.php.
document.addEventListener('DOMContentLoaded', () => {
    // Ambil elemen utama; bila panel CMS tidak ada di halaman, hentikan
    const root = document.getElementById('cms-editor');
    if (!root) return;
    const fields = document.getElementById('cms-fields');   // area form yang digambar ulang
    const status = document.getElementById('cms-status');   // baris pesan status
    const tabs = [...root.querySelectorAll('[data-cms-group]')]; // tombol sub-tab (Beranda, Tentang, dst)
    const reload = document.getElementById('cms-reload');
    const endpoint = 'cms/kelola.php';
    // data = isi dari server; group = sub-tab aktif; selected = bagian yang dipilih; busy = sedang proses
    let data = null, group = 'Beranda', selected = '', busy = false;

    // Pembuat elemen singkat: el('tag', 'teks', {properti})
    const el = (tag, text, props = {}) => {
        const node = document.createElement(tag);
        if (text !== null) node.textContent = text;
        Object.assign(node, props);
        return node;
    };
    // Tampilkan pesan status (error = true -> merah lewat CSS)
    function say(message, error = false) { status.textContent = message; status.dataset.error = String(error); }
    // Kunci/buka semua tombol & input saat proses berjalan (cegah klik ganda).
    // Status disabled awal diingat di data-cms-was-disabled agar bisa dipulihkan.
    function setBusy(value) {
        busy = value;
        root.querySelectorAll('button,input,select,textarea').forEach(node => {
            if (value) { node.dataset.cmsWasDisabled = String(node.disabled); node.disabled = true; }
            else if (node.dataset.cmsWasDisabled !== undefined) { node.disabled = node.dataset.cmsWasDisabled === 'true'; delete node.dataset.cmsWasDisabled; }
        });
    }
    // Ambil seluruh data CMS dari server lalu gambar ulang
    async function load(message = 'Data website siap diedit.') {
        if (busy) return;
        setBusy(true); say('Memuat data...');
        try { data = await apiRequest(endpoint, {cache:'no-store'}); say(message); }
        catch (error) { data = null; say(error.message, true); }
        finally { setBusy(false); render(); }
    }
    // Tambah 1 kolom form (input / textarea) ke dalam form, lalu kembalikan elemen inputnya
    function field(form, name, value, options = {}) {
        const label = el('label', name);
        const input = el(options.multiline ? 'textarea' : 'input', null);
        if (!options.multiline) input.type = options.type || 'text';
        input.value = value ?? '';
        if (options.max) input.maxLength = options.max;
        if (options.required) input.required = true;
        if (options.type === 'number') { input.min = '1'; input.max = '100000'; input.step = '1'; }
        if (options.multiline) label.className = 'cms-wide';
        label.append(input); form.append(label); return input;
    }
    // Dropdown pemilih bagian yang diedit; onChange dipanggil saat pilihan berubah
    function selector(items, value, onChange) {
        const wrap = el('label','Bagian yang diedit',{className:'cms-selector'});
        const select = el('select',null,{'ariaLabel':'Pilih bagian yang ingin diedit'});
        items.forEach(([id,title])=>select.append(el('option',title,{value:String(id)})));
        if (items.some(([id])=>String(id)===String(value))) select.value = String(value);
        select.addEventListener('change',()=>{selected=select.value;onChange();});
        wrap.append(select);
        wrap.select = select;
        return wrap;
    }
    // Input unggah file gambar (hanya JPG/PNG/WebP)
    function fileField(form) {
        const label = el('label','Unggah gambar baru (JPG, PNG, WebP; maksimal 2 MB)');
        const input = el('input',null,{type:'file',accept:'image/jpeg,image/png,image/webp'});
        label.append(input);form.append(label);return input;
    }
    // Unggah gambar: baca file jadi base64 lalu kirim ke API (maks 2 MB)
    async function upload(file, alt = '') {
        if (!file || file.size>2097152 || file.size<1) throw new Error('Pilih gambar maksimal 2 MB.');
        const encoded = await new Promise((resolve,reject)=>{
            const reader = new FileReader(); reader.onerror=()=>reject(new Error('Gambar gagal dibaca.'));
            reader.onload=()=>resolve(String(reader.result).split(',')[1]);reader.readAsDataURL(file);
        });
        return apiRequest(endpoint,{method:'POST',body:{action:'upload',nama_file:file.name,alt_text:alt,base64:encoded}});
    }
    // Blok pilih gambar (dropdown pustaka + preview + unggah baru).
    // Mengembalikan fungsi async yang menghasilkan id_media final saat form disimpan.
    function imageEditor(form, current, allowEmpty = false) {
        const label = el('label','Gambar yang digunakan');
        const select = el('select',null,{required:!allowEmpty});
        if (allowEmpty) select.append(el('option','Belum ada gambar (gunakan gambar bawaan/placeholder)',{value:''}));
        data.media.forEach(m=>select.append(el('option',`${m.nama_file} (#${m.id_media})`,{value:String(m.id_media)})));
        select.value = current == null ? '' : String(current);
        const preview = el('img',null,{className:'cms-preview',alt:'Preview gambar'});
        function showPreview() { const m = data.media.find(m=>String(m.id_media)===select.value); preview.src = m?.url || '/images/book-placeholder.svg'; preview.alt=m?.alt_text||'Preview gambar'; }
        const box = el('div',null,{className:'cms-image-box cms-wide'});
        label.append(select);box.append(label,preview);form.append(box);select.addEventListener('change',showPreview);showPreview();
        const file = fileField(box);
        file.addEventListener('change',()=>{select.required=!allowEmpty&&!file.files.length;});
        box.append(el('p','Pilih gambar yang sudah tersedia atau unggah gambar baru. Gambar baru akan digunakan setelah perubahan disimpan.',{className:'cms-hint'}));
        return async () => file.files.length ? (await upload(file.files[0])).id : (select.value || null);
    }
    // Tambah tombol simpan ke form + proses submit: jalankan "action", lalu muat ulang data
    function saveForm(form, action, buttonLabel='Simpan perubahan') {
        const actions = el('div',null,{className:'cms-actions cms-wide'});
        actions.append(el('button',buttonLabel,{type:'submit',className:'btn-primary'}));
        form.append(actions);
        form.addEventListener('submit',async event=>{
            event.preventDefault();if(busy)return;
            setBusy(true);say('Menyimpan...');
            try { await action(); setBusy(false); await load('Perubahan berhasil disimpan. Muat ulang halaman publik untuk melihat hasil.'); }
            catch(error){say(error.message,true);setBusy(false);}
        });
    }
    // Gambar isi panel sesuai sub-tab aktif (group)
    function render() {
        tabs.forEach(t=>t.setAttribute('aria-pressed',String(t.dataset.cmsGroup===group)));
        fields.replaceChildren(); if(!data)return;
        const form = el('form',null);
        if (group==='Kontak') {
            // --- Sub-tab Kontak: pengaturan website (nama, alamat, WA, email, Instagram, Maps, dll) ---
            const values = {};
            for(const [key,label] of Object.entries(data.setting_fields)) {
                values[key]=field(form,label,data.settings[key],{multiline:key==='deskripsi_footer'||key==='maps_embed',max:key==='maps_embed'||key==='deskripsi_footer'?2000:255,required:!['email_kontak','jam_operasional','instagram','maps_embed'].includes(key)});
            }
            form.append(el('p','Nomor reservasi adalah tujuan WhatsApp setelah pengajuan. Google Maps: gunakan URL embed resmi, bukan seluruh kode iframe.',{className:'cms-hint cms-wide'}));
            saveForm(form,()=>apiRequest(endpoint,{method:'POST',body:{action:'settings',values:Object.fromEntries(Object.entries(values).map(([k,v])=>[k,v.value]))}}));
        } else if(group==='Ruangan') {
            // --- Sub-tab Ruangan: edit nama, deskripsi, kapasitas, foto ruangan ---
            if(!data.rooms.length){fields.append(el('p','Tidak ada ruangan pada database.'));return;}
            const sel=selector(data.rooms.map(r=>[r.id_tempat,`${r.nama_tempat} (${r.status})`]),selected,render);fields.append(sel);selected=sel.select.value;
            const r=data.rooms.find(r=>String(r.id_tempat)===selected);
            const nama=field(form,'Nama ruangan',r.nama_tempat,{max:100,required:true});
            const desc=field(form,'Deskripsi',r.deskripsi,{max:5000,multiline:true});
            const cap=field(form,'Kapasitas (orang)',r.kapasitas,{type:'number',required:true});
            const image=imageEditor(form,r.id_media,true);
            form.append(el('p','Nama dan kapasitas digunakan pada reservasi; perubahan nama juga tampil pada riwayat lama. Status aktif ruangan dan jadwal tidak diubah.',{className:'cms-hint cms-wide'}));
            saveForm(form,async()=>apiRequest(endpoint,{method:'POST',body:{action:'room',id_tempat:r.id_tempat,nama_tempat:nama.value,deskripsi:desc.value,kapasitas:cap.value,id_media:await image()}}));
        } else if(group==='Media') {
            // --- Sub-tab Media: unggah gambar baru + pustaka gambar (bisa dihapus bila tidak dipakai) ---
            form.className='cms-upload-form';
            const file=fileField(form);file.required=true;
            const alt=field(form,'Deskripsi gambar (opsional)','',{max:255});
            saveForm(form,()=>upload(file.files[0],alt.value),'Unggah gambar');fields.append(el('h3','Unggah gambar baru',{className:'cms-section-title'}),form,el('h3','Pustaka gambar',{className:'cms-section-title'}));
            const grid=el('div',null,{className:'cms-media-grid'});
            for(const m of data.media){
                const card=el('article',null,{className:'cms-media-card'});
                card.append(el('img',null,{src:m.url,alt:m.alt_text||m.nama_file,loading:'lazy'}),el('strong',m.nama_file),el('span',`${Math.ceil(Number(m.ukuran_file)/1024)} KB · ${m.mime_type}`));
                const used=[true,1,'1','t','true'].includes(m.dipakai);
                // Gambar bawaan / yang sedang dipakai tidak boleh dihapus
                if(m.asset_path||used)card.append(el('small',m.asset_path?'Gambar bawaan (tidak dapat dihapus)':'Sedang digunakan'));
                else {const del=el('button','Hapus gambar',{type:'button',className:'btn-secondary'});del.addEventListener('click',async()=>{
                    if(busy||!confirm('Hapus gambar ini?'))return;setBusy(true);
                    try{await apiRequest(endpoint,{method:'POST',body:{action:'delete_media',id_media:m.id_media}});setBusy(false);await load('Gambar berhasil dihapus.');}catch(error){say(error.message,true);setBusy(false);}
                });card.append(del);}
                grid.append(card);
            }
            fields.append(grid);return;
        } else {
            // --- Sub-tab halaman (Beranda/Tentang/Katalog/Karya/Reservasi/Identitas): edit blok konten ---
            // Kolom judul/subjudul/deskripsi/gambar hanya muncul jika blok tersebut memilikinya
            const blocks=data.blocks.filter(b=>b.halaman===group);
            if(!blocks.length){fields.append(el('p','Tidak ada bagian konten.'));return;}
            const sel=selector(blocks.map(b=>[b.kode_konten,b.label]),selected,render);fields.append(sel);selected=sel.select.value;
            const b=blocks.find(b=>b.kode_konten===selected);
            const title=b.has_title?field(form,'Judul',b.judul,{max:255,required:true}):null;
            const subtitle=b.has_subtitle?field(form,'Teks tambahan',b.subjudul,{max:255,required:true}):null;
            const desc=b.has_description?field(form,'Deskripsi',b.deskripsi,{max:12000,multiline:true,required:true}):null;
            const image=b.has_image?imageEditor(form,b.id_media):async()=>null;
            saveForm(form,async()=>apiRequest(endpoint,{method:'POST',body:{action:'content',kode_konten:b.kode_konten,judul:title?.value||'',subjudul:subtitle?.value||'',deskripsi:desc?.value||'',id_media:await image()}}));
        }
        fields.append(form);
    }
    // Klik sub-tab: ganti group lalu gambar ulang
    tabs.forEach(t=>t.addEventListener('click',()=>{if(!busy){group=t.dataset.cmsGroup;selected='';render();}}));
    reload.addEventListener('click',()=>load());
    // Muat data saat tab "Kelola Website" pertama kali dibuka (atau bila URL berhash #cms)
    document.querySelector('[data-tab="cms"]')?.addEventListener('click',()=>{if(!data)load();});
    if(location.hash==='#cms')load();
});
