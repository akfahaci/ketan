# KETAN, Sistem Informasi Ketahanan Pangan

Data petani, lahan, hasil panen, biaya, pemodalan, dan dokumentasi kegiatan. Web dan Android memakai satu server dan satu basis data.

| Folder | Isi |
| --- | --- |
| `web/` | Aplikasi web: CodeIgniter 4.7, MySQL, template Tabler (Bootstrap 5) |
| `android/` | Aplikasi Android yang membuka aplikasi web di server Anda |
| `lokal/` | Pengaturan dan berkas `.bat` untuk menjalankan KETAN di Windows |
| `basis-data.sql` | Tabel dan isi awal, untuk diimpor lewat phpMyAdmin. Dibuat dari berkas migrasi dengan `php buat-sql.php`. |

## Menjalankan di Windows dengan XAMPP

Butuh MySQL dari XAMPP dan PHP 8.2 ke atas. XAMPP boleh tetap memakai PHP 7.2, karena KETAN dijalankan terpisah dengan PHP 8.2. Situs lain di XAMPP tidak terpengaruh.

1. Di XAMPP Control Panel, nyalakan MySQL. Di phpMyAdmin, buat basis data kosong bernama `ketan`.
2. Unduh `ketan-….zip` dari halaman [Releases](https://github.com/akfahaci/ketan/releases), lalu ekstrak ke `C:\`, sehingga ada folder `C:\ketan`.
3. Klik dua kali `jalankan-ketan.bat` di folder itu. Bila Windows menampilkan peringatan, pilih More info, lalu Run anyway.
   PHP 8.2 dicari sendiri. Bila tidak ketemu, seret berkas `php.exe` milik PHP 8.2 ke jendela hitam itu lalu tekan Enter.
4. Browser membuka `http://localhost:8082`. Isi kode pemasangan `ketan-lokal`, lalu nama, email, dan kata sandi admin yang Anda buat sendiri. Tabel dibuat otomatis, atau impor sendiri `basis-data.sql` sebelumnya.

Jendela hitam harus tetap terbuka selama KETAN dipakai. Bila MySQL Anda memakai kata sandi, isi `database.default.password` di berkas `.env` dalam folder `ketan`.

### Membuka dari HP di Wi-Fi yang sama

Tutup jendela KETAN, lalu klik dua kali `jalankan-ketan-hp.bat`. Jendela hitam menampilkan alamat server untuk HP, misalnya `192.168.1.10:8082`. Ketik alamat itu di aplikasi KETAN atau di browser HP.

- Bila Windows menanyakan izin jaringan untuk PHP, centang Private networks, lalu Allow access.
- Pakai hanya di Wi-Fi rumah atau kantor sendiri, karena sambungannya tidak dienkripsi.
- Alamatnya bisa berubah saat komputer tersambung lagi ke Wi-Fi. Lihat jendela hitam bila HP tidak lagi tersambung.
- Tombol Pakai lokasi HP saya butuh HTTPS, jadi tidak muncul lewat cara ini. Ketuk peta sebagai gantinya.

Cara ini hanya untuk komputer sendiri. Untuk internet, ikuti langkah hosting di bawah.

## Memasang di hosting cPanel

Butuh PHP 8.2 ke atas (ekstensi intl, mbstring, mysqli), MySQL 8 atau MariaDB 10.4 ke atas, dan HTTPS.

1. Buat basis data dan penggunanya di menu MySQL Databases.
2. Unggah `ketan-….zip` dari halaman Releases ke `public_html` lewat File Manager, Extract, lalu pindahkan seluruh isi folder `ketan` (termasuk berkas tersembunyi `.htaccess`) ke `public_html`.
3. Salin `env-contoh.txt` menjadi `.env`, lalu isi alamat situs, basis data, dan kode pemasangan.
4. Buka alamat situs. Halaman pemasangan muncul: isi kode tadi dan data admin.
5. Hapus baris `ketan.kodePasang` dari `.env`.

Di VPS, arahkan document root ke folder `web/public`. Dari kode sumber, jalankan dulu `composer install --no-dev` di folder `web`.

## Menjalankan dari kode sumber

Jalankan `composer install` di folder `web`, lalu salin `lokal/env-lokal.txt` menjadi `web/.env` dan `lokal/jalankan-ketan.bat` ke folder `web`.

## Hak akses

| | Petani | Petugas | Admin |
| --- | --- | --- | --- |
| Melihat data | miliknya sendiri | semua | semua |
| Mencatat panen, biaya, dan kegiatan | miliknya sendiri | semua | semua |
| Mengajukan modal | miliknya sendiri | petani tanpa akun | petani tanpa akun |
| Menambah dan mengubah petani, lahan, data acuan | | ya | ya |
| Mencatat pembayaran modal | | ya | ya |
| Memutuskan dan mencairkan modal, mengisi kas dan pagu, menghapus, mengatur pengguna | | | ya |
| Peta lahan | miliknya sendiri | semua | semua |
| Laporan laba rugi | miliknya sendiri | semua | semua |
| Laporan lain | | ya | ya |

## Akun petani

Sebagai admin, buka halaman seorang petani, lalu pilih **Buat akun**. Isi email dan kata sandinya, lalu berikan keduanya kepada petani itu. Kata sandi bisa diganti petani di menu Akun saya, atau oleh admin dari halaman yang sama.

## Peta dan laporan

- **Peta lahan** hanya menampilkan lahan yang punya titik. Isi titiknya di Ubah lahan, dengan mengetuk peta atau tombol Pakai lokasi HP saya. Gambar peta diambil dari OpenStreetMap, jadi perlu internet.
- **Laporan** tersedia untuk petani, lahan, produksi, dan pemodalan. Isi `ketan.instansi` di `.env` agar nama instansi muncul di kop PDF.

- **Laba rugi** adalah nilai panen dikurangi biaya yang dicatat di menu Biaya usaha tani. Panen tanpa harga jual belum dihitung. Modal, angsuran, dan jasa pinjaman tidak termasuk. Buka untuk satu petani dari halaman petaninya, atau untuk satu kelompok dari menu Kelompok tani.

## Musim tanam

- Satu musim tanam mencatat pelaksanaan di satu lahan lewat enam tahap: perencanaan, olah tanah, tanam, perawatan, panen, pascapanen, lalu selesai. Setiap lahan hanya punya satu musim yang berjalan.
- Kegiatan, panen, dan biaya masuk ke musim menurut lahan, petani, dan tanggalnya, termasuk catatan lama. Tahap musim mengikuti kegiatan atau panen terjauh yang sudah dicatat; biaya saja tidak memajukan tahap.
- Setiap tahap punya rencana biaya dan biaya yang sudah terpakai. Biaya masuk ke tahap yang dipilih saat mencatat, atau menurut tanggalnya bila tahapnya kosong.
- Rencana berisi tanggal tanam, tanggal panen, target hasil, dan biaya, lalu dibandingkan dengan kenyataannya. Musim yang lewat dari rencana diberi tanda.
- Tombol **Susun dari catatan** membuat musim terakhir setiap lahan dari catatan yang sudah ada. Tanggalnya perkiraan, jadi periksa sesudahnya.
- Petani bisa memulai dan menyelesaikan musim di lahannya sendiri. Petani juga bisa mengisi rencana biayanya selama musim berjalan. Mengubah isian lain dilakukan petugas atau admin, menghapus hanya admin. Menghapus musim tidak menghapus catatannya.
- Dasbor menampilkan jumlah musim di setiap tahap dan lima yang paling dekat panennya.

## Kegiatan tani dan fotonya

- Foto ditambahkan langsung saat mencatat panen, biaya, atau kegiatan lain seperti tanam, penyuluhan, dan rapat. Setiap catatan memuat paling banyak 12 foto. Untuk menambah foto sesudahnya, buka catatannya lewat tanggal di daftar.
- Menu **Kegiatan tani** menampilkan kegiatan, ditambah panen dan biaya yang berfoto. Bisa disaring per kelompok tani, dan dibuka per petani atau per lahan dari halamannya.
- Anggota melihat kegiatannya sendiri dan kegiatan kelompoknya.
- Foto dikecilkan di HP atau komputer sebelum dikirim, lalu disimpan di `writable/uploads/kegiatan`.
- Tombol PDF memuat paling banyak 25 kegiatan sesuai saringan, masing-masing dengan empat foto pertama.
- Di aplikasi Android, memilih foto butuh aplikasi versi 1.1.

## Kas modal

- Semua pemodalan berasal dari satu kas, di menu **Permodalan > Kas modal**. Admin mencatat modal masuk dan modal yang ditarik kembali; petugas bisa melihatnya.
- Pencairan mengurangi saldo dan pembayaran petani menambahnya, keduanya tercatat sendiri. Modal tidak bisa dicairkan melebihi saldo.
- Pencairan dan pembayaran sebelum versi 1.8.0 tidak dibukukan ulang. Catat uang yang tersedia sekarang sebagai modal masuk.
- Nama sumber modal di pemodalan lama tetap tersimpan dan tampil.

## Pagu kelompok tani

- Admin mengisi pagu di menu **Kelompok tani**. Pagu dipakai bersama oleh anggota kelompok, dan persetujuan modal tidak bisa melebihi sisanya. Kelompok yang pagunya belum diisi tidak bisa disetujui modalnya.
- Yang terpakai adalah modal disetujui yang belum selesai, termasuk pemodalan lama. Pagu tersedia lagi sebesar pokok pinjaman yang dibayar. Bagi hasil dan hibah mengembalikan pagu setelah ditandai selesai.
- Petani tanpa kelompok tidak dibatasi pagu.

## Pengajuan dan pencairan modal

- Petani mengajukan dari akunnya sendiri. Petugas dan admin hanya bisa mengajukan untuk petani yang belum punya akun, dan tercatat atas nama petani.

- Modal diajukan dari musim tanam yang berjalan, per tahap, paling banyak sebesar rencana biaya tahap itu dikurangi yang sudah diajukan.
- Admin memutuskan jumlah yang disetujui untuk setiap tahap.
- Pencairan bertahap menurut urutan tahap. Modal sebuah tahap bisa dicairkan setelah musimnya sampai di tahap sebelumnya, misalnya modal perawatan setelah kegiatan tanam tercatat.
- Kebijakan khusus: admin bisa mencairkan semua sisanya sekaligus dengan menulis alasannya. Alasan itu tampil di halaman pemodalan.
- Sisa yang tidak jadi cair bisa dibatalkan admin, lalu tahapnya bisa diajukan lagi.
- Pemodalan lama yang tidak terkait musim tanam tetap berjalan seperti sebelumnya.

## Cara hitung modal

- Pinjaman: kewajiban = jumlah yang sudah cair + jasa. Jatuh tempo dihitung dari pencairan pertama. Persen jasa berlaku untuk seluruh jangka waktu, bukan per tahun. Status menjadi Lunas saat kewajiban terbayar penuh dan tidak ada tahap yang belum cair.
- Bagi hasil: pembayaran dicatat, lalu admin menandai selesai, karena jumlahnya bergantung pada panen.
- Hibah: tidak ada pembayaran.
- KETAN hanya mencatat. Uang tidak berpindah lewat aplikasi ini.

## Aplikasi Android

    KETAN_ALAMAT=https://ketan.desa.id bash android/build.sh

Kunci penanda tangan APK (`ketan.keystore`) tidak disimpan di repositori ini. Simpan sendiri di tempat aman, karena pembaruan APK harus memakai kunci yang sama.
Tanpa `KETAN_ALAMAT`, aplikasi menanyakan alamat server saat pertama dibuka. Aplikasi perlu internet.
Kunci lain dipilih lewat `KETAN_KEYSTORE` dan `KETAN_SANDI`.
Google Play meminta berkas AAB dan target Android terbaru, jadi rilis ke sana perlu dibangun dengan Android Studio.

## Menguji

Buat basis data kosong bernama `ketan_uji` sesuai `web/phpunit.dist.xml`, lalu `composer test` di folder `web`.

## Merawat

- Cadangkan basis data setiap hari dari panel hosting. NIK dan nomor HP adalah data pribadi, jadi simpan cadangannya di tempat aman. Cadangkan juga folder `writable/uploads`, karena foto kegiatan tidak ikut di basis data.
- Pembaruan aplikasi: buka menu **Sistem > Pembaruan aplikasi** sebagai admin. Berkas `.env` dan folder `writable` tidak diubah. Versi sebelumnya disimpan di `writable/pembaruan/cadangan`.
- Bila tidak bisa lewat menu, ekstrak paket rilis menimpa folder lama, lalu buka `/pembaruan/selesai` sebagai admin.

## Menerbitkan versi baru

1. Naikkan `VERSI` di `web/app/Config/Versi.php` dan tulis perubahannya di `CATATAN-RILIS.md`.
2. Kirim ke cabang `main`. GitHub menjalankan uji, membuat paket, lalu menerbitkannya di Releases.
3. Menu Pembaruan aplikasi di setiap pemasangan akan menemukannya.
