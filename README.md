# ArunaStay – Sistem Manajemen Hotel dan Reservasi Kamar

## 1. Deskripsi Aplikasi

**ArunaStay** merupakan aplikasi berbasis web untuk manajemen hotel dan reservasi kamar. Aplikasi ini dikembangkan sebagai proyek akhir mata kuliah Pemrograman Berbasis Web Lanjut (PBWL). Sistem mengintegrasikan katalog kamar, pencarian ketersediaan, reservasi online, pembayaran, operasional resepsionis, pengelolaan data hotel, dan pelaporan admin.

ArunaStay mengusung konsep penginapan bernuansa alam dengan perpaduan kenyamanan hotel dan suasana homestay mewah. Pengunjung dapat melihat pilihan tipe kamar, informasi fasilitas, harga, dan ketersediaan kamar sebelum melakukan pemesanan.

Aplikasi memiliki tiga peran pengguna:
- **Tamu**, untuk melihat katalog, mencari kamar, melakukan reservasi, melihat riwayat reservasi, dan mengunggah bukti pembayaran.
- **Resepsionis**, untuk mengelola reservasi, memproses reservasi walk-in, memeriksa pembayaran, serta menangani check-in, check-out, dan status operasional kamar.
- **Admin**, untuk mengelola tipe kamar, tarif, inventaris kamar, akun staf, serta melihat dan mengekspor laporan.

### Fitur Utama

1. **Katalog kamar**
   - Menampilkan daftar tipe kamar, foto, deskripsi, fasilitas, kapasitas, luas, dan harga.
   - Menampilkan detail setiap tipe kamar.

2. **Kalender dan ketersediaan**
   - Memilih tanggal check-in dan check-out.
   - Melihat ketersediaan kamar berdasarkan tanggal.
   - Menampilkan pilihan kamar yang dapat dipesan.

3. **Reservasi online**
   - Registrasi dan login akun tamu.
   - Memilih kamar dan melihat ringkasan biaya.
   - Mengisi data tamu dan membuat reservasi.
   - Melihat detail serta riwayat reservasi.
   - Mengunggah bukti pembayaran dan mencetak bukti reservasi.
   - Membatalkan reservasi sendiri sesuai ketentuan sistem.

4. **Pembayaran**
   - Mendukung pembayaran transfer dengan unggah bukti pembayaran.
   - Resepsionis memeriksa dan memvalidasi bukti transfer.
   - Mendukung pencatatan pembayaran tunai untuk reservasi walk-in.

5. **Operasional hotel**
   - Pengelolaan reservasi dan reservasi walk-in.
   - Proses check-in dan check-out.
   - Pembaruan status operasional kamar, termasuk setelah kamar selesai dibersihkan.

6. **Administrasi dan laporan**
   - Pengelolaan tipe kamar, tarif, dan inventaris kamar.
   - Pengelolaan akun staf.
   - Dashboard dan laporan berdasarkan periode.
   - Ekspor laporan ke PDF.



## 2. Petunjuk Mengakses Aplikasi dan Melihat Source Code

ArunaStay telah di-deploy dan dapat digunakan langsung melalui browser. Source code juga tersedia di repository GitHub proyek.

### A. Mengakses Aplikasi yang Sudah Di-hosting

Buka tautan berikut melalui browser:

**Link aplikasi ArunaStay:**  
https://app-delta-neon-66.vercel.app/

Untuk mencoba aplikasi versi hosting, pengguna cukup membuka tautan tersebut. Tidak perlu mengunduh source code, memasang PHP atau Composer, membuat database lokal, maupun mengatur file `.env`.

Konfigurasi aplikasi untuk lingkungan hosting dikelola pada sisi deployment. Pengunjung website tidak perlu mengubah konfigurasi server.

### B. Clone Repository untuk Melihat Source Code di Visual Studio Code

Jika ingin memeriksa atau mempelajari kode program ArunaStay di komputer sendiri, ikuti langkah berikut:

1. Pastikan Git dan Visual Studio Code sudah terpasang.
2. Buka halaman repository GitHub ArunaStay.
3. Klik tombol **Code**, lalu salin URL repository.
4. Buka terminal atau Command Prompt.
5. Jalankan perintah berikut dengan mengganti alamat repository sesuai URL GitHub proyek:

```bash
git clone https://github.com/marsyadani0427-sys/PROYEKAKHIR-SistemManajemenHotelDanReservasiKamar-Kelompok5.git
```

6. Masuk ke folder hasil clone:

```bash
cd Manajemen_Hotel
```

7. Buka folder proyek di Visual Studio Code:

```bash
code .
```

Setelah folder terbuka, source code dapat dilihat dan dipelajari melalui Visual Studio Code.

**Catatan:** Jika tujuannya hanya clone repository dan melihat kode program, proses cukup sampai langkah tersebut. Tidak perlu menjalankan Composer, NPM, migration, membuat database, ataupun mengatur file `.env`.

### C. Menjalankan Source Code di Komputer Sendiri (Opsional)

Bagian ini hanya diperlukan apabila source code ingin dijalankan secara lokal, bukan sekadar dilihat di Visual Studio Code.

#### Persyaratan

