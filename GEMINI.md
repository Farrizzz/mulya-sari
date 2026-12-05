# GEMINI.md — Memori & Hasil Audit Codebase Mulia Sari

> Dokumen ini merupakan rangkuman hasil *read-only audit* serta riwayat pengembangan codebase **Sistem Persediaan Mulia Sari** (`compro/mulya-sari`) sebagai konteks kerja untuk sesi pengembangan berikutnya.

---

## 1. Ringkasan Proyek

**Sistem Persediaan Mulia Sari** adalah aplikasi web internal untuk mencatat persediaan **bahan baku** (`RAW_MATERIAL`) serta produk **roti dan pia** (`BREAD`), mengelola resep berversi, mencatat kegiatan harian (stok awal, bahan datang, produksi harian roti/pia sekaligus pengiriman, koreksi stok), menghitung rencana produksi dan prediksi kebutuhan bahan, serta mengelola **Buku Keuangan** (hutang/piutang pengepul).

Aplikasi ini dibangun dengan pola **immutable append-only stock ledger** (catatan stok yang sudah dikonfirmasi tidak boleh diubah/dihapus; perbaikan dilakukan melalui transaksi koreksi `adjustment`).

---

## 2. Tech Stack & Lingkungan

- **Backend**: PHP `^8.3` (target runtime PHP 8.4 + ekstensi `bcmath`, `mbstring`, `pdo_pgsql`), Laravel Framework `^13.17` (`laravel/framework`).
- **Database**:
  - **Produksi / Lokal**: PostgreSQL 16+ (wajib untuk posting stok di luar environment `testing`; menggunakan `pg_advisory_xact_lock`, `CHECK` constraints, partial unique index, dan trigger immutability PL/pgSQL).
  - **Testing default**: SQLite `:memory:` (`phpunit.xml`) untuk tes fungsional cepat, dan PostgreSQL `mulya_sari_test` (`phpunit.pgsql.xml`) untuk tes integrasi & konkurensi penuh.
- **Frontend**:
  - Blade Templates (Server-Side Rendered, tanpa SPA/Vite).
  - Tailwind CSS `3.4.18` (dikonfigurasi via `tailwind.config.js`, build via `npm run build` dari `resources/css/tailwind.css` ke `public/css/tailwind.css`).
  - Custom CSS di `public/css/interface.css` dan `public/css/login.css` (tema cetak dua warna *buku produksi*).
- **Testing & Code Quality**:
  - PHPUnit `^12.5` (`tests/Feature/InventoryTest.php`, `tests/Feature/EmptyInventoryTest.php`).
  - Skrip pengujian konkurensi multi-proses PostgreSQL (`tests/concurrency.php`).
  - Laravel Pint `^1.27` (formatter) & Laravel Boost `^2.10`.
- **Deployment**: `Dockerfile.vercel` (image `php:8.4-apache`, session & cache driver `database`, log `stderr`).
- **Lokalisasi**: Bahasa Indonesia (`APP_LOCALE=id`, `lang/id/`).

---

## 3. Struktur Folder & File Penting

