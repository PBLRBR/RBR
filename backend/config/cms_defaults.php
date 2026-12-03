<?php
// Konten awal dari RBR (9), juga fallback jika modul belum dipasang.
return json_decode(<<<'JSON'
{
  "blocks": [
    {
      "halaman": "Beranda",
      "kode_konten": "home_hero",
      "label": "Banner utama",
      "judul": "Jelajahi Koleksi Buku & Rumah Budaya Ratna",
      "deskripsi": "Temukan buku favorit Anda dan reservasi ruang budaya di Rumah Budaya Ratna, pusat literasi dan kebudayaan di Malang.",
      "subjudul": "Rumah Ratna Indraswari Ibrahim · Kota Malang",
      "asset_path": "/images/rbrfront.jpeg"
    },
    {
      "halaman": "Beranda",
      "kode_konten": "home_profil",
      "label": "Profil singkat",
      "judul": "Rumah Budaya Ratna",
      "deskripsi": "Rumah Budaya Ratna adalah ruang publik berbasis literasi dan budaya di kawasan Diponegoro, Malang. Pengelolaannya dilakukan secara swadaya agar koleksi buku, ruang berkumpul, dan kedai kopi dapat mendukung kegiatan masyarakat.\n\nDi sini, pengunjung dapat membaca, berdiskusi, mengerjakan tugas, serta menikmati kegiatan seni seperti bedah karya, pembacaan puisi, teater, musik, dan seni tradisional. Rumah Budaya Ratna menjadi ruang yang terbuka bagi masyarakat untuk belajar, berkarya, dan berinteraksi.",
      "subjudul": "Ruang literasi dan budaya",
      "asset_path": "/images/rumah-budaya-ratna.png"
    },
    {
      "halaman": "Beranda",
      "kode_konten": "home_katalog",
      "label": "Bagian katalog",
      "judul": "Katalog Buku",
      "deskripsi": "Pilihan koleksi literasi terbaik di Rumah Budaya Ratna",
      "subjudul": "",
      "asset_path": null
    },
    {
      "halaman": "Beranda",
      "kode_konten": "home_ruangan",
      "label": "Bagian ruangan",
      "judul": "Reservasi Ruang Budaya",
      "deskripsi": "Ruangan representatif untuk kegiatan budaya, literasi, diskusi, dan kreatif Anda.",
      "subjudul": "",
      "asset_path": null
    },
    {
      "halaman": "Tentang",
      "kode_konten": "about_hero",
      "label": "Pengantar",
      "judul": "Warisan Ratna Indraswari Ibrahim, ruang hidup bagi sastra dan budaya.",
      "deskripsi": "Rumah Budaya Ratna adalah ruang budaya berbasis komunitas yang menghidupkan kembali rumah peninggalan Ratna sebagai tempat aman dan terbuka bagi generasi muda untuk membaca, bertukar gagasan, mengembangkan kreativitas, serta mengenal sastra dan kebudayaan.",
      "subjudul": "Ruang temu literasi dan kebudayaan",
      "asset_path": null
    },
    {
      "halaman": "Tentang",
      "kode_konten": "about_bio",
      "label": "Biografi Ratna",
      "judul": "Ratna Indraswari Ibrahim",
      "deskripsi": "Lahir di Malang pada 24 April 1949, Ratna adalah anak keenam dari sebelas bersaudara. Ayahnya, Saleh Ibrahim, seorang penulis dan aktivis berdarah Padang. Ratna pernah berkata bahwa lahir di keluarga itu membuatnya merasa seperti anak ikan yang bertemu dengan air. Ayahnya berpulang pada 1967, saat Ratna baru berusia 18 tahun.\n\nPolio menyerangnya pada usia 12 tahun, dan sejak itu ia menjalani hari-hari di atas kursi roda. Dari kursi roda itulah Ratna menulis ratusan cerpen yang dimuat media lokal, nasional, hingga internasional.\n\nRatna juga dikenal sebagai pejuang hak difabel. Ia menolak difabel dipandang sebagai objek untuk dikasihani, dan terus mengingatkan bahwa mereka adalah subjek dan warga negara yang setara. Ratna berpulang di Malang pada 28 Maret 2011.",
      "subjudul": "Sosok di balik layar",
      "asset_path": "/images/ratna-indraswari-ibrahim.jpg"
    },
    {
      "halaman": "Tentang",
      "kode_konten": "about_nilai",
      "label": "Pengantar nilai RBR",
      "judul": "Budaya hidup melalui kebersamaan",
      "deskripsi": "",
      "subjudul": "Yang kami rawat",
      "asset_path": null
    },
    {
      "halaman": "Tentang",
      "kode_konten": "about_nilai_1",
      "label": "Nilai 1",
      "judul": "Literasi",
      "deskripsi": "Menghubungkan pembaca dengan buku, gagasan, dan percakapan yang membuka wawasan.",
      "subjudul": "",
      "asset_path": null
    },
    {
      "halaman": "Tentang",
      "kode_konten": "about_nilai_2",
      "label": "Nilai 2",
      "judul": "Seni & budaya",
      "deskripsi": "Memberi panggung bagi ekspresi, tradisi, dan karya komunitas lokal.",
      "subjudul": "",
      "asset_path": null
    },
    {
      "halaman": "Tentang",
      "kode_konten": "about_nilai_3",
      "label": "Nilai 3",
      "judul": "Ruang bersama",
      "deskripsi": "Menyediakan tempat hangat untuk belajar, berkolaborasi, dan saling mengenal.",
      "subjudul": "",
      "asset_path": null
    },
    {
      "halaman": "Katalog",
      "kode_konten": "katalog_intro",
      "label": "Pengantar halaman",
      "judul": "Katalog Buku",
      "deskripsi": "Jelajahi buku koleksi dan buku yang tersedia untuk dibeli langsung di kasir.",
      "subjudul": "",
      "asset_path": null
    },
    {
      "halaman": "Reservasi",
      "kode_konten": "reservasi_intro",
      "label": "Pengantar halaman",
      "judul": "Jadwal & Formulir Reservasi Ruang",
      "deskripsi": "Periksa ketersediaan jadwal pada kalender sebelum mengisi form pengajuan reservasi.",
      "subjudul": "",
      "asset_path": null
    },
    {
      "halaman": "Karya",
      "kode_konten": "karya_intro",
      "label": "Pengantar arsip",
      "judul": "Menelusuri dunia dalam cerita Ratna.",
      "deskripsi": "Arsip dari Karya Ratna. Pilih karya untuk membaca isi lengkapnya.",
      "subjudul": "Arsip karya",
      "asset_path": null
    },
    {
      "halaman": "Identitas",
      "kode_konten": "logo",
      "label": "Logo halaman umum",
      "judul": "",
      "deskripsi": "",
      "subjudul": "",
      "asset_path": "/images/rbr.png"
    },
    {
      "halaman": "Identitas",
      "kode_konten": "logo_home",
      "label": "Logo beranda",
      "judul": "",
      "deskripsi": "",
      "subjudul": "",
      "asset_path": "/images/rbr-white.png"
    }
  ],
  "settings": {
    "nama_website": [
      "Nama website",
      "Rumah Budaya Ratna"
    ],
    "deskripsi_footer": [
      "Deskripsi footer",
      "Platform literasi dan reservasi ruang kebudayaan di Rumah Budaya Ratna Malang."
    ],
    "alamat": [
      "Alamat",
      "Jl. Diponegoro No. 3, Klojen, Kota Malang"
    ],
    "whatsapp_kontak": [
      "Nomor kontak umum",
      "+62 898-9955-407"
    ],
    "whatsapp_reservasi": [
      "Nomor WhatsApp reservasi",
      "6287865169799"
    ],
    "email_kontak": [
      "Email kontak (opsional)",
      ""
    ],
    "jam_operasional": [
      "Jam operasional (opsional)",
      ""
    ],
    "instagram": [
      "URL Instagram (opsional)",
      ""
    ],
    "maps_embed": [
      "URL Google Maps embed",
      "https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3375.373829808816!2d112.63107834774493!3d-7.970008297222715!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2dd6290052a77475%3A0xa948270dfe439e48!2sRumah%20Budaya%20Ratna!5e0!3m2!1sen!2sid!4v1790146759693!5m2!1sen!2sid"
    ]
  },
  "assets": [
    "/images/halaman-rumah.png",
    "/images/ratna-indraswari-ibrahim.jpg",
    "/images/rbr-white.png",
    "/images/rbr.png",
    "/images/rbrfront.jpeg",
    "/images/ruang-anno.png",
    "/images/ruang-diskusi.png",
    "/images/rumah-budaya-ratna.png"
  ]
}
JSON
, true, 512, JSON_THROW_ON_ERROR);
