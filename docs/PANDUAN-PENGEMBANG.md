# Our Coffee · Panduan mengubah aplikasi Blade

Panduan untuk salinan lokal. Mulai dari layar yang ingin diubah. Klik tautan file, lalu cari nama fungsi atau kelas dengan pencarian editor. Nomor baris bisa bergeser setelah kode berubah. Lihat [README](../README.md) untuk instalasi awal.

## 1. Peta cepat

| Tujuan | Buka | Cari dan ubah |
|---|---|---|
| Font utama dan angka | [Layout dasar](../resources/views/components/layouts/base.blade.php) dan [CSS](../resources/css/app.css) | Cari `fonts.bunny.net` untuk sumber font. Sesuaikan `--font-sans` (Plus Jakarta Sans), `--font-mono` (JetBrains Mono) dan `.font-money`. Jika mengganti keluarga, ubah juga font yang dimuat dan pertahankan fallback. |
| Warna, radius, tema gelap | [CSS](../resources/css/app.css) | `@theme` untuk `--color-crema` dan warna merek. `:root` untuk tema terang dan `.dark` untuk tema gelap. `bg-crema` memakai warna merek langsung, `bg-primary` mengikuti tema. |
| Navigasi dan peran | [Sidebar](../resources/views/components/layouts/rail.blade.php), [route](../routes/web.php), [middleware](../app/Http/Middleware/EnsureUserHasRole.php) | Cari `$navItems`, `aria-current` dan grup `role:`. Menyembunyikan tautan saja tidak membatasi akses. |
| Ikon, notifikasi, format angka | [Ikon](../resources/views/components/icon.blade.php), [toast](../resources/views/components/toaster.blade.php), [JavaScript](../resources/js/app.js) | Cari `x-icon`, `Alpine.store('toasts')`, `ocFormatRupiah` dan `ocFormatTimeWib`. |
| Foto dan kartu produk | [MenuItem](../app/Models/MenuItem.php), [foto](../public/images/menu/), [kiosk](../resources/views/kiosk/index.blade.php), [detail](../resources/views/kiosk/partials/modifier-sheet.blade.php) | `imageUrl()` mengutamakan `image_path`, lalu foto menurut slug dan akhirnya `dummy-coffee.svg`. Kartu dan detail memakai `aspect-[4/3]`. Gunakan foto 1200 × 900 dengan objek di tengah. |
| Struk dan tombol kasir | [Struk](../resources/views/pos/partials/thermal-receipt.blade.php), [papan angka](../resources/views/pos/partials/num-pad.blade.php) | Periksa `@media print` di CSS serta pratinjau cetak. |
| Asisten | [Kiosk](../resources/views/kiosk/index.blade.php), [layanan](../app/Services/GeminiService.php), [konfigurasi](../config/gemini.php) | `kiosk-assistant-mark` untuk SVG, `kioskChat` di JS untuk percakapan, `chatWithAi` di controller untuk validasi, `buildSystemPrompt` untuk konteks. Kunci hanya di `.env` server. Pertanyaan, riwayat terbatas dan menu dikirim ke Gemini. |

## 2. Cara membaca satu fitur

**Browser → route → middleware → controller → service/model → Blade atau JSON → Alpine.** HTML awal disusun server. Tombol yang memakai `@click` menjalankan JavaScript. Cari `x-data` untuk menemukan komponen di [app.js](../resources/js/app.js). `x-model` mengikat input, `x-show` mengatur visibilitas, `x-if` memasang atau melepas elemen, `x-for` mengulang daftar, dan `:key` menentukan elemen yang dipakai ulang.

**Stack.** PHP 8.3+ dan Laravel 13 menangani server. Blade menyusun halaman, Eloquent memetakan model ke tabel MySQL/MariaDB, Fortify menangani autentikasi. Alpine.js 3 mengelola interaksi dan Fetch meminta data JSON. Tailwind CSS 4 dan tw-animate-css menyediakan utilitas gaya. Grafik memakai HTML dan SVG. Vite Plus, plugin Laravel dan Tailwind menyusun aset. Composer mengelola PHP, npm mengelola frontend. Gemini opsional memakai paket google-gemini-php. Cek [composer.json](../composer.json), [package.json](../package.json), [vite.config.js](../vite.config.js) dan kedua lockfile untuk versi yang tepat.

