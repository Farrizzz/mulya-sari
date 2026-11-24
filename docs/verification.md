# Catatan verifikasi MVP Mulya Sari

Tanggal penyelesaian: **16 November 2026 (WIB)**. Pengujian berikut benar-benar dijalankan pada salinan Linux, dengan data sintetis. Ini merupakan verifikasi MVP, bukan persetujuan operasional Mulya Sari.

## Lingkungan

- PHP 8.4.27, Laravel 13.42.0, PHPUnit 12.5.44.
- PostgreSQL 17.11 lokal; database aplikasi dan database `mulya_sari_test` terpisah.
- Tailwind CSS 3.4.18. Dependensi dikunci dalam `composer.lock` dan `package-lock.json`.
- PostgreSQL lokal workspace menggunakan port 55432 untuk pengujian; contoh konfigurasi distribusi memakai port standar 5432.

## Hasil akhir

| Pemeriksaan | Hasil teramati |
| --- | --- |
| PHPUnit PostgreSQL (`--configuration phpunit.pgsql.xml`) | **16/16 lulus, 118 assertions**, exit 0 |
| PHPUnit SQLite in-memory | **15 lulus, 1 dilewati, 117 assertions**, exit 0; yang dilewati khusus trigger immutable PostgreSQL |
| Konkurensi PostgreSQL, 5 putaran | Tiap putaran: dua proses mengeluarkan 15 dari stok 20, tepat satu berhasil, saldo akhir 5 |
| Bukti kedua proses bertumpang tindih | Skrip mengamati dua pekerja menunggu lock PostgreSQL sebelum lock penghalang dilepas |
| Kunci idempotensi sama, dua proses bersamaan | Keduanya memperoleh referensi sama; hanya satu transaksi dan satu pengurangan stok |
| Rekonsiliasi ledger | Lulus untuk saldo akhir skenario dan pengujian konkurensi |
| `composer validate` | Valid |
| `composer audit --format=json` | Tidak ada advisori atau dependensi abandoned yang dilaporkan |
| `npm audit --json` | 0 kerentanan dilaporkan |
| `npm run build` | Berhasil; CSS Tailwind dibuat |
| `php artisan view:cache` | Seluruh template Blade berhasil dikompilasi |
| Server lokal dan aset HTTP | Halaman masuk 200 dengan token CSRF; kedua file CSS 200 dengan Content-Type text/css |
| Laravel Pint | Dijalankan pada app/database/routes/tests; format diperbaiki sebelum pengujian akhir |

`--dirty` Pint tidak tersedia karena folder ini belum merupakan checkout Git; formatter dijalankan dengan jalur eksplisit. Build memberi peringatan data Browserslist/caniuse sudah lama; build tetap selesai. Tidak dilakukan pembaruan dependensi di luar kebutuhan implementasi untuk menghilangkan peringatan itu.

Smoke test HTTP menggunakan `php artisan serve --no-reload` karena PHP portabel workspace memerlukan variabel lokasi shared library. Mode reload bawaan menyaring variabel tersebut dan gagal memulai proses PHP anak di lingkungan ini; opsi no-reload mempertahankannya. Tidak diperlukan perubahan kode aplikasi. Instalasi PHP normal mengikuti perintah README.

## Cakupan tes fitur

Tes mencakup login valid/tidak valid, logout, akun nonaktif, CSRF, halaman yang diizinkan, akses pemilik hanya-baca, POST tanpa izin, kode unik, satuan/jenis barang tetap, riwayat barang nonaktif, versi resep baru, hasil acuan invalid, saldo awal berulang, serta seeder yang aman diulang.

Tes transaksi memverifikasi pratinjau tanpa perubahan stok, konfirmasi berdasarkan salinan data server, pengiriman berulang, kunci sama dengan payload berbeda, batch duplikat, stok berubah setelah pratinjau, ketepatan desimal, pembulatan kebutuhan ke atas, kekurangan bahan, tipe barang salah, roti pecahan, koreksi yang membuat stok negatif, dan referensi asal yang memuat barang lain.

Kegagalan produksi disuntikkan melalui trigger database pada insert hasil roti, setelah insert pemakaian bahan. Tes memastikan batch, header, dan seluruh movement dibatalkan; saldo kembali 20 kg dan 10 buah. Pada PostgreSQL, mutasi catatan ledger terkonfirmasi juga diuji dan ditolak trigger.

## Angka skenario manual

| Keadaan | Tepung (kg) | Roti (buah) | Pemeriksaan |
| --- | ---: | ---: | --- |
| Awal | 20 | 10 | Dua pergerakan saldo awal |
| Rencana 200 | 20 | 10 | Butuh 10 kg, kurang 0; tidak menambah ledger |
| Terima 5 kg | 25 | 10 | Penerimaan terkonfirmasi |
| Pakai 9,5 kg; hasil 190 | 15,5 | 200 | Satu batch, pemakaian dan hasil atomik |
| Keluar 180 | 15,5 | 20 | Pengeluaran terkonfirmasi |
| Coba keluar 21 | 15,5 | 20 | Ditolak tanpa movement baru |
| Penyesuaian −2 | 15,5 | 18 | Alasan terlihat dan referensi asal tersimpan |

Hasil di atas diverifikasi otomatis. Panduan untuk mengulang melalui UI berada dalam README.

## Perbaikan yang ditemukan selama verifikasi

- Perhitungan rencana memakai pembagian integer dan sisa BCMath untuk pembulatan ke atas secara tepat, termasuk pecahan berulang dan kebutuhan sangat kecil.
- Referensi batch memiliki advisory lock tambahan agar validasi duplikat konsisten pada posting bersamaan.
- Pemformatan awal skrip konkurensi menempatkan impor kelas di bawah bootstrap sehingga skrip gagal mulai. Impor dipindah ke awal, formatter dijalankan kembali, lalu suite PostgreSQL dan seluruh skenario konkurensi lulus kembali.

## Batas verifikasi

- Semua halaman diuji melalui HTTP feature test dan dikompilasi Blade. **Pemeriksaan visual desktop/ponsel belum selesai**: browser jarak jauh tidak menjangkau server lokal workspace; alamat lokal yang dibuka mengembalikan respons lingkungan lain. Ini bukan bukti tampilan aplikasi rusak maupun bukti tampilan sudah benar.
- Pengujian konkurensi menggunakan proses PHP terpisah yang memanggil layanan bisnis dengan koneksi PostgreSQL nyata. Integrasi formulir/konfirmasi diuji terpisah melalui HTTP feature tests; belum diuji dengan dua browser manusia secara bersamaan.
- Belum dilakukan UAT Mulya Sari, pengujian perangkat nyata, beban skala produksi, backup/restore, deployment HTTPS, atau verifikasi instalasi di laptop Windows pengguna.
- Hak koreksi, satuan/presisi, kebijakan versi resep, backdating, dan pengelolaan akun masih merupakan asumsi demo sebagaimana dijelaskan dalam README.

Jalankan ulang pengujian ketika mengubah aturan stok, izin, transaksi database, atau skema. Jangan memakai hasil suite SQLite sebagai pengganti pengujian konkurensi PostgreSQL.
