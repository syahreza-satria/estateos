# Operasional EstateOS

Panduan memasang EstateOS di server dan menjaga datanya.

## Pemasangan produksi

Kebutuhan: PHP 8.4.1+, Composer, Node 22+, MySQL 8, termasuk `mysqldump`.

Isi `.env`:

| Variabel                  | Nilai                                                                          |
| ------------------------- | ------------------------------------------------------------------------------ |
| `APP_ENV`                 | `production`                                                                   |
| `APP_DEBUG`               | `false`                                                                        |
| `APP_URL`                 | alamat yang dipakai staf, lengkap dengan `https://`                            |
| `SESSION_SECURE_COOKIE`   | `true` (wajib HTTPS)                                                           |
| `DB_*`                    | koneksi MySQL                                                                  |
| `MAIL_*`                  | akun SMTP. Tanpa ini email reset password dan peringatan backup tidak terkirim |
| `BACKUP_PATH`             | folder backup, sebaiknya di drive lain                                         |
| `BACKUP_ARCHIVE_PASSWORD` | kata sandi arsip backup                                                        |
| `BACKUP_NOTIFY_EMAIL`     | penerima peringatan bila backup gagal                                          |
| `MYSQL_DUMP_PATH`         | folder berisi `mysqldump`, kosongkan bila sudah ada di PATH                    |

Lalu:

```
composer install --no-dev --optimize-autoloader
php artisan key:generate        # hanya sekali, saat pemasangan pertama
php artisan migrate --force
php artisan db:seed --force     # di produksi hanya membuat peran
npm ci
npm run build
php artisan optimize
```

Buat akun owner pertama dengan `php artisan tinker`:

```php
App\Models\User::create(['name' => 'Nama Owner', 'email' => 'owner@contoh.com', 'password' => 'ganti-dengan-sandi-kuat'])->assignRole('owner');
```

## Simpan APP_KEY terpisah

Nomor identitas tamu dienkripsi dengan `APP_KEY` di `.env`. Backup **tidak** berisi `.env`. Simpan salinan `APP_KEY` dan `BACKUP_ARCHIVE_PASSWORD` di tempat lain, misalnya pengelola kata sandi. Tanpa `APP_KEY` yang sama, nomor identitas tidak bisa dibaca lagi.

## Jadwal backup

Backup berisi database dan bukti pembayaran.

| Jam (WIB) | Tugas                                                       |
| --------- | ----------------------------------------------------------- |
| 01:30     | hapus backup lama sesuai masa simpan                        |
| 02:00     | buat backup baru                                            |
| 08:00     | periksa umur dan ukuran backup, kirim email bila bermasalah |

Jadwal hanya berjalan bila server menjalankan perintah ini **setiap menit**:

```
php artisan schedule:run
```

- Linux (cron): `* * * * * cd /var/www/estateos && php artisan schedule:run >> /dev/null 2>&1`
- Windows: Task Scheduler, program `php.exe`, argumen `artisan schedule:run`, "Start in" folder proyek, diulang tiap 1 menit.

Server harus menyala pada jam backup.

Cek manual:

```
php artisan backup:run
php artisan backup:list
```

Folder backup di disk server yang sama tidak melindungi dari kerusakan disk atau pencurian. Salin isinya secara berkala ke tempat lain, atau arahkan `BACKUP_PATH` ke folder yang tersinkron.

## Memulihkan dari backup

Uji langkah ini di komputer lain sebelum benar-benar dibutuhkan.

1. Ekstrak arsip `.zip` terbaru. Arsip bersandi memakai AES, buka dengan 7-Zip.
2. Buat database kosong, lalu impor: `mysql -u USER -p estateos < db-dumps/mysql-estateos.sql`
3. Salin folder `private` dari arsip ke `storage/app/private`.
4. Pasang `APP_KEY` lama di `.env`.
5. `php artisan migrate --force`, lalu login dan periksa satu reservasi beserta bukti pembayarannya.

## Log audit

Menu **Audit** (owner) menampilkan perubahan reservasi, folio, pembayaran, harga dan pajak, serta shift dan kas. Catatan tidak dihapus otomatis. Jangan jalankan `activitylog:clean`.
