# Sistem Persediaan Mulya Sari

MVP internal Computing Project untuk bahan baku dan roti. Instalasi baru hanya mengisi referensi satuan kg, liter, dan buah. Petugas mengisi barang, resep, dan saldo awal dari catatan mitra. Stack: Laravel, Blade, Tailwind CSS, PostgreSQL. Saldo dihitung dari ledger `POSTED`.

## Instalasi lokal

Ekstrak folder `mulya-sari` ke lokasi baru, misalnya `Documents/Compro/mulya-sari`. Paket ini diselesaikan di workspace Linux; folder proyek Windows dari sesi sebelumnya tidak diubah. Jangan menimpa `.env` atau database proyek lain.

Prasyarat:

- PHP **8.4+** untuk dependensi dalam lockfile; aktifkan BCMath, PDO PostgreSQL, Mbstring, DOM/XML, Ctype, Fileinfo, OpenSSL, Tokenizer, Curl, Zip. PDO SQLite diperlukan untuk tes cepat.
- Composer 2, Node.js 20+ dan npm.
- PostgreSQL 16+; implementasi diuji pada PostgreSQL 17.11.

Periksa `php -v`, `php -m`, `composer --version`, `node --version`, dan `psql --version`. Pada Laragon, pastikan terminal memakai PHP yang sesuai.

Dari folder aplikasi:

```sh
composer install
```

Salin konfigurasi tanpa rahasia:

```powershell
# Windows PowerShell
Copy-Item .env.example .env
```

```sh
# Linux/macOS
cp .env.example .env
```

Buat role dan database melalui pgAdmin, atau jalankan di `psql` sebagai administrator PostgreSQL:

```sql
CREATE ROLE compro LOGIN;
\password compro
CREATE DATABASE mulya_sari OWNER compro;
CREATE DATABASE mulya_sari_test OWNER compro;
```

`\password` meminta password secara interaktif. Isi `.env` sesuai database lokal:

```dotenv
APP_ENV=local
APP_DEBUG=false
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=mulya_sari
DB_USERNAME=compro
DB_PASSWORD="password-lokal-anda"
```

Lanjutkan:

```sh
php artisan key:generate
php artisan config:clear
php artisan migrate --seed
npm ci
npm run build
php artisan serve --host=127.0.0.1 --port=8000
```

Buka `http://127.0.0.1:8000`. Halaman awal setelah masuk adalah **Stok**. CSS hasil build sudah disertakan, tanpa CDN. Jalankan `npm run build` setelah mengubah CSS atau kelas Tailwind. Folder `storage` dan `bootstrap/cache` harus dapat ditulis proses PHP.

`vendor`, `node_modules`, `.env`, database, sesi, dan log tidak disertakan dalam paket. Seeder standar dapat diulang untuk melengkapi satuan dasar. Posting stok dengan SQLite ditolak di luar lingkungan tes.

## Akun petugas

Satu akun petugas menangani barang, stok awal, resep, prediksi, bahan datang, pembuatan roti, dan pengiriman. Buat akun dari terminal proyek. Perintah ini menampilkan kata sandi acak sekali.

```sh
php artisan akun:buat EMAIL "Nama Petugas"
```

Opsi --koreksi memberi petugas izin untuk mencatat koreksi stok. Peran owner tersedia untuk akses baca saja.

## Alur yang tersedia

1. **Barang dan Satuan:** tambah/edit kode unik, nama, aktif/nonaktif; pilih jenis dan satuan dasar. Jenis dan satuan tidak dapat diubah setelah barang dibuat. Barang nonaktif tetap terlihat di riwayat.
2. **Resep:** pilih roti, hasil acuan, takaran bahan. Setiap simpan membuat versi baru; versi lama tetap dapat ditelusuri melalui batch.
3. **Stok awal:** catat hasil hitung fisik satu kali per barang sebelum pergerakan pertamanya.
4. **Bahan datang:** isi bahan, jumlah, tanggal, sumber; periksa saldo lalu konfirmasi.
5. **Rencana Produksi:** kebutuhan = jumlah rencana / hasil acuan × takaran. Kekurangan = maksimum(kebutuhan − tersedia, 0). Tidak mengubah atau mencadangkan stok.
6. **Roti selesai dibuat:** referensi batch unik, versi resep, pemakaian aktual setiap bahan, hasil aktual. Batch dan ledger disimpan atomik.
7. **Roti keluar:** jumlah dan tujuan/alasan; saldo negatif ditolak.
8. **Koreksi stok:** perubahan bertanda, alasan, transaksi asal untuk koreksi transaksi. Selisih fisik mandiri boleh tanpa asal. Catatan asal tidak diubah.
9. **Riwayat:** tanggal kejadian, waktu pencatatan, jenis, perubahan, satuan, status, referensi, pencatat, alasan, tautan asal. Detail menunjukkan saldo setelah transaksi dan saldo terkini.

