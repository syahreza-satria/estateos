---
version: alpha
name: EstateOS
description: Sistem desain EstateOS, PMS internal hotel dan guesthouse. Meja depan sebagai papan kamar, reservasi sebagai catatan tempel berwarna. Kanvas putih di atas latar abu sejuk, tombol pil hitam, kuning untuk merek dan hal yang butuh perhatian.

colors:
    ink: '#1c1c1e'
    charcoal: '#2c2c34'
    ink-soft: '#4a4f5e'
    ink-faint: '#656978'
    canvas: '#ffffff'
    surface: '#f7f8fa'
    line-soft: '#eef0f3'
    line: '#e0e2e8'
    line-strong: '#c7cad5'
    brand: '#ffd02f'
    action: '#3552e6'
    action-deep: '#2a41b6'
    danger: '#a8201a'
    lemon: '#ffe98a'
    lemon-soft: '#fff4c4'
    lemon-ink: '#594a0c'
    peri: '#d5dcff'
    peri-ink: '#1b2a80'
    teal: '#a8efe6'
    teal-ink: '#07443f'
    coral: '#ffd0d0'
    coral-ink: '#6b0505'
    mist: '#e6e8ee'
    mist-ink: '#3b3f4c'
    mint: '#d3f4e5'
    mint-ink: '#075238'

typography:
    page-title:
        fontFamily: Onest
        fontSize: 28px
        fontWeight: 500
        lineHeight: 1.2
        letterSpacing: -0.02em
    figure:
        fontFamily: Onest
        fontSize: 24px
        fontWeight: 500
        lineHeight: 1.3
        letterSpacing: -0.02em
    section-title:
        fontFamily: Onest
        fontSize: 16px
        fontWeight: 600
        lineHeight: 1.5
    body:
        fontFamily: Onest
        fontSize: 14px
        fontWeight: 400
        lineHeight: 1.45
    label:
        fontFamily: Onest
        fontSize: 14px
        fontWeight: 500
        lineHeight: 1.45
    caption:
        fontFamily: Onest
        fontSize: 12px
        fontWeight: 600
        lineHeight: 1.35

rounded:
    note: 5px
    control: 8px
    notice: 12px
    panel: 16px
    sheet: 24px
    full: 9999px

spacing:
    xxs: 4px
    xs: 8px
    sm: 12px
    md: 16px
    lg: 20px
    xl: 32px

components:
    button-primary:
        backgroundColor: '{colors.ink}'
        textColor: '{colors.canvas}'
        typography: '{typography.label}'
        rounded: '{rounded.full}'
        height: 40px
        padding: '0 20px'
    button-secondary:
        backgroundColor: '{colors.canvas}'
        textColor: '{colors.ink}'
        rounded: '{rounded.full}'
        height: 40px
    button-danger:
        backgroundColor: 'transparent'
        textColor: '{colors.danger}'
        rounded: '{rounded.full}'
    text-input:
        backgroundColor: '{colors.canvas}'
        textColor: '{colors.ink}'
        rounded: '{rounded.control}'
        height: 40px
    panel:
        backgroundColor: '{colors.canvas}'
        rounded: '{rounded.panel}'
    notice:
        backgroundColor: '{colors.lemon-soft}'
        textColor: '{colors.lemon-ink}'
        rounded: '{rounded.notice}'
    note-tentative:
        backgroundColor: '{colors.lemon}'
        textColor: '{colors.lemon-ink}'
        rounded: '{rounded.note}'
    note-confirmed:
        backgroundColor: '{colors.peri}'
        textColor: '{colors.peri-ink}'
        rounded: '{rounded.note}'
    note-in-house:
        backgroundColor: '{colors.teal}'
        textColor: '{colors.teal-ink}'
        rounded: '{rounded.note}'
    note-checked-out:
        backgroundColor: '{colors.mist}'
        textColor: '{colors.mist-ink}'
        rounded: '{rounded.note}'
    nav-item-active:
        backgroundColor: '{colors.ink}'
        textColor: '{colors.canvas}'
        rounded: '{rounded.full}'
---

## Overview

EstateOS adalah alat kerja, bukan halaman pemasaran. Resepsionis memakainya di komputer meja depan; owner memantau dari HP. Bahasa visualnya diadaptasi dari ruang kerja papan tulis (kanvas putih, tombol pil hitam, pastel catatan tempel). Nama dan logo milik pihak lain tidak dipakai.

Satu gagasan yang membedakan: **papan kamar**. Setiap reservasi di kalender adalah catatan tempel, dan warna catatan itu sama dengan warna statusnya di seluruh aplikasi.

## Colors

- **Ink** untuk teks utama, tombol utama, dan menu aktif.
- **Ink soft / faint** untuk teks sekunder dan keterangan. Jangan lebih pucat dari `ink-faint`.
- **Surface** adalah latar halaman; **canvas** untuk panel, sidebar, dan form.
- **Brand** (kuning) hanya untuk tanda merek dan seleksi teks.
- **Action** (biru) untuk tautan, fokus, dan bilah data.
- **Danger** untuk tindakan yang membatalkan (void, batal, hapus) dan pesan error.

### Status

Warna status selalu berpasangan (latar + teks) dan selalu disertai tulisan.

| Status        | Pasangan          | Catatan                        |
| ------------- | ----------------- | ------------------------------ |
| Tentatif      | lemon + lemon-ink | garis putus-putus, belum pasti |
| Terkonfirmasi | peri + peri-ink   |                                |
| Menginap      | teal + teal-ink   |                                |
| Check-out     | mist + mist-ink   |                                |
| Batal/no-show | coral + coral-ink |                                |
| Perbaikan     | arsir mist        | kamar tidak bisa dipesan       |