**Alat kerja.** Pest menjalankan tes, Faker dan factory membuat data contoh, Mockery membantu simulasi, Pint mengecek format PHP, Larastan/PHPStan mengecek tipe, Vite Plus memeriksa format dan lint frontend. Tinker untuk eksplorasi Laravel, Pail untuk log, Sail untuk lingkungan kontainer, Boost untuk bantuan pengembangan. Jangan mengedit `vendor/`, `node_modules/`, `public/build/` atau template terkompilasi di `storage/framework/views/`.

## 3. Animasi dan grafik

Cari aturan di [app.css](../resources/css/app.css) dan fungsi di [app.js](../resources/js/app.js). Di editor, cari kata kunci di bawah. Simpan dan coba perubahan kecil satu per satu.

| Bagian | Pengaturan dan cara menguji |
|---|---|
| Halaman staf | `oc-arrive` mengatur opacity dan jarak masuk 10px. `staff-select` mengubah tab aktif. `--oc-ease` mengatur percepatan. Coba ubah jarak menjadi 6px, lalu pindah Dashboard → Kategori → Menu. Efek ini juga dipakai kiosk dan dapur. Untuk perubahan satu layar saja, ubah selector khusus layar tersebut. |
| Grafik omzet | [Dashboard](../resources/views/admin/dashboard.blade.php) menggambar `.trend-bar`. `trend-rise` memulai tinggi visual dari nol. Di CSS, ubah `520ms` menjadi `700ms` untuk memperlambatnya. `--step` menentukan jeda tiap batang. Rumus tinggi di Blade menentukan nilai akhir, jadi jangan ubah rumus untuk mengatur kecepatan. |
| Rentang 7 dan 30 hari | `adminDashboardApp` → `switchDays` → `refresh` → [DashboardController](../app/Http/Controllers/Admin/DashboardController.php) → `applyData`. Kunci bar dan sel jam mencakup jumlah hari agar tujuh tanggal yang sama tetap dianimasikan saat kembali dari 30 hari. Jangan hilangkan bagian `days`. Polling 30 detik dengan rentang tetap tidak perlu mengulang animasi. |
| Donat dan jam sibuk | `channel-draw` untuk pemuatan pertama. `redrawChannel()` memakai Web Animations API selama 800ms saat berganti rentang. `kioskPercent` berdasarkan omzet, bukan jumlah pesanan. `.heat-cell` mengatur kemunculan 24 sel. KPI hari ini tetap sama meski periode berubah. |
| Kiosk | `.kiosk-intro`, `.kiosk-product`, `.kiosk-panel` dan `.kiosk-drawer`. Ubah `55ms` untuk selang kartu atau `kiosk-slide` untuk jarak masuk keranjang. Uji empat kategori, buka detail, tambah produk, cek total, lalu tutup pembayaran. |
| Dapur | [KDS](../resources/views/kds/index.blade.php) memakai `data-ticket-id` dan `x-ref="board"`. `kdsApp.updateBoard` membaca letak lama, menunggu `$nextTick`, lalu menggeser kartu ke kolom baru dalam 430ms. `.kitchen-board` mengatur animasi awal. Coba maju dan mundur satu tahap serta tunggu sinkronisasi berikutnya. |

Uji juga dengan pengaturan sistem **Reduce motion**. Animasi baru memeriksa `prefers-reduced-motion`. Jika grafik kosong, periksa respons `GET /admin/dashboard/metrics?days=7` di Network saat masuk sebagai admin. Pesanan menunggu pembayaran tidak dihitung. Cek `paid_at`, status, zona waktu Asia/Jakarta, dan database aktif. Sampel penjualan lokal ikut dihitung di laporan. Jangan gunakan laporan sampel untuk pembukuan.

