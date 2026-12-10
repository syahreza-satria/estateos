# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

- **Resepsionis**: bekerja terutama di komputer/laptop di meja depan satu atau beberapa properti. Membuat reservasi, check-in/out, folio, pembayaran, buka/tutup shift kas, sering sambil melayani tamu.
- **Owner**: memantau semua properti, sering dari HP. Melihat ringkasan dan laporan, menyetujui void, diskon besar, dan check-out belum lunas, mengelola master data dan user.

## Product Purpose

PMS internal untuk tiga properti hotel/guesthouse (30–50 kamar per properti), bukan SaaS. Menggantikan pencatatan manual. Berhasil bila laporan pendapatan per properti otomatis, owner bisa memantau dari HP, dan setiap pembayaran terikat ke shift kasir tanpa ada transaksi yang bisa dihapus.

## Operating Context

Kalender kamar × tanggal adalah papan kerja harian. Daftar check-in/out hari ini, folio per reservasi, dan shift kas mengikuti alur meja depan. Properti baru ditambah lewat data, tanpa ubah kode.

## Capabilities and Constraints

- Antarmuka berbahasa Indonesia, zona waktu Asia/Jakarta, uang dalam Rupiah tanpa desimal.
- Laravel 13, Inertia 3, React 19, Tailwind 4.
- Status reservasi: tentatif, terkonfirmasi, menginap, check-out, batal, no-show.
- Kalender 50 kamar × 31 hari harus tampil di bawah 2 detik.
- Resepsionis hanya melihat properti yang ditugaskan; nomor identitas lengkap hanya untuk owner.
- Di luar cakupan: housekeeping, tarif musiman, booking engine, OTA, POS restoran, akuntansi, multi-tenant, aplikasi native.

## Brand Commitments

- Nama: EstateOS.
- Referensi visual yang dipilih pemilik: `DESIGN.md` (diturunkan dari bahasa visual Miro, tanpa memakai nama atau logo Miro).

## Product Principles

- Status dan uang harus terbaca sekilas.
- Tindakan berisiko selalu menyebut akibatnya dan, bila perlu, meminta alasan.
- Tidak ada yang hilang diam-diam: void terlihat, perubahan tercatat.