- PHP 8.5.
- Composer 2.
- Node.js 22.12 atau lebih baru dan NPM.
- MySQL 8.4 atau database lain yang didukung dan sesuai konfigurasi.
- Git.
- Visual Studio Code.
- Web server lokal, misalnya Laragon.

#### Langkah menjalankan secara lokal

1. Clone repository dan buka folder proyek di Visual Studio Code seperti langkah sebelumnya.
2. Buat database lokal MySQL dengan nama `manajemen_hotel`.
3. Salin file `.env.example` menjadi `.env`.
4. Sesuaikan konfigurasi koneksi database pada `.env` dengan database lokal yang dibuat. File `.env` hanya untuk konfigurasi lingkungan lokal dan tidak perlu diunggah ke repository.
5. Buka terminal pada folder utama proyek, lalu jalankan:

```bash
composer install
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
npm ci
npm run build
```

6. Buat akun admin:

```bash
php artisan hotel:buat-staf admin
```

Ikuti instruksi terminal untuk mengisi nama, email, dan kata sandi admin.

7. Jalankan aplikasi lokal:

```bash
php artisan serve
```

8. Buka alamat berikut melalui browser:

```text
http://127.0.0.1:8000
```

9. Login menggunakan akun admin yang telah dibuat. Akun resepsionis dapat ditambahkan melalui menu **Akun Staf** pada dashboard admin. Tamu dapat melakukan registrasi melalui halaman aplikasi.

Seeder utama membuat data awal tipe kamar, kamar contoh, serta role dan permission. Seeder utama tidak otomatis membuat akun admin maupun resepsionis.

---

## 3. Alur Penggunaan Aplikasi

### A. Pengunjung dan Tamu

1. Pengunjung membuka halaman utama ArunaStay.
2. Pengunjung melihat katalog tipe kamar, harga, foto, dan fasilitas.
3. Pengunjung memilih tipe kamar untuk melihat detailnya.
4. Pengunjung memilih tanggal check-in dan check-out melalui kalender ketersediaan.
5. Sistem menampilkan pilihan kamar atau tipe kamar yang tersedia berdasarkan tanggal yang dipilih.
6. Pengunjung memilih kamar dan melihat ringkasan reservasi serta estimasi biaya.
7. Untuk melanjutkan pemesanan, pengunjung login atau melakukan registrasi sebagai tamu apabila belum memiliki akun.
8. Tamu mengisi data yang diperlukan untuk reservasi.
9. Sistem menyimpan reservasi dan menampilkan nomor serta detail reservasi.
10. Tamu melakukan pembayaran melalui transfer sesuai informasi pembayaran yang ditampilkan.
11. Tamu mengunggah bukti pembayaran melalui halaman detail reservasi.
12. Resepsionis memeriksa dan memvalidasi bukti pembayaran.
13. Setelah pembayaran valid dan reservasi diproses, tamu dapat datang untuk melakukan check-in.
14. Setelah masa menginap selesai, resepsionis memproses check-out.

Tamu juga dapat melihat reservasi miliknya, membuka detail reservasi, mencetak bukti reservasi, dan melakukan pembatalan sesuai ketentuan aplikasi.

### B. Resepsionis

1. Resepsionis login menggunakan akun staf.
2. Sistem mengarahkan resepsionis ke dashboard resepsionis.
3. Resepsionis melihat daftar dan detail reservasi yang perlu ditangani.
4. Resepsionis memeriksa bukti pembayaran transfer yang diunggah tamu.
5. Resepsionis melakukan validasi pembayaran.
6. Untuk tamu yang datang langsung, resepsionis dapat membuat reservasi walk-in dan mencatat pembayaran tunai.
7. Ketika tamu tiba, resepsionis memproses check-in.
8. Setelah tamu selesai menginap, resepsionis memproses check-out.
9. Resepsionis memperbarui status operasional kamar sesuai kondisi kamar.
10. Setelah kamar selesai dibersihkan dan siap digunakan kembali, status kamar diperbarui sesuai kondisi aktual.

### C. Admin

1. Admin login menggunakan akun admin.
2. Sistem mengarahkan admin ke dashboard admin.
3. Admin melihat ringkasan dan informasi laporan hotel.
4. Admin mengelola data tipe kamar dan informasi tarif.
5. Admin mengelola inventaris kamar.
6. Admin mengelola akun staf, termasuk membuat akun resepsionis.
7. Admin melihat laporan reservasi dan pembayaran.
8. Admin memilih periode laporan yang ingin ditampilkan.
9. Admin dapat mengekspor laporan ke format PDF.



## 4. Link Hosting Aplikasi

Aplikasi ArunaStay dapat diakses melalui alamat deployment berikut:

**https://app-delta-neon-66.vercel.app/**

Pengguna dapat mencoba aplikasi melalui browser tanpa perlu menginstal source code atau mengatur database lokal.


## 5. Penutup

ArunaStay merupakan aplikasi manajemen hotel dan reservasi kamar yang mengintegrasikan layanan pemesanan tamu, pengelolaan pembayaran, operasional resepsionis, administrasi hotel, dan pelaporan admin.

Untuk mencoba aplikasi, kunjungi:

**https://app-delta-neon-66.vercel.app/**

Untuk mempelajari source code, clone repository GitHub proyek dan buka foldernya melalui Visual Studio Code.