## 4. CRUD dengan contoh Kategori

CRUD berarti Create (tambah), Read (baca), Update (ubah), Delete (hapus). Telusuri [form kategori](../resources/views/admin/categories/index.blade.php), `adminCategoriesApp` di JS, [route](../routes/web.php), [CategoryController](../app/Http/Controllers/Admin/CategoryController.php), [model](../app/Models/Category.php) dan [tes katalog](../tests/Feature/Admin/AdminCatalogTest.php).

1. **Baca.** Buka `/admin/categories`. `index` mengambil data dan mengirimkannya ke Blade. Cari `sort_order` untuk mengikuti urutan tampil.
2. **Tambah.** `openCreate()` menyiapkan formulir kosong. `POST` memanggil `store`. Nama wajib, maksimal 100 karakter. Slug dibuat di server. Coba nama unik pada database latihan.
3. **Ubah.** Form edit mengirim ID dan `_method=PUT`. `update` memvalidasi ulang. Ubah urutan, muat ulang, lalu pastikan hasilnya tersimpan.
4. **Hapus.** Form memakai `@csrf` dan `@method('DELETE')`. `destroy` menolak kategori yang masih berisi menu. Coba hanya pada kategori latihan kosong.

**Latihan menambah kolom.** Contohnya deskripsi opsional untuk kategori. Buat migrasi baru dengan `php artisan make:migration add_description_to_categories_table --table=categories`. Tambahkan kolom nullable di `up` dan kebalikannya di `down`. Perbarui atribut model, aturan validasi `store` dan `update`, data `index`, nilai awal form Alpine, form Blade, lalu tes simpan, edit dan nilai kosong. Jika pelanggan harus melihatnya, tambahkan ke katalog KioskController dan template kiosk. Jangan mengubah migrasi lama yang sudah berjalan.

## 5. Dari pesanan ke laporan

Kiosk mengirim pesanan `pending_payment`. Kasir mencocokkan pembayaran dengan nomor pesanan. Cari `markPaid` di [OrderService](../app/Services/OrderService.php) dan `deductForOrder` di [InventoryService](../app/Services/InventoryService.php) untuk melihat pengurangan stok. QRIS demo adalah simulasi. KDS meneruskan `paid → preparing → ready → completed`. Gunakan alur `voidOrder` untuk mempelajari pembatalan sebelum mencoba perubahan stok. Jangan mengubah status langsung di tabel.

Data contoh ikut dihitung di laporan lokal. Untuk menelusuri pembaruan otomatis, cari `setupVisibilityPoll`. Interval normal untuk ketersediaan kiosk 15 detik, POS 5 detik, KDS dan antrean 4 detik, dashboard 30 detik.

### Menambah produk

1. Di Inventaris, periksa SKU, satuan, biaya dan stok. Buka Menu & BOM, pilih kategori, harga rupiah, foto 4:3, lalu tentukan jumlah bahan per porsi. Periksa juga bahan kemasan.
2. Atur grup modifier yang cocok. Periksa bahan ekstra dan selisih harga sebelum menawarkan pengganti susu.
3. Untuk katalog bawaan, pelajari [resep awal](../database/seeders/CatalogAndInventorySeeder.php) dan [empat tambahan](../database/seeders/CafeMenuSeeder.php). Perintah `php artisan db:seed --class=CafeMenuSeeder` hanya menambahkan produk yang belum ada berdasarkan nama atau slug. Produk yang dihapus secara lunak juga dilewati. Gunakan admin untuk mengubah produk yang sudah ada.
4. Foto bawaan ada di `public/images/menu/`. Hubungkan slug ke nomor foto melalui `imageUrl()` di [MenuItem](../app/Models/MenuItem.php). Foto unggahan mendapat prioritas. Uji harga dan tampilan di kiosk dan POS, lalu uji pengurangan bahan pada basis data latihan.

## 6. Menjalankan dan memeriksa perubahan