Form transaksi memiliki langkah isian dan konfirmasi. Server menyimpan isian yang diperiksa dalam sesi selama 30 menit; payload browser tidak dapat menggantinya saat konfirmasi. Stok diperiksa ulang di dalam transaksi database. Pratinjau bukan reservasi.

**Prediksi Stok** memperkirakan kebutuhan satu batch untuk versi resep yang dipilih. Jumlah roti mengikuti rata-rata hasil hingga lima batch terakhir atau target yang diisi petugas. Pemakaian per buah dihitung dari total pemakaian aktual dibagi total hasil batch tersebut. Untuk versi resep yang baru pertama dipakai, takaran dan hasil acuan resep menjadi dasar estimasi. Selisih terhadap stok saat ini menunjukkan bahan yang perlu disiapkan.

Panduan langkah demi langkah tersedia di [Panduan Satu Akun Mulya Sari](docs/Panduan%20Satu%20Akun%20Mulya%20Sari.docx).

## Pengisian pertama

1. Masuk dan pilih **Tambah barang pertama**. Simpan bahan baku serta produk roti dengan kode dan satuan yang dipakai mitra.
2. Buka **Stok awal** untuk barang yang sudah ada secara fisik. Isi jumlah dan tanggal hitung, periksa, lalu konfirmasi. Barang dengan saldo nol dapat dibiarkan sampai transaksi pertamanya.
3. Dengan akun yang sama, buka **Resep**. Pilih produk, masukkan hasil acuan dan takaran setiap bahan, lalu simpan versi resep.


## Pengujian

Lihat hasil yang benar-benar dijalankan di [docs/verification.md](docs/verification.md).

Suite cepat memakai SQLite in-memory, bukan bukti konkurensi PostgreSQL:

```sh
php artisan config:clear
php vendor/phpunit/phpunit/phpunit
```

Untuk suite PostgreSQL, salin `.env.testing.example` menjadi `.env.testing`; isi host/port/user/password dan database khusus **mulya_sari_test**. Jangan gunakan database operasional.

```sh
php artisan key:generate --env=testing
php artisan config:clear
php vendor/phpunit/phpunit/phpunit --configuration phpunit.pgsql.xml
```

Suite dapat membangun ulang skema database uji. XML memaksa nama database `mulya_sari_test` dan mengosongkan `DB_URL`; host/port/user/password berasal dari lingkungan tes.

Tes konkurensi menjalankan dua proses PHP dengan koneksi PostgreSQL berbeda. Skrip **mereset database uji**, menahan baris barang sampai dua pekerja terlihat menunggu lock, lalu melepas keduanya:

```powershell
# PowerShell; .env.testing sudah diisi.
$env:APP_ENV="testing"
$env:DB_DATABASE="mulya_sari_test"
php tests/concurrency.php
Remove-Item Env:APP_ENV
Remove-Item Env:DB_DATABASE
```

```sh
# Linux/macOS
APP_ENV=testing DB_DATABASE=mulya_sari_test php tests/concurrency.php
```

Skrip memeriksa lingkungan testing, driver PostgreSQL, nama database konfigurasi dan koneksi aktual berakhiran `_test` sebelum reset. Role uji perlu memiliki database uji; PHP harus mengizinkan `proc_open`. Lima putaran menguji dua pengeluaran 15 dari stok 20, lalu pengiriman bersamaan dengan kunci sama.

Pemeriksaan tambahan:

```sh
composer validate
composer audit
npm audit
npm run build
php artisan view:cache
```

## Keputusan teknis dan lokasi kode

