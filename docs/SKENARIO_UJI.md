# Skenario uji Peran 4

## Pengujian otomatis

Jalankan `php artisan test` dari direktori proyek. Suite memakai SQLite dalam memori dan membuat data uji sendiri.

| Skenario | Hasil yang diharapkan |
| --- | --- |
| Pengunjung membuka halaman awal. | Halaman awal mengarah ke dashboard, lalu pengunjung diminta login. |
| Staf dan admin masing-masing login melalui formulir. | Staf masuk ke Jadwal Saya. Admin masuk ke Dashboard. Staf mendapat 403 ketika membuka laporan atau cetaknya dan admin mendapat 403 ketika membuka portal staf. |
| Admin menetapkan kebutuhan, mengisi ketersediaan, membuat batch, lalu mempublikasikannya. | Staf berhalangan dilewati. Portal staf kosong selama jadwal masih draft dan hanya memuat penugasan pemilik akun setelah dipublikasikan. |
| Admin membuat jadwal yang beririsan dengan shift malam dari hari sebelumnya. | Slot yang bentrok tidak terisi, kekurangan personel dilaporkan, dan penugasan yang tidak bentrok tetap dibuat. |
| Admin memfilter tanggal, lokasi, dan nama atau kode staf. | Laporan dan halaman cetak mengikuti filter serta menampilkan total penugasan dan jam terjadwal yang sesuai. |
| Admin membuka rekap dari 12 staf yang terjadwal. | Halaman pertama memuat 10 staf dan halaman kedua 2 staf. Total tetap mencakup seluruh hasil filter. Halaman cetak memuat semua 12 staf. |
| Sistem menghitung durasi shift. | Shift 07.00–15.00 dan 23.00–07.00 masing-masing bernilai 8 jam. Shift 08.00–12.30 bernilai 4,5 jam. |

Hasil suite Peran 4 beserta tes dasar aplikasi pada 4 Desember 2026 adalah **6 tes lulus dengan 99 assertion**.

## Validasi di browser

Gunakan database uji MySQL atau MariaDB yang sudah dimigrasi dan diisi data dummy melalui seeder proyek. Gunakan akun yang sesuai dengan `DatabaseSeeder.php`. Siapkan satu tanggal dengan kebutuhan dan ketersediaan staf, lalu buat batch draft untuk tanggal tersebut.

| Skenario | Langkah | Bukti yang diperiksa |
| --- | --- | --- |
| Portal sebelum dan sesudah publish | Buka **Jadwal Saya** sebagai staf untuk tanggal batch. Publikasikan batch sebagai admin lalu buka lagi portal sebagai staf. | Draft tidak tampil. Setelah publish, tabel memuat jadwal pribadi dan akumulasi jam sesuai shift. |
| Hak akses laporan | Saat login sebagai staf, akses `/reports` dan `/reports/print`. | Kedua alamat mengembalikan 403. |
| Laporan terfilter | Sebagai admin, pilih periode, lokasi, dan cari salah satu staf berdasarkan kode atau nama. | Rekap per lokasi dan staf mengikuti filter. Total jam sesuai dengan shift yang ditampilkan. |
| Cetak laporan | Dari hasil filter, buka **Cetak Laporan** lalu periksa pratinjau cetak atau simpan sebagai PDF. | Nama staf dan lokasi sesuai hasil filter. Sidebar dan tombol cetak tidak ikut tercetak. |

Validasi pada 4 Desember 2026 menggunakan Chrome headless dan MariaDB 10.4.32 dengan database sementara dan data dummy. Login kedua peran, akses laporan yang ditolak untuk staf, perubahan isi portal setelah publikasi, filter tanggal/lokasi/kode staf, dan ekspor PDF berhasil diperiksa. Mode cetak menyembunyikan tombol cetak dan halaman cetak tidak memiliki sidebar.