Jalankan `php artisan serve` dan `npm run dev` di dua terminal dari akar proyek setelah instalasi README. Lihat `php artisan route:list` untuk URL dan middleware, `storage/logs/` untuk galat server dan Console serta Network peramban untuk JavaScript dan respons HTTP. Periksa `git diff` sebelum menyimpan perubahan. Buat aset produksi dengan `npm run build`.

Gunakan salinan proyek dan basis data khusus pengujian yang kosong. Periksa koneksi efektif termasuk variabel lingkungan sebelum `composer ci:check` sebab tes bisa membuat ulang tabel. Jangan menjalankan `migrate:fresh` atau seeder lengkap pada basis data operasional. Tambahkan migrasi baru di `database/migrations/` bila struktur berubah. Contoh tes katalog ada di [SchemaAndSeederTest](../tests/Feature/SchemaAndSeederTest.php).

## 7. Indeks tindakan per controller

GET membaca layar atau data, POST mengirim tindakan, PUT dan PATCH mengubah, DELETE menghapus. Modul seperti laporan hanya menyediakan sebagian operasi. Periksa izin di [web.php](../routes/web.php) dan [settings.php](../routes/settings.php). Login dan pemulihan akun mengikuti [Fortify](../config/fortify.php). Halaman `settings/appearance` menggunakan view langsung.


### [KioskController](../app/Http/Controllers/Kiosk/KioskController.php)

| Metode | URL | Fungsi |
|---|---|---|
| GET | `/kiosk/pair/{token}` | `pair` |
| GET | `/kiosk` | `index` |
| GET | `/kiosk/availability` | `availability` |
| POST | `/kiosk/checkout` | `checkout` |
| GET | `/kiosk/orders/{order}/qris-status` | `qrisStatus` |
| POST | `/kiosk/orders/{order}/qris-regenerate` | `regenerateQris` |
| POST | `/kiosk/orders/{order}/qris-simulate-paid` | `simulateQrisPaid` |
| POST | `/kiosk/exit` | `verifyExitPin` |
| POST | `/kiosk/chat` | `chatWithAi` |

### [QueueDisplayController](../app/Http/Controllers/Display/QueueDisplayController.php)

| Metode | URL | Fungsi |
|---|---|---|
| GET | `/display/queue` | `index` |
| GET | `/display/queue/feed` | `feed` |

### [CashierShiftController](../app/Http/Controllers/Pos/CashierShiftController.php)

| Metode | URL | Fungsi |
|---|---|---|
| GET | `/pos/shift` | `index` |
| POST | `/pos/shift/open` | `open` |
| POST | `/pos/shift/close` | `close` |

### [PosController](../app/Http/Controllers/Pos/PosController.php)

| Metode | URL | Fungsi |
|---|---|---|
| GET | `/pos` | `index` |
| GET | `/pos/queue` | `queue` |
| POST | `/pos/orders` | `storeWalkInOrder` |
| POST | `/pos/orders/{order}/pay` | `settleKioskOrder` |
| POST | `/pos/orders/{order}/void` | `voidOrder` |

### [KdsController](../app/Http/Controllers/Kds/KdsController.php)

| Metode | URL | Fungsi |
|---|---|---|
| GET | `/kds` | `index` |
| GET | `/kds/tickets` | `tickets` |
| PATCH | `/kds/orders/{order}/status` | `transition` |

### [DashboardController](../app/Http/Controllers/Admin/DashboardController.php)

| Metode | URL | Fungsi |
|---|---|---|
| GET | `/admin/dashboard` | `index` |
| GET | `/admin/dashboard/metrics` | `metrics` |

### [ReportController](../app/Http/Controllers/Admin/ReportController.php)

| Metode | URL | Fungsi |
|---|---|---|
| GET | `/admin/reports` | `index` |
| GET | `/admin/reports/export` | `export` |

### [StaffController](../app/Http/Controllers/Admin/StaffController.php)

| Metode | URL | Fungsi |
|---|---|---|
| GET | `/admin/staff` | `index` |
| POST | `/admin/staff` | `store` |
| PUT | `/admin/staff/{staff}` | `update` |
| PATCH | `/admin/staff/{staff}/pin` | `updatePin` |