- **Laravel + Blade:** satu aplikasi dengan validasi/transaksi terpusat dan formulir tanpa JavaScript. Tailwind dikompilasi lokal; CSS tambahan berada di `public/css/interface.css`.
- **Ledger:** saldo adalah SUM pergerakan POSTED. `balance_after` hanya snapshot audit, bukan sumber saldo.
- **Lock:** semua penulis stok mengunci baris barang `FOR UPDATE` dalam urutan ID; membaca saldo setelah lock. Header, batch, pemakaian, dan hasil berada dalam satu transaksi.
- **Idempotensi:** UUID per formulir/pencatat, hash payload, unique constraint, advisory lock. Retry identik menghasilkan referensi sama; kunci sama dengan payload berbeda ditolak. Referensi batch unik juga dikunci saat posting.
- **Audit:** trigger PostgreSQL menolak update/delete header, movement, batch, resep dan baris resep. Koreksi menambah movement dengan referensi asal. Akses pemilik database tetap harus dibatasi saat deployment.
- **Kuantitas:** BCMath memakai string; ledger NUMERIC(16,3), input roti bulat, maksimum input 9 digit sebelum koma. Kebutuhan rencana dibulatkan ke atas ke presisi satuan agar tidak kekurangan karena pembulatan.
- **Keamanan dasar:** session login/logout, CSRF, regenerasi sesi, pembatasan percobaan masuk, escaping Blade, akun aktif, izin server. Tidak ada registrasi publik.

| Lokasi | Fungsi |
| --- | --- |
| `app/Services/StockService.php` | Perencanaan, pratinjau, posting, lock, idempotensi |
| `app/Services/Quantity.php` | Validasi angka dan presisi |
| `app/Services/Access.php` | Matriks izin |
| `app/Http/Controllers/` | Login, master, formulir, detail, riwayat |
| `database/migrations/2026_11_13_000001_create_inventory.php` | Skema, indeks, foreign key, trigger |
| `database/seeders/DatabaseSeeder.php` | Satuan dasar untuk pengisian pertama |
| `resources/views/` | UI Indonesia, kondisi kosong/403/419/500 |
| `tests/Feature/InventoryTest.php` | Pengujian bisnis dan HTTP |
| `tests/concurrency.php` | Proses bersamaan pada PostgreSQL |

## Dokumen, perbedaan, dan asumsi bisnis

Dokumen yang ditinjau pada workspace awal: PRD v0.1 (5 November 2026), SRS dan SDD v0.1 (29 Oktober 2026). File asli tidak tersedia setelah perpindahan workspace; tidak disertakan dan tidak diklaim dibaca ulang di salinan ini. Dasar sementara adalah cakupan persediaan dokumen tersebut dan instruksi pengguna. Proposal lama 10 Oktober dengan nota/piutang serta pengecualian bahan baku tidak dipakai untuk MVP.

Penyederhanaan SDD: penerimaan, pengeluaran, saldo awal, dan penyesuaian berbagi header bertipe `stock_transactions`, bukan tabel header terpisah per modul. Batch produksi tetap tabel tersendiri. Referensi, pencatat, waktu, dan ledger tetap tersedia.

Asumsi untuk dikonfirmasi ke Mulya Sari:

- Pemilik memiliki akses baca. Petugas mengelola barang dan resep dalam satu akun. Koreksi perlu `can_adjust`; belum ada persetujuan dua orang, batas koreksi, atau UI/audit pengelolaan akun.
- Satuan tetap kg/liter (3 desimal) dan buah (0). UI memilih satuan dasar tersebut; penambahan dan konversi satuan belum tersedia.
- Resep selalu berversi baru, versi terbaru ditampilkan lebih dahulu; versi lama tetap bisa dipilih. Satu batch satu jenis roti, semua bahan pada versi resep wajib dipakai dalam jumlah positif. Substitusi, pemakaian nol, hasil nol, limbah, dan produksi bertahap belum dimodelkan.
- Saldo awal hanya sekali sebelum pergerakan lain. Koreksinya memakai penyesuaian. Penyesuaian barang nonaktif diizinkan untuk merapikan saldo; transaksi operasional baru ditolak.
- Petugas wajib memilih transaksi asal untuk koreksi transaksi; server memeriksa kesesuaian barang. Selisih fisik mandiri boleh tanpa asal. Sistem tidak menyimpulkan dari teks alasan apakah referensi seharusnya wajib.
- Tanggal kejadian boleh mundur, tidak boleh masa depan; waktu pencatatan Asia/Jakarta. Validasi saldo mengikuti urutan posting, bukan rekonstruksi saldo historis berdasarkan tanggal kejadian. Belum ada penutupan periode.
- Draf hanya formulir/sesi; belum ada daftar draf lintas perangkat. Rencana adalah kalkulator tanpa reservasi atau antrean produksi tersimpan.

Filter lanjutan, dashboard, ekspor, nota, pembayaran, piutang, toko online, dan integrasi kasir ditunda. Sebelum operasional: UAT bersama petugas/pemilik, verifikasi tampilan desktop/ponsel, uji beban, HTTPS, akun non-demo, backup serta uji restore. Pengujian MVP belum memverifikasi bagian tersebut.