```text
mulya-sari/
├── app/
│   ├── Http/Controllers/
│   │   ├── AuthController.php        # Login (rate-limited 5x/menit) & logout
│   │   ├── InventoryController.php   # Stok, form transaksi, preview, konfirmasi, detail, rencana, prediksi, riwayat
│   │   └── MasterController.php      # CRUD barang (kode/nama/aktif) & pembuatan versi resep
│   ├── Models/
│   │   └── User.php                  # Satu-satunya model Eloquent; tabel lain diakses via DB Query Builder
│   ├── Providers/AppServiceProvider.php
│   └── Services/
│       ├── Access.php                # Otorisasi berbasis role (owner vs staff) & flag can_adjust
│       ├── Quantity.php              # Validasi & normalisasi angka BCMath (koma/titik, skala 0–3, max 9 digit)
│       └── StockService.php          # Inti bisnis: saldo, preview, post (atomic + lock + idempotency), plan, forecast
├── bootstrap/app.php                 # Routing web/console/health (/up) & exception JSON handler
├── database/
│   ├── migrations/
│   │   ├── 0001_01_01_000000_create_users_table.php
│   │   ├── 0001_01_01_000001_create_cache_table.php
│   │   ├── 0001_01_01_000002_create_jobs_table.php
│   │   └── 2026_11_13_000001_create_inventory.php   # Seluruh skema persediaan + trigger PGSQL
│   └── seeders/
│       ├── DatabaseSeeder.php        # Seed 3 satuan dasar (kg, liter, buah) + panggil ItemSeeder (non-testing)
│       ├── ItemSeeder.php            # Seed produk bawaan Roti & Pia (ROTI-001, PIA-001, PIA-002)
│       └── InventoryTestSeeder.php   # Fixture demo khusus environment testing (Tepung, Roti, Pia)
├── docs/
│   ├── verification.md               # Catatan hasil pengujian MVP & batasan verifikasi
│   └── *.docx / *.pptx               # Panduan penggunaan & presentasi progres
├── lang/id/                          # Label pergerakan stok (movements.php), validasi, paginasi
├── public/css/                       # interface.css, login.css, tailwind.css (hasil build)
├── resources/
│   ├── css/tailwind.css              # Entry point Tailwind
│   └── views/
│       ├── layout.blade.php          # Shell utama + sidebar responsif
│       ├── login.blade.php           # Halaman masuk
│       ├── stock.blade.php           # Beranda stok (bahan baku & roti jadi)
│       ├── masters.blade.php         # Daftar & form tambah/ubah barang
│       ├── recipes.blade.php         # Daftar versi resep & form buat versi baru
│       ├── transaction.blade.php     # Langkah 1/2: form pencatatan transaksi
│       ├── confirm.blade.php         # Langkah 2/2: pratinjau perubahan saldo & tombol konfirmasi
│       ├── detail.blade.php          # Detail transaksi terkonfirmasi
│       ├── plan.blade.php            # Simulasi rencana produksi
│       ├── forecast.blade.php        # Prediksi kebutuhan bahan berbasis histori batch
│       ├── history.blade.php         # Riwayat pergerakan stok (paginasi 30 baris)
│       ├── components/field.blade.php
│       └── errors/{403,419,500}.blade.php
├── routes/
│   ├── web.php                       # Semua rute web aplikasi
│   └── console.php                   # Command CLI `akun:buat` (+ default `inspire`)
└── tests/
    ├── Feature/EmptyInventoryTest.php
    ├── Feature/InventoryTest.php
    └── concurrency.php               # Uji race-condition PostgreSQL multi-proses
```

---

## 4. Skema Database & Aturan Integritas

Didefinisikan di `database/migrations/2026_11_13_000001_create_inventory.php`:

1. **`users`** (tambahan kolom): `role` (default `'owner'`), `is_active` (default `true`), `can_adjust` (default `false`).
2. **`units`**: `id`, `symbol` (unique, max 12: `kg`, `liter`, `buah`), `scale` (`0..3`).
3. **`items`**: `id`, `code` (unique, max 40, regex `^[A-Z0-9-]+$`), `name` (max 120), `type` (`RAW_MATERIAL` | `BREAD`), `unit_id` (FK `units`), `is_active`, timestamps.
   - Aturan bisnis: `BREAD` wajib bersatuan `buah`; `type` dan `unit_id` tidak boleh diubah setelah dibuat.
4. **`recipes`**: `id`, `product_id` (FK `items`), `version` (auto-increment per produk), `yield_qty` (> 0), `created_by` (FK `users`), timestamps. Unique `(product_id, version)`.
5. **`recipe_lines`**: `id`, `recipe_id` (FK `recipes`), `item_id` (FK `items`), `quantity` (`decimal(16,3)`, > 0). Unique `(recipe_id, item_id)`.
6. **`stock_transactions`**: `id`, `reference` (unique, format `MS-XXXXXXXXXXXX`), `idempotency_key` (UUID), `request_hash` (SHA-256), `type` (`opening`, `receipt`, `production`, `dispatch`, `adjustment`), `status` (`POSTED`), `occurred_at` (date <= today), `reason` (text), `original_id` (nullable FK ke `stock_transactions`), `created_by` (FK `users`), timestamps. Unique `(created_by, idempotency_key)`.
7. **`production_batches`**: `id`, `transaction_id` (unique FK `stock_transactions`), `batch_reference` (unique, max 80), `recipe_id` (FK `recipes`), `product_id` (FK `items`), `actual_output` (unsigned int), timestamps.
8. **`stock_movements`**: `id`, `transaction_id` (FK `stock_transactions`), `item_id` (FK `items`), `type` (`OPENING`, `RECEIPT`, `PRODUCTION_CONSUMPTION`, `PRODUCTION_OUTPUT`, `DISPATCH`, `ADJUSTMENT`), `status` (`POSTED`), `quantity_delta` (`decimal(16,3)`), `balance_after` (`decimal(16,3)`, >= 0), timestamps. Unique `(transaction_id, item_id)`, index `(item_id, status)`.