### [AuditLogController](../app/Http/Controllers/Admin/AuditLogController.php)

| Metode | URL | Fungsi |
|---|---|---|
| GET | `/admin/audit-logs` | `index` |

### [SettingsController](../app/Http/Controllers/Admin/SettingsController.php)

| Metode | URL | Fungsi |
|---|---|---|
| GET | `/admin/settings` | `index` |
| PUT | `/admin/settings` | `update` |
| POST | `/admin/settings/kiosk-devices` | `storeDevice` |
| PATCH | `/admin/settings/kiosk-devices/{kioskDevice}/toggle` | `toggleDevice` |
| POST | `/admin/settings/kiosk-devices/{kioskDevice}/rotate-token` | `rotateDeviceToken` |
| DELETE | `/admin/settings/kiosk-devices/{kioskDevice}` | `destroyDevice` |

### [CategoryController](../app/Http/Controllers/Admin/CategoryController.php)

| Metode | URL | Fungsi |
|---|---|---|
| GET | `/admin/categories` | `index` |
| POST | `/admin/categories` | `store` |
| PUT | `/admin/categories/{category}` | `update` |
| DELETE | `/admin/categories/{category}` | `destroy` |

### [MenuItemController](../app/Http/Controllers/Admin/MenuItemController.php)

| Metode | URL | Fungsi |
|---|---|---|
| GET | `/admin/menus` | `index` |
| POST | `/admin/menus` | `store` |
| PUT | `/admin/menus/{menuItem}` | `update` |
| PATCH | `/admin/menus/{menuItem}/toggle-availability` | `toggleAvailability` |
| PUT | `/admin/menus/{menuItem}/recipe` | `updateRecipe` |
| DELETE | `/admin/menus/{menuItem}` | `destroy` |

### [ModifierGroupController](../app/Http/Controllers/Admin/ModifierGroupController.php)

| Metode | URL | Fungsi |
|---|---|---|
| GET | `/admin/modifiers` | `index` |
| POST | `/admin/modifiers` | `store` |
| PUT | `/admin/modifiers/{modifierGroup}` | `update` |
| DELETE | `/admin/modifiers/{modifierGroup}` | `destroy` |
| POST | `/admin/modifiers/{modifierGroup}/options` | `storeOption` |
| PUT | `/admin/modifiers/{modifierGroup}/options/{modifierOption}` | `updateOption` |
| DELETE | `/admin/modifiers/{modifierGroup}/options/{modifierOption}` | `destroyOption` |

### [DistributorController](../app/Http/Controllers/Admin/DistributorController.php)

| Metode | URL | Fungsi |
|---|---|---|
| GET | `/admin/distributors` | `index` |
| POST | `/admin/distributors` | `store` |
| PUT | `/admin/distributors/{distributor}` | `update` |
| DELETE | `/admin/distributors/{distributor}` | `destroy` |

### [InventoryController](../app/Http/Controllers/Admin/InventoryController.php)

| Metode | URL | Fungsi |
|---|---|---|
| GET | `/admin/inventory` | `index` |
| POST | `/admin/inventory/ingredients` | `storeIngredient` |
| PUT | `/admin/inventory/ingredients/{ingredient}` | `updateIngredient` |
| POST | `/admin/inventory/ingredients/{ingredient}/restock` | `restock` |
| POST | `/admin/inventory/ingredients/{ingredient}/waste` | `waste` |
| POST | `/admin/inventory/ingredients/{ingredient}/opname` | `opname` |

### [ProfileController](../app/Http/Controllers/Settings/ProfileController.php)

| Metode | URL | Fungsi |
|---|---|---|
| GET | `/settings/profile` | `edit` |
| PATCH | `/settings/profile` | `update` |
| DELETE | `/settings/profile` | `destroy` |

### [SecurityController](../app/Http/Controllers/Settings/SecurityController.php)

| Metode | URL | Fungsi |
|---|---|---|
| GET | `/settings/security` | `edit` |
| PUT | `/settings/password` | `update` |
