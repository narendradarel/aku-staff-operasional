# AKU StaffOps

AKU StaffOps adalah aplikasi penjadwalan shift petugas Cleaning Service untuk PT Artha Kembar Utama. Admin memasukkan kebutuhan personel per lokasi dan shift serta ketersediaan staf per tanggal. Aplikasi menyusun draf penugasan yang dapat diperiksa admin sebelum muncul di portal staf.

## Hak akses

| Pengguna | Fitur |
| --- | --- |
| Admin | Melihat ringkasan hari ini, mengelola data staf dan akun, lokasi kerja, jam shift, kebutuhan personel, ketersediaan harian, penugasan, dan laporan. |
| Staf | Membuka **Jadwal Saya** untuk melihat jadwal terpublikasi miliknya, lokasi, jam shift, catatan penugasan, dan total jam terjadwal. |

Admin membuat akun staf melalui **Data Staf**. Pencatatan ketersediaan juga dilakukan oleh admin.

## Alur kerja

1. **Siapkan data master.** Tambahkan staf melalui **Data Staf**, masukkan lokasi melalui **Lokasi Kerja**, dan atur waktu mulai serta selesai di **Jam Shift**.
2. **Tentukan kebutuhan personel.** Pada **Kebutuhan Staf**, isi jumlah petugas untuk setiap kombinasi lokasi dan shift. Nilai 0 berarti kombinasi tersebut tidak memerlukan penugasan baru.
3. **Catat ketersediaan harian.** Pada **Ketersediaan**, pilih tanggal, isi status staf, lalu simpan. Status **Tersedia** berlaku untuk satu tanggal. Ulangi pencatatan pada setiap hari yang ingin dijadwalkan. Label **Sudah Terjadwal** menandai bahwa ada shift yang berjalan pada tanggal tersebut. Status ketersediaannya tetap bisa diedit.
4. **Buat periode jadwal.** Pada **Buat Jadwal**, isi nama periode, tanggal mulai, dan tanggal selesai. Kedua tanggal termasuk dalam periode. Generator membuat draf dari data aktif dan memprioritaskan staf tersedia dengan penugasan lebih sedikit dalam periode itu.
5. **Tinjau draf.** Pilih periode dari daftar dan periksa kekurangan personel. Pakai **Tugaskan Staf** untuk mengisi posisi yang kosong atau **Ganti Staf** untuk memperbarui penugasan. **Susun Ulang** mengganti seluruh isi draf, termasuk penugasan manual, dengan hasil penyusunan otomatis terbaru.
6. **Publikasikan.** Klik **Publikasikan Jadwal** setelah memeriksa draf. Sistem mensyaratkan minimal satu penugasan dan tetap menampilkan posisi yang belum terisi. Staf kemudian dapat masuk dan memilih periode tanggal di **Jadwal Saya**.
7. **Rekap dan cetak.** Gunakan **Cetak Jadwal Harian** untuk mencetak penugasan menurut tanggal mulai shift. Menu **Laporan** menyediakan filter tanggal, lokasi, status, dan pencarian staf. Rekap berisi jumlah shift dan total jam terjadwal per staf dan per lokasi, dengan opsi cetak dan unduh PDF.

## Aturan bentrok dan contoh 30–31 Desember

Sistem memeriksa irisan jam shift dengan penugasan draf dan terpublikasi di semua periode. Tanggal penugasan menunjukkan tanggal mulai shift. Jika jam selesai lebih awal daripada jam mulai, shift berakhir pada hari berikutnya.

| Penugasan lama | Shift yang diusulkan | Hasil jika staf aktif, tersedia, dan ada posisi kosong |
| --- | --- | --- |
| 30 Desember pukul 15.00–23.59 | 31 Desember pukul 07.00–15.00 | Bisa ditugaskan. |
| 30 Desember pukul 23.00 sampai 31 Desember pukul 07.00 | 31 Desember pukul 05.00–09.00 | Ditolak karena jamnya bertabrakan. |
| 30 Desember pukul 23.00 sampai 31 Desember pukul 07.00 | 31 Desember mulai pukul 07.00 | Bisa ditugaskan karena kedua shift hanya bertemu di batas waktu. |

Jika staf yang selesai pukul 23.59 pada 30 Desember tidak muncul sebagai calon untuk 31 Desember, periksa status **Tersedia** khusus tanggal 31, status aktif staf, sisa kebutuhan shift, dan apakah ada penugasan lain yang bentrok. Status izin atau berhalangan yang dicatat setelah penjadwalan perlu ditindaklanjuti dengan mengganti petugas pada jadwal terkait.

### Mengubah jam shift

Di **Jam Shift → Ubah**, admin bisa menyimpan jam baru selama shift belum digunakan pada jadwal terpublikasi. Jika sudah ada draf, jam baru berlaku pada seluruh draf yang memakai shift tersebut. Sistem menolak perubahan jika jam baru menimbulkan bentrok. Untuk mengubah jam bagi periode berikutnya setelah jadwal terpublikasi, gunakan **Tambah Shift** dengan nama berbeda dan atur kebutuhannya di **Kebutuhan Staf**. Nonaktifkan shift lama jika sudah tidak diperlukan untuk penugasan baru.

## Menjalankan demo lokal

Aplikasi menggunakan Laravel 13, PHP 8.3 atau lebih baru, Composer, dan Blade. Demo berikut memakai SQLite dengan ekstensi PHP `pdo_sqlite`. Jalankan dari folder proyek pada salinan lokal dengan database demo baru.

```bash
composer install
php -r "file_exists('.env') || copy('.env.example', '.env');"
php -r "file_exists('database/database.sqlite') || touch('database/database.sqlite');"
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Gunakan `DB_CONNECTION=sqlite` pada `.env` untuk langkah di atas. Untuk antarmuka Bahasa Indonesia dan batas tanggal WIB, gunakan `APP_LOCALE=id`, `APP_FALLBACK_LOCALE=id`, dan `APP_TIMEZONE=Asia/Jakarta` seperti pada `.env.example`. Halaman utama memakai aset yang tersedia di folder `public`.

Buka [halaman login lokal](http://127.0.0.1:8000/login). Akun berikut dibuat oleh seeder untuk demo lokal.

| Peran | Email demo | Kata sandi demo |
| --- | --- | --- |
| Admin | `admin@example.com` | `admin123` |
| Staf (Andi Saputra) | `staff@example.test` | `DemoStaff123!` |

Untuk demonstrasi singkat, masuk sebagai admin dan buat periode satu hari dengan tanggal hari ini. Seeder sudah menyiapkan lokasi, shift, kebutuhan, dan ketersediaan hari ini. Pastikan Andi Saputra mendapat penugasan, publikasikan jadwal, lalu masuk sebagai Andi untuk melihat **Jadwal Saya**. Terakhir, buka **Laporan** dari akun admin untuk melihat rekap penugasan yang sama.

## Pengujian

```bash
php artisan test
```

Pengujian otomatis memakai SQLite dalam memori dan mencakup hak akses, pembuatan akun staf, penjadwalan otomatis dan manual, bentrok lintas tengah malam, publikasi, portal staf, dan laporan. Lihat [alur proses bisnis](docs/ALUR_PROSES_BISNIS.md) dan [skenario uji](docs/SKENARIO_UJI.md) untuk rincian tambahan.