**Proteksi Khusus PostgreSQL**:
- Partial unique index `one_opening_per_item` pada `stock_movements(item_id) WHERE type = 'OPENING'`.
- Trigger `BEFORE UPDATE OR DELETE` (`reject_stock_mutation()`) pada `stock_movements`, `stock_transactions`, `production_batches`, `recipes`, dan `recipe_lines` untuk menjamin immutability di level database.

---

## 5. Alur Utama Aplikasi & Rute

### Rute Web (`routes/web.php`)
- **Guest**: `GET/POST /masuk` (`login`).
- **Auth**:
  - `GET /` (`stock`): Dashboard saldo bahan baku & roti jadi.
  - `POST /keluar` (`logout`).
  - `GET/POST /barang` (`masters`): Daftar & form tambah/ubah master barang.
  - `GET/POST /resep` (`recipes`): Daftar versi resep & form buat versi baru.
  - `GET /transaksi/{type}` (`transaction.form`): Form langkah 1/2 (`opening`, `receipt`, `production`, `dispatch`, `adjustment`).
  - `POST /periksa` (`transaction.preview`): Validasi + hitung pratinjau saldo (tanpa ubah DB), simpan payload di session dengan token UUID (berlaku 30 menit, max 20 token tersimpan).
  - `POST /konfirmasi` (`transaction.post`): Posting atomik memakai payload server-side dari session.
  - `GET /catatan/{id}` (`transaction.show`): Detail transaksi & mutasi per item.
  - `GET /rencana` (`plan`): Kalkulasi kebutuhan bahan berdasarkan resep (pembulatan ke atas via BCMath exact ceiling).
  - `GET /prediksi` (`forecast`): Prediksi kebutuhan bahan berbasis rata-rata tertimbang hingga 5 batch terakhir versi resep tersebut (fallback ke takaran resep jika belum ada batch).
  - `GET /riwayat` (`history`): Daftar seluruh `stock_movements` terkonfirmasi (paginasi 30/halaman).

### Hak Akses (`app/Services/Access.php`)
- Akun nonaktif (`is_active = false`): ditolak semua aksi & tidak bisa login.
- Role `owner` (Mode 1 Akun Pemilik): akses penuh ke seluruh fitur (`read`, `master`, `recipe`, `plan`, `opening`, `receipt`, `production`, `dispatch`, `adjustment`, dan `debt` / Buku Keuangan).
- Role staf (`operator`, `inventory`, `production`): akses pencatatan stok (`read`, `master`, `recipe`, `plan`, `opening`, `receipt`, `production`, `dispatch`), `adjustment` jika `can_adjust = true`, dan **tidak** memiliki akses ke Buku Keuangan (`debt`).

### Mekanisme Konkurensi & Idempotency (`StockService::post`)
1. Advisory lock transaksi per `user_id:idempotency_key` (PGSQL).
2. Cek `stock_transactions` dengan `(created_by, idempotency_key)`: jika ada dan `request_hash` sama → kembalikan transaksi lama (idempotent); jika hash beda → tolak dengan error validasi.
3. Jika `production`, tambah advisory lock per `batch:{batch_reference}`.
4. Kunci baris `items` secara terurut (`orderBy('id')->lockForUpdate()`) sebelum menghitung saldo (`SUM(quantity_delta)`) untuk mencegah *race condition* / *deadlock* / *overdraw*.
5. Simpan `stock_transactions`, `production_batches` (jika produksi), dan `stock_movements` dalam satu `DB::transaction(..., 3)`.

---

## 6. Status Fitur