`mint` dipakai untuk keberhasilan dan keadaan terbuka (shift, aktif). `lemon-soft` untuk hal yang menunggu tindakan.

## Typography

Satu keluarga: **Onest** (400, 500, 600), pengganti gratis untuk huruf geometris yang agak membulat. Angka selalu tabular. Judul halaman 24px di HP dan 28px di desktop. Input 16px di HP agar tidak memicu zoom, 14px di desktop.

## Layout

- **Desktop (≥1024px):** sidebar tetap 240px berisi merek, pemilih properti, aksi cepat ("Booking baru", "Cari tamu"), menu berkelompok (Meja depan, Keuangan, Pantauan, Pengaturan; owner melihat Pantauan lebih dulu), ringkasan hari ini (shift dan kas laci, check-in/out yang belum, kamar kosong), dan akun. Bagian menu dan ringkasan bisa digulir.
- **HP dan tablet:** bilah atas (merek, properti, akun) dan navigasi bawah dengan empat menu utama plus "Lainnya", yang juga memuat "Booking baru".
- **Status kamar:** catatan tempel per kamar dikelompokkan per lantai, memakai warna status yang sama dengan kalender.
- **Kalender** punya tiga rentang: "Hari ini" (daftar per kamar, dua kolom di layar lebar), "Minggu ini" (Senin–Minggu), dan "Bulan ini" (tampilan awal). Panah berpindah satu hari, minggu, atau bulan; memilih tab kembali ke periode sekarang.
- Konten maksimal 78rem; kalender memakai lebar penuh.
- **Reservasi:** kolom kerja (kamar, folio, pembayaran) dan kolom kanan 22rem (tagihan + form bayar, identitas, detail) mulai 1280px.
- **Kas:** catatan transaksi di kiri, ringkasan laci dan tutup shift di kanan.
- **Beranda:** satu matriks perbandingan antar properti; di HP menjadi daftar per properti.
- Daftar dan tabel berada dalam satu panel. Jangan membuat tumpukan kartu terpisah untuk baris data di desktop.

## Elevation & Depth

Datar. Panel hanya bergaris `line`. Bayangan hanya untuk catatan tempel (`shadow-note`) dan lapisan yang melayang: menu, kotak petunjuk, panel booking (`shadow-pop`).

## Shapes

Pil untuk semua tombol, menu aktif, tab filter, dan badge. 8px untuk input. 16px untuk panel. 5px untuk catatan tempel, sengaja lebih kotak. Catatan nomor kamar boleh miring sedikit (-2°).

## Components

Komponen bersama ada di `resources/js/components/ui.tsx`: `Button`, `LinkButton`, `buttonClass`, `textLink`, `Field`, `Input`, `Select`, `Textarea`, `Checkbox`, `Card`, `Panel`, `Empty`, `Notice`, `Badge`, `PageHeader`, `table`. Warna status ada di `resources/js/lib/reservation.ts`, token di `resources/css/app.css`, ikon dari `lucide-react`.

- **Satu tombol utama per bagian.** Tindakan lain memakai `secondary`; tindakan yang membatalkan memakai `danger`.
- **Panel booking** (`components/booking-sheet.tsx`) muncul dari kanan di desktop dan dari bawah di HP, agar halaman di belakangnya tetap terlihat. `Esc` menutupnya. Dibuka dari kalender, kamar dan tanggal sudah terisi; dibuka lewat "Booking baru", kamar dipilih dari yang kosong pada tanggal itu.
- **Keadaan kosong** memakai `Empty` dan menjelaskan apa yang belum ada.
- **Dialog dan notifikasi** memakai SweetAlert2, hanya lewat `resources/js/lib/dialog.ts`: `confirmAction` untuk konfirmasi, `askVoidReason` untuk alasan void. Pesan server tampil otomatis: berhasil sebagai toast di kanan atas, gagal sebagai dialog yang harus ditutup. Jangan memakai `window.confirm`, `prompt`, atau `alert`. Kesalahan isian tetap di bawah kolomnya.

## Motion

Halus saja: resepsionis memakai aplikasi ini seharian. Semua gerak memakai GSAP lewat `resources/js/lib/motion.ts`, tidak pernah menahan klik atau ketikan, dan mati total bila `prefers-reduced-motion`.

- **Transisi:** isi halaman muncul 250ms; menu dan bagian yang dibuka 180ms; panel booking masuk 250ms dan keluar 180ms.
- **Angka berjalan** (`CountUp`, 600ms): angka utama Beranda, ringkasan tagihan, dan kas seharusnya di laci. Bukan di tabel atau daftar.
- **Perayaan** (`celebrate`, sekitar 1 detik): hanya saat check-in berhasil, tagihan lunas, dan shift ditutup tanpa selisih.
- Catatan tempel terangkat saat disorot (CSS).
- Setelah animasi, bersihkan `transform`; bila tertinggal, elemen `fixed` di dalamnya salah posisi.

## Do's and Don'ts

- Pakai token, jangan warna Tailwind bawaan (`stone-*`, `emerald-*`).
- Jangan memakai warna status untuk hiasan.
- Jangan menyampaikan status hanya lewat warna.
- Uang selalu lewat `rupiah()`, tanpa desimal, tidak terpotong baris.
- Di HP, tombol dan input utama setinggi 44px; tombol kecil (`sm`) dan tautan di dalam baris minimal 36px.
- Mode gelap belum ada.
