# SIMPEL — Sistem Informasi Penyusunan Dokumen Pertanggungjawaban Perjalanan Dinas Elektronik

SIMPEL adalah aplikasi web internal **BPS Kabupaten Murung Raya** untuk menyusun seluruh dokumen pertanggungjawaban perjalanan dinas (perjadin) dari **satu kali pengisian data**, lalu memantau proses SPJ-nya sampai dibayar.

Pegawai cukup mengisi formulir bertahap (wizard). SIMPEL langsung menampilkan pratinjau dokumen resmi (Surat Tugas, SPD, Laporan, Surat Pernyataan, Daftar Pengeluaran Riil, Perincian Biaya, Kuitansi) yang bisa diunduh sebagai **PDF** atau **Word**, maupun dicetak langsung.

> Dokumen ini ditulis untuk developer dan asisten AI yang akan memelihara aplikasi. Bagian [Catatan penting untuk developer & AI](#catatan-penting-untuk-developer--ai) berisi aturan yang paling sering terlewat.

---

## Daftar isi

1. [Fitur utama](#fitur-utama)
2. [Alur kerja perjalanan dinas](#alur-kerja-perjalanan-dinas)
3. [Jenis perjalanan dinas & dokumen yang dihasilkan](#jenis-perjalanan-dinas--dokumen-yang-dihasilkan)
4. [Peran & hak akses](#peran--hak-akses)
5. [Teknologi](#teknologi)
6. [Struktur folder penting](#struktur-folder-penting)
7. [Model data](#model-data)
8. [Mesin dokumen (preview, PDF, Word, print)](#mesin-dokumen-preview-pdf-word-print)
9. [Instalasi lokal](#instalasi-lokal)
10. [Menjalankan tes](#menjalankan-tes)
11. [Deploy](#deploy)
12. [Catatan penting untuk developer & AI](#catatan-penting-untuk-developer--ai)
13. [Glosarium](#glosarium)

---

## Fitur utama

| Menu | Fungsi |
|---|---|
| **Dashboard** | Ringkasan jumlah perjadin per jenis dan posisi SPJ (PPK, PPSPM, Bendahara, Dikembalikan, Belum Diproses). |
| **Perjalanan Dinas Saya** | Daftar perjadin yang diajukan user yang sedang login. |
| **Semua Perjalanan Dinas** | Rekap seluruh perjadin, dengan modal **Lihat dokumen** (penampil PDF per dokumen, Custom Preview, Export PDF/Word), Copy sebagai draft, import Excel massal. |
| **Monitoring SPJ** | Pelacakan berkas SPJ: posisi, tanggal periksa PPK, SPP/SPM/SP2D, cara & status pembayaran, pengelompokan **GUP**, dan **Rincian Non-Perjadin** (input manual/import Excel tim keuangan). |
| **Rate Transport dan Akomodasi** | Tarif resmi (SK KPA) transport dalam kota dan akomodasi per kecamatan, plus dokumen pendukung yang bisa diunduh. Dipakai sebagai rekomendasi & peringatan di wizard. |
| **Manajemen Pengguna** *(admin)* | Kelola data **Pegawai**, **Mitra**, dan **Akun** login (termasuk import Excel, reset password, aktif/nonaktif, edit/hapus massal). Pegawai bisa diberi *peran pejabat* (Kepala Satker, PPK, PPSPM, Bendahara) yang otomatis mengisi penandatangan dokumen. |
| **Kelola Wilayah** *(admin)* | Daftar kabupaten/kota se-Indonesia dan desa/kelurahan se-Murung Raya (per kecamatan). Desa yang sering dipilih tampil sebagai rekomendasi. |
| **Penomoran SPD** *(admin)* | Pengaturan format & nomor urut SPD; nomor diambil otomatis saat perjadin diselesaikan. |
| **(dev) Semua Perjalanan Dinas** *(admin)* | Halaman uji coba fitur baru sebelum dirilis (unduh Word per dokumen, modal Preview). |
| **Feedback** | User mengirim masukan; admin melihat rekap & menandai tindak lanjut. |
| **Bantuan & FAQ** | Panduan penggunaan. |

Fitur pendukung di wizard:

- **Pratinjau langsung** setiap dokumen di samping formulir, tampil per lembar seperti print preview. *(Uji coba khusus administrator:* lembar pratinjau berukuran kertas asli lalu diperkecil proporsional sesuai lebar kolom, jadi susunan isinya tidak berubah mengikuti lebar jendela. Lihat `pratinjauUkuranTetap` & `skalaTetap` di `wizard.blade.php`.)
- **Penampil PDF** di modal Lihat dokumen & modal Review: tab per dokumen (urut kelengkapan dari kanan ke kiri, Kuitansi paling kanan), **Custom Preview** (centang dokumen yang mau ditampilkan sekaligus), toolbar thumbnail/halaman/zoom/putar/cari/print/unduh/layar penuh. PDF-nya sama persis dengan hasil Export.
- **Simpan draft kapan saja**, lalu **Selesai** saat data lengkap. Perjadin yang sudah selesai bisa **dibuka kembali** oleh pemiliknya.
- **Auto save**: setiap perubahan di form disimpan otomatis sebagai draft di belakang layar, 2 detik setelah user berhenti mengisi. User tidak perlu menunggu, dan indikator kecil di samping tombol Kembali menampilkan "Menyimpan…", "Tersimpan 10.32", atau "Gagal menyimpan · Coba lagi".
  - Cara kerja (lihat `simpanDraftAjax` & `jadwalkanAutoSimpan` di `wizard.blade.php`): perubahan dideteksi dari "jejak" isi form (semua field + file baru), dan kiriman diantre supaya draft baru tidak tercipta dua kali. Kiriman pertama membuat record, berikutnya jadi update. Tombol Simpan Draft/Selesai menunggu auto save yang sedang jalan.
  - Kalau masih ada perubahan yang belum tersimpan, browser meminta konfirmasi saat halaman ditutup.
  - Draft baru langsung tercipta begitu ada isian pertama.
- **Mitra baru** bisa diketik langsung di dropdown pelaksana (otomatis dibuat saat disimpan).
- **Pengeluaran Riil** disusun dari isian per bagian (Transportasi / Transport lokal / Menginap, moda, dari, ke, PP, tanggal), atau ditulis bebas. Kartu bisa disalin.
- **Dokumentasi foto**: unggah banyak foto, urutkan dengan drag, beri caption, **potong/putar** (Cropper.js), dan atur **ukuran foto** di Laporan (30–100%, rasio terkunci).
- **Uraian "Untuk pembayaran" Kuitansi** bisa disunting khusus untuk Kuitansi, dengan peringatan kalau terlalu panjang.
- **Mode malam**: saklar matahari/bulan di navbar (terang ↔ gelap), pilihan diingat per browser.

---

## Alur kerja perjalanan dinas

```
Buat Perjalanan Dinas (pilih jenis)
        │
        ▼
Wizard bertahap ── tiap langkah ada pratinjau dokumennya ──┐
  1. Data Umum & Surat Tugas                               │
  2. SPD (tidak ada untuk Dalam Kota ≤ 8 jam)              │  [Simpan] = draft (status_draft = draft_sesi1)
  3. Laporan & Dokumentasi                                 │
  4. Surat Pernyataan                                      │
  5. Pengeluaran Riil                                      │
  6. Rincian Biaya                                         │
  7. Kuitansi ─────────────────────────────────────────────┘
        │
        ▼
Modal Review (ringkasan + penampil PDF per dokumen / Custom Preview, Export)
        │
        ▼
[Selesai] → status_draft = selesai, nomor SPD diambil, data terkunci
        │
        ├─► Lihat (penampil PDF, bisa print/unduh) & Export PDF / Word dari tabel rekap
        └─► Monitoring SPJ (PPK → PPSPM → Bendahara → dibayar; bisa "Dikembalikan")
```

- Hanya **pemohon** (pemilik data) yang boleh mengubah, dan hanya selama belum `selesai` (`PerjalananDinas::bisaDiubahOleh`).
- Data yang sudah selesai bisa dibuka lagi lewat tombol **Buka Kembali** (`PATCH /perjalanan-dinas/{id}/buka-kembali`).
- **Copy** (`/perjalanan-dinas/create?from={id}`) menyalin data jadi draft baru. Nomor SPD, nomor Form Permintaan, tanggal laporan, tanggal pernyataan keterlambatan, dan uraian pembayaran sengaja **tidak** ikut disalin.

---

## Jenis perjalanan dinas & dokumen yang dihasilkan

| Kode `jenis_perjadin` | Label | Catatan |
|---|---|---|
| `biasa` | Biasa (luar kota) | Asal/tujuan diisi tingkat kabupaten/kota. |
| `dalam_kota_kurang_8_jam` | Dalam Kota ≤ 8 Jam | **Tanpa SPD**; Pengeluaran Riil ditulis bebas. |
| `dalam_kota_lebih_8_jam` | Dalam Kota > 8 Jam | Asal/tujuan diisi tingkat desa/kelurahan se-Murung Raya. |

| Dokumen | Kunci (kode) | Keterangan singkat |
|---|---|---|
| Surat Tugas | `surat-tugas` | Hanya **pratinjau** HTML ber-watermark; tidak dibuat PDF, tidak ditawarkan di Export/Custom Preview. |
| Surat Perjalanan Dinas (SPD) | `spd` | **Wajib 1 lembar** F4/Folio (margin cetak 15 mm), huruf Bookman Old Style; sel tabel & blok tanda tangan sengaja dirapatkan. Tidak ikut saat Export **digabung**. |
| Laporan Hasil Perjalanan Dinas | `laporan` | Mengalir ke beberapa halaman; Dokumentasi foto selalu mulai di halaman baru. |
| Surat Pernyataan | `pernyataan` | Satu lembar per kondisi yang dicentang (tidak pakai kendaraan dinas, tidak menginap di hotel, keterlambatan tagihan; khusus > 8 jam ada pernyataan lebih dari 8 jam). Kosong = tidak diexport. |
| Daftar Pengeluaran Riil | `pengeluaran` | Mengalir ke beberapa halaman; 2 uraian diusahakan muat 1 lembar. |
| Perincian Biaya | `rincian` | **Wajib 1 lembar** (margin "Narrow" 1,27 cm, huruf 9,5 pt). |
| Kuitansi | `kuitansi` | **Wajib 1 lembar**; dirapatkan bertahap kalau isinya panjang. |

---

## Peran & hak akses

Peran disimpan di kolom `users.role` dan diperiksa middleware `role:` (`app/Http/Middleware/EnsureUserHasRole.php`). Menu sidebar dibatasi lewat `config/menu.php`.

| Peran | Akses |
|---|---|
| `administrator` | Semua menu, termasuk Manajemen Pengguna, Kelola Wilayah, Penomoran SPD, halaman (dev), dan kelola rate. |
| `pegawai`, `user` | Dashboard, perjadin (milik sendiri bisa diubah), Monitoring SPJ, Rate (lihat), Feedback, Bantuan. |

Setiap akun terhubung ke satu data pegawai (`users.id_pegawai_mitra`). User tanpa data pegawai diarahkan ke halaman Profil sebelum bisa membuat perjadin.

---

## Teknologi

**Backend**

- PHP **8.3**, Laravel **13**
- MySQL (produksi/lokal), SQLite in-memory (tes)
- `barryvdh/laravel-dompdf`: render PDF di server
- `phpoffice/phpword`: pembuatan dokumen Word (.docx)
- `phpoffice/phpspreadsheet`: import/export Excel (template pegawai, mitra, perjadin, rincian non-perjadin)
- Pest 4 untuk tes

**Frontend** (tanpa build step untuk halaman aplikasi; aset di `public/assets`)

- Template admin berbasis Bootstrap 5 (`public/assets/vendor`, tema terang & gelap)
- jQuery, Select2, Flatpickr, bs-stepper, SortableJS, DataTables, SweetAlert2, Toastr
- Dimuat dari CDN saat dibutuhkan: Cropper.js 1.6.2 (atur foto), pdf-lib 1.17.1 (gabung PDF), PDF.js 3.11.174 (penampil PDF)
- Tailwind/Vite/Alpine hanya sisa scaffolding Laravel Breeze (halaman auth). Halaman utama tidak membutuhkannya.

---

## Struktur folder penting

```
app/
  Http/Controllers/
    PerjalananDinasController.php   # wizard: create/store/edit/update, import Excel, AJAX dokumentasi
    DokumenExportController.php     # HTML dokumen → PDF (dompdf), inline foto & font Bookman
    DokumenWordController.php       # unduh .docx (per dokumen / gabungan)
    MonitoringSpjController.php     # Monitoring SPJ + rincian non-perjadin
    GupController.php               # pengelompokan GUP
    PegawaiMitraController.php, UserController.php, WilayahController.php,
    PenomoranSpdController.php, RateController.php, FeedbackController.php, ...
  Models/                           # lihat bagian Model data
  Services/DokumenWord.php          # penyusun semua dokumen Word (PHPWord)
config/menu.php                     # menu sidebar + peran yang boleh melihat
database/
  migrations/                       # skema (selalu tambah migrasi baru, jangan ubah yang lama)
  seeders/                          # data awal pegawai/akun, wilayah, rate transport & akomodasi
public/assets/
  js/dokumen-perjadin.js            # ★ renderer semua dokumen (window.DokumenPerjadin)
  js/penampil-pdf.js                # penampil PDF (window.PenampilPdf) untuk modal Lihat/Review
  css/dokumen-perjadin.css          # ★ gaya lembar dokumen (dipakai preview, print & PDF)
  css/mode-gelap.css                # penyesuaian komponen untuk mode malam + gaya saklar tema
  css/notifikasi.css                # tampilan notifikasi toastr (kartu putih, ikon, garis aksen)
  js/sweetalert-helpers.js          # swalToast/swalError/swalWarning + penerjemah error (errorDariRespons, pesanUntukPengguna)
  vendor/                           # template UI (core.css, theme-default.css, *-dark.css)
resources/
  fonts/                            # Bookman Old Style (BOOKOS*.TTF) untuk PDF di server Linux
  views/
    layouts/app.blade.php           # layout utama (pemilih tema ada di <head>)
    errors/                         # halaman error ramah (403, 404, 413, 419, 429, 500, 503)
    components/                     # sidebar, navbar, breadcrumb, footer
    perjalanan-dinas/wizard.blade.php   # ★ formulir bertahap + seluruh JS-nya
    perjalanan-dinas/_rekap-table.blade.php  # tabel rekap + modal Lihat dokumen (penampil PDF, Custom Preview, Export)
lang/id/                            # pesan validasi & login bahasa Indonesia + nama field (attributes)
routes/web.php                      # semua rute (grup auth & grup administrator)
tests/Feature/                      # tes Pest per fitur
```

---

## Model data

Primary key memakai nama deskriptif (mis. `id_perjalanan_dinas`), bukan `id`.

| Model (tabel) | Isi | Relasi |
|---|---|---|
| `PerjalananDinas` (`perjalanan_dinas`) | Data inti: nomor & tanggal ST, perihal, pelaksana, tanggal mulai–selesai, asal/tujuan, pembebanan (MAK), SPD, penandatangan ST/PPK/Bendahara, `status_draft` (`draft_sesi1` / `selesai`) | `hasMany` RincianBiaya, PengeluaranRiil, SuratPernyataan, Dokumentasi; `hasOne` Kuitansi, LaporanPerjadin, MonitoringSpj |
| `RincianBiaya` | Komponen uang harian / transport / penginapan (nominal + jumlah hari) | → PerjalananDinas |
| `PengeluaranRiil` | `uraian` (kalimat jadi), `susunan` (JSON isian penyusun, null = ditulis bebas), `jenis` (`transportasi`/`akomodasi`), `nominal` | → PerjalananDinas |
| `Kuitansi` | `tanggal_kuitansi`, `uraian_pembayaran` (null = otomatis) | → PerjalananDinas |
| `SuratPernyataan` | `jenis_kondisi`, `keterangan`, `tanggal` (khusus keterlambatan) | → PerjalananDinas |
| `LaporanPerjadin` | Kesimpulan, tindak lanjut, tanggal laporan | → PerjalananDinas |
| `Dokumentasi` | File foto/PDF, caption, `urutan`, `skala` (ukuran tampil 30–100%) | → PerjalananDinas |
| `MonitoringSpj` | Posisi SPJ, SPP/SPM/SP2D, pembayaran; juga baris **rincian non-perjadin** (tanpa perjadin) | → PerjalananDinas (opsional), → Gup |
| `Gup` | Kelompok pengajuan GUP | `hasMany` MonitoringSpj |
| `PegawaiMitra` | Pegawai & mitra (`status_kepegawaian`), NIP, jabatan, pangkat/golongan, `peran_pejabat` | dipakai sebagai pelaksana/penandatangan |
| `User` | Akun login, `role`, `id_pegawai_mitra` | → PegawaiMitra |
| `JenisKegiatan` | Daftar jenis kegiatan + teks saran (perihal, uraian laporan) | |
| `PenomoranSpd` | Format & nomor urut SPD | |
| `WilayahKabupatenKota`, `WilayahDesa` | Referensi wilayah; `jumlah_dipilih` untuk rekomendasi | |
| `RateTransport`, `RateAkomodasi`, `SatuanBiaya` | Tarif resmi untuk rekomendasi & peringatan | |
| `Feedback` | Masukan pengguna + status tindak lanjut | |

Data untuk dokumen dibentuk oleh `PerjalananDinas::toPreviewData()` (dipakai renderer JS & Word). Data untuk mengisi formulir edit dibentuk oleh `PerjalananDinas::toFormPrefill()`.

---

## Mesin dokumen (preview, PDF, Word, print)

Dokumen dihasilkan lewat dua jalur. Keduanya harus menghasilkan tampilan yang sama.

### 1. HTML → pratinjau / PDF / print (`public/assets/js/dokumen-perjadin.js`)

- `window.DokumenPerjadin.render*()` (`renderSuratTugas`, `renderSpd`, `renderRincianBiaya`, `renderPengeluaranRiil`, `renderKuitansi`, `renderPernyataan`, `renderLaporan`) mengubah objek data jadi HTML dokumen.
- `renderPaginated(html, paperClass)` memecah HTML jadi lembar-lembar `.dokumen-preview` (A4 / F4) dengan mengukur tinggi isi di DOM tersembunyi:
  - **`data-satu-halaman`** (Kuitansi, Perincian Biaya): dokumen dirapatkan bertahap (`TINGKAT_RAPAT`: buang baris kosong opsional → kecilkan margin → rapatkan ruang tanda tangan → kecilkan huruf) sampai muat 1 lembar.
  - **`data-alir-halaman`** (Laporan, Pengeluaran Riil): isi dialirkan ke beberapa halaman oleh `alirkanHalaman`. Setiap anak langsung adalah blok dengan `data-blok`:
    - `utuh`: tidak boleh terpotong.
    - `teks`: dipotong per kata.
    - `daftar`: dipotong per kata; butir yang terpotong berlanjut tanpa nomor.
    - `tabel`: dipotong per baris, atau per `<tbody>` kalau ada beberapa.
  - Tinggi halaman yang dipakai hanya 96% (`CADANGAN_TINGGI_HALAMAN`) sebagai cadangan selisih browser vs dompdf.
- **PDF**: `exportAsPdfHd` / `exportGabunganPdfHd` mengirim HTML lengkap (`buildDokumenHtmlDocument`) ke `POST /dokumen/export-pdf`. Server merendernya dengan dompdf (`DokumenExportController`): foto di-inline dari disk dan font Bookman didaftarkan dari `resources/fonts`. Gabungan beberapa dokumen digabung di browser dengan pdf-lib.
- **Penampil PDF** (`public/assets/js/penampil-pdf.js`): `DokumenPerjadin.buatPdfGabunganHd(items, ...)` membuat PDF lewat jalur yang sama dengan Export (bytes, tidak diunduh), lalu `PenampilPdf.buka(wadah, bytes, { namaFile })` menampilkannya dengan PDF.js. Print dari toolbar memakai iframe tersembunyi (`PenampilPdf.cetak`). PDF per tab disimpan sementara (cache) selama modal terbuka.
- Pembantu urutan: `urutkanBerkas` (urutan kelengkapan SPJ: Kuitansi, Rincian, Pengeluaran, Pernyataan, Laporan, SPD — untuk daftar Export/Custom Preview & urutan halaman gabungan), `urutkanTabDokumen` (urutan tab: kebalikannya, Surat Tugas paling kiri), `dokumenUntukCetak` (dokumen yang boleh dibuat PDF: tanpa Surat Tugas & pernyataan kosong).
- `pilihDokumenExport` adalah jendela pilih format (PDF/Word), dokumen, dan cara unduh (terpisah/gabung).

### 2. Word (`app/Services/DokumenWord.php`)

- `DokumenWord::buat($perjalananDinas, 'semua' | 'kuitansi' | [...])` menyusun .docx dengan PHPWord dari **data tersimpan** di database. Karena itu Word baru tersedia setelah data pernah disimpan.
- Jika lebih dari satu dokumen diminta (gabung), Surat Tugas & SPD dibuang (`TIDAK_DIGABUNG`).
- Ukuran memakai twip untuk lebar dan pt untuk huruf. Baris baru ditulis sebagai paragraf terpisah supaya rata kiri-kanan tidak meregang. Blok tanda tangan ditulis sebagai paragraf (bukan tabel) supaya tidak muncul halaman kosong di akhir.

> **Aturan emas:** setiap perubahan isi/format dokumen harus diterapkan di **kedua** jalur: renderer JS (pratinjau + PDF) dan `DokumenWord.php` (Word).

---

## Instalasi lokal

Contoh berikut memakai **Laragon** di Windows (MySQL + PHP 8.3). Cara lain dengan PHP & MySQL juga bisa.

```bash
git clone <url-repo> simpel
cd simpel
composer install
cp .env.example .env          # Windows: copy .env.example .env
php artisan key:generate
```

Atur `.env`:

```dotenv
APP_NAME=SIMPEL
APP_URL=http://localhost:8000      # sesuaikan dengan alamat yang dipakai di browser
DB_CONNECTION=mysql
DB_DATABASE=simpel
DB_USERNAME=root
DB_PASSWORD=
```

Lalu:

```bash
php artisan migrate --seed    # skema + data awal (pegawai/akun, wilayah, rate)
php artisan storage:link      # agar foto dokumentasi bisa diakses
php artisan serve             # buka http://localhost:8000
```

Catatan:

- Akun awal dibuat oleh `database/seeders/DatabaseSeeder.php` dari `database/seeders/data/template_pegawai.xlsx`. Minta kredensialnya ke administrator; jangan menyimpan password di repo.
- Penampil PDF, gabung PDF, dan atur foto memuat PDF.js, pdf-lib & Cropper.js dari CDN, jadi butuh koneksi internet.
- `npm install` hanya perlu untuk halaman auth bawaan Breeze atau untuk menjalankan uji browser (Puppeteer).

---

## Menjalankan tes

```bash
php artisan test                          # semua tes (SQLite in-memory, tidak menyentuh MySQL)
php artisan test tests/Feature/NomorSpdTest.php
```

Tes ada di `tests/Feature/`, satu file per fitur (mis. `UraianPembayaranTest`, `SkalaDokumentasiTest`, `SusunanPengeluaranTest`, `DevExportWordTest`). Tes dokumen Word membuka `.docx` hasil `DokumenWord` dan memeriksa isi `word/document.xml`.

---

## Deploy

### Hosting (cPanel / shared hosting dengan terminal)

Alur yang dipakai: push ke GitHub, lalu jalankan skrip deploy di server (mode maintenance → `git pull` → kembali online).

```bash
cd ~/<folder-aplikasi>
./deploy.sh                       # atau: php artisan down && git pull && php artisan up
php artisan migrate --force       # WAJIB setiap kali ada file migrasi baru
php artisan config:cache && php artisan route:cache   # opsional
```

- Composer di hosting dijalankan lewat `php ~/composer.phar ...` bila perintah `composer` tidak tersedia.
- Jika `git pull` gagal karena `composer.json`/`composer.lock` berubah di server, kembalikan dulu dengan `git checkout -- composer.json composer.lock`.
- Batas upload foto di aplikasi 10 MB per file. Kalau hosting membatasi lebih kecil, naikkan `upload_max_filesize` dan `post_max_size` di pengaturan PHP hosting.
- Foto dokumentasi dikompres otomatis di browser saat dipilih (`kompresFoto` di `wizard.blade.php`): sisi terpanjang maks. 2000 px, JPEG kualitas 0,85, biasanya ±300 KB–1 MB per foto. Tujuannya supaya total kiriman form tidak melewati `post_max_size`. File PDF dan foto yang sudah kecil tidak diubah.
- Kalau kiriman tetap melewati `post_max_size`, `PostTooLargeException` ditangani di `bootstrap/app.php` dan user melihat pesan "Data terlalu besar" yang menyebut batas server, bukan halaman error mentah.

### Docker (mis. Render)

`Dockerfile` + `docker-entrypoint.sh` menyiapkan PHP 8.3 CLI dengan ekstensi `pdo_mysql`, `mbstring`, `zip`, `gd`. Saat container start, entrypoint menjalankan `migrate --force`, `storage:link`, cache config/route, lalu `php artisan serve` di `$PORT` (default 10000). Sertifikat CA MySQL cloud bisa diberikan lewat env `MYSQL_SSL_CA_CONTENT`.

---

## Catatan penting untuk developer & AI

**Keamanan data produksi**

- **Jangan** menjalankan `migrate:fresh`, `migrate:refresh`, `db:wipe`, atau menghapus isi `storage/` di server. Data perjadin dan foto tidak boleh hilang.
- **Jangan** menimpa `.env` di server.
- Perubahan skema **selalu lewat migrasi baru** yang bersifat menambah (kolom `nullable`/ber-default), supaya data lama tetap valid.

**Dokumen**

- Ubah renderer JS **dan** `DokumenWord.php` bersamaan (lihat [aturan emas](#2-word-appservicesdokumenwordphp)).
- `dokumen-perjadin.css` dipakai di layar, print, **dan** dompdf. dompdf tidak mendukung `object-fit`, `calc()`, CSS variables, atau `aspect-ratio`; tulis gaya yang tetap benar tanpa fitur-fitur itu.
- Selalu cek dokumen di **PDF hasil server** (dompdf), bukan hanya pratinjau layar: pratinjau F4 di layar memakai jarak tepi ±7 mm, sedangkan PDF memakai margin 15 mm, jadi dokumen yang tampak muat di layar bisa meluber di PDF (pernah terjadi pada SPD).
- Dokumen wajib 1 lembar: **SPD, Perincian Biaya, Kuitansi**. Setelah mengubah isinya, pastikan PDF & Word tetap 1 lembar.
- Pratinjau di wizard memakai data form (belum tersimpan); Word memakai data tersimpan.
- Teks isian user mendukung miring ala WhatsApp: `_teks_` ditulis miring di semua dokumen.

**Frontend**

- Aset JS/CSS dimuat dengan cache-busting `?v={{ filemtime(...) }}`, jadi tidak perlu build. Setelah deploy cukup Ctrl+F5.
- `public/assets/js/forms-selects.js` meng-inisialisasi semua elemen ber-class `select2` saat halaman siap. Select2 buatan sendiri jangan diberi class `select2`, atau inisialisasi di dalam `$(function () { ... })` setelahnya.
- Elemen yang dibuat lewat JS di mode **view** dikunci oleh blok terakhir di `wizard.blade.php`. Tambahkan elemen baru sebelum blok itu.
- Mode malam: `<html>` diberi class `dark-style` dan stylesheet tema ditukar ke versi `-dark` (`window.SimpelTema` di `layouts/app.blade.php`, saklar `#saklar-tema` di `components/navbar.blade.php`; pilihan tersimpan di localStorage `simpel-tema`). Warna yang ditulis manual di halaman perlu padanan di `public/assets/css/mode-gelap.css`. Lembar dokumen sengaja tetap putih.
- **Pesan error untuk user** harus berbahasa Indonesia yang sederhana, formal, dan memberi solusi bila ada. Pesan teknis (status HTTP, "Failed to fetch", pesan bawaan Laravel berbahasa Inggris) tidak boleh tampil apa adanya.
  - Validasi: `lang/id/validation.php`. `config/app.php` memakai `locale = 'id'` langsung, tidak lewat `APP_LOCALE`. Field baru sebaiknya ditambahkan ke `attributes` agar namanya tampil rapi.
  - Halaman error: `resources/views/errors/*.blade.php`.
  - Error AJAX: `bootstrap/app.php` mengubah pesan JSON 401/403/404/419/429/5xx menjadi kalimat ramah. Pesan 5xx tetap detail saat `APP_DEBUG=true`.
  - Di JS: setelah `fetch` yang gagal, gunakan `throw await errorDariRespons(res)`. Di `catch`, tampilkan `swalError(pesanUntukPengguna(e, 'cadangan'), 'Judul singkat apa yang gagal')`. Untuk peringatan, gunakan `swalWarning(pesan, judul)`.

**Dokumentasi**

- **Setiap perubahan kode, perbarui README ini** bila menyentuh hal yang tercatat di sini: fitur/menu, alur, aturan dokumen, struktur folder, model/kolom data, dependensi/CDN, langkah instalasi/deploy, atau catatan penting. README yang usang lebih menyesatkan daripada tidak ada.
- Ada migrasi baru? Catat bahwa `php artisan migrate --force` wajib dijalankan saat deploy (lihat [Deploy](#deploy)).

**Konvensi kode**

- Penamaan variabel, fungsi, dan komentar banyak memakai **Bahasa Indonesia** (mis. `simpanDataTerkait`, `bisaDiubahOleh`, `alirkanHalaman`). Ikuti gaya ini.
- Komentar menjelaskan **alasan** keputusan (terutama soal dompdf/Word). Pertahankan dan perbarui kalau logikanya berubah.
- Setiap fitur baru disertai tes Pest di `tests/Feature/`.

---

## Glosarium

| Istilah | Arti |
|---|---|
| **Perjadin** | Perjalanan dinas. |
| **ST** | Surat Tugas. |
| **SPD** | Surat Perjalanan Dinas. |
| **SPJ** | Surat Pertanggungjawaban: berkas bukti pengeluaran perjadin. |
| **PPK** | Pejabat Pembuat Komitmen. |
| **PPSPM** | Pejabat Penanda Tangan Surat Perintah Membayar. |
| **KPA** | Kuasa Pengguna Anggaran. |
| **MAK / Pembebanan** | Mata Anggaran Kegiatan (akun anggaran), mis. `GG.2902.BMA.006.530.B.524113`. |
| **SPP / SPM / SP2D** | Surat Permintaan Pembayaran / Surat Perintah Membayar / Surat Perintah Pencairan Dana. |
| **GUP** | Ganti Uang Persediaan: mekanisme penggantian uang yang sudah dibayarkan bendahara. |
| **LS** | Pembayaran Langsung (LS Bendahara / LS KPPN). |
| **Translok** | Transport lokal (biaya transport di dalam lokasi tujuan). |
| **PP** | Pulang-pergi. |
| **Pengeluaran Riil** | Biaya yang dikeluarkan tanpa bukti resmi, dinyatakan lewat Daftar Pengeluaran Riil. |
| **Mitra** | Mitra statistik (bukan pegawai) yang bisa menjadi pelaksana perjadin. |
| **Satker** | Satuan kerja: `668650 - Badan Pusat Statistik Kabupaten Murung Raya`. |
