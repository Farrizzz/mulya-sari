# Sistem Persediaan Mulia Sari

Mulia Sari membantu pengelola mencatat persediaan bahan baku, roti, dan pia. Dari halaman **Stok**, pemilik bisa melihat saldo, mencatat bahan datang dan produksi harian roti/pia, serta memperkirakan kebutuhan bahan untuk produksi berikutnya.

## Menjalankan aplikasi

Jika aplikasi sudah terpasang, pastikan PostgreSQL aktif. Dari folder proyek, jalankan:

```sh
php artisan serve
```

Buka `http://127.0.0.1:8000` di browser dan masuk dengan akun petugas.

## Instalasi pertama

Siapkan PHP 8.4 dengan ekstensi BCMath, Mbstring, dan PDO PostgreSQL, Composer 2, Node.js 20 atau lebih baru dengan npm, serta PostgreSQL 16 atau lebih baru.

1. Buat database PostgreSQL bernama `mulya_sari` dan pengguna yang memiliki akses ke database tersebut.
2. Dari folder proyek baru, jalankan `composer setup` untuk memasang dependensi, menyiapkan file `.env`, dan membangun CSS.
3. Di `.env`, isi `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` sesuai konfigurasi PostgreSQL.
4. Jalankan perintah berikut untuk menyiapkan tabel dan membuat akun. Ganti email serta nama dengan milik petugas.

```sh
php artisan migrate --seed
php artisan akun:buat pemilik@example.com "Pemilik Mulia Sari"
```

Simpan kata sandi yang muncul di terminal. Kata sandi hanya ditampilkan sekali. Setelah itu, ikuti langkah **Menjalankan aplikasi** di atas.

## Mulai mencatat stok

1. Di **Barang dan Satuan**, daftarkan bahan baku dan jenis roti/pia. Masukkan jumlah hasil hitung fisik melalui **Stok awal**.
2. Di **Resep**, isi takaran bahan dan jumlah roti/pia yang dihasilkan. Gunakan **Prediksi Stok** untuk melihat bahan yang perlu ditambah.
3. Catat kegiatan harian melalui **Bahan datang** atau **Produksi Harian** (roti/pia). Periksa jumlah sebelum konfirmasi. Transaksi yang sudah dikonfirmasi dapat dilihat di **Riwayat**.

Panduan lengkap tersedia di [Panduan Satu Akun Mulya Sari](docs/Panduan%20Satu%20Akun%20Mulya%20Sari.docx). Untuk hasil pengujian, lihat [catatan verifikasi](docs/verification.md).
