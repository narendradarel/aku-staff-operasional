# Alur proses bisnis AKU StaffOps

AKU StaffOps membantu admin menyusun jadwal Cleaning Service berdasarkan kebutuhan tiap lokasi dan shift serta ketersediaan harian staf. Empat peran dalam modul membagi tanggung jawab pengembangan. Hak akses aplikasi terdiri dari admin dan staf.

| Urutan | Pengguna | Proses | Hasil |
| --- | --- | --- | --- |
| 1 | Admin | Mengelola data staf, lokasi kerja, dan definisi shift. | Data aktif menjadi masukan penjadwalan. |
| 2 | Admin | Menetapkan jumlah personel per lokasi dan shift serta mencatat ketersediaan staf pada tanggal yang dipilih. | Generator memakai kebutuhan dan staf yang tercatat tersedia. |
| 3 | Admin | Membuat batch untuk rentang tanggal. Admin dapat meninjau penugasan draft, melihat kekurangan personel setelah generate, dan mengganti staf. | Penugasan siap ditinjau sebelum dipublikasikan. |
| 4 | Admin | Mempublikasikan batch yang sudah memiliki penugasan. | Batch dan penugasannya berstatus `published`. |
| 5 | Staf | Masuk ke **Jadwal Saya** dan memilih rentang tanggal. | Staf melihat penugasan terpublikasi miliknya, waktu shift, lokasi, dan total jam terjadwal. |
| 6 | Admin | Membuka **Laporan** dan menyesuaikan filter. | Laporan menampilkan rekap per lokasi dan staf beserta total shift dan jam terjadwal. |
| 7 | Admin | Membuka halaman cetak laporan dan menggunakan dialog cetak browser. | Dokumen memuat seluruh hasil filter, termasuk staf pada halaman rekap berikutnya. |

## Portal dan laporan Peran 4

- `/staff-portal` memakai profil staf yang terhubung melalui `users.staff_id`. Filter mencakup tanggal awal dan akhir. Jadwal draft belum tampil di portal.
- `/reports` memakai filter periode, lokasi, dan status penugasan. Status awalnya `published`. Pencarian nama atau kode staf ikut menentukan total dan rekap. Tabel rekap staf menampilkan hingga 10 staf per halaman.
- `/reports/print` menerapkan filter laporan yang sama dan memungkinkan admin mencetak atau menyimpan sebagai PDF dari browser.
- Jam kerja dihitung dari waktu mulai dan selesai pada definisi shift. Shift 23.00–07.00 dihitung sebagai 8 jam pada tanggal mulai penugasan.

Cara memverifikasi alur ini tersedia di [Skenario uji Peran 4](SKENARIO_UJI.md).