### Fitur yang Sudah Selesai (Terverifikasi dari Codebase)
- Autentikasi (login dengan rate limiting, logout, proteksi CSRF, cek akun aktif) & pembuatan akun via CLI (`php artisan akun:buat`).
- Otorisasi berbasis peran (`owner` read-only stok + akses penuh Buku Keuangan, staf operasional untuk pencatatan stok/produksi, flag khusus `--koreksi`).
- Manajemen Master Barang & Satuan (tambah, ubah nama/kode/status, kunci jenis & satuan, proteksi barang nonaktif, termasuk migrasi kolom `items.unit_price`).
- Manajemen Resep berversi (immutable per versi).
- Pencatatan transaksi stok dengan alur 2 langkah (Form → Pratinjau → Konfirmasi), idempotency key, advisory lock, dan validasi stok tidak boleh negatif.
- **Fase 2 — Perombakan Buku Produksi Harian**: penggabungan form `production` & `dispatch` menjadi form terpadu **Produksi Harian** (`transaction.blade.php` & `InventoryController`), input **Jumlah (Bal)** dengan konversi otomatis `1 Bal = 20 Buah` (`InventoryController::BUAH_PER_BAL`), input opsional area pengiriman yang mengeksekusi transaksi `production` lalu `dispatch` secara berurutan dalam satu request, serta double `idempotency_key` terpisah.
- **Fase 3 — Buku Keuangan (Catatan Keuangan Pengepul)**: migrasi tabel `debts`, CRUD lengkap (`DebtController`, rute `/keuangan*`, view `debts/index.blade.php` & `debts/form.blade.php`), pembatasan akses eksklusif peran `owner` melalui `App\Services\Access` (`debt`), serta tautan menu **Buku Keuangan** di sidebar khusus `owner`.
- **Revisi Identitas Merek & Cakupan Produk (Roti & Pia)**: perubahan nama entitas menjadi **Mulia Sari** di seluruh konfigurasi dan tampilan, integrasi logo visual resmi (`public/images/logo-mulia-sari.webp`) pada sidebar, halaman masuk, header stok, dan favicon, penyesuaian seluruh label/placeholder UI ke cakupan **Roti & Pia**, serta penambahan `ItemSeeder` (produk bawaan Roti & Pia).
- Rencana Produksi (`/rencana`) & Prediksi Stok (`/prediksi`) dengan perhitungan BCMath presisi tinggi.
- Riwayat pergerakan stok (`/riwayat`) & halaman detail transaksi (`/catatan/{id}`).
- Suite pengujian otomatis PHPUnit (16 skenario awal) & uji konkurensi PostgreSQL.

### Konteks Tambahan dari Pengguna
- **Fitur yang sudah selesai**: *(belum diisi pengguna — silakan perbarui sesuai kebutuhan)*
- **Target pengerjaan berikutnya**: *(belum diisi pengguna — silakan isi target sesi berikutnya, misal: fitur laporan, manajemen akun UI, revisi tampilan, dsb.)*

---

## 7. Temuan Audit: Kode Belum Selesai, Potensi Error & Catatan Teknis

Tidak ditemukan komentar `TODO`, `FIXME`, `HACK`, atau *placeholder* eksplisit di codebase. Namun audit menemukan beberapa **potensi error, edge-case, dan keterbatasan** berikut:

### A. Potensi Bug / Error
1. **Error 500 pada kunci array `materials` non-integer (`app/Http/Controllers/MasterController.php:62-65`)**
   - `saveRecipe()` memvalidasi `'materials' => 'required|array|max:100'` tanpa memvalidasi bahwa kunci array adalah integer. Di PostgreSQL, `whereIn('id', $ids)` akan melempar `QueryException` (500) jika key tidak numerik.
2. **Validasi pada `GET /rencana` tidak ditangani secara eksplisit (`app/Http/Controllers/InventoryController.php:74-83`)**
   - Berbeda dengan `forecast()` (baris 90–95) yang membungkus `ValidationException` lalu `redirect()->route('forecast')`, `plan()` membiarkan `ValidationException` dari `StockService::plan()` tidak tertangkap. Pada akses GET langsung dengan parameter invalid, redirect `back()` berisiko kehilangan halaman tujuan atau memicu perilaku redirect tidak konsisten.
3. **Penggunaan ulang `idempotency_key` saat gagal validasi tabrakan kunci (`resources/views/transaction.blade.php:16`)**
   - Input tersembunyi memakai `old('idempotency_key', $key)`. Jika muncul error `"Kunci telah digunakan untuk isian berbeda. Buka formulir baru."`, tombol submit ulang di form yang sama tetap mengirim key lama yang bentrok sampai pengguna membuka ulang halaman formulir secara segar.
4. **Query tidak dibatasi pada dropdown transaksi asal koreksi (`app/Http/Controllers/InventoryController.php:35`)**
   - `DB::table('stock_transactions')->orderByDesc('id')->get()` memuat seluruh transaksi tanpa `limit` atau pencarian. Saat data transaksi membesar, halaman `/transaksi/adjustment` berpotensi lambat atau berat di browser.
5. **N+1 Query di halaman Resep (`app/Http/Controllers/MasterController.php:51-54`)**
   - Mengambil `recipe_lines` di dalam loop `foreach ($recipes as $recipe)`.
6. **Potensi `Undefined array key` defensif di `StockService::projectMaterials()` (`app/Services/StockService.php:219`)**
   - `$used[$line->item_id]` diakses tanpa fallback `?? '0'`. Aman selama semua produksi mematuhi `recipe_lines`, namun rapuh jika ada anomali data historis.
7. **Reverse Proxy / Trusted Proxies (`bootstrap/app.php`)**
   - Belum mengonfigurasi `$middleware->trustProxies(...)`. Jika dideploy di balik proxy (seperti Vercel/reverse proxy), `RateLimiter` berbasis `$r->ip()` di `AuthController` bisa melihat IP proxy alih-alih IP klien.

### B. Inkonsistensi Kode & UI
1. **Format angka tidak seragam antar halaman**:
   - `stock.blade.php` & `forecast.blade.php` memformat angka ke format Indonesia (`12,500`, menghormati `scale` satuan).
   - `plan.blade.php`, `confirm.blade.php`, `detail.blade.php`, `history.blade.php`, `recipes.blade.php`, dan `transaction.blade.php` masih menampilkan string desimal mentah dari database (titik desimal dan 3 angka di belakang koma, termasuk untuk roti bersatuan `buah`, mis. `10.000 buah`).
2. **Dropdown `type` & `unit_id` tetap aktif saat mode Edit Barang (`resources/views/masters.blade.php:5`)**:
   - Backend menolak perubahan jenis/satuan, tetapi UI belum menonaktifkan/mengunci kedua field tersebut saat `$editing` aktif.
3. **Normalisasi peran di CLI `akun:buat` (`routes/console.php:36`)**:
   - Argumen `{peran}` menerima `operator`, `inventory`, `production`, atau `owner`, tetapi semua peran selain `owner` otomatis disimpan sebagai `'operator'`. (Secara izin setara di `Access.php`, namun berbeda dengan `InventoryTestSeeder` yang menyimpan `'inventory'` & `'production'`).
4. **Keterbacaan file Blade**:
   - Beberapa view (`masters`, `recipes`, `confirm`, `detail`, `history`, `components/field`, `errors/*`) ditulis terkompresi dalam 1–5 baris panjang, berbeda dengan `stock`, `plan`, `forecast`, `layout`, dan `login` yang terformat rapi.

### C. Fitur & Verifikasi yang Belum Ada (Gaps)
- **Manajemen Akun di UI**: belum ada halaman daftar user, ubah status aktif, ubah hak koreksi, atau ganti/reset kata sandi (semua masih via CLI / DB).
- **Filter, Pencarian, & Ekspor Laporan**: `/riwayat` belum punya filter tanggal/barang/jenis transaksi, dan belum ada fitur laporan ringkasan (harian/bulanan) atau ekspor CSV/PDF.
- **Peringatan Stok Minimum**: tabel `items` belum memiliki kolom batas stok minimum (`min_stock`).
- **Verifikasi Visual & Operasional** (dicatat di `docs/verification.md`): pemeriksaan visual tampilan desktop/ponsel di browser nyata, UAT Mulia Sari, instalasi Windows, dan pengujian beban/backup belum dilakukan.
- **Catatan Lingkungan Audit**: Di shell Windows saat ini, perintah `php` belum terdaftar di `PATH` sistem sehingga `php artisan test` tidak dapat dijalankan langsung dari sesi audit ini.

---

## 8. Konvensi & Perintah Penting

Mengacu pada `AGENTS.md`:
- Gunakan **Laravel Pint** setelah mengubah file PHP: `vendor/bin/pint --dirty --format agent` (atau sebutkan path eksplisit jika diperlukan).
- Gunakan **PHPUnit** untuk pengujian: `php artisan test --compact` (SQLite) atau `vendor/bin/phpunit --configuration phpunit.pgsql.xml` (PostgreSQL).
- Build CSS Tailwind bila mengubah kelas utilitas di Blade/CSS: `npm run build`.
- Buat akun petugas baru: `php artisan akun:buat <email> "<Nama>" [operator|owner] [--koreksi]`.
- Pertahankan arsitektur *immutable ledger* dan jangan ubah dependensi/struktur direktori dasar tanpa persetujuan.
