@extends('layouts.app')

@section('title', $mode === 'edit' ? 'Ubah Perjalanan Dinas' : ($mode === 'view' ? 'Lihat Perjalanan Dinas' : 'Buat Perjalanan Dinas'))

@php
    $jenisLabel = match ($jenis) {
        'biasa' => 'Perjalanan Dinas Biasa',
        'dalam_kota_kurang_8_jam' => 'Dalam Kota ≤ 8 Jam',
        'dalam_kota_lebih_8_jam' => 'Dalam Kota > 8 Jam',
        default => 'Perjalanan Dinas',
    };
    $halamanLabel = match ($mode) {
        'edit' => 'Ubah Perjalanan Dinas',
        'view' => 'Lihat Perjalanan Dinas',
        default => 'Buat Perjalanan Dinas',
    };
@endphp

@push('page-css')
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/bs-stepper/bs-stepper.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/select2/select2.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/flatpickr/flatpickr.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/css/dokumen-perjadin.css') }}?v={{ filemtime(public_path('assets/css/dokumen-perjadin.css')) }}" />
    <style>
        .bs-stepper .bs-stepper-content {
            padding: 1.5rem 0 0;
        }

        /* Jenis "> 8 jam"/"biasa" punya 7 step (termasuk SPD) — di layar sempit baris
           step ini bisa lebih lebar dari kartunya. Biar tidak keluar layout, jadikan
           scrollable ke samping alih-alih overflow/terpotong. */
        #wizard-stepper .bs-stepper-header {
            flex-wrap: nowrap;
            overflow-x: auto;
            overflow-y: hidden;
            position: sticky;
            top: 3.875rem;
            z-index: 5;
            background: #fff;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.08);
        }

        #wizard-stepper .bs-stepper-header .step,
        #wizard-stepper .bs-stepper-header .line {
            flex-shrink: 0;
        }

        .wizard-form-card {
            border: 1px solid #e7e7e9;
        }

        /* top disamakan dengan tinggi navbar + header stepper yang sticky, biar preview
           tidak nyangkut di belakangnya. max-height + overflow-y bikin panel preview
           punya scrollbar sendiri kalau dokumennya lebih tinggi dari sisa layar. */
        .preview-sticky {
            position: sticky;
            top: calc(3.875rem + 3.75rem);
            max-height: calc(100vh - 3.875rem - 3.75rem - 1rem);
            overflow-y: auto;
        }

        /* Judul + tab dokumen + tombol Export di modal Review dibekukan di atas
           (sticky ke .modal-body yang scroll-nya sendiri, lihat modal-dialog-scrollable),
           biar tetap kelihatan & bisa diklik walau preview dokumennya discroll panjang.
           .modal-body padding-top-nya 1.5rem (24px) — padding itu tetap bagian dari area
           scroll (konten yang discroll tetap lewat situ), jadi kalau sticky-nya cuma
           "top:0" bakal nyisain celah 24px di atas toolbar tempat dokumen yang discroll
           masih keintip. Margin negatif + padding sebesar padding parent "menarik" balok
           toolbar sampai ke tepi asli area scroll, jadi latar putihnya benar-benar nutup
           semua, bukan cuma teksnya doang. */
        #modal-review-toolbar-sticky {
            position: sticky;
            top: -1.5rem;
            z-index: 20;
            background: #fff;
            padding-top: 1.5rem;
            margin-top: -1.5rem;
            padding-bottom: 1rem;
            margin-bottom: 0.25rem;
            border-bottom: 1px solid #dfe3f0;
        }

        /* Isi preview modal Review: penampil PDF (public/assets/js/penampil-pdf.js), sama seperti
           modal Lihat dokumen di tabel rekap. Surat Tugas tetap pratinjau HTML ber-watermark. */
        /* Tingginya = area scroll modal dikurangi baris tab yang menempel (sticky), supaya
           penampil (termasuk toolbarnya) muat utuh di bawah baris tab. */
        #modal-review-wadah { height: calc(100vh - 20.5rem); min-height: 380px; }
        .review-st { height: 100%; display: flex; flex-direction: column; border-radius: 10px; overflow: hidden; border: 1px solid #d5dae5; }
        .review-st .dokumen-preview-pages { flex: 1; overflow: auto; border-radius: 0; }
        .review-info { display: flex; align-items: center; gap: .4rem; padding: .45rem .85rem; font-size: .8rem; background: #fff8e6; color: #8a6d1d; }
        .review-kosong { height: 100%; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: .5rem; color: #8a8d93; background: #f1f0f2; border-radius: 10px; text-align: center; padding: 1rem; }
        .review-kosong i { font-size: 2rem; }
        .custom-preview-menu { min-width: 260px; }
        .custom-preview-judul { font-size: .72rem; font-weight: 600; text-transform: uppercase; letter-spacing: .5px; color: #8a8d93; }
        .custom-preview-hitung { font-size: .75rem; color: #8a8d93; }
        .custom-preview-menu .form-check { margin: 0; padding: .4rem 1rem .4rem 2.6rem; cursor: pointer; }
        .custom-preview-menu .form-check:hover { background: rgba(37, 99, 235, .06); }
        .custom-preview-menu .form-check-label { cursor: pointer; width: 100%; }
        .custom-preview-menu .custom-preview-semua { font-weight: 600; border-bottom: 1px solid rgba(0, 0, 0, .06); }
        .dark-style .review-st { border-color: #434968; }
        .dark-style .review-info { background: #3d3520; color: #e8c872; }
        .dark-style .review-kosong { background: #1c1f2e; color: #a0a6c8; }
        .dark-style .custom-preview-menu .custom-preview-semua { border-color: #434968; }

        .btn-remove-row {
            line-height: 1;
        }

        /* Pengeluaran Riil: tiap baris (uraian + jenis + nominal) jadi 1 kartu yang bisa
           di-drag lewat pegangan di kirinya untuk mengubah urutan. */
        .pengeluaran-kartu {
            display: flex;
            gap: 0.5rem;
            padding: 0.75rem 0.75rem 0.75rem 0.5rem;
            margin-bottom: 0.75rem;
            background: #fff;
            border: 1px solid #e3e1e8;
            border-radius: 0.5rem;
        }
        .pengeluaran-kartu:last-child { margin-bottom: 0; }
        .pengeluaran-pegangan {
            flex: 0 0 auto;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.25rem;
            padding-top: 0.15rem;
            color: #a5a3ae;
            cursor: grab;
            user-select: none;
        }
        .pengeluaran-pegangan:active { cursor: grabbing; }
        .pengeluaran-nomor {
            font-size: 0.75rem;
            font-weight: 600;
            color: #6f6b7d;
        }
        .pengeluaran-isi { flex: 1 1 auto; min-width: 0; }
        .pengeluaran-tipe .btn.active {
            background: #1B449C !important;
            border-color: #1B449C !important;
            color: #fff !important;
        }
        /* Kalimat uraian hasil susunan (mode otomatis). */
        .pengeluaran-hasil {
            padding: 0.45rem 0.65rem;
            min-height: 2.4rem;
            background: #f6f7fb;
            border: 1px dashed #d4d8e5;
            border-radius: 0.375rem;
            font-size: 0.8125rem;
            line-height: 1.4;
            color: #444050;
        }
        .pengeluaran-kartu .select2-container .select2-selection__rendered { font-size: 0.8125rem; }
        .pengeluaran-ghost {
            opacity: 0.45;
            border-style: dashed;
            border-color: #1B449C;
        }

        /* Tombol "x" di pojok kanan atas tiap thumbnail Dokumentasi, untuk menghapus
           file yang sudah dipilih/diunggah tanpa perlu buka ulang dialog file. */
        .dokumentasi-thumb {
            padding-top: 1.1rem !important;
        }

        .dokumentasi-hapus {
            position: absolute;
            top: -6px;
            right: -6px;
            width: 20px;
            height: 20px;
            padding: 0;
            border: none;
            border-radius: 50%;
            background: #dc3545;
            color: #fff;
            font-size: 0.65rem;
            line-height: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }

        .dokumentasi-hapus:hover {
            background: #bb2d3b;
        }

        /* Urutan foto bisa diatur dengan drag (SortableJS): kursor "grab", nomor urut di
           pojok kiri atas, dan bayangan pudar di posisi tujuan saat digeser. */
        #dokumentasi-preview-list .dokumentasi-thumb {
            cursor: grab;
            background-color: #fff;
            transition: box-shadow 0.15s ease;
        }

        #dokumentasi-preview-list .dokumentasi-thumb:hover {
            box-shadow: 0 2px 8px rgba(37, 99, 235, 0.15);
        }

        #dokumentasi-preview-list .dokumentasi-thumb input {
            cursor: text;
        }

        .dokumentasi-nomor {
            position: absolute;
            top: -6px;
            left: -6px;
            min-width: 20px;
            height: 20px;
            padding: 0 4px;
            border-radius: 10px;
            background: #2563eb;
            color: #fff;
            font-size: 0.7rem;
            font-weight: 600;
            line-height: 20px;
        }

        /* Tombol "Atur foto" (crop/zoom/putar) di bawah thumbnail foto Dokumentasi. */
        .dokumentasi-atur {
            display: block;
            width: 100%;
            margin-top: 4px;
            padding: 1px 4px;
            font-size: 0.7rem;
            line-height: 1.4;
            border: 1px solid #2563eb;
            border-radius: 4px;
            background: #fff;
            color: #2563eb;
            cursor: pointer;
        }

        .dokumentasi-atur:hover {
            background: rgba(37, 99, 235, 0.08);
        }

        /* Jendela Atur Foto (Cropper.js). */
        .atur-foto-wadah {
            height: 60vh;
            background: #f1f1f3;
        }

        .atur-foto-wadah img {
            display: block;
            max-width: 100%;
        }

        .atur-foto-alat {
            display: flex;
            flex-wrap: wrap;
            gap: 0.4rem;
            justify-content: center;
            margin-top: 0.75rem;
        }

        .atur-foto-alat .btn.active {
            background: #1B449C !important;
            border-color: #1B449C !important;
            color: #fff !important;
        }

        /* Pilihan ukuran foto di Laporan (di bawah caption tiap thumbnail). */
        .dokumentasi-skala-label {
            margin-top: 4px;
            font-size: 0.68rem;
            color: #8a8d93;
            text-align: left;
        }

        .dokumentasi-skala {
            padding-top: 1px;
            padding-bottom: 1px;
            font-size: 0.75rem;
        }

        .dokumentasi-ghost {
            opacity: 0.4;
            border: 1px dashed #2563eb !important;
        }

        /* Tanda bintang merah field wajib (cuma wajib saat "Selesai & Simpan", lihat
           isDataWajibLengkap — draft boleh kosong, tapi tetap ditandai dari awal biar
           user tahu apa yang bakal diminta lengkap nanti). */
        .required-mark {
            color: #dc3545;
            margin-left: 0.15rem;
        }

        /* Pesan error di bawah field wajib yang masih kosong — baru muncul setelah
           field-nya "disentuh" (blur/ganti nilai), bukan langsung pas halaman dibuka,
           supaya form baru tidak langsung penuh tulisan merah dari awal. */
        .field-error {
            display: none;
            color: #dc3545;
            font-size: 0.8125rem;
            margin-top: 0.25rem;
        }

        .field-error.show {
            display: block;
        }

        /* Step yang semua field wajibnya sudah lengkap: nomornya tetap kelihatan (bukan
           diganti ikon), cuma warnanya jadi gaya "label" hijau muda (sama seperti
           .bg-label-success di tema ini) — bukan hijau solid, biar tidak terlalu
           mencolok dibanding step yang lagi aktif (biru solid). */
        #wizard-stepper .step.step-complete .bs-stepper-circle {
            background-color: #dff7e9 !important;
            color: #28c76f !important;
        }

        /* Indikator auto save di samping tombol Kembali: teks kecil + ikon, tanpa kotak. */
        .status-auto-simpan {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            font-size: 0.8125rem;
            color: var(--bs-secondary-color, #8a8d93);
            white-space: nowrap;
            transition: opacity 0.2s ease;
        }
        .status-auto-simpan:empty { display: none; }
        .status-auto-simpan .ti { font-size: 1.05rem; }
        .status-auto-simpan.tersimpan .ti { color: #28c76f; }
        .status-auto-simpan.gagal { color: #ea5455; }
        .status-auto-simpan .spinner-border { width: 0.85rem; height: 0.85rem; border-width: 0.13em; }
        .status-auto-simpan a { color: inherit; text-decoration: underline; cursor: pointer; }
        @media (max-width: 575.98px) {
            .status-auto-simpan .label-auto-simpan { display: none; }
        }
    </style>
@endpush

@section('content')
    <div class="d-flex align-items-center justify-content-between mb-3">
        <div>
            <h4 class="fw-bold mb-1">{{ $halamanLabel }}</h4>
            <p class="text-muted mb-0">{{ $jenisLabel }}</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            @if ($mode !== 'view' && $pemohonPegawai)
                {{-- Indikator auto save (lihat jadwalkanAutoSimpan di script bawah). --}}
                <span id="status-auto-simpan" class="status-auto-simpan me-2" aria-live="polite"></span>
            @endif
            <a href="{{ route('dashboard') }}" class="btn btn-outline-primary d-inline-flex align-items-center gap-1">
                <i class="ti ti-arrow-left ti-sm"></i> Kembali
            </a>
            @if ($mode !== 'view' && $pemohonPegawai)
                <button type="button" id="btn-simpan-draft" class="btn btn-warning"><i class="ti ti-device-floppy ti-sm me-1"></i> Simpan Draft</button>
                <button type="button" id="btn-selesai" class="btn btn-primary"><i class="ti ti-circle-check ti-sm me-1"></i> Selesai</button>
            @endif
            @if ($mode === 'view' && $perjalananDinas && $perjalananDinas->status_draft === 'selesai' && $perjalananDinas->dimilikiOleh(auth()->user()->id_pegawai_mitra))
                <form action="{{ route('perjalanan-dinas.buka-kembali', $perjalananDinas) }}" method="POST" onsubmit="return confirmSubmit(this, 'Buka kembali perjalanan dinas ini untuk diedit? Status akan kembali jadi draft.', { icon: 'question', confirmButtonColor: '#2563eb' });">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn btn-warning"><i class="ti ti-lock-open ti-sm me-1"></i> Buka Kembali untuk Diedit</button>
                </form>
            @endif
        </div>
    </div>

    @if (session('warning'))
        <div class="alert alert-warning alert-dismissible fade show" role="alert">
            {{ session('warning') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            <div class="fw-semibold mb-1">Periksa kembali data yang diisi:</div>
            <ul class="mb-0 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($mode !== 'view' && !$pemohonPegawai)
        <div class="alert alert-warning d-flex align-items-start gap-2">
            <i class="ti ti-alert-triangle ti-lg mt-1"></i>
            <div>
                <div class="fw-semibold mb-1">Akun Anda belum terhubung ke data pegawai</div>
                <p class="mb-0">
                    Pemohon perjalanan dinas otomatis diambil dari identitas pegawai Anda. Lengkapi data pegawai
                    (nama, jabatan, pangkat, golongan) di halaman
                    <a href="{{ route('profile.edit') }}" class="alert-link">Profil</a> terlebih dahulu sebelum membuat perjalanan dinas.
                </p>
            </div>
        </div>
    @else
    <form id="wizard-form" method="POST"
        action="{{ $mode === 'edit' ? route('perjalanan-dinas.update', $perjalananDinas) : route('perjalanan-dinas.store') }}"
        enctype="multipart/form-data" novalidate data-mode="{{ $mode }}">
        @csrf
        @if ($mode === 'edit')
            @method('PUT')
        @endif
        <input type="hidden" name="jenis_perjadin" value="{{ $jenis }}">
        <input type="hidden" id="input-status_draft" name="status_draft" value="draft_sesi1">
        {{-- Diisi tombol "Simpan" per step: setelah tersimpan kembali ke form ini, di step yang sama. --}}
        <input type="hidden" id="input-tetap_di_form" name="tetap_di_form" value="0">
        <input type="hidden" id="input-step_aktif" name="step_aktif" value="">

        <div class="bs-stepper wizard-numbered" id="wizard-stepper">
            <div class="bs-stepper-header" role="tablist">
                @php($stepNo = 0)
                <div class="step" data-target="#step-umum">
                    <button type="button" class="step-trigger" role="tab">
                        <span class="bs-stepper-circle">{{ ++$stepNo }}</span>
                        <span class="bs-stepper-label">
                            <span class="bs-stepper-title">Data Umum</span>
                            <span class="bs-stepper-subtitle">Surat Tugas</span>
                        </span>
                    </button>
                </div>
                <div class="line"></div>
                @if ($butuhSpd)
                    <div class="step" data-target="#step-spd">
                        <button type="button" class="step-trigger" role="tab">
                            <span class="bs-stepper-circle">{{ ++$stepNo }}</span>
                            <span class="bs-stepper-label">
                                <span class="bs-stepper-title">SPD</span>
                                <span class="bs-stepper-subtitle">Surat Perjalanan</span>
                            </span>
                        </button>
                    </div>
                    <div class="line"></div>
                @endif
                <div class="step" data-target="#step-laporan">
                    <button type="button" class="step-trigger" role="tab">
                        <span class="bs-stepper-circle">{{ ++$stepNo }}</span>
                        <span class="bs-stepper-label">
                            <span class="bs-stepper-title">Laporan</span>
                            <span class="bs-stepper-subtitle">&amp; Dokumentasi</span>
                        </span>
                    </button>
                </div>
                <div class="line"></div>
                <div class="step" data-target="#step-pernyataan">
                    <button type="button" class="step-trigger" role="tab">
                        <span class="bs-stepper-circle">{{ ++$stepNo }}</span>
                        <span class="bs-stepper-label">
                            <span class="bs-stepper-title">Surat Pernyataan</span>
                            <span class="bs-stepper-subtitle">Kondisi khusus</span>
                        </span>
                    </button>
                </div>
                <div class="line"></div>
                <div class="step" data-target="#step-pengeluaran">
                    <button type="button" class="step-trigger" role="tab">
                        <span class="bs-stepper-circle">{{ ++$stepNo }}</span>
                        <span class="bs-stepper-label">
                            <span class="bs-stepper-title">Pengeluaran Riil</span>
                            <span class="bs-stepper-subtitle">Realisasi biaya</span>
                        </span>
                    </button>
                </div>
                <div class="line"></div>
                <div class="step" data-target="#step-rincian">
                    <button type="button" class="step-trigger" role="tab">
                        <span class="bs-stepper-circle">{{ ++$stepNo }}</span>
                        <span class="bs-stepper-label">
                            <span class="bs-stepper-title">Rincian Biaya</span>
                            <span class="bs-stepper-subtitle">Rencana biaya</span>
                        </span>
                    </button>
                </div>
                <div class="line"></div>
                <div class="step" data-target="#step-kuitansi">
                    <button type="button" class="step-trigger" role="tab">
                        <span class="bs-stepper-circle">{{ ++$stepNo }}</span>
                        <span class="bs-stepper-label">
                            <span class="bs-stepper-title">Kuitansi</span>
                            <span class="bs-stepper-subtitle">Pembayaran</span>
                        </span>
                    </button>
                </div>
            </div>

            <div class="bs-stepper-content">
                {{-- STEP: DATA UMUM & SURAT TUGAS --}}
                <div id="step-umum" class="content">
                    <div class="row g-4">
                        <div class="col-lg-6">
                            <div class="card wizard-form-card">
                                <div class="card-body">
                                    <h6 class="mb-3">Data Umum &amp; Surat Tugas</h6>
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label">No. Surat Tugas<span class="required-mark">*</span></label>
                                            <div class="input-group">
                                                <span class="input-group-text">B-</span>
                                                <input type="text" id="input-no_surat_tugas_angka" class="form-control" inputmode="numeric" pattern="[0-9]*" value="{{ $noSuratTugasAngka }}">
                                                <span class="input-group-text" id="suffix-no_surat_tugas">/62130/KU.340/{{ now()->year }}</span>
                                            </div>
                                            <input type="hidden" id="input-no_surat_tugas" name="no_surat_tugas" value="{{ $oldNoSuratTugas }}">
                                            <div class="field-error" id="err-input-no_surat_tugas">Nomor surat tugas wajib diisi.</div>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Tanggal Surat Tugas<span class="required-mark">*</span></label>
                                            <input type="text" id="input-tanggal_surat_tugas" name="tanggal_surat_tugas" class="form-control" autocomplete="off" placeholder="dd-mm-yyyy" value="{{ old('tanggal_surat_tugas') }}" required>
                                            <div class="field-error" id="err-input-tanggal_surat_tugas">Tanggal surat tugas wajib diisi.</div>
                                        </div>
                                        {{-- Jenis Kegiatan disembunyikan dari form (tidak wajib lagi). Nilai lama tetap
                                             dikirim lewat input tersembunyi di bawah supaya tidak terhapus saat data diubah.
                                        <div class="col-md-12">
                                            <label class="form-label">Jenis Kegiatan<span class="required-mark">*</span></label>
                                            <select id="input-jenis_kegiatan" name="id_jenis_kegiatan" class="form-select" required>
                                                <option value="" disabled {{ old('id_jenis_kegiatan') ? '' : 'selected' }}>Pilih jenis kegiatan</option>
                                                @foreach ($jenisKegiatanList as $jk)
                                                    <option value="{{ $jk->id_jenis_kegiatan }}"
                                                        data-uraian-tugas="{{ $jk->template_uraian_tugas }}"
                                                        data-perihal="{{ $jk->template_perihal }}"
                                                        data-uraian-laporan="{{ $jk->template_uraian_laporan }}"
                                                        data-mak="{{ $jk->saran_mak_default }}"
                                                        {{ old('id_jenis_kegiatan') == $jk->id_jenis_kegiatan ? 'selected' : '' }}>
                                                        {{ $jk->nama_kegiatan }}
                                                    </option>
                                                @endforeach
                                                <option value="__lainnya__">Lainnya...</option>
                                            </select>
                                            @if ($jenisKegiatanList->isEmpty())
                                                <div class="form-text text-warning">Belum ada data jenis kegiatan di master data.</div>
                                            @endif
                                            <div class="field-error" id="err-input-jenis_kegiatan">Jenis kegiatan wajib dipilih.</div>
                                            <div class="input-group mt-2" id="wrapper-jenis_kegiatan_lainnya" style="display: none;">
                                                <input type="text" id="input-jenis_kegiatan_lainnya" class="form-control" placeholder="Sebutkan jenis kegiatan">
                                                <button type="button" id="btn-tambah-jenis_kegiatan" class="btn btn-outline-primary">Tambah</button>
                                            </div>
                                        </div>
                                        --}}
                                        <input type="hidden" name="id_jenis_kegiatan" value="{{ old('id_jenis_kegiatan') }}">
                                        <div class="col-md-12">
                                            <label class="form-label">Perihal<span class="required-mark">*</span></label>
                                            <textarea id="input-perihal" name="perihal" class="form-control" rows="3" maxlength="2000" required>{{ old('perihal') }}</textarea>
                                            <div class="form-text"><kbd>Ctrl</kbd>+<kbd>I</kbd> untuk italic text</div>
                                            <div class="field-error" id="err-input-perihal">Perihal wajib diisi.</div>
                                        </div>
                                        {{-- <div class="col-md-12">
                                            <label class="form-label">Uraian Tugas</label>
                                            <textarea id="input-uraian_tugas" name="uraian_tugas" class="form-control" rows="2">{{ old('uraian_tugas') }}</textarea>
                                        </div> --}}
                                        <div class="col-md-4">
                                            <label class="form-label">Pelaksana<span class="required-mark">*</span></label>
                                            <select id="input-jenis_pelaksana" class="form-select">
                                                <option value="" disabled {{ $jenisPelaksanaLama ? '' : 'selected' }}>Pilih pelaksana</option>
                                                <option value="pegawai" {{ $jenisPelaksanaLama === 'pegawai' ? 'selected' : '' }}>Pegawai BPS</option>
                                                <option value="mitra" {{ $jenisPelaksanaLama === 'mitra' ? 'selected' : '' }}>Mitra</option>
                                            </select>
                                        </div>
                                        <div class="col-md-8">
                                            <label class="form-label">Nama Pelaksana<span class="required-mark">*</span></label>
                                            <div id="wrapper-pelaksana_pegawai" style="display: none;">
                                                <select id="input-pelaksana_pegawai" class="form-select select2">
                                                    <option value="">Pilih pegawai</option>
                                                    @foreach ($pegawaiList as $pm)
                                                        <option value="{{ $pm->id_pegawai_mitra }}"
                                                            data-nip="{{ $pm->nip }}" data-jabatan="{{ $pm->jabatan }}" data-pangkat="{{ $pm->pangkat }}" data-golongan="{{ $pm->golongan }}"
                                                            {{ $jenisPelaksanaLama === 'pegawai' && $idPelaksanaLama == $pm->id_pegawai_mitra ? 'selected' : '' }}>
                                                            {{ $pm->nama }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div id="wrapper-pelaksana_mitra" style="display: none;">
                                                <select id="input-pelaksana_mitra" class="form-select">
                                                    <option value="">Pilih atau ketik nama mitra</option>
                                                    @foreach ($mitraList as $pm)
                                                        <option value="{{ $pm->id_pegawai_mitra }}"
                                                            data-nip="{{ $pm->nip }}" data-jabatan="Mitra Statistik" data-pangkat="{{ $pm->pangkat }}" data-golongan="{{ $pm->golongan }}"
                                                            {{ $jenisPelaksanaLama === 'mitra' && $idPelaksanaLama == $pm->id_pegawai_mitra ? 'selected' : '' }}>
                                                            {{ $pm->nama }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                                <div class="form-text">Mitra baru belum ada di daftar? Ketik namanya lalu pilih <em>"Tambah mitra baru"</em>.</div>
                                            </div>
                                            <input type="hidden" id="input-pelaksana" name="id_pegawai_mitra_pelaksana" value="{{ $idPelaksanaLama }}">
                                            <div class="field-error" id="err-input-pelaksana">Pelaksana wajib dipilih.</div>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Tanggal Mulai &ndash; Selesai<span class="required-mark">*</span></label>
                                            <input type="text" id="input-rentang_tanggal" class="form-control" autocomplete="off" placeholder="Pilih rentang tanggal">
                                            <input type="hidden" id="input-tanggal_mulai" name="tanggal_mulai" value="{{ old('tanggal_mulai') }}">
                                            <input type="hidden" id="input-tanggal_selesai" name="tanggal_selesai" value="{{ old('tanggal_selesai') }}">
                                            <div class="field-error" id="err-input-tanggal_mulai">Tanggal mulai &ndash; selesai wajib diisi.</div>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Tanggal Kuitansi</label>
                                            <input type="text" id="input-tanggal_kuitansi" name="tanggal_kuitansi" class="form-control" autocomplete="off" value="{{ old('tanggal_kuitansi') ?: ($mode !== 'view' ? now()->format('Y-m-d') : '') }}">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Pembebanan (Akun/MAK)<span class="required-mark">*</span></label>
                                            <input type="text" id="input-pembebanan" name="pembebanan" class="form-control" value="{{ old('pembebanan') }}" placeholder="mis. GG.2902.BMA.006.530.B.524113" required>
                                            <div class="field-error" id="err-input-pembebanan">Pembebanan (Akun/MAK) wajib diisi.</div>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label" for="input-no_form_permintaan">No. Form Permintaan</label>
                                            <input type="text" id="input-no_form_permintaan" name="no_form_permintaan" class="form-control" maxlength="255"
                                                value="{{ old('no_form_permintaan') }}" placeholder="Nomor FP">
                                        </div>
                                        @unless ($jenis === 'biasa')
                                        <div class="col-md-6">
                                            <label class="form-label">Desa/Kel. Asal<span class="required-mark">*</span></label>
                                            <select id="input-desa_asal_pilih" class="select2 form-select" multiple>
                                                @if (count($rekomendasiDesa))
                                                    <optgroup label="Rekomendasi (paling sering dipilih)">
                                                        @foreach ($rekomendasiDesa as $nama)
                                                            <option value="{{ $nama }}">{{ $nama }}</option>
                                                        @endforeach
                                                    </optgroup>
                                                @endif
                                                @foreach ($kecamatanMurungRaya as $kecamatan => $wilayah)
                                                    <optgroup label="Kec. {{ $kecamatan }}">
                                                        @foreach ($wilayah['kelurahan'] as $nama)
                                                            <option value="Kelurahan {{ $nama }}">Kelurahan {{ $nama }}</option>
                                                        @endforeach
                                                        @foreach ($wilayah['desa'] as $nama)
                                                            <option value="Desa {{ $nama }}">Desa {{ $nama }}</option>
                                                        @endforeach
                                                    </optgroup>
                                                @endforeach
                                            </select>
                                            <input type="hidden" id="input-desa_asal" name="desa_asal" value="{{ old('desa_asal') }}">
                                            <div class="field-error" id="err-input-desa_asal">Desa/Kel. asal wajib dipilih.</div>
                                        </div>
                                        @else
                                            <input type="hidden" id="input-desa_asal" name="desa_asal" value="">
                                        @endunless
                                        <div class="col-md-6">
                                            <label class="form-label">Kabupaten/Kota Asal<span class="required-mark">*</span></label>
                                            <select id="input-kabupaten_asal_pilih" class="select2 form-select" @if ($isDalamKota) disabled @endif>
                                                <option value="" {{ $defaultKabupatenAsal === '' ? 'selected' : '' }}>-- Pilih Kabupaten/Kota --</option>
                                                @if (count($rekomendasiKabupatenKota))
                                                    <optgroup label="Rekomendasi (paling sering dipilih)">
                                                        @foreach ($rekomendasiKabupatenKota as $nama)
                                                            <option value="{{ $nama }}" {{ $nama === $defaultKabupatenAsal ? 'selected' : '' }}>{{ $nama }}</option>
                                                        @endforeach
                                                    </optgroup>
                                                @endif
                                                @foreach ($kabupatenKotaIndonesia as $provinsi => $daftarNama)
                                                    <optgroup label="{{ $provinsi }}">
                                                        @foreach ($daftarNama as $nama)
                                                            <option value="{{ $nama }}" {{ $nama === $defaultKabupatenAsal ? 'selected' : '' }}>{{ $nama }}</option>
                                                        @endforeach
                                                    </optgroup>
                                                @endforeach
                                            </select>
                                            <input type="hidden" id="input-kabupaten_asal" name="kabupaten_asal" value="{{ $defaultKabupatenAsal }}">
                                            <div class="field-error" id="err-input-kabupaten_asal">Kabupaten/Kota asal wajib dipilih.</div>
                                        </div>
                                        @unless ($jenis === 'biasa')
                                        <div class="col-md-6">
                                            <label class="form-label">Desa/Kel. Tujuan<span class="required-mark">*</span></label>
                                            <select id="input-desa_tujuan_pilih" class="select2 form-select" multiple>
                                                @if (count($rekomendasiDesa))
                                                    <optgroup label="Rekomendasi (paling sering dipilih)">
                                                        @foreach ($rekomendasiDesa as $nama)
                                                            <option value="{{ $nama }}">{{ $nama }}</option>
                                                        @endforeach
                                                    </optgroup>
                                                @endif
                                                @foreach ($kecamatanMurungRaya as $kecamatan => $wilayah)
                                                    <optgroup label="Kec. {{ $kecamatan }}">
                                                        @foreach ($wilayah['kelurahan'] as $nama)
                                                            <option value="Kelurahan {{ $nama }}">Kelurahan {{ $nama }}</option>
                                                        @endforeach
                                                        @foreach ($wilayah['desa'] as $nama)
                                                            <option value="Desa {{ $nama }}">Desa {{ $nama }}</option>
                                                        @endforeach
                                                    </optgroup>
                                                @endforeach
                                            </select>
                                            <input type="hidden" id="input-desa_tujuan" name="desa_tujuan" value="{{ old('desa_tujuan') }}">
                                            <div class="field-error" id="err-input-desa_tujuan">Desa/Kel. tujuan wajib dipilih.</div>
                                        </div>
                                        @else
                                            <input type="hidden" id="input-desa_tujuan" name="desa_tujuan" value="">
                                        @endunless
                                        <div class="col-md-6">
                                            <label class="form-label">Kabupaten/Kota Tujuan<span class="required-mark">*</span></label>
                                            <select id="input-kabupaten_tujuan_pilih" class="select2 form-select" @if ($isDalamKota) disabled @endif>
                                                <option value="" {{ $defaultKabupatenTujuan === '' ? 'selected' : '' }}>-- Pilih Kabupaten/Kota --</option>
                                                @if (count($rekomendasiKabupatenKota))
                                                    <optgroup label="Rekomendasi (paling sering dipilih)">
                                                        @foreach ($rekomendasiKabupatenKota as $nama)
                                                            <option value="{{ $nama }}" {{ $nama === $defaultKabupatenTujuan ? 'selected' : '' }}>{{ $nama }}</option>
                                                        @endforeach
                                                    </optgroup>
                                                @endif
                                                @foreach ($kabupatenKotaIndonesia as $provinsi => $daftarNama)
                                                    <optgroup label="{{ $provinsi }}">
                                                        @foreach ($daftarNama as $nama)
                                                            <option value="{{ $nama }}" {{ $nama === $defaultKabupatenTujuan ? 'selected' : '' }}>{{ $nama }}</option>
                                                        @endforeach
                                                    </optgroup>
                                                @endforeach
                                            </select>
                                            <input type="hidden" id="input-kabupaten_tujuan" name="kabupaten_tujuan" value="{{ $defaultKabupatenTujuan }}">
                                            <div class="field-error" id="err-input-kabupaten_tujuan">Kabupaten/Kota tujuan wajib dipilih.</div>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">Penandatangan ST</label>
                                            <select id="input-penandatangan_st" name="id_penandatangan_st" class="form-select">
                                                <option value="">-</option>
                                                @foreach ($pegawaiMitraList as $pm)
                                                    <option value="{{ $pm->id_pegawai_mitra }}"
                                                        data-nip="{{ $pm->nip }}" data-jabatan="{{ $pm->jabatan }}" data-pangkat="{{ $pm->pangkat }}" data-golongan="{{ $pm->golongan }}" data-peran="{{ $pm->peran_pejabat }}"
                                                        {{ old('id_penandatangan_st') == $pm->id_pegawai_mitra ? 'selected' : '' }}>{{ $pm->nama }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">PPK</label>
                                            <select id="input-ppk" name="id_ppk" class="form-select">
                                                <option value="">-</option>
                                                @foreach ($pegawaiMitraList as $pm)
                                                    <option value="{{ $pm->id_pegawai_mitra }}"
                                                        data-nip="{{ $pm->nip }}" data-jabatan="{{ $pm->jabatan }}" data-pangkat="{{ $pm->pangkat }}" data-golongan="{{ $pm->golongan }}" data-peran="{{ $pm->peran_pejabat }}"
                                                        {{ old('id_ppk') == $pm->id_pegawai_mitra ? 'selected' : '' }}>{{ $pm->nama }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">Bendahara</label>
                                            <select id="input-bendahara" name="id_bendahara" class="form-select">
                                                <option value="">-</option>
                                                @foreach ($pegawaiMitraList as $pm)
                                                    <option value="{{ $pm->id_pegawai_mitra }}"
                                                        data-nip="{{ $pm->nip }}" data-jabatan="{{ $pm->jabatan }}" data-pangkat="{{ $pm->pangkat }}" data-golongan="{{ $pm->golongan }}" data-peran="{{ $pm->peran_pejabat }}"
                                                        {{ old('id_bendahara') == $pm->id_pegawai_mitra ? 'selected' : '' }}>{{ $pm->nama }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="d-flex justify-content-end mt-4">
                                        <div class="d-flex gap-2">
                                            @if ($mode !== 'view')<button type="button" class="btn btn-outline-warning btn-simpan-step" title="Simpan sebagai draft dan tetap di halaman ini"><i class="ti ti-device-floppy ti-sm me-1"></i> Simpan</button>@endif
                                            <button type="button" class="btn btn-primary btn-wizard-next">Lanjut <i class="ti ti-arrow-right ti-sm ms-1"></i></button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="preview-sticky">
                                {{-- <div class="alert alert-warning py-2 px-3 small mb-2">
                                    <i class="ti ti-info-circle me-1"></i> Preview masih draft awal, format resmi menyusul.
                                </div> --}}
                                <div id="preview-surat-tugas" class="dokumen-preview-pages"></div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- STEP: SPD --}}
                @if ($butuhSpd)
                    <div id="step-spd" class="content">
                        <div class="row g-4">
                            <div class="col-lg-6">
                                <div class="card wizard-form-card">
                                    <div class="card-body">
                                        <h6 class="mb-3">Surat Perjalanan Dinas (SPD)</h6>
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <label class="form-label">No. SPD<span class="required-mark">*</span></label>
                                                <div class="input-group">
                                                    <input type="text" id="input-no_spd" name="no_spd" class="form-control" value="{{ old('no_spd') }}" placeholder="Ketik nomor atau klik Ambil Nomor" autocomplete="off" required>
                                                    <button type="button" id="btn-ambil-nomor-spd" class="btn btn-outline-primary">Ambil Nomor</button>
                                                </div>
                                                <input type="hidden" id="input-no_spd_sumber" name="no_spd_sumber" value="{{ old('no_spd_sumber') }}">
                                                <div class="field-error" id="err-input-no_spd">Nomor SPD wajib diisi.</div>
                                                <div class="field-error" id="err-no_spd-dipakai"></div>
                                                @error('no_spd')
                                                    <div class="field-error show">{{ $message }}</div>
                                                @enderror
                                                {{-- <div class="form-text">Nomor dikunci saat dokumen disimpan. Jika nomor ini keburu dipakai dokumen lain, otomatis diganti nomor berikutnya.</div> --}}
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">Tanggal SPD<span class="required-mark">*</span></label>
                                                <input type="text" id="input-tanggal_spd" name="tanggal_spd" class="form-control" autocomplete="off" value="{{ old('tanggal_spd') ?: ($mode !== 'view' ? now()->format('Y-m-d') : '') }}" required>
                                                <div class="field-error" id="err-input-tanggal_spd">Tanggal SPD wajib diisi.</div>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">Alat Angkut<span class="required-mark">*</span></label>
                                                <select id="input-angkutan_pilih" class="form-select">
                                                    <option value="">-- Pilih Alat Angkut --</option>
                                                    <option value="Kendaraan Umum">Kendaraan Umum</option>
                                                    <option value="Kendaraan Air">Kendaraan Air</option>
                                                    <option value="Kendaraan Darat">Kendaraan Darat</option>
                                                    <option value="__lainnya__">Lainnya...</option>
                                                </select>
                                                <input type="hidden" id="input-angkutan" name="angkutan" value="{{ old('angkutan') }}" required>
                                                <div class="field-error" id="err-input-angkutan">Alat angkut wajib diisi.</div>
                                            </div>
                                            <div class="col-md-6" id="wrapper-angkutan_lainnya" style="display: none;">
                                                <label class="form-label">Sebutkan Alat Angkut</label>
                                                <input type="text" id="input-angkutan_lainnya" class="form-control" placeholder="mis. Kendaraan Umum">
                                            </div>
                                            {{-- Hanya dipakai di dokumen SPD (butir "c. Tingkat Biaya Perjalanan Dinas"). --}}
                                            <div class="col-md-6">
                                                <label class="form-label" for="input-tingkat_biaya">Tingkat Biaya Perjalanan Dinas</label>
                                                <select id="input-tingkat_biaya" class="form-select">
                                                    <option value="">-</option>
                                                    <option value="A">A</option>
                                                    <option value="B">B</option>
                                                    <option value="C" selected>C</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="d-flex justify-content-between mt-4">
                                            <button type="button" class="btn btn-outline-primary btn-wizard-prev"><i class="ti ti-arrow-left ti-sm me-1"></i> Kembali</button>
                                            <div class="d-flex gap-2">
                                                @if ($mode !== 'view')<button type="button" class="btn btn-outline-warning btn-simpan-step" title="Simpan sebagai draft dan tetap di halaman ini"><i class="ti ti-device-floppy ti-sm me-1"></i> Simpan</button>@endif
                                                <button type="button" class="btn btn-primary btn-wizard-next">Lanjut <i class="ti ti-arrow-right ti-sm ms-1"></i></button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-lg-6">
                                <div class="preview-sticky">
                                    {{-- <div class="alert alert-warning py-2 px-3 small mb-2">
                                        <i class="ti ti-info-circle me-1"></i> Preview masih draft awal, format resmi menyusul.
                                    </div> --}}
                                    <div id="preview-spd" class="dokumen-preview-pages"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif

                {{-- STEP: LAPORAN & DOKUMENTASI --}}
                <div id="step-laporan" class="content">
                    <div class="row g-4">
                        <div class="col-lg-6">
                            <div class="card wizard-form-card">
                                <div class="card-body">
                                    <h6 class="mb-3">Laporan Perjalanan Dinas</h6>
                                    <div class="row g-3 mb-4">
                                        <div class="col-md-12">
                                            <label class="form-label">Kesimpulan Hasil Kegiatan<span class="required-mark">*</span></label>
                                            <textarea id="input-kesimpulan" name="kesimpulan_hasil_kegiatan" class="form-control" rows="3">{{ old('kesimpulan_hasil_kegiatan') }}</textarea>
                                            <div class="field-error" id="err-input-kesimpulan">Kesimpulan hasil kegiatan wajib diisi.</div>
                                        </div>
                                        <div class="col-md-12">
                                            <label class="form-label">Tindak Lanjut<span class="required-mark">*</span></label>
                                            <textarea id="input-tindak_lanjut" name="tindak_lanjut" class="form-control" rows="2">{{ old('tindak_lanjut') }}</textarea>
                                            <div class="field-error" id="err-input-tindak_lanjut">Tindak lanjut wajib diisi.</div>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label" for="input-tanggal_laporan">Tanggal Laporan</label>
                                            <input type="text" id="input-tanggal_laporan" name="tanggal_laporan" class="form-control" autocomplete="off" value="{{ old('tanggal_laporan') }}" placeholder="dd-mm-yyyy">
                                        </div>
                                        <div class="col-md-12 mt-1 d-none" id="warning-tanggal_laporan">
                                            <div class="form-text text-warning">
                                                <i class="ti ti-alert-triangle me-1"></i><span id="warning-tanggal_laporan-teks"></span>
                                            </div>
                                        </div>
                                    </div>
                                    <h6 class="mb-3">Dokumentasi<span class="required-mark">*</span></h6>
                                    <input type="file" id="input-dokumentasi" name="dokumentasi[]" class="form-control" multiple accept="image/*,.pdf">
                                    <div id="dokumentasi-preview-list" class="d-flex flex-wrap gap-2 mt-3"></div>
                                    <div class="form-text">Geser (drag) foto untuk mengubah urutannya di dokumen Laporan. Urutan tersimpan saat dokumen disimpan.</div>
                                    <div class="field-error" id="err-laporan-dokumentasi">Minimal 1 file dokumentasi wajib diunggah.</div>
                                </div>
                            </div>
                            <div class="d-flex justify-content-between mt-4">
                                <button type="button" class="btn btn-outline-primary btn-wizard-prev"><i class="ti ti-arrow-left ti-sm me-1"></i> Kembali</button>
                                <div class="d-flex gap-2">
                                    @if ($mode !== 'view')<button type="button" class="btn btn-outline-warning btn-simpan-step" title="Simpan sebagai draft dan tetap di halaman ini"><i class="ti ti-device-floppy ti-sm me-1"></i> Simpan</button>@endif
                                    <button type="button" class="btn btn-primary btn-wizard-next">Lanjut <i class="ti ti-arrow-right ti-sm ms-1"></i></button>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="preview-sticky">
                                {{-- <div class="alert alert-warning py-2 px-3 small mb-2">
                                    <i class="ti ti-info-circle me-1"></i> Preview masih draft awal, format resmi menyusul.
                                </div> --}}
                                <div id="preview-laporan" class="dokumen-preview-pages"></div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- STEP: SURAT PERNYATAAN --}}
                <div id="step-pernyataan" class="content">
                    <div class="row g-4">
                        <div class="col-lg-6">
                            <div class="card wizard-form-card">
                                <div class="card-body">
                                    <h6 class="mb-3">Surat Pernyataan</h6>
                                    <div class="form-check form-check-success custom-option custom-option-basic mb-2">
                                        <label class="form-check-label custom-option-content" for="input-pernyataan-tidak_pakai_kendaraan_dinas">
                                            <input class="form-check-input pernyataan-checkbox" type="checkbox" id="input-pernyataan-tidak_pakai_kendaraan_dinas" name="pernyataan[tidak_pakai_kendaraan_dinas]" value="1" {{ old('pernyataan.tidak_pakai_kendaraan_dinas') ? 'checked' : '' }}>
                                            <span class="custom-option-header">
                                                <span class="h6 mb-0">Tidak Menggunakan Kendaraan Dinas</span>
                                            </span>
                                        </label>
                                    </div>
                                    <div class="form-check form-check-success custom-option custom-option-basic mb-2">
                                        <label class="form-check-label custom-option-content" for="input-pernyataan-tidak_menginap_hotel">
                                            <input class="form-check-input pernyataan-checkbox" type="checkbox" id="input-pernyataan-tidak_menginap_hotel" name="pernyataan[tidak_menginap_hotel]" value="1" {{ old('pernyataan.tidak_menginap_hotel') ? 'checked' : '' }}>
                                            <span class="custom-option-header">
                                                <span class="h6 mb-0">Tidak Menginap di Hotel/Akomodasi</span>
                                            </span>
                                        </label>
                                    </div>
                                    <div class="form-check form-check-success custom-option custom-option-basic mb-0">
                                        <label class="form-check-label custom-option-content" for="input-pernyataan-keterlambatan">
                                            <input class="form-check-input pernyataan-checkbox" type="checkbox" id="input-pernyataan-keterlambatan" name="pernyataan[keterlambatan]" value="1" {{ old('pernyataan.keterlambatan') ? 'checked' : '' }}>
                                            <span class="custom-option-header">
                                                <span class="h6 mb-0">Keterlambatan Pengajuan Tagihan</span>
                                            </span>
                                        </label>
                                        <div id="pernyataan-keterlambatan-keterangan-wrap" class="mt-2" {{ old('pernyataan.keterlambatan') ? '' : 'hidden' }}>
                                            <textarea class="form-control" id="input-pernyataan-keterlambatan_keterangan" name="pernyataan_keterlambatan_keterangan" rows="2" placeholder="Alasan keterlambatan">{{ old('pernyataan_keterlambatan_keterangan') }}</textarea>
                                            {{-- Tanggal tanda tangan surat ini: default hari ini (tanggal form diisi/diedit), bisa diganti. --}}
                                            <label class="form-label mt-2 mb-1" for="input-pernyataan-keterlambatan_tanggal">Tanggal Surat Pernyataan</label>
                                            <input type="text" class="form-control" id="input-pernyataan-keterlambatan_tanggal" name="pernyataan_keterlambatan_tanggal" autocomplete="off"
                                                value="{{ old('pernyataan_keterlambatan_tanggal') ?: ($mode !== 'view' ? now()->format('Y-m-d') : '') }}">
                                            <div class="form-text">Pernyataan lain bertanggal hari terakhir perjalanan dinas.</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="d-flex justify-content-between mt-4">
                                <button type="button" class="btn btn-outline-primary btn-wizard-prev"><i class="ti ti-arrow-left ti-sm me-1"></i> Kembali</button>
                                <div class="d-flex gap-2">
                                    @if ($mode !== 'view')<button type="button" class="btn btn-outline-warning btn-simpan-step" title="Simpan sebagai draft dan tetap di halaman ini"><i class="ti ti-device-floppy ti-sm me-1"></i> Simpan</button>@endif
                                    <button type="button" class="btn btn-primary btn-wizard-next">Lanjut <i class="ti ti-arrow-right ti-sm ms-1"></i></button>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="preview-sticky">
                                {{-- <div class="alert alert-warning py-2 px-3 small mb-2">
                                    <i class="ti ti-info-circle me-1"></i> Preview masih draft awal, format resmi menyusul.
                                </div> --}}
                                <div id="preview-pernyataan" class="dokumen-preview-pages"></div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- STEP: PENGELUARAN RIIL --}}
                <div id="step-pengeluaran" class="content">
                    <div class="row g-4">
                        <div class="col-lg-6">
                            <div class="card wizard-form-card">
                                <div class="card-body">
                                    <div class="d-flex align-items-center justify-content-between mb-3">
                                        <h6 class="mb-0">Pengeluaran Riil</h6>
                                        <button type="button" id="btn-add-pengeluaran" class="btn btn-sm btn-label-primary"><i class="ti ti-plus ti-sm"></i> Tambah</button>
                                    </div>
                                    <div id="pengeluaran-rows"></div>
                                    <div id="pengeluaran-empty" class="text-muted small">Belum ada pengeluaran riil. Boleh diisi belakangan setelah perjalanan selesai.</div>
                                    <div id="warning-transport-agregat" class="alert alert-warning d-flex align-items-center gap-2 py-2 px-3 mt-2 mb-0 d-none">
                                        <i class="ti ti-alert-triangle ti-sm"></i>
                                        <div class="small"></div>
                                    </div>
                                </div>
                            </div>
                            <div class="d-flex justify-content-between mt-4">
                                <button type="button" class="btn btn-outline-primary btn-wizard-prev"><i class="ti ti-arrow-left ti-sm me-1"></i> Kembali</button>
                                <div class="d-flex gap-2">
                                    @if ($mode !== 'view')<button type="button" class="btn btn-outline-warning btn-simpan-step" title="Simpan sebagai draft dan tetap di halaman ini"><i class="ti ti-device-floppy ti-sm me-1"></i> Simpan</button>@endif
                                    <button type="button" class="btn btn-primary btn-wizard-next">Lanjut <i class="ti ti-arrow-right ti-sm ms-1"></i></button>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="preview-sticky">
                                {{-- <div class="alert alert-warning py-2 px-3 small mb-2">
                                    <i class="ti ti-info-circle me-1"></i> Preview masih draft awal, format resmi menyusul.
                                </div> --}}
                                <div id="preview-pengeluaran-riil" class="dokumen-preview-pages"></div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- STEP: RINCIAN BIAYA --}}
                <div id="step-rincian" class="content">
                    <div class="row g-4">
                        <div class="col-lg-6">
                            <div class="card wizard-form-card">
                                <div class="card-body">
                                    <h6 class="mb-3">Rincian Biaya</h6>
                                    <div class="row g-2 align-items-center mb-1">
                                        <div class="col-4"></div>
                                        <div class="col-3"><label class="form-label mb-0 small text-muted" for="input-rincian_hari-uang_harian">Jumlah Hari</label></div>
                                        <div class="col-5"><label class="form-label mb-0 small text-muted" for="input-rincian-uang_harian">Rate per Hari/Malam (Rp)</label></div>
                                    </div>
                                    {{-- Dalam Kota <= 8 Jam: hanya Transport (tanpa uang harian & penginapan). --}}
                                    <div class="row g-2 align-items-center mb-1 {{ $jenis === 'dalam_kota_kurang_8_jam' ? 'd-none' : '' }}">
                                        <div class="col-4"><label class="form-label mb-0" for="input-rincian-uang_harian">Uang Harian{!! $jenis !== 'dalam_kota_kurang_8_jam' ? '<span class="required-mark">*</span>' : '' !!}</label></div>
                                        <div class="col-3"><input type="number" min="0" step="1" id="input-rincian_hari-uang_harian" name="rincian_hari[uang_harian]" class="form-control rincian-input" value="{{ old('rincian_hari.uang_harian', '') }}"></div>
                                        <div class="col-5"><input type="number" min="0" step="1000" id="input-rincian-uang_harian" name="rincian[uang_harian]" class="form-control rincian-input" value="{{ old('rincian.uang_harian', 0) }}"></div>
                                    </div>
                                    <div class="row g-2 mb-2 {{ $jenis === 'dalam_kota_kurang_8_jam' ? 'd-none' : '' }}">
                                        <div class="col-4"></div>
                                        <div class="col-8"><div id="hint-rekomendasi-uang-harian" class="form-text mb-0"></div></div>
                                    </div>
                                    <div class="row g-2 align-items-center mb-2">
                                        <div class="col-4"><label class="form-label mb-0" for="input-rincian-transport">Transport</label></div>
                                        <div class="col-3"><input type="number" min="0" step="1" id="input-rincian_hari-transport" name="rincian_hari[transport]" class="form-control rincian-input" value="{{ old('rincian_hari.transport', '') }}"></div>
                                        <div class="col-5"><input type="number" min="0" step="1000" id="input-rincian-transport" name="rincian[transport]" class="form-control rincian-input" value="{{ old('rincian.transport', 0) }}"></div>
                                    </div>
                                    <div class="row g-2 align-items-center mb-0 {{ $jenis === 'dalam_kota_kurang_8_jam' ? 'd-none' : '' }}">
                                        <div class="col-4"><label class="form-label mb-0" for="input-rincian-penginapan">Penginapan</label></div>
                                        <div class="col-3"><input type="number" min="0" step="1" id="input-rincian_hari-penginapan" name="rincian_hari[penginapan]" class="form-control rincian-input" value="{{ old('rincian_hari.penginapan', '') }}"></div>
                                        <div class="col-5"><input type="number" min="0" step="1000" id="input-rincian-penginapan" name="rincian[penginapan]" class="form-control rincian-input" value="{{ old('rincian.penginapan', 0) }}"></div>
                                    </div>
                                    <div class="row g-2 {{ $jenis === 'dalam_kota_kurang_8_jam' ? 'd-none' : '' }}">
                                        <div class="col-4"></div>
                                        <div class="col-8"><div id="hint-rekomendasi-akomodasi" class="form-text mb-0"></div></div>
                                    </div>
                                    <div class="form-text">Isi rate per hari/malam (bukan total) — totalnya dihitung otomatis (rate &times; jumlah hari/malam) dan langsung kelihatan di preview dokumen. Jumlah hari/malam bisa berbeda-beda per komponen (mis. penginapan cuma 3 malam meski perjalanan 5 hari) — kosongkan kalau ikut lama perjalanan dinas.</div>
                                    <div class="field-error" id="err-rincian-total">Uang Harian wajib diisi (lebih dari 0).</div>
                                </div>
                            </div>
                            <div class="d-flex justify-content-between mt-4">
                                <button type="button" class="btn btn-outline-primary btn-wizard-prev"><i class="ti ti-arrow-left ti-sm me-1"></i> Kembali</button>
                                <div class="d-flex gap-2">
                                    @if ($mode !== 'view')<button type="button" class="btn btn-outline-warning btn-simpan-step" title="Simpan sebagai draft dan tetap di halaman ini"><i class="ti ti-device-floppy ti-sm me-1"></i> Simpan</button>@endif
                                    <button type="button" class="btn btn-primary btn-wizard-next">Lanjut <i class="ti ti-arrow-right ti-sm ms-1"></i></button>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="preview-sticky">
                                {{-- <div class="alert alert-warning py-2 px-3 small mb-2">
                                    <i class="ti ti-info-circle me-1"></i> Preview masih draft awal, format resmi menyusul.
                                </div> --}}
                                <div id="preview-rincian-biaya" class="dokumen-preview-pages"></div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- STEP: KUITANSI --}}
                <div id="step-kuitansi" class="content">
                    <div class="row g-4">
                        <div class="col-lg-6">
                            <div class="alert alert-info py-2 px-3 small mb-0">
                                <i class="ti ti-info-circle me-1"></i> Tanggal Kuitansi diisi di step Data Umum, di samping Tanggal Mulai &ndash; Selesai.
                            </div>
                            {{-- Narasi "Untuk pembayaran": terisi otomatis dari data, boleh disunting (mis.
                                 dipersingkat supaya Kuitansi tetap 1 lembar). Yang disimpan hanya hasil
                                 suntingan; kosong = tetap otomatis mengikuti Perihal/tujuan/tanggal. --}}
                            <div class="mt-4">
                                <div class="d-flex justify-content-between align-items-end mb-1">
                                    <label class="form-label mb-0" for="input-uraian_pembayaran">Untuk pembayaran</label>
                                    @if ($mode !== 'view')
                                        <button type="button" class="btn btn-link btn-sm p-0 d-none" id="btn-uraian-pembayaran-otomatis"><i class="ti ti-refresh me-1"></i>Kembalikan ke otomatis</button>
                                    @endif
                                </div>
                                <textarea id="input-uraian_pembayaran" class="form-control" rows="5" maxlength="2000" @if ($mode === 'view') disabled @endif></textarea>
                                <input type="hidden" id="input-uraian_pembayaran_simpan" name="uraian_pembayaran" value="{{ old('uraian_pembayaran') }}">
                                <div class="form-text">Terisi otomatis dari Perihal, tujuan &amp; tanggal. Boleh disunting, mis. dipersingkat &mdash; <strong>hanya mengubah Kuitansi</strong>, dokumen lain tetap. Lanjutan &ldquo;sesuai dengan: Surat Tugas/SPD&rdquo; ditambahkan otomatis.</div>
                                <div id="warning-uraian_pembayaran" class="alert alert-warning py-2 px-3 small mt-2 mb-0 d-none">
                                    <i class="ti ti-alert-triangle me-1"></i> Uraian terlalu panjang &mdash; supaya Kuitansi tetap 1 lembar, ruang tanda tangan jadi mengecil. Persingkat uraian di atas.
                                </div>
                            </div>
                            <div class="d-flex justify-content-between mt-4">
                                <button type="button" class="btn btn-outline-primary btn-wizard-prev"><i class="ti ti-arrow-left ti-sm me-1"></i> Kembali</button>
                                @if ($mode !== 'view')<button type="button" class="btn btn-outline-warning btn-simpan-step" title="Simpan sebagai draft dan tetap di halaman ini"><i class="ti ti-device-floppy ti-sm me-1"></i> Simpan</button>@endif
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="preview-sticky">
                                {{-- <div class="alert alert-warning py-2 px-3 small mb-2">
                                    <i class="ti ti-info-circle me-1"></i> Preview masih draft awal, format resmi menyusul.
                                </div> --}}
                                <div id="preview-kuitansi" class="dokumen-preview-pages"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>

    {{-- Modal Review sebelum Simpan Draft / Selesai — sekalian preview gabungan semua
         dokumen (persis kaya hasil Export), biar user bisa cek hasil akhirnya dulu
         sebelum benar-benar disimpan, tanpa harus buka menu Export terpisah. --}}
    <div class="modal fade" id="modal-review-simpan" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title mb-0">Review Data</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="modal-review-status"></div>
                    <div id="modal-review-summary"></div>
                    <hr class="my-4">
                    <div id="modal-review-toolbar-sticky">
                        <h6 class="text-muted mb-3">Preview Dokumen</h6>
                        <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
                            <div class="d-flex align-items-center flex-wrap gap-2">
                                {{-- Custom Preview: centang dokumen yang mau ditampilkan sekaligus. --}}
                                <div class="dropdown">
                                    <button type="button" class="btn btn-sm btn-outline-primary dropdown-toggle" id="btn-review-custom"
                                        data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">
                                        <i class="ti ti-stack-2 me-1"></i> Custom Preview
                                    </button>
                                    <div class="dropdown-menu p-0 custom-preview-menu">
                                        <div class="d-flex align-items-center justify-content-between px-3 pt-3 pb-1">
                                            <span class="custom-preview-judul">Dokumen yang ditampilkan</span>
                                            <span class="custom-preview-hitung" id="review-custom-hitung"></span>
                                        </div>
                                        <div id="review-custom-pilihan" class="py-1"></div>
                                        <div class="d-flex justify-content-end p-2 border-top">
                                            <button type="button" class="btn btn-sm btn-primary" id="btn-review-custom-tampilkan">
                                                <i class="ti ti-eye me-1"></i> Tampilkan
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                <ul class="nav nav-pills mb-0" id="modal-review-tabs" role="tablist"></ul>
                            </div>
                            <button type="button" class="btn btn-primary" id="btn-review-export">
                                <i class="ti ti-file-export me-1"></i> Export
                            </button>
                        </div>
                    </div>
                    <div id="modal-review-wadah"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="button" id="modal-review-confirm" class="btn btn-primary"><i class="ti ti-device-floppy ti-sm me-1"></i> <span id="modal-review-confirm-label">Simpan</span></button>
                </div>
            </div>
        </div>
    </div>

    {{-- Template baris berulang (dipakai oleh JS, bukan ditampilkan langsung) --}}
    {{-- Kartu Pengeluaran Riil. Uraian disusun dari isian per bagian (tipe, moda, dari, ke,
         lokasi, PP, tanggal) supaya tidak perlu mengetik kalimat yang itu-itu saja; tetap bisa
         "Tulis sendiri". Isian per bagian disimpan sebagai JSON di [susunan]. --}}
    <script type="text/template" id="pengeluaran-row-template">
        <div class="pengeluaran-kartu pengeluaran-row">
            <div class="pengeluaran-pegangan" title="Geser untuk mengubah urutan">
                <i class="ti ti-grip-vertical ti-sm"></i>
                <span class="pengeluaran-nomor"></span>
            </div>
            <div class="pengeluaran-isi">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                    <div class="btn-group btn-group-sm pengeluaran-tipe" role="group" aria-label="Jenis pengeluaran">
                        <button type="button" class="btn btn-outline-primary" data-tipe="antar">Transportasi</button>
                        <button type="button" class="btn btn-outline-primary" data-tipe="lokal">Transport lokal</button>
                        <button type="button" class="btn btn-outline-primary" data-tipe="akomodasi">Menginap</button>
                    </div>
                    <div class="d-flex gap-1">
                        <button type="button" class="btn btn-sm btn-icon btn-label-primary btn-copy-row" title="Salin jadi kartu baru di bawahnya"><i class="ti ti-copy"></i></button>
                        <button type="button" class="btn btn-sm btn-icon btn-label-danger btn-remove-row" title="Hapus"><i class="ti ti-trash"></i></button>
                    </div>
                </div>
                <input type="hidden" name="pengeluaran[__INDEX__][jenis]" class="pengeluaran-jenis" value="transportasi">
                <input type="hidden" name="pengeluaran[__INDEX__][susunan]" class="pengeluaran-susunan" value="">
                <div class="row g-2 pengeluaran-susun">
                    <div class="col-md-4 f-antar">
                        <label class="form-label small mb-1">Moda</label>
                        <select class="form-select pengeluaran-moda"></select>
                    </div>
                    {{-- Transport lokal / Menginap: Lokasi tampil lebih dulu (order-first). --}}
                    <div class="col-md-8 f-di order-first">
                        <label class="form-label small mb-1 label-di">Lokasi</label>
                        <select class="form-select pengeluaran-di"></select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small mb-1">Tanggal</label>
                        <input type="text" class="form-control pengeluaran-tanggal" autocomplete="off" placeholder="dd-mm-yyyy">
                    </div>
                    <div class="col-md-4 f-antar d-flex align-items-end">
                        <div class="form-check mb-2">
                            <input type="checkbox" class="form-check-input pengeluaran-pp" id="pengeluaran-pp-__INDEX__">
                            <label class="form-check-label small" for="pengeluaran-pp-__INDEX__">Pulang-pergi (PP)</label>
                        </div>
                    </div>
                    <div class="col-md-6 f-antar">
                        <label class="form-label small mb-1">Dari</label>
                        <select class="form-select pengeluaran-dari"></select>
                    </div>
                    <div class="col-md-6 f-antar">
                        <label class="form-label small mb-1">Ke</label>
                        <select class="form-select pengeluaran-ke"></select>
                    </div>
                </div>
                <div class="row g-2 mt-1">
                    <div class="col-md-8">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="form-label small mb-0">Uraian</span>
                            <a href="#" class="small pengeluaran-ganti-mode">Tulis sendiri</a>
                        </div>
                        <div class="pengeluaran-hasil"></div>
                        <textarea name="pengeluaran[__INDEX__][uraian]" class="form-control pengeluaran-uraian d-none" rows="2" placeholder="mis. Biaya transportasi darat dari Kelurahan Beriwit ke Desa Juking Supan (PP) tanggal 14 November 2026"></textarea>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small mb-1">Nominal (Rp)</label>
                        <input type="number" min="0" step="1000" name="pengeluaran[__INDEX__][nominal]" class="form-control pengeluaran-input">
                    </div>
                </div>
            </div>
        </div>
    </script>

    @endif
@endsection

@if ($pemohonPegawai)
@push('page-js')
    <script src="{{ asset('assets/vendor/libs/bs-stepper/bs-stepper.js') }}"></script>
    <script src="{{ asset('assets/vendor/libs/select2/select2.js') }}"></script>
    <script src="{{ asset('assets/vendor/libs/flatpickr/flatpickr.js') }}"></script>
    <script src="{{ asset('assets/vendor/libs/sortablejs/sortable.js') }}"></script>
    <script src="{{ asset('assets/js/forms-selects.js') }}"></script>
    <script src="{{ asset('assets/js/dokumen-perjadin.js') }}?v={{ filemtime(public_path('assets/js/dokumen-perjadin.js')) }}"></script>
    <script src="{{ asset('assets/js/penampil-pdf.js') }}?v={{ filemtime(public_path('assets/js/penampil-pdf.js')) }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const form = document.getElementById('wizard-form');

            // ----- Rate Akomodasi & Rate Transport (SK KPA Nomor 13 & 14 Tahun 2026) -----
            // dipakai untuk rekomendasi nilai Penginapan & peringatan Pengeluaran Riil di bawah.
            const rateAkomodasiByKecamatan = @json($rateAkomodasiByKecamatan);
            const rateTransportMaxByWilayah = @json($rateTransportMaxByWilayah);
            const desaKeKecamatan = @json($desaKeKecamatan);
            const stepperEl = document.getElementById('wizard-stepper');
            const stepper = new Stepper(stepperEl, { linear: false, animation: true });

            document.querySelectorAll('.btn-wizard-next').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    stepper.next();
                });
            });

            document.querySelectorAll('.btn-wizard-prev').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    stepper.previous();
                });
            });

            // Huruf miring di isian teks: Ctrl+I membungkus teks yang dipilih dengan _..._
            // (ditulis miring di dokumen, lihat miring() di dokumen-perjadin.js).
            form.addEventListener('keydown', function (e) {
                const el = e.target;
                if (!(e.ctrlKey || e.metaKey) || (e.key !== 'i' && e.key !== 'I')) return;
                if (!(el.tagName === 'TEXTAREA' || (el.tagName === 'INPUT' && el.type === 'text'))) return;
                e.preventDefault();
                const awal = el.selectionStart, akhir = el.selectionEnd;
                const terpilih = el.value.slice(awal, akhir);
                const sudahMiring = /^_.*_$/.test(terpilih) && terpilih.length > 1;
                const ganti = sudahMiring ? terpilih.slice(1, -1) : '_' + terpilih + '_';
                el.setRangeText(ganti, awal, akhir, 'end');
                if (!terpilih) el.setSelectionRange(awal + 1, awal + 1);
                el.dispatchEvent(new Event('input', { bubbles: true }));
            });

            // Setelah "Simpan" per step, halaman dibuka lagi di step yang sama (?step=step-xxx).
            const daftarStep = Array.from(stepperEl.querySelectorAll('.bs-stepper-header .step'))
                .map(function (el) { return el.dataset.target.replace('#', ''); });
            const stepAwal = new URLSearchParams(window.location.search).get('step');
            if (stepAwal && daftarStep.indexOf(stepAwal) > 0) {
                stepper.to(daftarStep.indexOf(stepAwal) + 1);
            }

            // "Simpan" per step: simpan sebagai draft tanpa modal review, lalu tetap di form
            // ini (step yang sama) — bukan balik ke tabel — supaya bisa lanjut mengecek/mengubah.
            document.querySelectorAll('.btn-simpan-step').forEach(function (btn) {
                btn.addEventListener('click', function () { simpanDraftAjax(btn); });
            });

            // Simpan sebagai draft TANPA reload halaman: form dikirim lewat fetch, lalu state
            // form disesuaikan dengan hasil simpan (draft baru -> mode edit, nomor SPD final,
            // file dokumentasi baru jadi file tersimpan) supaya simpan berikutnya tidak dobel.
            let sedangMenyimpan = false;
            let janjiSimpan = null;
            function toastSimpan(judul, ikon, durasi) {
                if (typeof swalToast === 'function') return swalToast(judul, ikon, durasi);
                return Swal.fire({ toast: true, position: 'top-end', icon: ikon || 'success', title: judul, showConfirmButton: false, timer: durasi || 2500 });
            }

            // Antre: kalau ada simpan (otomatis/manual) yang masih jalan, tunggu selesai dulu
            // baru kirim lagi. Penting untuk draft baru: kiriman pertama membuat record,
            // kiriman berikutnya harus jadi update (bukan membuat record kedua).
            async function simpanDraftAjax(tombol, opsi) {
                while (janjiSimpan) {
                    try { await janjiSimpan; } catch (e) {}
                }
                const janji = jalankanSimpanDraft(tombol, opsi || {});
                janjiSimpan = janji;
                try {
                    return await janji;
                } finally {
                    if (janjiSimpan === janji) janjiSimpan = null;
                }
            }

            async function jalankanSimpanDraft(tombol, opsi) {
                const otomatis = !!opsi.otomatis;
                clearTimeout(timerAutoSimpan);
                sedangMenyimpan = true;
                const labelAsli = tombol ? tombol.innerHTML : '';
                if (tombol) {
                    tombol.disabled = true;
                    tombol.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Menyimpan...';
                }
                tampilkanStatusAutoSimpan('menyimpan');
                statusDraftInput.value = 'draft_sesi1';

                // Keadaan form saat dikirim — dipakai untuk tahu apakah user mengubah sesuatu
                // selama kiriman berjalan (kalau ya, perubahan itu disimpan di putaran berikutnya).
                const jejakTerkirim = jejakForm();
                const dokumentasiTerkirim = dokumentasiBaru();
                const noSpdTerkirim = (typeof noSpdInput !== 'undefined' && noSpdInput) ? noSpdInput.value : null;
                let berhasil = false;
                try {
                    const res = await fetch(form.action, {
                        method: 'POST',
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        body: new FormData(form),
                    });
                    if (!res.ok) {
                        const pesan = (await errorDariRespons(res)).message;
                        tampilkanStatusAutoSimpan('gagal', pesan);
                        // Auto save: notifikasi gagal cukup sekali per pesan yang sama, biar tidak ramai.
                        if (!otomatis || pesan !== pesanGagalTerakhir) swalError(pesan, 'Draft belum tersimpan');
                        pesanGagalTerakhir = pesan;
                        return;
                    }
                    const data = await res.json().catch(function () { return {}; });
                    pesanGagalTerakhir = '';
                    const berubahSelamaKirim = jejakForm() !== jejakTerkirim;

                    if (form.dataset.mode !== 'edit') {
                        form.dataset.mode = 'edit';
                        if (!form.querySelector('input[name="_method"]')) {
                            const m = document.createElement('input');
                            m.type = 'hidden';
                            m.name = '_method';
                            m.value = 'PUT';
                            form.appendChild(m);
                        }
                    }
                    form.action = data.update_url;
                    if (data.edit_url) history.replaceState(null, '', data.edit_url + window.location.hash);
                    idPerjalananDinasIni = data.id;

                    // Nomor SPD dari server hanya dipasang kalau user tidak sedang mengubahnya.
                    let adaPerubahanTampilan = !otomatis;
                    if (noSpdTerkirim !== null && noSpdInput.value === noSpdTerkirim) {
                        if ((data.no_spd || '') !== noSpdInput.value) adaPerubahanTampilan = true;
                        noSpdTersimpan = data.no_spd || null;
                        noSpdInput.value = data.no_spd || '';
                        if (noSpdSumberInput) noSpdSumberInput.value = '';
                        if (btnAmbilNomorSpd) btnAmbilNomorSpd.disabled = !!noSpdTersimpan;
                        tampilkanNoSpdDipakai('');
                    }

                    dokumentasiDestroyUrlTemplate = data.dokumentasi_destroy_url;
                    dokumentasiCaptionUrlTemplate = data.dokumentasi_caption_url;
                    dokumentasiFileUrlTemplate = data.dokumentasi_file_url;
                    // Foto baru yang ikut terkirim sekarang sudah tersimpan (jadi foto "lama").
                    // Foto yang dipilih SELAMA kiriman berjalan tetap dipertahankan sebagai foto baru.
                    if (dokumentasiTerkirim.length || !otomatis) {
                        const dipilihBelakangan = daftarDokumentasi.filter(function (item) {
                            return !item.lama && dokumentasiTerkirim.indexOf(item) === -1;
                        });
                        daftarDokumentasi = (data.dokumentasi || []).map(function (d) {
                            return { lama: true, id: d.id, nama_file: d.nama_file, url: d.url, caption: d.caption, skala: d.skala || 100, lebar: d.lebar, tinggi: d.tinggi };
                        }).concat(dipilihBelakangan);
                        sinkronDokumentasiKeForm();
                        renderDokumentasiList();
                        adaPerubahanTampilan = true;
                    }
                    if (adaPerubahanTampilan) renderAllPreviews();
                    updateStepperStatus();

                    // Kalau form tidak berubah selama kiriman, keadaan sekarang = tersimpan.
                    // Kalau berubah, biarkan "belum tersimpan" supaya putaran berikutnya jalan.
                    jejakTersimpan = berubahSelamaKirim ? jejakTerkirim : jejakForm();
                    pernahTersimpan = true;
                    berhasil = true;

                    if (!otomatis) toastSimpan(data.pesan || 'Draft tersimpan');
                    if (data.peringatan) setTimeout(function () { swalWarning(data.peringatan, 'Nomor SPD berubah'); }, otomatis ? 0 : 2600);
                } catch (e) {
                    console.error(e);
                    const pesan = navigator.onLine === false
                        ? 'Koneksi internet terputus. Perubahan akan disimpan otomatis begitu koneksi kembali.'
                        : pesanUntukPengguna(e, 'Silakan coba lagi; jika masih gagal, hubungi admin.');
                    tampilkanStatusAutoSimpan('gagal', pesan);
                    if (!otomatis) swalError(pesan, 'Draft belum tersimpan');
                } finally {
                    sedangMenyimpan = false;
                    if (tombol) {
                        tombol.disabled = false;
                        tombol.innerHTML = labelAsli;
                    }
                    if (berhasil) {
                        if (jejakForm() !== jejakTersimpan) jadwalkanAutoSimpan();
                        else tampilkanStatusAutoSimpan('tersimpan');
                    }
                }
            }

            // ----- Auto save -----
            // Setiap perubahan di form disimpan sebagai draft di belakang layar (debounce 2 detik
            // setelah user berhenti mengetik/memilih), lewat simpanDraftAjax({ otomatis: true }):
            // tanpa toast, tanpa mengunci tombol, user bisa terus mengisi. Perubahan dideteksi dari
            // "jejak" isi form (semua field + nama/ukuran file baru), jadi event yang tidak
            // mengubah apa-apa tidak memicu kiriman. Status ditampilkan di samping tombol Kembali.
            // Hanya untuk form yang bisa diedit (bukan mode lihat).
            const autoSimpanAktif = @json($mode !== 'view');
            const JEDA_AUTO_SIMPAN = 2000;
            const FIELD_ABAIKAN_JEJAK = ['_token', '_method', 'status_draft', 'tetap_di_form', 'step_aktif'];
            const statusAutoSimpanEl = document.getElementById('status-auto-simpan');
            var timerAutoSimpan = null;
            var autoSimpanSiap = false;
            var jejakTersimpan = null;
            var pesanGagalTerakhir = '';
            var sedangSubmitBiasa = false;
            var pernahTersimpan = false;

            function jejakForm() {
                const bagian = [];
                new FormData(form).forEach(function (nilai, nama) {
                    if (FIELD_ABAIKAN_JEJAK.indexOf(nama) !== -1) return;
                    // Input file kosong tetap muncul sebagai File tanpa nama (lastModified-nya
                    // selalu "sekarang") — abaikan supaya tidak dianggap perubahan.
                    if (nilai instanceof File && !nilai.name && !nilai.size) return;
                    bagian.push(nama + '=' + (nilai instanceof File ? 'file:' + nilai.name + ':' + nilai.size + ':' + nilai.lastModified : nilai));
                });
                return bagian.join('\u0001');
            }

            function jamSekarang() {
                return new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
            }

            function tampilkanStatusAutoSimpan(keadaan, pesan) {
                if (!statusAutoSimpanEl) return;
                statusAutoSimpanEl.classList.remove('tersimpan', 'gagal');
                statusAutoSimpanEl.removeAttribute('title');
                if (keadaan === 'menyimpan') {
                    statusAutoSimpanEl.innerHTML = '<span class="spinner-border text-secondary" role="status"></span><span class="label-auto-simpan">Menyimpan…</span>';
                } else if (keadaan === 'belum') {
                    statusAutoSimpanEl.innerHTML = '<i class="ti ti-cloud"></i><span class="label-auto-simpan">Belum tersimpan</span>';
                } else if (keadaan === 'tersimpan') {
                    statusAutoSimpanEl.classList.add('tersimpan');
                    statusAutoSimpanEl.title = 'Draft tersimpan otomatis pukul ' + jamSekarang();
                    statusAutoSimpanEl.innerHTML = '<i class="ti ti-cloud-check"></i><span class="label-auto-simpan">Tersimpan ' + jamSekarang() + '</span>';
                } else if (keadaan === 'gagal') {
                    statusAutoSimpanEl.classList.add('gagal');
                    statusAutoSimpanEl.title = pesan || 'Gagal menyimpan';
                    statusAutoSimpanEl.innerHTML = '<i class="ti ti-cloud-off"></i><span class="label-auto-simpan">Gagal menyimpan · <a data-coba-simpan>Coba lagi</a></span>';
                } else {
                    statusAutoSimpanEl.innerHTML = '';
                }
            }

            function jadwalkanAutoSimpan() {
                if (!autoSimpanAktif || !autoSimpanSiap || sedangSubmitBiasa) return;
                if (jejakForm() === jejakTersimpan) {
                    clearTimeout(timerAutoSimpan);
                    // Perubahan dibatalkan sendiri oleh user (isi kembali seperti yang tersimpan).
                    if (!sedangMenyimpan && statusAutoSimpanEl && statusAutoSimpanEl.querySelector('.ti-cloud')) {
                        tampilkanStatusAutoSimpan(pernahTersimpan ? 'tersimpan' : '');
                    }
                    return;
                }
                if (!sedangMenyimpan) tampilkanStatusAutoSimpan('belum');
                clearTimeout(timerAutoSimpan);
                timerAutoSimpan = setTimeout(function () {
                    if (navigator.onLine === false) {
                        tampilkanStatusAutoSimpan('gagal', 'Koneksi internet terputus. Perubahan akan disimpan otomatis begitu koneksi kembali.');
                        return;
                    }
                    if (jejakForm() !== jejakTersimpan) simpanDraftAjax(null, { otomatis: true });
                }, JEDA_AUTO_SIMPAN);
            }

            if (autoSimpanAktif) {
                ['input', 'change'].forEach(function (jenis) {
                    form.addEventListener(jenis, jadwalkanAutoSimpan);
                });
                // Perubahan lewat tombol/JS (tambah/hapus baris, urutan foto, builder uraian)
                // tidak selalu memicu event input — cek juga tiap klik di dalam form.
                form.addEventListener('click', function () { setTimeout(jadwalkanAutoSimpan, 0); });
                window.addEventListener('online', jadwalkanAutoSimpan);
                if (statusAutoSimpanEl) {
                    statusAutoSimpanEl.addEventListener('click', function (e) {
                        if (e.target.closest('[data-coba-simpan]')) simpanDraftAjax(null, { otomatis: true });
                    });
                }
                // Jejak awal diambil setelah semua inisialisasi form (prefill, builder, dsb.) selesai.
                setTimeout(function () {
                    jejakTersimpan = jejakForm();
                    autoSimpanSiap = true;
                }, 1500);
                // Tutup/pindah halaman saat masih ada perubahan yang belum tersimpan → konfirmasi browser.
                window.addEventListener('beforeunload', function (e) {
                    if (sedangSubmitBiasa || !autoSimpanSiap) return;
                    if (janjiSimpan || jejakForm() !== jejakTersimpan) {
                        e.preventDefault();
                        e.returnValue = '';
                    }
                });
            }

            // Sengaja tombolnya bertipe button biasa (bukan submit) supaya form ini tidak
            // punya elemen submit sama sekali — kalau ada, browser bisa submit form secara
            // implisit saat Enter ditekan di select/input manapun (mis. habis pilih opsi di
            // dropdown Rincian Biaya), padahal user belum klik "Simpan Draft"/"Selesai".
            //
            // Sebelum benar-benar submit, tampilkan modal review dulu — isi wajib (Data
            // Umum, SPD kalau perlu, Rincian Biaya) harus lengkap sebelum tombol konfirmasi
            // di modal itu aktif, baik untuk draft maupun selesai.
            const reviewModalEl = document.getElementById('modal-review-simpan');
            const reviewModal = reviewModalEl ? new bootstrap.Modal(reviewModalEl) : null;
            const statusDraftInput = document.getElementById('input-status_draft');
            let pendingStatusDraft = 'draft_sesi1';

            function isDataWajibLengkap(statusDraft) {
                // Simpan Draft sengaja tanpa batasan sama sekali — boleh kosong semua, supaya
                // user bisa menyimpan progres kapan saja. Kelengkapan hanya diwajibkan saat
                // "Selesai & Simpan". Dipakai bareng dengan penanda hijau di stepper (lihat
                // stepConfigs/isStepComplete di bawah) — SATU sumber kebenaran yang sama,
                // supaya modal review tidak pernah bilang "lengkap" padahal stepper-nya
                // sendiri masih ada yang belum hijau (atau sebaliknya).
                if (statusDraft !== 'selesai') return true;
                return isStepComplete('step-umum') && isStepComplete('step-spd')
                    && isStepComplete('step-rincian') && isStepComplete('step-laporan');
            }

            function openReviewModal(statusDraft) {
                pendingStatusDraft = statusDraft;
                renderReview();
                const lengkap = isDataWajibLengkap(statusDraft);
                document.getElementById('modal-review-status').innerHTML = statusDraft !== 'selesai'
                    ? '<div class="alert alert-secondary d-flex align-items-center gap-2 mb-3"><i class="ti ti-device-floppy"></i> Draft bisa disimpan kapan saja, walau belum semua data terisi.</div>'
                    : (lengkap
                        ? '<div class="alert alert-success d-flex align-items-center gap-2 mb-3"><i class="ti ti-circle-check"></i> Semua data wajib sudah lengkap.</div>'
                        : '<div class="alert alert-warning d-flex align-items-center gap-2 mb-3"><i class="ti ti-alert-triangle"></i> Ada data wajib yang belum lengkap. Lengkapi dulu sebelum menyimpan.</div>');
                const confirmBtn = document.getElementById('modal-review-confirm');
                confirmBtn.disabled = !lengkap;
                confirmBtn.classList.remove('btn-warning', 'btn-primary');
                confirmBtn.classList.add(statusDraft === 'selesai' ? 'btn-primary' : 'btn-warning');
                document.getElementById('modal-review-confirm-label').textContent =
                    statusDraft === 'selesai' ? 'Selesai & Simpan' : 'Simpan sebagai Draft';
                if (reviewModal) reviewModal.show();
            }

            const btnSimpanDraft = document.getElementById('btn-simpan-draft');
            const btnSelesai = document.getElementById('btn-selesai');
            if (btnSimpanDraft) btnSimpanDraft.addEventListener('click', function () { openReviewModal('draft_sesi1'); });
            if (btnSelesai) btnSelesai.addEventListener('click', function () { openReviewModal('selesai'); });

            const modalReviewConfirm = document.getElementById('modal-review-confirm');
            if (modalReviewConfirm) {
                // "Simpan Draft"/"Selesai" dari tombol atas: submit biasa lalu kembali ke tabel.
                // (Tombol "Simpan" di bawah tiap step yang menyimpan di tempat, lihat simpanDraftAjax.)
                modalReviewConfirm.addEventListener('click', async function () {
                    if (reviewModal) reviewModal.hide();
                    // Tunggu auto save yang sedang jalan (draft baru: record-nya baru dibuat di
                    // kiriman itu), supaya submit ini jadi update dan tidak membuat record kedua.
                    sedangSubmitBiasa = true;
                    clearTimeout(timerAutoSimpan);
                    while (janjiSimpan) {
                        try { await janjiSimpan; } catch (e) {}
                    }
                    statusDraftInput.value = pendingStatusDraft;
                    document.getElementById('input-tetap_di_form').value = '0';
                    form.requestSubmit ? form.requestSubmit() : form.submit();
                });
            }

            // ----- No. Surat Tugas: format otomatis B-{angka}/62130/KU.340/{tahun} -----
            const noSuratTugasAngkaInput = document.getElementById('input-no_surat_tugas_angka');
            const noSuratTugasHidden = document.getElementById('input-no_surat_tugas');
            const tanggalSuratTugasInput = document.getElementById('input-tanggal_surat_tugas');
            const suffixNoSuratTugas = document.getElementById('suffix-no_surat_tugas');

            function updateNoSuratTugas() {
                const angka = (noSuratTugasAngkaInput.value || '').trim();
                const tahun = (tanggalSuratTugasInput.value || '').slice(0, 4) || String(new Date().getFullYear());
                const suffix = '/62130/KU.340/' + tahun;
                suffixNoSuratTugas.textContent = suffix;
                if (angka) {
                    noSuratTugasHidden.value = 'B-' + angka + suffix;
                } else {
                    noSuratTugasHidden.value = '';
                }
                noSuratTugasHidden.dispatchEvent(new Event('input', { bubbles: true }));
            }
            noSuratTugasAngkaInput.addEventListener('input', updateNoSuratTugas);
            tanggalSuratTugasInput.addEventListener('change', updateNoSuratTugas);
            updateNoSuratTugas();

            // ----- Semua tanggal pakai Flatpickr (dulu tanggal tunggal pakai input
            // type="date" bawaan browser, rentang pakai Bootstrap Daterangepicker —
            // disatukan biar tampilan & UX kalendernya konsisten di seluruh wizard). -----
            const flatpickrLocaleId = {
                weekdays: {
                    shorthand: ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'],
                    longhand: ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'],
                },
                months: {
                    shorthand: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
                    longhand: ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'],
                },
                rangeSeparator: ' s/d ',
                firstDayOfWeek: 1,
            };

            // Tanggal tunggal: input aslinya (dikirim ke server) format Y-m-d, tapi yang
            // ditampilkan ke user format d-m-Y lewat altInput — trik standar Flatpickr
            // biar tampilannya enak dibaca tanpa mengubah format data yang disimpan.
            function pasangFlatpickrTunggal(id) {
                const el = document.getElementById(id);
                if (!el) return;
                flatpickr(el, {
                    locale: flatpickrLocaleId,
                    altInput: true,
                    altFormat: 'd-m-Y',
                    dateFormat: 'Y-m-d',
                    allowInput: true,
                });
            }
            pasangFlatpickrTunggal('input-tanggal_surat_tugas');
            pasangFlatpickrTunggal('input-tanggal_spd');
            pasangFlatpickrTunggal('input-tanggal_kuitansi');
            pasangFlatpickrTunggal('input-tanggal_laporan');
            pasangFlatpickrTunggal('input-pernyataan-keterlambatan_tanggal');

            // Tanggal Mulai - Selesai: 1 kotak Flatpickr mode "range", hasilnya
            // disinkronkan ke 2 input hidden (tanggal_mulai/tanggal_selesai) yang
            // sebenarnya dikirim ke server & dipakai di seluruh script ini.
            (function hubungkanRentangTanggal() {
                const rangeEl = document.getElementById('input-rentang_tanggal');
                const hiddenMulai = document.getElementById('input-tanggal_mulai');
                const hiddenSelesai = document.getElementById('input-tanggal_selesai');
                if (!rangeEl || !hiddenMulai || !hiddenSelesai) return;

                // Nilai tersimpan formatnya Y-m-d, sedangkan dateFormat kotak ini d-m-Y —
                // jadi harus di-parse eksplisit pakai Y-m-d. Kalau string mentah diberikan,
                // Flatpickr membacanya dengan d-m-Y ("2026-11-11" → 20-06-2026).
                const defaultDate = (hiddenMulai.value && hiddenSelesai.value)
                    ? [flatpickr.parseDate(hiddenMulai.value, 'Y-m-d'), flatpickr.parseDate(hiddenSelesai.value, 'Y-m-d')]
                    : undefined;

                flatpickr(rangeEl, {
                    mode: 'range',
                    locale: flatpickrLocaleId,
                    dateFormat: 'd-m-Y',
                    defaultDate: defaultDate,
                    onChange: function (selectedDates) {
                        if (selectedDates.length === 2) {
                            hiddenMulai.value = flatpickr.formatDate(selectedDates[0], 'Y-m-d');
                            hiddenSelesai.value = flatpickr.formatDate(selectedDates[1], 'Y-m-d');
                        } else {
                            hiddenMulai.value = '';
                            hiddenSelesai.value = '';
                        }
                        hiddenMulai.dispatchEvent(new Event('input', { bubbles: true }));
                        hiddenSelesai.dispatchEvent(new Event('input', { bubbles: true }));
                    },
                });
            })();

            // ----- Jumlah hari Rincian Biaya: default otomatis dari tanggal pelaksanaan
            // (uang harian & transport = lama hari, penginapan = lama - 1 malam). Begitu
            // user mengetik sendiri di kotak itu, nilainya tidak ditimpa lagi saat tanggal
            // diubah. Kotak yang sudah berisi nilai tersimpan (mode edit) juga dibiarkan.
            (function defaultJumlahHariRincian() {
                const kotak = {
                    uang_harian: document.getElementById('input-rincian_hari-uang_harian'),
                    transport: document.getElementById('input-rincian_hari-transport'),
                    penginapan: document.getElementById('input-rincian_hari-penginapan'),
                };
                Object.keys(kotak).forEach(function (k) {
                    const el = kotak[k];
                    if (!el) return;
                    if (el.value !== '') el.dataset.manual = '1';
                    el.addEventListener('input', function (e) {
                        if (e.isTrusted) el.dataset.manual = el.value === '' ? '' : '1';
                    });
                });

                function isiDefault() {
                    const mulai = val('input-tanggal_mulai');
                    const selesai = val('input-tanggal_selesai');
                    if (!mulai || !selesai) return;
                    const lama = DokumenPerjadin.hitungLamaHari(mulai, selesai);
                    const nilai = { uang_harian: lama, transport: lama, penginapan: Math.max(lama - 1, 0) };
                    Object.keys(kotak).forEach(function (k) {
                        const el = kotak[k];
                        if (!el || el.dataset.manual === '1') return;
                        el.value = nilai[k];
                        el.dispatchEvent(new Event('input', { bubbles: true }));
                    });
                }

                ['input-tanggal_mulai', 'input-tanggal_selesai'].forEach(function (id) {
                    const el = document.getElementById(id);
                    if (el) el.addEventListener('input', isiDefault);
                });
                isiDefault();
            })();

            // ----- Validasi real-time per step: tandai bulatan step di stepper jadi
            // hijau + centang begitu semua field wajibnya lengkap, dan tampilkan pesan
            // error di bawah field yang masih kosong (baru muncul setelah field-nya
            // "disentuh" user, bukan langsung pas halaman dibuka). Daftar field wajib di
            // sini SENGAJA sama dengan isDataWajibLengkap/validationRules() saat
            // status_draft = selesai — ini murni indikator visual, draft tetap boleh
            // disimpan walau belum lengkap. -----
            // Sengaja TIDAK dibungkus IIFE — beberapa step (Pengeluaran Riil, Kuitansi,
            // Pernyataan, Laporan) butuh dipantau dari kode lain di bawah (baris
            // pengeluaran yang ditambah/dihapus dinamis, file dokumentasi, dst), jadi
            // updateStepperStatus/isStepComplete perlu bisa dipanggil dari luar.
            const butuhSpd = @json($butuhSpd);
            const jenisPerjadin = @json($jenis);
            const touched = {};

            function isKosong(id) {
                const el = document.getElementById(id);
                if (!el || !el.value) return true;
                // "__lainnya__" itu sentinel sementara (lihat hubungkanJenisKegiatanLainnya)
                // — dropdown-nya kelihatan "terisi" tapi belum jadi id_jenis_kegiatan yang
                // valid sebelum user klik "Tambah", jadi tetap dihitung kosong.
                return el.value === '__lainnya__';
            }

            // Perihal & Pembebanan bisa ke-isi otomatis dari saran Jenis Kegiatan (lihat
            // listener 'change' input-jenis_kegiatan) — nilai saran itu masih ada bagian
            // "[]" yang perlu disunting sendiri sama user, jadi jangan dihitung "terisi"
            // buat penanda hijau/lengkap sebelum user benar-benar menyunting sendiri
            // (flag data-autofilled kehapus begitu user mengetik, lihat listener 'input'
            // semuaFieldWajib di bawah).
            const fieldBisaAutofill = ['input-perihal', 'input-pembebanan'];
            function confirmedOk(id) {
                const el = document.getElementById(id);
                return !!(el && el.value) && el.dataset.autofilled !== '1';
            }

            // Rincian Biaya: cuma Uang Harian yang wajib — Transport & Penginapan boleh
            // kosong (mis. perjalanan dalam kota yang tidak butuh keduanya).
            // Dalam Kota <= 8 Jam boleh tanpa uang harian/transport/penginapan sama sekali,
            // jadi step Rincian Biaya-nya selalu dianggap lengkap.
            function rincianOk() {
                if (@json($jenis) === 'dalam_kota_kurang_8_jam') return true;
                return (parseFloat(val('input-rincian-uang_harian')) || 0) > 0;
            }

            // Pengeluaran Riil boleh kosong semua (opsional) — tapi begitu ada minimal 1
            // baris yang nominalnya sungguhan diisi (> 0), step ini ditandai hijau juga
            // sebagai indikator positif, bukan syarat wajib.
            function pengeluaranOk() {
                return Array.from(document.querySelectorAll('#pengeluaran-rows .pengeluaran-input[type=number]'))
                    .some(function (el) { return (parseFloat(el.value) || 0) > 0; });
            }

            // Surat Pernyataan opsional juga — tapi kalau checkbox "Keterlambatan" dicentang,
            // keterangannya jangan sampai dibiarkan kosong (nanti di dokumen jadi kalimat
            // gantung / titik-titik yang tidak terisi).
            // Field-field yang BENERAN muncul sebagai "titik-titik" placeholder di dokumen
            // Surat Pernyataan (lihat suratPernyataanBlock & blok dalam_kota_lebih_8_jam di
            // dokumen-perjadin.js: Nama/NIP dari Pelaksana, No. & Tanggal Surat Tugas,
            // Perihal, Tanggal Mulai-Selesai) — BUKAN seluruh field Data Umum (Desa/Kel.
            // Asal, Pembebanan, dst tidak pernah ditampilkan di dokumen ini, jadi tidak
            // relevan buat penanda hijau step ini).
            function pernyataanOk() {
                const fieldTerpakai = ['input-pelaksana', 'input-no_surat_tugas', 'input-tanggal_surat_tugas',
                    'input-perihal', 'input-tanggal_mulai', 'input-tanggal_selesai'];
                if (fieldTerpakai.some(function (id) { return isKosong(id); })) return false;

                const cbKeterlambatan = document.getElementById('input-pernyataan-keterlambatan');
                if (cbKeterlambatan && cbKeterlambatan.checked && isKosong('input-pernyataan-keterlambatan_keterangan')) {
                    return false;
                }
                return true;
            }

            const stepConfigs = {
                'step-umum': {
                    // "biasa" (antar kabupaten/kota) tidak pakai Desa/Kel. asal & tujuan
                    // (fieldnya tidak ditampilkan sama sekali di step Data Umum untuk jenis
                    // ini) — cukup Kabupaten/Kota sebagai wilayah acuan.
                    fields: ['input-no_surat_tugas', 'input-tanggal_surat_tugas',
                        'input-pelaksana', 'input-tanggal_mulai', 'input-tanggal_selesai',
                        'input-kabupaten_asal', 'input-kabupaten_tujuan']
                        .concat(jenisPerjadin === 'biasa' ? [] : ['input-desa_asal', 'input-desa_tujuan']),
                    extraOk: function () { return confirmedOk('input-perihal') && confirmedOk('input-pembebanan'); },
                },
                'step-spd': {
                    fields: butuhSpd ? ['input-no_spd', 'input-tanggal_spd', 'input-angkutan'] : [],
                    // Nomor SPD manual yang sudah dipakai dokumen lain -> step belum beres.
                    extraOk: function () {
                        const err = document.getElementById('err-no_spd-dipakai');
                        return !(err && err.classList.contains('show'));
                    },
                },
                'step-rincian': { fields: [], extraOk: rincianOk },
                'step-pengeluaran': { fields: [], extraOk: pengeluaranOk },
                // Kuitansi tidak punya field sendiri (Tanggal Kuitansi diisi di step Data
                // Umum) — statusnya murni ikut 3 step inti (Data Umum, SPD, Rincian Biaya).
                'step-kuitansi': {
                    fields: [],
                    extraOk: function () {
                        return isStepComplete('step-umum') && isStepComplete('step-spd') && isStepComplete('step-rincian');
                    },
                },
                // Surat Pernyataan: beda dari Kuitansi (yang tidak punya field sendiri
                // sama sekali) — di sini kelengkapannya murni dari kondisi internalnya
                // sendiri (checkbox + keterangan keterlambatan kalau dicentang), tidak
                // ikut-ikutan status 3 step inti.
                'step-pernyataan': { fields: [], extraOk: pernyataanOk },
                // Laporan: semua field-nya wajib (beda dari step lain yang sebagian besar
                // opsional) — Kesimpulan, Tindak Lanjut, dan minimal 1 file Dokumentasi.
                'step-laporan': {
                    fields: ['input-kesimpulan', 'input-tindak_lanjut'],
                    extraOk: function () { return dokumentasiGabungan().length > 0; },
                },
            };

            function isStepComplete(stepId) {
                const config = stepConfigs[stepId];
                if (!config) return false;
                return config.fields.every(function (id) { return !isKosong(id); })
                    && (config.extraOk ? config.extraOk() : true);
            }

            function perbaruiPesanError(id) {
                const errEl = document.getElementById('err-' + id);
                if (!errEl) return;
                const belumOk = fieldBisaAutofill.indexOf(id) !== -1 ? !confirmedOk(id) : isKosong(id);
                errEl.classList.toggle('show', !!touched[id] && belumOk);
            }

            function updateStepperStatus() {
                Object.keys(stepConfigs).forEach(function (stepId) {
                    const stepNav = stepperEl.querySelector('.step[data-target="#' + stepId + '"]');
                    if (stepNav) stepNav.classList.toggle('step-complete', isStepComplete(stepId));
                });
                const errRincian = document.getElementById('err-rincian-total');
                if (errRincian) errRincian.classList.toggle('show', !!touched['rincian-total'] && !rincianOk());
                const errLaporanDokumentasi = document.getElementById('err-laporan-dokumentasi');
                if (errLaporanDokumentasi) {
                    errLaporanDokumentasi.classList.toggle('show', !!touched['laporan-dokumentasi'] && !stepConfigs['step-laporan'].extraOk());
                }
                fieldBisaAutofill.forEach(perbaruiPesanError);
            }

            // Semua field wajib dipantau lewat event 'input' — dipilih karena satu ini
            // konsisten dipakai di seluruh script buat sinkronisasi hidden input (select2,
            // flatpickr, dst selalu dispatchEvent('input') pas nilainya berubah, lihat
            // hubungkanSelectDesa/hubungkanRentangTanggal), jadi otomatis kepantau juga
            // baik dari interaksi user langsung maupun dari sinkronisasi terprogram.
            const semuaFieldWajib = Object.keys(stepConfigs).reduce(function (acc, stepId) {
                return acc.concat(stepConfigs[stepId].fields);
            }, []).concat(fieldBisaAutofill);
            semuaFieldWajib.forEach(function (id) {
                const el = document.getElementById(id);
                if (!el) return;
                el.addEventListener('input', function (e) {
                    // isTrusted membedakan ketikan asli user vs event 'input' yang
                    // di-dispatch terprogram (mis. oleh listener auto-isi Jenis Kegiatan
                    // sendiri buat memicu validasi ulang) — kalau tidak dibedakan, flag
                    // data-autofilled yang baru saja dipasang auto-isi langsung kehapus
                    // lagi oleh listener ini di event yang sama.
                    if (fieldBisaAutofill.indexOf(id) !== -1 && e.isTrusted) delete el.dataset.autofilled;
                    touched[id] = true;
                    perbaruiPesanError(id);
                    updateStepperStatus();
                });
            });
            document.querySelectorAll('.rincian-input').forEach(function (el) {
                el.addEventListener('input', function () {
                    touched['rincian-total'] = true;
                    updateStepperStatus();
                });
            });
            document.getElementById('input-pernyataan-keterlambatan_keterangan').addEventListener('input', function () {
                updateStepperStatus();
            });

            // ----- Desa/Kel. Asal & Tujuan: dropdown multi-select per kecamatan (select2,
            // lihat forms-selects.js) — hasil pilihan digabung "a, b dan c" ke input
            // hidden desa_asal/desa_tujuan yang sebenarnya dikirim ke server. -----
            function formatDaftarDenganDan(items) {
                if (!items || items.length === 0) return '';
                if (items.length === 1) return items[0];
                return items.slice(0, -1).join(', ') + ' dan ' + items[items.length - 1];
            }

            function parseDaftarDenganDan(str) {
                if (!str) return [];
                return str.replace(/,?\s*dan\s+/i, ', ').split(',').map(function (s) { return s.trim(); }).filter(Boolean);
            }

            // ----- Rekomendasi nilai Akomodasi (Penginapan) berdasarkan kecamatan tujuan —
            // rate_akomodasi cuma mencakup kecamatan di Kabupaten Murung Raya sendiri, jadi
            // tidak tampil untuk tujuan luar kabupaten. -----
            function kecamatanTujuanTerpilih() {
                if (val('input-kabupaten_tujuan') !== 'Kabupaten Murung Raya') return null;
                const daftar = parseDaftarDenganDan(val('input-desa_tujuan'));
                if (!daftar.length) return null;
                const namaDesa = daftar[0].replace(/^(Desa|Kelurahan)\s+/, '');
                return desaKeKecamatan[namaDesa] || null;
            }

            function perbaruiRekomendasiAkomodasi() {
                const hintEl = document.getElementById('hint-rekomendasi-akomodasi');
                const inputPenginapan = document.getElementById('input-rincian-penginapan');
                if (!hintEl || !inputPenginapan) return;

                const kecamatan = kecamatanTujuanTerpilih();
                const tarif = kecamatan ? rateAkomodasiByKecamatan[kecamatan] : null;
                if (!tarif) {
                    hintEl.innerHTML = '';
                    return;
                }

                const lama = DokumenPerjadin.hitungLamaHari(val('input-tanggal_mulai'), val('input-tanggal_selesai'));
                const malam = parseInt(val('input-rincian_hari-penginapan'), 10) || Math.max(lama - 1, 0);
                const totalIlustrasi = tarif * Math.max(malam, 1);

                // "Pakai" mengisi rate per malam-nya saja (bukan total) — field Penginapan
                // adalah rate, totalnya dihitung otomatis (rate x jumlah malam) di preview.
                hintEl.innerHTML = 'Rekomendasi (Kec. ' + kecamatan + '): ' + DokumenPerjadin.fmtRupiah(tarif) + '/malam &times; ' + Math.max(malam, 1)
                    + ' = <strong>' + DokumenPerjadin.fmtRupiah(totalIlustrasi) + '</strong> '
                    + '<button type="button" id="btn-pakai-rekomendasi-akomodasi" class="btn btn-link btn-sm p-0 align-baseline">Pakai</button>';

                document.getElementById('btn-pakai-rekomendasi-akomodasi').addEventListener('click', function () {
                    inputPenginapan.value = tarif;
                    inputPenginapan.dispatchEvent(new Event('input', { bubbles: true }));
                });
            }

            // ----- Rekomendasi rate Uang Harian — satuan yang umum dipakai Rp 140.000/hari. -----
            const RATE_REKOMENDASI_UANG_HARIAN = 140000;
            function perbaruiRekomendasiUangHarian() {
                const hintEl = document.getElementById('hint-rekomendasi-uang-harian');
                const inputUangHarian = document.getElementById('input-rincian-uang_harian');
                if (!hintEl || !inputUangHarian) return;

                hintEl.innerHTML = 'Rekomendasi: ' + DokumenPerjadin.fmtRupiah(RATE_REKOMENDASI_UANG_HARIAN) + '/hari '
                    + '<button type="button" id="btn-pakai-rekomendasi-uang-harian" class="btn btn-link btn-sm p-0 align-baseline">Pakai</button>';

                document.getElementById('btn-pakai-rekomendasi-uang-harian').addEventListener('click', function () {
                    inputUangHarian.value = RATE_REKOMENDASI_UANG_HARIAN;
                    inputUangHarian.dispatchEvent(new Event('input', { bubbles: true }));
                });
            }

            // ----- Peringatan Pengeluaran Riil (transportasi) yang melebihi rate transport
            // resmi untuk desa/kecamatan tujuan. Tujuan bisa lebih dari satu desa (multi-select),
            // jadi batasnya dijumlah per desa (masing-masing dari moda dengan nilai tertinggi,
            // supaya tidak salah tandai padahal masih dalam rate moda tertentu) — bukan diambil
            // yang terbesar saja, karena user memang bisa transit lewat beberapa desa sekaligus. -----
            function batasTransportTujuan() {
                let batas = 0;
                parseDaftarDenganDan(val('input-desa_tujuan')).forEach(function (label) {
                    const namaWilayah = label.replace(/^(Desa|Kelurahan)\s+/, '');
                    if (rateTransportMaxByWilayah[namaWilayah]) {
                        batas += parseFloat(rateTransportMaxByWilayah[namaWilayah]);
                    }
                });
                return batas || null;
            }

            function periksaPeringatanTransport() {
                const warningEl = document.getElementById('warning-transport-agregat');
                if (!warningEl) return;

                const batas = batasTransportTujuan();
                let totalTransportasi = 0;
                document.querySelectorAll('#pengeluaran-rows > div').forEach(function (row) {
                    const jenisInput = row.querySelector('.pengeluaran-jenis');
                    const nominalInput = row.querySelector('input[type=number]');
                    if (!jenisInput || !nominalInput || jenisInput.value !== 'transportasi') return;
                    totalTransportasi += parseFloat(nominalInput.value) || 0;
                });

                const melebihi = batas && totalTransportasi > batas;
                warningEl.classList.toggle('d-none', !melebihi);
                if (melebihi) {
                    warningEl.querySelector('div').textContent = 'Total Pengeluaran Riil Biaya Transportasi ('
                        + DokumenPerjadin.fmtRupiah(totalTransportasi) + ') melebihi rate transport resmi untuk tujuan ini (maks '
                        + DokumenPerjadin.fmtRupiah(batas) + ').';
                }
            }

            function hubungkanSelectDesa(selectId, hiddenId) {
                const $select = $('#' + selectId);
                const hidden = document.getElementById(hiddenId);
                if (!$select.length || !hidden) return;

                if (hidden.value) {
                    $select.val(parseDaftarDenganDan(hidden.value));
                }

                $select.on('change', function () {
                    hidden.value = formatDaftarDenganDan($select.val() || []);
                    hidden.dispatchEvent(new Event('input', { bubbles: true }));
                });

                $select.trigger('change');
            }
            hubungkanSelectDesa('input-desa_asal_pilih', 'input-desa_asal');
            hubungkanSelectDesa('input-desa_tujuan_pilih', 'input-desa_tujuan');

            // ----- Kabupaten/Kota Asal & Tujuan: dropdown, disable+terkunci "Kabupaten Murung
            // Raya" untuk field disabled tetap perlu di-sync (bukan dikirim browser). -----
            function hubungkanSelectKabupaten(selectId, hiddenId) {
                const select = document.getElementById(selectId);
                const hidden = document.getElementById(hiddenId);
                if (!select || !hidden) return;
                if (select.disabled) return; // sudah dikunci server-side, hidden sudah benar
                // select2 memicu 'change' lewat jQuery — .trigger('change') pada <select>
                // (tidak punya method .change() native) cuma manggil handler yang
                // didaftarkan lewat $.fn.on, bukan addEventListener biasa (lihat juga
                // hubungkanPelaksana untuk kasus serupa).
                $(select).on('change', function () {
                    hidden.value = select.value;
                    hidden.dispatchEvent(new Event('input', { bubbles: true }));
                });
            }
            hubungkanSelectKabupaten('input-kabupaten_asal_pilih', 'input-kabupaten_asal');
            hubungkanSelectKabupaten('input-kabupaten_tujuan_pilih', 'input-kabupaten_tujuan');

            // ----- Alat Angkut: dropdown preset (Kendaraan Umum/Air/Darat), opsi "Lainnya"
            // memunculkan input teks manual — keduanya disatukan ke hidden input "angkutan". -----
            (function hubungkanAngkutan() {
                const select = document.getElementById('input-angkutan_pilih');
                const hidden = document.getElementById('input-angkutan');
                const wrapperLainnya = document.getElementById('wrapper-angkutan_lainnya');
                const inputLainnya = document.getElementById('input-angkutan_lainnya');
                if (!select || !hidden || !wrapperLainnya || !inputLainnya) return;

                const preset = ['Kendaraan Umum', 'Kendaraan Air', 'Kendaraan Darat'];
                const nilaiAwal = hidden.value || '';
                if (nilaiAwal && preset.includes(nilaiAwal)) {
                    select.value = nilaiAwal;
                } else if (nilaiAwal) {
                    select.value = '__lainnya__';
                    inputLainnya.value = nilaiAwal;
                    wrapperLainnya.style.display = '';
                }

                select.addEventListener('change', function () {
                    if (select.value === '__lainnya__') {
                        wrapperLainnya.style.display = '';
                        hidden.value = inputLainnya.value;
                        inputLainnya.focus();
                    } else {
                        wrapperLainnya.style.display = 'none';
                        hidden.value = select.value;
                    }
                    hidden.dispatchEvent(new Event('input', { bubbles: true }));
                });

                inputLainnya.addEventListener('input', function () {
                    hidden.value = inputLainnya.value;
                    hidden.dispatchEvent(new Event('input', { bubbles: true }));
                });
            })();

            // ----- Pelaksana: pilih jenis (Pegawai BPS / Mitra) dulu, baru dropdown nama
            // pelaksana (select2 basic) yang daftarnya mengikuti jenis terpilih. ID pelaksana
            // yang benar-benar divalidasi/disimpan tetap disatukan ke hidden input "input-pelaksana". -----
            (function hubungkanPelaksana() {
                const jenisSelect = document.getElementById('input-jenis_pelaksana');
                const selectPegawai = document.getElementById('input-pelaksana_pegawai');
                const selectMitra = document.getElementById('input-pelaksana_mitra');
                const wrapperPegawai = document.getElementById('wrapper-pelaksana_pegawai');
                const wrapperMitra = document.getElementById('wrapper-pelaksana_mitra');
                const hidden = document.getElementById('input-pelaksana');
                if (!jenisSelect || !selectPegawai || !selectMitra || !hidden) return;

                function kosongkanHidden() {
                    hidden.value = '';
                    hidden.dataset.nama = '';
                    hidden.dataset.nip = '';
                    hidden.dataset.jabatan = '';
                    hidden.dataset.pangkat = '';
                    hidden.dataset.golongan = '';
                    hidden.dispatchEvent(new Event('input', { bubbles: true }));
                }

                function salinDariOpsiTerpilih(select) {
                    const opt = select.options[select.selectedIndex];
                    if (!opt || !opt.value) {
                        kosongkanHidden();
                        return;
                    }
                    hidden.value = opt.value;
                    hidden.dataset.nama = opt.text.trim();
                    hidden.dataset.nip = opt.dataset.nip || '';
                    hidden.dataset.jabatan = opt.dataset.jabatan || (select === selectMitra ? 'Mitra Statistik' : '');
                    hidden.dataset.pangkat = opt.dataset.pangkat || '';
                    hidden.dataset.golongan = opt.dataset.golongan || '';
                    hidden.dispatchEvent(new Event('input', { bubbles: true }));
                }

                function tampilkanSesuaiJenis() {
                    const jenis = jenisSelect.value;
                    if (wrapperPegawai) wrapperPegawai.style.display = jenis === 'pegawai' ? '' : 'none';
                    if (wrapperMitra) wrapperMitra.style.display = jenis === 'mitra' ? '' : 'none';
                }

                // select2 trigger 'change'-nya lewat jQuery, bukan native DOM event — jQuery
                // .trigger('change') pada elemen tanpa method .change() bawaan (semua <select>)
                // HANYA memanggil handler yang didaftarkan lewat $.fn.on, bukan addEventListener
                // biasa. Makanya listener select2 di sini juga harus didaftarkan lewat $().on(). -----
                jenisSelect.addEventListener('change', function () {
                    tampilkanSesuaiJenis();
                    $(selectPegawai).val('').trigger('change');
                    $(selectMitra).val('').trigger('change');
                    kosongkanHidden();
                });

                // Daftar mitra bisa diketik sendiri (mitra baru hasil rekrutmen yang belum
                // terdaftar). Nilainya "baru:{nama}" — server menambahkannya ke data mitra
                // saat disimpan (lihat PerjalananDinasController::siapkanMitraBaru).
                // Isian lama berupa mitra baru yang belum tersimpan (mis. gagal validasi).
                if (jenisSelect.value === 'mitra' && hidden.value.indexOf('baru:') === 0 && !selectMitra.querySelector('option[value="' + CSS.escape(hidden.value) + '"]')) {
                    selectMitra.appendChild(new Option(hidden.value.slice(5), hidden.value, true, true));
                }
                // Dipasang lewat $(function) supaya jalan SETELAH forms-selects.js: script tema itu
                // memasang select2 ke semua elemen ".select2" saat jQuery ready — termasuk kotak
                // <span class="select2 ..."> buatan select2 — jadi kalau dropdown mitra dipasang
                // lebih dulu, kotaknya tertimpa dropdown kosong ("Select value", No results found).
                $(function () {
                    $(selectMitra).wrap('<div class="position-relative"></div>').select2({
                        placeholder: 'Pilih atau ketik nama mitra',
                        dropdownParent: $(selectMitra).parent(),
                        tags: true,
                        createTag: function (params) {
                            const nama = $.trim(params.term).replace(/\s+/g, ' ');
                            if (!nama) return null;
                            return { id: 'baru:' + nama, text: nama, mitraBaru: true };
                        },
                        templateResult: function (item) {
                            if (!item.mitraBaru) return item.text;
                            return $('<span>').append($('<i class="ti ti-user-plus me-1"></i>'))
                                .append(document.createTextNode('Tambah mitra baru: ')).append($('<strong>').text(item.text));
                        },
                        language: { noResults: function () { return 'Ketik nama mitra'; } },
                    });
                });

                $(selectPegawai).on('change', function () { salinDariOpsiTerpilih(selectPegawai); });
                $(selectMitra).on('change', function () { salinDariOpsiTerpilih(selectMitra); });

                tampilkanSesuaiJenis();
                if (jenisSelect.value === 'pegawai' && hidden.value) {
                    salinDariOpsiTerpilih(selectPegawai);
                } else if (jenisSelect.value === 'mitra' && hidden.value) {
                    salinDariOpsiTerpilih(selectMitra);
                }
            })();

            // ----- SPD: tombol ambil nomor -----
            // SPD wajib untuk jenis "biasa" maupun "dalam kota > 8 jam" (diperlakukan sama).
            const noSpdInput = document.getElementById('input-no_spd');
            const tanggalSpdInput = document.getElementById('input-tanggal_spd');
            const btnAmbilNomorSpd = document.getElementById('btn-ambil-nomor-spd');

            // Nomor SPD bisa diambil otomatis (tombol "Ambil Nomor") atau diketik sendiri.
            // no_spd_sumber memberi tahu server asalnya: nomor manual dipakai apa adanya dan
            // ditolak kalau sudah dipakai dokumen lain (lihat tentukanNomorSpd di controller).
            const noSpdSumberInput = document.getElementById('input-no_spd_sumber');
            const errNoSpdDipakai = document.getElementById('err-no_spd-dipakai');
            // let: diperbarui setelah simpan draft lewat AJAX (lihat simpanDraftAjax).
            let noSpdTersimpan = @json($perjalananDinas?->no_spd);
            let idPerjalananDinasIni = @json($mode === 'edit' ? $perjalananDinas?->id_perjalanan_dinas : null);
            let timerCekNoSpd = null;

            function tampilkanNoSpdDipakai(pesan) {
                if (!errNoSpdDipakai) return;
                errNoSpdDipakai.textContent = pesan || '';
                errNoSpdDipakai.classList.toggle('show', !!pesan);
            }

            function cekNoSpdManual() {
                const nomor = noSpdInput.value.trim();
                if (!nomor || nomor === noSpdTersimpan) { tampilkanNoSpdDipakai(''); updateStepperStatus(); return; }
                const url = '{{ route('perjalanan-dinas.cek-nomor-spd') }}?no_spd=' + encodeURIComponent(nomor)
                    + (idPerjalananDinasIni ? '&kecuali=' + idPerjalananDinasIni : '');
                fetch(url, { headers: { 'Accept': 'application/json' } })
                    .then(function (res) { return res.json(); })
                    .then(function (data) {
                        if (noSpdInput.value.trim() !== nomor) return; // sudah diketik ulang
                        tampilkanNoSpdDipakai(data.dipakai
                            ? 'Nomor SPD ' + nomor + ' sudah dipakai dokumen lain. Gunakan nomor lain atau klik Ambil Nomor.'
                            : '');
                        updateStepperStatus();
                    })
                    .catch(function () {});
            }

            if (noSpdInput && noSpdSumberInput) {
                noSpdInput.addEventListener('input', function (e) {
                    if (!e.isTrusted) return; // perubahan dari tombol Ambil Nomor
                    noSpdSumberInput.value = 'manual';
                    clearTimeout(timerCekNoSpd);
                    timerCekNoSpd = setTimeout(cekNoSpdManual, 400);
                });
                if (noSpdSumberInput.value === 'manual') cekNoSpdManual();
            }

            if (btnAmbilNomorSpd) {
                // Dokumen yang sudah punya nomor tersimpan tidak bisa ambil nomor otomatis
                // lagi (nomornya tetap milik dokumen ini); kalau mau ganti, ketik manual.
                if (noSpdTersimpan) btnAmbilNomorSpd.disabled = true;
                btnAmbilNomorSpd.addEventListener('click', function () {
                    const tahunSumber = (tanggalSpdInput && tanggalSpdInput.value) || document.getElementById('input-tanggal_mulai')?.value || '';
                    const tahun = tahunSumber.slice(0, 4);
                    const url = '{{ route('perjalanan-dinas.nomor-spd-berikutnya') }}' + (tahun ? '?tahun=' + encodeURIComponent(tahun) : '');
                    btnAmbilNomorSpd.disabled = true;
                    fetch(url, { headers: { 'Accept': 'application/json' } })
                        .then(function (res) { return res.json(); })
                        .then(function (data) {
                            if (noSpdInput && data.no_spd) {
                                noSpdInput.value = data.no_spd;
                                if (noSpdSumberInput) noSpdSumberInput.value = 'otomatis';
                                tampilkanNoSpdDipakai('');
                                noSpdInput.dispatchEvent(new Event('input', { bubbles: true }));
                            }
                        })
                        .finally(function () { btnAmbilNomorSpd.disabled = !!noSpdTersimpan; });
                });
            }

            // ----- Helpers (baca form) -----
            function val(id) {
                const el = document.getElementById(id);
                return el ? (el.value || '') : '';
            }

            function selText(id) {
                const el = document.getElementById(id);
                if (!el || el.selectedIndex < 0) return '';
                const opt = el.options[el.selectedIndex];
                return opt ? opt.text.trim() : '';
            }

            function pegawaiData(id) {
                const el = document.getElementById(id);
                const empty = { nama: '', nip: '', jabatan: '', pangkat: '', golongan: '' };
                if (!el) return empty;

                // "input-pelaksana" bukan <select> lagi (lihat hubungkanPelaksana di atas) —
                // datanya disalin ke data-attribute hidden input itu sendiri, bukan opsi terpilih.
                if (el.tagName !== 'SELECT') {
                    if (!el.value) return empty;
                    return {
                        nama: el.dataset.nama || '',
                        nip: el.dataset.nip || '',
                        jabatan: el.dataset.jabatan || '',
                        pangkat: el.dataset.pangkat || '',
                        golongan: el.dataset.golongan || '',
                    };
                }

                if (el.selectedIndex < 0) return empty;
                const opt = el.options[el.selectedIndex];
                if (!opt || !opt.value) return empty;
                return {
                    nama: opt.text.trim(),
                    nip: opt.dataset.nip || '',
                    jabatan: opt.dataset.jabatan || '',
                    pangkat: opt.dataset.pangkat || '',
                    golongan: opt.dataset.golongan || '',
                };
            }

            // Kumpulkan seluruh isi form jadi objek data, dipakai oleh modul DokumenPerjadin (window.DokumenPerjadin) yang sama dengan modal Lihat/Export di dashboard.
            function collectFormData() {
                const rincian = ['uang_harian', 'transport', 'penginapan'].map(function (jenis) {
                    return {
                        jenis_komponen: jenis,
                        jumlah_hari: val('input-rincian_hari-' + jenis) || null,
                        nominal: val('input-rincian-' + jenis) || 0,
                    };
                });
                const pengeluaran = Array.from(document.querySelectorAll('#pengeluaran-rows > div')).map(function (row) {
                    return {
                        jenis: row.querySelector('.pengeluaran-jenis').value,
                        uraian: row.querySelector('.pengeluaran-uraian').value,
                        nominal: row.querySelector('input[type=number]').value,
                    };
                });
                const pernyataan = ['tidak_pakai_kendaraan_dinas', 'tidak_menginap_hotel', 'keterlambatan']
                    .filter(function (jenis) { return document.getElementById('input-pernyataan-' + jenis).checked; })
                    .map(function (jenis) {
                        return {
                            jenis_kondisi: jenis,
                            keterangan: jenis === 'keterlambatan' ? val('input-pernyataan-keterlambatan_keterangan') : '',
                            tanggal: jenis === 'keterlambatan' ? val('input-pernyataan-keterlambatan_tanggal') : '',
                        };
                    });

                return {
                    no_surat_tugas: val('input-no_surat_tugas'),
                    tanggal_surat_tugas: val('input-tanggal_surat_tugas'),
                    perihal: val('input-perihal'),
                    uraian_tugas: val('input-uraian_tugas'),
                    tanggal_mulai: val('input-tanggal_mulai'),
                    tanggal_selesai: val('input-tanggal_selesai'),
                    pembebanan: val('input-pembebanan'),
                    jenis_perjadin: @json($jenis),
                    tingkat_biaya: val('input-tingkat_biaya'),
                    desa_asal: val('input-desa_asal'),
                    kabupaten_asal: val('input-kabupaten_asal'),
                    desa_tujuan: val('input-desa_tujuan'),
                    kabupaten_tujuan: val('input-kabupaten_tujuan'),
                    no_spd: val('input-no_spd'),
                    tanggal_spd: val('input-tanggal_spd'),
                    angkutan: val('input-angkutan'),
                    tanggal_kuitansi: val('input-tanggal_kuitansi'),
                    uraian_pembayaran: val('input-uraian_pembayaran_simpan'),
                    jenis_kegiatan_nama: selText('input-jenis_kegiatan'),
                    kesimpulan_hasil_kegiatan: val('input-kesimpulan'),
                    tindak_lanjut: val('input-tindak_lanjut'),
                    tanggal_laporan: val('input-tanggal_laporan'),
                    pelaksana: pegawaiData('input-pelaksana'),
                    penandatangan: pegawaiData('input-penandatangan_st'),
                    ppk: pegawaiData('input-ppk'),
                    bendahara: pegawaiData('input-bendahara'),
                    rincian: rincian,
                    pengeluaran: pengeluaran,
                    pernyataan: pernyataan,
                    dokumentasi: dokumentasiGabungan(),
                };
            }

            // ----- Auto-isi dari Jenis Kegiatan -----
            const jenisKegiatanSelect = document.getElementById('input-jenis_kegiatan');
            if (jenisKegiatanSelect) {
                jenisKegiatanSelect.addEventListener('change', function () {
                    const opt = jenisKegiatanSelect.options[jenisKegiatanSelect.selectedIndex];
                    if (!opt) return;
                    const uraianTugas = document.getElementById('input-uraian_tugas');
                    const perihal = document.getElementById('input-perihal');
                    const kesimpulan = document.getElementById('input-kesimpulan');
                    if (uraianTugas && !uraianTugas.value && opt.dataset.uraianTugas) {
                        uraianTugas.value = opt.dataset.uraianTugas;
                    }
                    if (perihal && !perihal.value && opt.dataset.perihal) {
                        // Sama seperti pembebanan (skrng tidak diisi otomatis lagi): cuma
                        // saran awal, isi "[]"-nya (nama survei) masih perlu disunting
                        // sendiri oleh user — jangan dihitung "terisi" buat penanda hijau
                        // di stepper sebelum itu.
                        perihal.value = opt.dataset.perihal;
                        perihal.dataset.autofilled = '1';
                        perihal.dispatchEvent(new Event('input', { bubbles: true }));
                    }
                    // Pembebanan (Akun/MAK) SENGAJA tidak diisi otomatis dari Jenis
                    // Kegiatan — dikosongkan dulu, user isi manual sendiri.
                    if (kesimpulan && !kesimpulan.value && opt.dataset.uraianLaporan) {
                        kesimpulan.value = opt.dataset.uraianLaporan;
                    }
                });
            }

            // ----- Jenis Kegiatan "Lainnya...": simpan jenis kegiatan baru ke master data
            // (lewat AJAX, bukan cuma teks lokal) — id_jenis_kegiatan itu foreign key,
            // butuh baris sungguhan di tabel jenis_kegiatan supaya validasi server lolos,
            // dan langsung tersedia buat dipilih lagi di perjalanan dinas berikutnya. -----
            (function hubungkanJenisKegiatanLainnya() {
                const wrapperLainnya = document.getElementById('wrapper-jenis_kegiatan_lainnya');
                const inputLainnya = document.getElementById('input-jenis_kegiatan_lainnya');
                const btnTambah = document.getElementById('btn-tambah-jenis_kegiatan');
                if (!jenisKegiatanSelect || !wrapperLainnya || !inputLainnya || !btnTambah) return;

                jenisKegiatanSelect.addEventListener('change', function () {
                    wrapperLainnya.style.display = jenisKegiatanSelect.value === '__lainnya__' ? '' : 'none';
                    if (jenisKegiatanSelect.value === '__lainnya__') inputLainnya.focus();
                });

                btnTambah.addEventListener('click', function () {
                    const nama = inputLainnya.value.trim();
                    if (!nama) {
                        inputLainnya.focus();
                        return;
                    }
                    const labelAsli = btnTambah.textContent;
                    btnTambah.disabled = true;
                    btnTambah.textContent = 'Menyimpan...';

                    fetch('{{ route('perjalanan-dinas.jenis-kegiatan.store') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': form.querySelector('input[name="_token"]').value,
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({ nama_kegiatan: nama }),
                    })
                        .then(async function (res) { if (!res.ok) throw await errorDariRespons(res); return res.json(); })
                        .then(function (data) {
                            // Kalau id-nya sudah ada di opsi (dipilih ulang nama yang sama
                            // persis dengan yang sudah pernah ditambahkan), tinggal pilih —
                            // jangan bikin opsi dobel.
                            let opt = Array.from(jenisKegiatanSelect.options).find(function (o) {
                                return o.value === String(data.id_jenis_kegiatan);
                            });
                            if (!opt) {
                                opt = document.createElement('option');
                                opt.value = data.id_jenis_kegiatan;
                                opt.textContent = data.nama_kegiatan;
                                jenisKegiatanSelect.insertBefore(opt, jenisKegiatanSelect.querySelector('option[value="__lainnya__"]'));
                            }
                            jenisKegiatanSelect.value = String(data.id_jenis_kegiatan);
                            jenisKegiatanSelect.dispatchEvent(new Event('change', { bubbles: true }));
                            wrapperLainnya.style.display = 'none';
                            inputLainnya.value = '';
                        })
                        .catch(function (e) {
                            swalError(pesanUntukPengguna(e), 'Jenis kegiatan belum tersimpan');
                        })
                        .finally(function () {
                            btnTambah.disabled = false;
                            btnTambah.textContent = labelAsli;
                        });
                });
            })();

            // ----- Auto-isi Penandatangan ST / PPK / Bendahara berdasarkan peran_pejabat
            // pegawai (field khusus di Kelola Pegawai, bukan tebak-tebak dari teks jabatan
            // struktural — jabatan "Statistisi Ahli Pertama" misalnya bisa saja PPK). -----
            function autoSelectByPeran(selectId, peran) {
                const select = document.getElementById(selectId);
                if (!select || select.value) return;
                const match = Array.from(select.options).find(function (opt) {
                    return opt.dataset.peran === peran;
                });
                if (match) {
                    select.value = match.value;
                    select.dispatchEvent(new Event('change', { bubbles: true }));
                }
            }
            autoSelectByPeran('input-penandatangan_st', 'kepala_satker');
            autoSelectByPeran('input-ppk', 'ppk');
            autoSelectByPeran('input-bendahara', 'bendahara');

            // Penandatangan ST, PPK & Bendahara dikunci (tampil tapi tidak bisa diubah) —
            // nilainya dikirim lewat hidden input karena <select disabled> tidak ikut terkirim.
            // Kalau masih kosong (peran pejabat belum diatur di Kelola Pegawai), dibiarkan
            // bisa dipilih supaya form tidak buntu.
            ['input-penandatangan_st', 'input-ppk', 'input-bendahara'].forEach(function (id) {
                const select = document.getElementById(id);
                if (!select || !select.value || !select.name) return;
                const hiddenPejabat = document.createElement('input');
                hiddenPejabat.type = 'hidden';
                hiddenPejabat.name = select.name;
                hiddenPejabat.value = select.value;
                select.removeAttribute('name');
                select.disabled = true;
                select.title = 'Terisi otomatis sesuai peran pejabat di Kelola Pegawai';
                select.after(hiddenPejabat);
            });

            // ----- Pengeluaran Riil -----
            let pengeluaranIndex = 0;
            const pengeluaranRowsEl = document.getElementById('pengeluaran-rows');
            const pengeluaranTemplate = document.getElementById('pengeluaran-row-template');
            const pengeluaranEmptyEl = document.getElementById('pengeluaran-empty');

            // Uraian Pengeluaran Riil disusun dari isian per bagian. Tiap kartu menyimpan
            // "susunan" = { tipe: antar|lokal|akomodasi, moda, dari, ke, di, pp, tanggal }.
            // Nilai awal diambil dari isian di depan (desa asal/tujuan, tanggal mulai) supaya
            // user cukup mengisi nominal. Perjadin dalam kota < 8 jam tetap ditulis bebas.
            const pengeluaranPakaiSusunan = @json($jenis !== 'dalam_kota_kurang_8_jam');
            const wilayahMurungRaya = @json($kecamatanMurungRaya);
            const MODA_TRANSPORTASI = ['darat', 'air', 'udara'];

            function desaIsianAwal(id) {
                return parseDaftarDenganDan(val(id));
            }

            function susunanBawaan() {
                const asal = desaIsianAwal('input-desa_asal');
                const tujuan = desaIsianAwal('input-desa_tujuan');
                return {
                    tipe: 'antar', moda: 'darat', dari: asal[0] || '', ke: tujuan[0] || '',
                    di: tujuan[0] || asal[0] || '', pp: true, tanggal: val('input-tanggal_mulai') || '',
                };
            }

            function kalimatPengeluaran(s) {
                const isi = function (x) { return String(x || '').trim() || '...'; };
                const tgl = s.tanggal ? DokumenPerjadin.fmtTanggalPanjang(s.tanggal) : '...';
                if (s.tipe === 'lokal') return 'Biaya transportasi lokal di ' + isi(s.di) + ' tanggal ' + tgl;
                if (s.tipe === 'akomodasi') return 'Biaya menginap non akomodasi di ' + isi(s.di) + ' tanggal ' + tgl;
                // Moda ketikan sendiri ("Speedboat") ditulis huruf kecil di tengah kalimat.
                let moda = String(s.moda || '').trim();
                if (/^[A-Z][a-z]/.test(moda)) moda = moda.charAt(0).toLowerCase() + moda.slice(1);
                return 'Biaya transportasi ' + (moda ? moda + ' ' : '') + 'dari ' + isi(s.dari) + ' ke ' + isi(s.ke)
                    + (s.pp ? ' (PP)' : '') + ' tanggal ' + tgl;
            }

            // Pilihan desa/kelurahan se-Murung Raya; paling atas = isian di depan.
            function opsiDesaHtml(rekomendasi) {
                const e = DokumenPerjadin.esc;
                const opsi = function (n) { return '<option value="' + e(n) + '">' + e(n) + '</option>'; };
                let html = '<option value=""></option>';
                if (rekomendasi.length) {
                    html += '<optgroup label="Sesuai isian di depan">' + rekomendasi.map(opsi).join('') + '</optgroup>';
                }
                Object.keys(wilayahMurungRaya).forEach(function (kec) {
                    const w = wilayahMurungRaya[kec];
                    const nama = (w.kelurahan || []).map(function (n) { return 'Kelurahan ' + n; })
                        .concat((w.desa || []).map(function (n) { return 'Desa ' + n; }))
                        .filter(function (n) { return rekomendasi.indexOf(n) === -1; });
                    if (!nama.length) return;
                    html += '<optgroup label="Kec. ' + e(kec) + '">' + nama.map(opsi).join('') + '</optgroup>';
                });
                return html;
            }

            function unik(daftar) {
                return daftar.filter(function (x, i) { return x && daftar.indexOf(x) === i; });
            }

            // Tanggal berikutnya (untuk kartu salinan), tidak melewati tanggal selesai.
            function hariBerikutPerjadin(tanggal) {
                if (!tanggal) return tanggal;
                const d = new Date(tanggal + 'T00:00:00');
                if (isNaN(d.getTime())) return tanggal;
                d.setDate(d.getDate() + 1);
                const berikut = flatpickr.formatDate(d, 'Y-m-d');
                const selesai = val('input-tanggal_selesai');
                return selesai && berikut > selesai ? tanggal : berikut;
            }

            function addPengeluaranRow(data, setelahEl) {
                data = data || {};
                const idx = pengeluaranIndex++;
                const html = pengeluaranTemplate.innerHTML.replace(/__INDEX__/g, idx);
                const wrapper = document.createElement('div');
                wrapper.innerHTML = html.trim();
                const rowEl = wrapper.firstElementChild;
                const q = function (sel) { return rowEl.querySelector(sel); };
                const modeLihat = form.dataset.mode === 'view';

                let susunan = data.susunan;
                if (typeof susunan === 'string') {
                    try { susunan = JSON.parse(susunan); } catch (e) { susunan = null; }
                }
                // Data lama / hasil import (belum punya susunan) tampil sebagai uraian bebas.
                let manual = !susunan && (!!data.uraian || !pengeluaranPakaiSusunan);
                const s = Object.assign(susunanBawaan(), susunan || {});
                if (!susunan && data.jenis === 'akomodasi') s.tipe = 'akomodasi';

                q('.pengeluaran-uraian').value = data.uraian || '';
                if (data.nominal) q('input[type=number]').value = data.nominal;
                q('.pengeluaran-pp').checked = !!s.pp;

                function perbarui(render) {
                    rowEl.querySelectorAll('.f-antar').forEach(function (el) { el.classList.toggle('d-none', s.tipe !== 'antar'); });
                    q('.f-di').classList.toggle('d-none', s.tipe === 'antar');
                    q('.label-di').textContent = s.tipe === 'akomodasi' ? 'Menginap di' : 'Lokasi';
                    rowEl.querySelectorAll('.pengeluaran-tipe .btn').forEach(function (b) { b.classList.toggle('active', b.dataset.tipe === s.tipe); });
                    q('.pengeluaran-jenis').value = s.tipe === 'akomodasi' ? 'akomodasi' : 'transportasi';

                    q('.pengeluaran-susun').classList.toggle('d-none', manual);
                    q('.pengeluaran-hasil').classList.toggle('d-none', manual);
                    q('.pengeluaran-uraian').classList.toggle('d-none', !manual);
                    q('.pengeluaran-ganti-mode').textContent = manual ? 'Susun otomatis' : 'Tulis sendiri';
                    q('.pengeluaran-ganti-mode').classList.toggle('d-none', modeLihat || !pengeluaranPakaiSusunan);
                    if (!manual) {
                        const kalimat = kalimatPengeluaran(s);
                        q('.pengeluaran-hasil').textContent = kalimat;
                        q('.pengeluaran-uraian').value = kalimat;
                        q('.pengeluaran-susunan').value = JSON.stringify(s);
                    } else {
                        q('.pengeluaran-susunan').value = '';
                    }
                    if (render) {
                        touched['pengeluaran-total'] = true;
                        renderAllPreviews();
                        updateStepperStatus();
                    }
                }

                rowEl.querySelectorAll('.pengeluaran-tipe .btn').forEach(function (b) {
                    b.addEventListener('click', function () { s.tipe = b.dataset.tipe; perbarui(true); });
                });
                q('.pengeluaran-pp').addEventListener('change', function () { s.pp = q('.pengeluaran-pp').checked; perbarui(true); });
                q('.pengeluaran-ganti-mode').addEventListener('click', function (e) {
                    e.preventDefault();
                    manual = !manual;
                    // Ke "Tulis sendiri": mulai dari kalimat yang sudah tersusun.
                    if (manual) q('.pengeluaran-uraian').value = kalimatPengeluaran(s);
                    perbarui(true);
                    if (manual) q('.pengeluaran-uraian').focus();
                });
                q('input[type=number]').addEventListener('input', function () {
                    touched['pengeluaran-total'] = true;
                    updateStepperStatus();
                });
                q('.btn-remove-row').addEventListener('click', function () {
                    rowEl.remove();
                    toggleEmptyState();
                    renderAllPreviews();
                    updateStepperStatus();
                });
                // Salin kartu: isian sama persis, tanggal maju 1 hari (maks. tanggal selesai).
                q('.btn-copy-row').addEventListener('click', function () {
                    const salinan = Object.assign({}, s, { tanggal: hariBerikutPerjadin(s.tanggal) });
                    const baru = addPengeluaranRow({
                        jenis: q('.pengeluaran-jenis').value,
                        nominal: q('input[type=number]').value,
                        uraian: manual ? q('.pengeluaran-uraian').value : '',
                        susunan: manual ? null : salinan,
                    }, rowEl);
                    renderAllPreviews();
                    baru.querySelector('input[type=number]').focus();
                });

                if (setelahEl) setelahEl.after(rowEl); else pengeluaranRowsEl.appendChild(rowEl);

                // Dropdown (select2, bisa ketik sendiri — ketikan baru tidak disimpan ke daftar).
                function pasangPilihan(sel, opsiHtml, kunci, placeholder) {
                    const el = q(sel);
                    el.innerHTML = opsiHtml;
                    const nilai = s[kunci] || '';
                    if (nilai && !Array.from(el.options).some(function (o) { return o.value === nilai; })) {
                        el.appendChild(new Option(nilai, nilai));
                    }
                    el.value = nilai;
                    if (window.jQuery && jQuery.fn.select2) {
                        jQuery(el).select2({ tags: true, width: '100%', placeholder: placeholder });
                        jQuery(el).on('change', function () { s[kunci] = el.value; perbarui(true); });
                    } else {
                        el.addEventListener('change', function () { s[kunci] = el.value; perbarui(true); });
                    }
                }
                const asal = desaIsianAwal('input-desa_asal');
                const tujuan = desaIsianAwal('input-desa_tujuan');
                pasangPilihan('.pengeluaran-moda', MODA_TRANSPORTASI.map(function (m) {
                    return '<option value="' + m + '">' + m.charAt(0).toUpperCase() + m.slice(1) + '</option>';
                }).join(''), 'moda', 'Pilih / ketik moda');
                pasangPilihan('.pengeluaran-dari', opsiDesaHtml(unik(asal.concat(tujuan))), 'dari', 'Pilih / ketik desa');
                pasangPilihan('.pengeluaran-ke', opsiDesaHtml(unik(tujuan.concat(asal))), 'ke', 'Pilih / ketik desa');
                pasangPilihan('.pengeluaran-di', opsiDesaHtml(unik(tujuan.concat(asal))), 'di', 'Pilih / ketik desa');

                flatpickr(q('.pengeluaran-tanggal'), {
                    locale: flatpickrLocaleId,
                    altInput: true,
                    altFormat: 'd-m-Y',
                    dateFormat: 'Y-m-d',
                    allowInput: true,
                    defaultDate: s.tanggal || null,
                    onChange: function (tgl) {
                        s.tanggal = tgl.length ? flatpickr.formatDate(tgl[0], 'Y-m-d') : '';
                        perbarui(true);
                    },
                });

                perbarui(false);
                toggleEmptyState();
                updateStepperStatus();
                return rowEl;
            }

            function toggleEmptyState() {
                pengeluaranEmptyEl.classList.toggle('d-none', pengeluaranRowsEl.children.length > 0);
                nomoriPengeluaran();
            }

            // Nomor urut di pegangan tiap kartu, mengikuti urutan tampil (yang juga urutan
            // kirim ke server & urutan di dokumen Pengeluaran Riil).
            function nomoriPengeluaran() {
                Array.from(pengeluaranRowsEl.children).forEach(function (row, i) {
                    const nomor = row.querySelector('.pengeluaran-nomor');
                    if (nomor) nomor.textContent = i + 1;
                });
            }

            // Drag kartu lewat pegangannya untuk mengubah urutan (SortableJS).
            if (window.Sortable && form.dataset.mode !== 'view') {
                Sortable.create(pengeluaranRowsEl, {
                    handle: '.pengeluaran-pegangan',
                    animation: 150,
                    ghostClass: 'pengeluaran-ghost',
                    onEnd: function () {
                        nomoriPengeluaran();
                        renderAllPreviews();
                    },
                });
            }

            document.getElementById('btn-add-pengeluaran').addEventListener('click', function () {
                addPengeluaranRow();
                renderAllPreviews();
            });

            // ----- Surat Pernyataan: checkbox tetap, keterangan cuma untuk Keterlambatan -----
            document.querySelectorAll('.pernyataan-checkbox').forEach(function (checkbox) {
                const optionEl = checkbox.closest('.custom-option');
                optionEl.classList.toggle('checked', checkbox.checked);
                checkbox.addEventListener('change', function () {
                    optionEl.classList.toggle('checked', checkbox.checked);
                    updateStepperStatus();
                });
            });

            const pernyataanKeterlambatanCheckbox = document.getElementById('input-pernyataan-keterlambatan');
            const pernyataanKeterlambatanWrap = document.getElementById('pernyataan-keterlambatan-keterangan-wrap');
            pernyataanKeterlambatanCheckbox.addEventListener('change', function () {
                pernyataanKeterlambatanWrap.hidden = !pernyataanKeterlambatanCheckbox.checked;
            });

            // ----- Dokumentasi (thumbnail preview + grid di preview Laporan) -----
            const dokumentasiInput = document.getElementById('input-dokumentasi');
            const dokumentasiList = document.getElementById('dokumentasi-preview-list');
            const dokumentasiCsrfToken = form.querySelector('input[name="_token"]').value;
            let dokumentasiDestroyUrlTemplate = @json($perjalananDinas
                ? route('perjalanan-dinas.dokumentasi.destroy', [$perjalananDinas, '__ID__'])
                : null);
            let dokumentasiCaptionUrlTemplate = @json($perjalananDinas
                ? route('perjalanan-dinas.dokumentasi.caption', [$perjalananDinas, '__ID__'])
                : null);
            let dokumentasiFileUrlTemplate = @json($perjalananDinas
                ? route('perjalanan-dinas.dokumentasi.file', [$perjalananDinas, '__ID__'])
                : null);

            // Semua foto (yang sudah tersimpan maupun yang baru dipilih) ada di satu daftar
            // berurutan supaya bisa diatur ulang dengan drag. Tiap item:
            //   { lama: true,  id, nama_file, url, caption }   — sudah tersimpan di server
            //   { lama: false, file, url, caption }             — baru dipilih, belum disubmit
            // File lama dihapus & caption-nya diubah langsung lewat AJAX (endpoint terpisah,
            // lihat hapusDokumentasi/updateCaptionDokumentasi) karena update() form utama
            // tidak pernah mengubah baris Dokumentasi yang sudah ada. File baru ikut terkirim
            // saat submit: FileList bawaan <input type="file"> read-only, jadi isinya disusun
            // ulang lewat DataTransfer tiap daftar berubah, caption-nya lewat input hidden
            // "dokumentasi_caption[]" yang sejajar index-nya. Urutan akhirnya dikirim sebagai
            // "dokumentasi_urutan[]" (token lama:{id} / baru:{index file}), lihat
            // aturUrutanDokumentasi() di controller.
            let daftarDokumentasi = (@json($existingDokumentasi ?? [])).map(function (d) {
                return { lama: true, id: d.id, nama_file: d.nama_file, url: d.url, caption: d.caption, skala: d.skala || 100, lebar: d.lebar, tinggi: d.tinggi };
            });

            function dokumentasiBaru() {
                return daftarDokumentasi.filter(function (item) { return !item.lama; });
            }

            function dokumentasiGabungan() {
                return daftarDokumentasi.map(function (item) {
                    return { nama_file: item.lama ? item.nama_file : item.file.name, url: item.url || '', caption: item.caption, skala: item.skala || 100, lebar: item.lebar, tinggi: item.tinggi };
                });
            }

            function inputHiddenDokumentasi(nama, nilai) {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = nama;
                input.value = nilai;
                form.appendChild(input);
            }

            // Sinkronkan file baru, caption-nya, dan urutan semua foto ke field form.
            function sinkronDokumentasiKeForm() {
                const baru = dokumentasiBaru();
                const dt = new DataTransfer();
                baru.forEach(function (item) { dt.items.add(item.file); });
                dokumentasiInput.files = dt.files;

                form.querySelectorAll('input[name="dokumentasi_caption[]"], input[name="dokumentasi_skala[]"], input[name="dokumentasi_urutan[]"]').forEach(function (el) { el.remove(); });
                baru.forEach(function (item) {
                    inputHiddenDokumentasi('dokumentasi_caption[]', item.caption || '');
                    inputHiddenDokumentasi('dokumentasi_skala[]', item.skala || 100);
                });
                daftarDokumentasi.forEach(function (item) {
                    inputHiddenDokumentasi('dokumentasi_urutan[]', item.lama ? 'lama:' + item.id : 'baru:' + baru.indexOf(item));
                });
                // Perubahan foto (tambah/hapus/urutan/ukuran/caption) lewat JS → cek auto save.
                jadwalkanAutoSimpan();
            }

            // Ukuran asli (piksel) foto dibaca dari gambarnya, untuk menghitung tinggi foto di
            // Laporan dengan rasio terkunci (lihat gayaFoto di dokumen-perjadin.js).
            function ukurFoto(item) {
                // Foto tersimpan sudah membawa ukuran dari server — cukup ditandai.
                if (item.lebar && item.tinggi && !item.urlTerukur) item.urlTerukur = item.url;
                if (!item.url || (item.lebar && item.tinggi && item.urlTerukur === item.url)) return;
                const url = item.url;
                const img = new Image();
                img.onload = function () {
                    if (item.url !== url) return;
                    item.lebar = img.naturalWidth;
                    item.tinggi = img.naturalHeight;
                    item.urlTerukur = url;
                    renderAllPreviews();
                };
                img.src = url;
            }

            function boksDokumentasi(namaFile, url, caption, onCaptionChange, onAturFoto, skala, onSkalaChange) {
                const box = document.createElement('div');
                box.className = 'border rounded p-2 text-center position-relative dokumentasi-thumb';
                box.style.width = '110px';
                box.title = 'Geser untuk mengubah urutan';

                const nomor = document.createElement('span');
                nomor.className = 'dokumentasi-nomor';
                box.appendChild(nomor);

                if (url && /\.(jpe?g|png|gif|webp)$/i.test(namaFile || '')) {
                    const img = document.createElement('img');
                    img.src = url;
                    img.draggable = false;
                    img.style.width = '100%';
                    img.style.height = '60px';
                    img.style.objectFit = 'cover';
                    img.style.borderRadius = '4px';
                    box.appendChild(img);
                    if (onAturFoto && form.dataset.mode !== 'view') {
                        const tombolAtur = document.createElement('button');
                        tombolAtur.type = 'button';
                        tombolAtur.className = 'dokumentasi-atur';
                        tombolAtur.title = 'Potong (crop), perbesar/perkecil, atau putar foto';
                        tombolAtur.innerHTML = '<i class="ti ti-crop" style="font-size:0.8rem;"></i> Atur foto';
                        tombolAtur.addEventListener('click', function (e) { e.stopPropagation(); onAturFoto(); });
                        box.appendChild(tombolAtur);
                    }
                } else {
                    box.insertAdjacentHTML('beforeend', '<i class="ti ti-file-text ti-lg"></i>');
                }
                const label = document.createElement('div');
                label.className = 'small text-truncate mt-1';
                label.textContent = namaFile || '';
                box.appendChild(label);

                const captionInput = document.createElement('input');
                captionInput.type = 'text';
                captionInput.className = 'form-control form-control-sm mt-1';
                captionInput.placeholder = 'Caption foto';
                captionInput.value = caption || '';
                captionInput.addEventListener('click', function (e) { e.stopPropagation(); });
                captionInput.addEventListener('change', function () { onCaptionChange(captionInput.value); });
                box.appendChild(captionInput);

                // Ukuran foto di Laporan (persen). Rasio tetap terkunci — foto hanya mengecil,
                // tidak gepeng — jadi lebih banyak foto bisa muat di satu lembar.
                if (onSkalaChange && url && /\.(jpe?g|png|gif|webp)$/i.test(namaFile || '')) {
                    const labelSkala = document.createElement('div');
                    labelSkala.className = 'dokumentasi-skala-label';
                    labelSkala.textContent = 'Ukuran foto';
                    box.appendChild(labelSkala);
                    const pilihSkala = document.createElement('select');
                    pilihSkala.className = 'form-select form-select-sm dokumentasi-skala';
                    pilihSkala.title = 'Ukuran foto di Laporan (rasio tetap, tidak gepeng)';
                    [100, 90, 80, 70, 60, 50, 40].forEach(function (n) {
                        const opsi = document.createElement('option');
                        opsi.value = n;
                        opsi.textContent = n + '%';
                        pilihSkala.appendChild(opsi);
                    });
                    pilihSkala.value = String(skala || 100);
                    if (form.dataset.mode === 'view') pilihSkala.disabled = true;
                    pilihSkala.addEventListener('click', function (e) { e.stopPropagation(); });
                    pilihSkala.addEventListener('change', function () { onSkalaChange(parseInt(pilihSkala.value, 10)); });
                    box.appendChild(pilihSkala);
                }

                return box;
            }

            function tombolHapusDokumentasi(onHapus) {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'dokumentasi-hapus';
                btn.title = 'Hapus';
                btn.innerHTML = '<i class="ti ti-x"></i>';
                btn.addEventListener('click', onHapus);
                return btn;
            }

            function hapusDariDaftar(item) {
                daftarDokumentasi = daftarDokumentasi.filter(function (x) { return x !== item; });
                touched['laporan-dokumentasi'] = true;
                sinkronDokumentasiKeForm();
                renderDokumentasiList();
                renderAllPreviews();
            }

            // ----- Atur foto (crop / zoom / putar) pakai Cropper.js, dimuat dari CDN saat
            // pertama kali dibutuhkan. Hasilnya JPEG baru yang menggantikan foto aslinya. -----
            let janjiCropper = null;
            function muatCropper() {
                if (window.Cropper) return Promise.resolve();
                if (!janjiCropper) {
                    janjiCropper = new Promise(function (resolve, reject) {
                        const css = document.createElement('link');
                        css.rel = 'stylesheet';
                        css.href = 'https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.2/cropper.min.css';
                        document.head.appendChild(css);
                        const skrip = document.createElement('script');
                        skrip.src = 'https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.2/cropper.min.js';
                        skrip.onload = function () { resolve(); };
                        skrip.onerror = function () {
                            janjiCropper = null;
                            const e = new Error('Alat pengatur foto tidak dapat dimuat. Periksa koneksi internet Anda, lalu coba lagi.');
                            e.pengguna = true;
                            reject(e);
                        };
                        document.head.appendChild(skrip);
                    });
                }
                return janjiCropper;
            }

            // Buka jendela Atur Foto untuk gambar di "url". Hasil: Blob JPEG, atau null kalau batal.
            async function aturFoto(url) {
                try {
                    await muatCropper();
                } catch (e) {
                    swalError(pesanUntukPengguna(e), 'Foto belum bisa diatur');
                    return null;
                }
                let cropper = null;
                const hasil = await Swal.fire({
                    title: 'Atur Foto',
                    width: 860,
                    html: '<div class="atur-foto-wadah"><img id="atur-foto-img" alt=""></div>'
                        + '<div class="atur-foto-alat">'
                        + '<div class="btn-group btn-group-sm" role="group" aria-label="Rasio">'
                        + '<button type="button" class="btn btn-outline-primary active" data-rasio="NaN">Bebas</button>'
                        + '<button type="button" class="btn btn-outline-primary" data-rasio="1.3333">4:3</button>'
                        + '<button type="button" class="btn btn-outline-primary" data-rasio="0.75">3:4</button>'
                        + '<button type="button" class="btn btn-outline-primary" data-rasio="1">1:1</button>'
                        + '</div>'
                        + '<div class="btn-group btn-group-sm" role="group" aria-label="Zoom">'
                        + '<button type="button" class="btn btn-outline-secondary" data-aksi="zoom-in" title="Perbesar"><i class="ti ti-zoom-in"></i></button>'
                        + '<button type="button" class="btn btn-outline-secondary" data-aksi="zoom-out" title="Perkecil"><i class="ti ti-zoom-out"></i></button>'
                        + '</div>'
                        + '<div class="btn-group btn-group-sm" role="group" aria-label="Putar">'
                        + '<button type="button" class="btn btn-outline-secondary" data-aksi="putar-kiri" title="Putar ke kiri"><i class="ti ti-rotate"></i></button>'
                        + '<button type="button" class="btn btn-outline-secondary" data-aksi="putar-kanan" title="Putar ke kanan"><i class="ti ti-rotate-clockwise"></i></button>'
                        + '</div>'
                        + '<button type="button" class="btn btn-sm btn-outline-secondary" data-aksi="reset">Reset</button>'
                        + '</div>'
                        + '<div class="small text-muted mt-2">Geser sudut kotak untuk memotong, scroll / cubit untuk zoom.</div>',
                    showCancelButton: true,
                    confirmButtonText: 'Simpan',
                    cancelButtonText: 'Batal',
                    reverseButtons: true,
                    customClass: { confirmButton: 'btn btn-primary', cancelButton: 'btn btn-label-secondary me-2' },
                    buttonsStyling: false,
                    didOpen: function (popup) {
                        const img = popup.querySelector('#atur-foto-img');
                        img.onload = function () {
                            cropper = new Cropper(img, { viewMode: 1, autoCropArea: 1, background: false, responsive: true });
                        };
                        img.src = url;
                        popup.querySelectorAll('[data-rasio]').forEach(function (btn) {
                            btn.addEventListener('click', function () {
                                popup.querySelectorAll('[data-rasio]').forEach(function (b) { b.classList.toggle('active', b === btn); });
                                if (cropper) cropper.setAspectRatio(parseFloat(btn.dataset.rasio));
                            });
                        });
                        popup.querySelectorAll('[data-aksi]').forEach(function (btn) {
                            btn.addEventListener('click', function () {
                                if (!cropper) return;
                                const aksi = btn.dataset.aksi;
                                if (aksi === 'zoom-in') cropper.zoom(0.1);
                                else if (aksi === 'zoom-out') cropper.zoom(-0.1);
                                else if (aksi === 'putar-kiri') cropper.rotate(-90);
                                else if (aksi === 'putar-kanan') cropper.rotate(90);
                                else if (aksi === 'reset') cropper.reset();
                            });
                        });
                    },
                    preConfirm: function () {
                        if (!cropper) return false;
                        const canvas = cropper.getCroppedCanvas({ maxWidth: 2400, maxHeight: 2400, fillColor: '#fff', imageSmoothingQuality: 'high' });
                        if (!canvas) {
                            Swal.showValidationMessage('Foto tidak dapat diproses. Silakan coba lagi, atau gunakan foto lain.');
                            return false;
                        }
                        return new Promise(function (resolve) { canvas.toBlob(resolve, 'image/jpeg', 0.9); });
                    },
                    willClose: function () {
                        if (cropper) cropper.destroy();
                    },
                });
                return hasil.isConfirmed ? hasil.value : null;
            }

            function namaFileJpg(nama) {
                return String(nama || 'foto').replace(/\.[^.]+$/, '') + '.jpg';
            }

            function renderDokumentasiList() {
                dokumentasiList.innerHTML = '';

                daftarDokumentasi.forEach(function (item, posisi) {
                    let box;
                    if (item.lama) {
                        box = boksDokumentasi(item.nama_file, item.url, item.caption, function (caption) {
                            fetch(dokumentasiCaptionUrlTemplate.replace('__ID__', item.id), {
                                method: 'PATCH',
                                headers: { 'X-CSRF-TOKEN': dokumentasiCsrfToken, 'Accept': 'application/json', 'Content-Type': 'application/json' },
                                body: JSON.stringify({ caption: caption }),
                            }).then(async function (res) {
                                if (!res.ok) throw await errorDariRespons(res);
                                item.caption = caption;
                                renderAllPreviews();
                            }).catch(function (e) {
                                swalError(pesanUntukPengguna(e), 'Keterangan foto belum tersimpan');
                            });
                        }, async function () {
                            // Foto tersimpan: dibuka lewat path relatif (origin halaman ini) supaya
                            // canvas tidak "tainted" kalau APP_URL beda domain; hasilnya langsung
                            // menggantikan file di server.
                            const blob = await aturFoto(new URL(item.url, window.location.href).pathname + '?t=' + Date.now());
                            if (!blob) return;
                            const fd = new FormData();
                            fd.append('file', blob, namaFileJpg(item.nama_file));
                            fetch(dokumentasiFileUrlTemplate.replace('__ID__', item.id), {
                                method: 'POST',
                                headers: { 'X-CSRF-TOKEN': dokumentasiCsrfToken, 'Accept': 'application/json' },
                                body: fd,
                            }).then(async function (res) {
                                if (!res.ok) throw await errorDariRespons(res);
                                return res.json();
                            }).then(function (data) {
                                item.url = data.url;
                                renderDokumentasiList();
                                renderAllPreviews();
                                if (typeof swalToast === 'function') swalToast('Foto diperbarui', 'success');
                            }).catch(function (e) {
                                swalError(pesanUntukPengguna(e), 'Foto belum tersimpan');
                            });
                        }, item.skala, function (skala) {
                            const lama = item.skala;
                            item.skala = skala;
                            renderAllPreviews();
                            fetch(dokumentasiCaptionUrlTemplate.replace('__ID__', item.id), {
                                method: 'PATCH',
                                headers: { 'X-CSRF-TOKEN': dokumentasiCsrfToken, 'Accept': 'application/json', 'Content-Type': 'application/json' },
                                body: JSON.stringify({ skala: skala }),
                            }).then(async function (res) {
                                if (!res.ok) throw await errorDariRespons(res);
                            }).catch(function (e) {
                                item.skala = lama;
                                renderDokumentasiList();
                                renderAllPreviews();
                                swalError(pesanUntukPengguna(e), 'Ukuran foto belum tersimpan');
                            });
                        });
                        box.appendChild(tombolHapusDokumentasi(async function () {
                            const ok = await swalConfirm('Hapus file "' + (item.nama_file || '') + '"? File yang sudah tersimpan akan langsung dihapus permanen.');
                            if (!ok) return;
                            fetch(dokumentasiDestroyUrlTemplate.replace('__ID__', item.id), {
                                method: 'DELETE',
                                headers: { 'X-CSRF-TOKEN': dokumentasiCsrfToken, 'Accept': 'application/json' },
                            }).then(async function (res) {
                                if (!res.ok) throw await errorDariRespons(res);
                                hapusDariDaftar(item);
                            }).catch(function (e) {
                                swalError(pesanUntukPengguna(e), 'Foto belum terhapus');
                            });
                        }));
                    } else {
                        box = boksDokumentasi(item.file.name, item.url || '', item.caption, function (caption) {
                            item.caption = caption;
                            sinkronDokumentasiKeForm();
                            renderAllPreviews();
                        }, async function () {
                            // Foto baru (belum disimpan): hasilnya menggantikan file yang akan diunggah.
                            const blob = await aturFoto(item.url);
                            if (!blob) return;
                            item.file = new File([blob], namaFileJpg(item.file.name), { type: 'image/jpeg' });
                            item.url = '';
                            sinkronDokumentasiKeForm();
                            renderDokumentasiList();
                        }, item.skala, function (skala) {
                            item.skala = skala;
                            sinkronDokumentasiKeForm();
                            renderAllPreviews();
                        });
                        if (item.file.type.startsWith('image/') && !item.url) {
                            const reader = new FileReader();
                            reader.onload = function (e) {
                                item.url = e.target.result;
                                renderDokumentasiList();
                                renderAllPreviews();
                            };
                            reader.readAsDataURL(item.file);
                        }
                        box.appendChild(tombolHapusDokumentasi(function () { hapusDariDaftar(item); }));
                    }
                    box.querySelector('.dokumentasi-nomor').textContent = posisi + 1;
                    box._itemDokumentasi = item;
                    if (/\.(jpe?g|png|gif|webp)$/i.test(item.lama ? item.nama_file : item.file.name)) ukurFoto(item);
                    dokumentasiList.appendChild(box);
                });

                updateStepperStatus();
            }

            // Drag untuk mengubah urutan (SortableJS). Caption & tombol hapus tidak memulai drag.
            if (window.Sortable && form.dataset.mode !== 'view') {
                Sortable.create(dokumentasiList, {
                    animation: 150,
                    filter: 'input, select, .dokumentasi-hapus, .dokumentasi-atur',
                    preventOnFilter: false,
                    ghostClass: 'dokumentasi-ghost',
                    onEnd: function () {
                        daftarDokumentasi = Array.from(dokumentasiList.children).map(function (box) { return box._itemDokumentasi; });
                        sinkronDokumentasiKeForm();
                        renderDokumentasiList();
                        renderAllPreviews();
                    },
                });
            }

            renderDokumentasiList();
            sinkronDokumentasiKeForm();

            // Foto dari HP biasanya 3–8 MB. Supaya kiriman form tidak melewati batas
            // post_max_size hosting ("The POST data is too large"), foto diperkecil dulu di
            // browser: sisi terpanjang maks. 2000 px, JPEG kualitas 0,85 (±300 KB–1 MB) —
            // masih sangat tajam untuk dicetak di Laporan. PDF dan foto kecil dibiarkan.
            const SISI_FOTO_MAKS = 2000;
            const BATAS_KOMPRES = 1024 * 1024;
            function kompresFoto(file) {
                if (!/^image\/(jpeg|png|webp|heic|heif)$/i.test(file.type)) return Promise.resolve(file);
                return new Promise(function (resolve) {
                    const url = URL.createObjectURL(file);
                    const img = new Image();
                    img.onload = function () {
                        URL.revokeObjectURL(url);
                        const sisi = Math.max(img.naturalWidth, img.naturalHeight);
                        if (file.size <= BATAS_KOMPRES && sisi <= SISI_FOTO_MAKS) return resolve(file);
                        const k = Math.min(1, SISI_FOTO_MAKS / sisi);
                        const canvas = document.createElement('canvas');
                        canvas.width = Math.round(img.naturalWidth * k);
                        canvas.height = Math.round(img.naturalHeight * k);
                        const ctx = canvas.getContext('2d');
                        ctx.fillStyle = '#fff';
                        ctx.fillRect(0, 0, canvas.width, canvas.height);
                        ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
                        canvas.toBlob(function (blob) {
                            if (!blob || blob.size >= file.size) return resolve(file);
                            resolve(new File([blob], namaFileJpg(file.name), { type: 'image/jpeg', lastModified: Date.now() }));
                        }, 'image/jpeg', 0.85);
                    };
                    img.onerror = function () { URL.revokeObjectURL(url); resolve(file); };
                    img.src = url;
                });
            }

            dokumentasiInput.addEventListener('change', async function () {
                // File yang barusan dipilih ditambahkan ke belakang daftar. dokumentasiInput.files
                // saat ini hanya berisi pilihan terbaru, lalu disusun ulang oleh sinkronDokumentasiKeForm().
                const dipilih = Array.from(dokumentasiInput.files);
                if (!dipilih.length) return;
                dokumentasiInput.disabled = true;
                try {
                    const hasil = await Promise.all(dipilih.map(kompresFoto));
                    hasil.forEach(function (file) {
                        daftarDokumentasi.push({ lama: false, file: file, url: '', caption: '', skala: 100 });
                    });
                } finally {
                    dokumentasiInput.disabled = false;
                }
                sinkronDokumentasiKeForm();
                touched['laporan-dokumentasi'] = true;
                renderDokumentasiList();
                renderAllPreviews();
            });

            // ----- Review -----
            function renderReview() {
                const el = document.getElementById('modal-review-summary');
                if (!el) return;
                // Nominal rincian = rate per hari/malam (bukan total jadi), sama seperti
                // di renderRincianBiaya (dokumen-perjadin.js) — total di sini dihitung
                // dengan formula yang sama (rate x jumlah hari, fallback ke lama
                // perjalanan dinas kalau jumlah harinya tidak diisi manual) biar angka
                // ringkasan di modal Review persis sama dengan yang tampil di dokumen.
                const lamaUntukRincian = DokumenPerjadin.hitungLamaHari(val('input-tanggal_mulai'), val('input-tanggal_selesai'));
                const malamUntukRincian = Math.max(lamaUntukRincian - 1, 0);
                const rincianTotal = ['uang_harian', 'transport', 'penginapan'].reduce(function (sum, jenis) {
                    const rate = parseFloat(val('input-rincian-' + jenis)) || 0;
                    const hariManual = parseInt(val('input-rincian_hari-' + jenis), 10);
                    const hari = isNaN(hariManual) ? (jenis === 'penginapan' ? malamUntukRincian : lamaUntukRincian) : hariManual;
                    return sum + rate * hari;
                }, 0);
                const pengeluaranCount = document.querySelectorAll('#pengeluaran-rows > div').length;
                const pernyataanCount = ['tidak_pakai_kendaraan_dinas', 'tidak_menginap_hotel', 'keterlambatan']
                    .filter(function (jenis) { return document.getElementById('input-pernyataan-' + jenis).checked; }).length;
                const dokumentasiCount = daftarDokumentasi.length;
                const fmtTanggalPanjang = DokumenPerjadin.fmtTanggalPanjang;
                const esc = DokumenPerjadin.esc;

                function item(ok, label) {
                    return `<li class="d-flex align-items-center gap-2 mb-2">
                        <i class="ti ${ok ? 'ti-circle-check text-success' : 'ti-circle-dashed text-muted'}"></i>
                        <span>${label}</span>
                    </li>`;
                }

                // Checklist ini pakai isStepComplete() yang sama dengan penanda hijau di
                // stepper & gate isDataWajibLengkap — satu sumber kebenaran, supaya
                // ketiganya tidak pernah beda pendapat soal step mana yang "lengkap".
                let html = '<ul class="list-unstyled mb-0">';
                html += item(isStepComplete('step-umum'), 'Data Umum & Surat Tugas: ' + (esc(val('input-perihal')) || '-'));
                @if ($butuhSpd)
                    html += item(isStepComplete('step-spd'), 'SPD: ' + (esc(val('input-no_spd')) || 'belum diisi'));
                @endif
                html += item(isStepComplete('step-rincian'), 'Rincian Biaya: ' + DokumenPerjadin.fmtRupiah(rincianTotal));
                html += item(pengeluaranCount > 0, 'Pengeluaran Riil: ' + pengeluaranCount + ' item (opsional)');
                html += item(isStepComplete('step-kuitansi'), 'Kuitansi: ' + (val('input-tanggal_kuitansi') ? fmtTanggalPanjang(val('input-tanggal_kuitansi')) : 'belum diisi'));
                html += item(pernyataanCount > 0, 'Surat Pernyataan: ' + pernyataanCount + ' pernyataan (opsional)');
                html += item(!isKosong('input-kesimpulan') && !isKosong('input-tindak_lanjut'), 'Laporan: ' + (val('input-kesimpulan') ? 'sudah diisi' : 'belum diisi'));
                html += item(dokumentasiCount > 0, 'Dokumentasi: ' + dokumentasiCount + ' file');
                html += '</ul>';
                el.innerHTML = html;
            }

            // Preview di layar dipecah per "lembar kertas" (lihat DokumenPerjadin.renderPaginated)
            // supaya dokumen yang lebih dari 1 halaman (mis. Laporan, Surat Pernyataan dengan
            // beberapa kondisi) kelihatan sebagai lembar-lembar terpisah, mirip print preview.
            function setPreview(elId, html, paperClass) {
                const el = document.getElementById(elId);
                el.innerHTML = DokumenPerjadin.renderPaginated(html, paperClass);
                DokumenPerjadin.applyPageMinHeights(el);
                if (pratinjauUkuranTetap) skalaTetap(el);
            }

            // (Uji coba khusus administrator) Pratinjau berukuran tetap: lembar dibuat selebar
            // kertas asli lalu diperkecil proporsional sesuai lebar kolom, jadi susunan isinya
            // tidak berubah-ubah mengikuti lebar jendela.
            const pratinjauUkuranTetap = @json(auth()->user()->role === 'administrator');

            function skalaTetap(el) {
                const halaman = el.querySelectorAll('.dokumen-preview');
                if (!halaman.length || !el.offsetParent) return;
                halaman.forEach(function (h) {
                    const f4 = h.classList.contains('dokumen-f4');
                    h.style.zoom = '';
                    h.style.width = (f4 ? 215 : 210) + 'mm';
                    h.style.maxWidth = 'none';
                    h.style.minHeight = (f4 ? 330 : 297) + 'mm';
                });
                const gaya = getComputedStyle(el);
                const tersedia = el.clientWidth - parseFloat(gaya.paddingLeft) - parseFloat(gaya.paddingRight);
                const skala = Math.min(1, tersedia / halaman[0].offsetWidth);
                halaman.forEach(function (h) { h.style.zoom = skala; });
            }
            if (pratinjauUkuranTetap) {
                let tundaSkala = null;
                window.addEventListener('resize', function () {
                    clearTimeout(tundaSkala);
                    tundaSkala = setTimeout(function () {
                        document.querySelectorAll('.preview-sticky .dokumen-preview-pages').forEach(skalaTetap);
                    }, 150);
                });
            }

            // ----- "Untuk pembayaran" Kuitansi: kotak teks menampilkan narasi otomatis selama
            // user belum menyunting; yang dikirim ke server (input hidden) hanya suntingan. -----
            const uraianBayarEl = document.getElementById('input-uraian_pembayaran');
            const uraianBayarSimpan = document.getElementById('input-uraian_pembayaran_simpan');
            const btnUraianOtomatis = document.getElementById('btn-uraian-pembayaran-otomatis');
            if (uraianBayarSimpan.value.trim()) uraianBayarEl.value = uraianBayarSimpan.value;

            function sinkronUraianPembayaran(data) {
                const disunting = uraianBayarSimpan.value.trim() !== '';
                // Jangan timpa saat user sedang mengetik di kotak ini.
                if (!disunting && document.activeElement !== uraianBayarEl) {
                    uraianBayarEl.value = DokumenPerjadin.uraianPembayaranOtomatis(data);
                }
                if (btnUraianOtomatis) btnUraianOtomatis.classList.toggle('d-none', !disunting);
                // Peringatan: Kuitansi sampai harus merapatkan ruang tanda tangan supaya 1 lembar.
                const kepanjangan = !!document.querySelector('#preview-kuitansi .dokumen-preview.rapat-4');
                document.getElementById('warning-uraian_pembayaran').classList.toggle('d-none', !kepanjangan);
            }
            uraianBayarEl.addEventListener('input', function () {
                const isi = uraianBayarEl.value.trim();
                const otomatis = DokumenPerjadin.uraianPembayaranOtomatis(collectFormData());
                uraianBayarSimpan.value = isi && isi !== otomatis ? uraianBayarEl.value : '';
            });
            uraianBayarEl.addEventListener('blur', renderAllPreviews);
            if (btnUraianOtomatis) {
                btnUraianOtomatis.addEventListener('click', function () {
                    uraianBayarSimpan.value = '';
                    uraianBayarEl.value = '';
                    renderAllPreviews();
                });
            }

            function renderAllPreviews() {
                const data = collectFormData();
                setPreview('preview-surat-tugas', DokumenPerjadin.renderSuratTugas(data), 'dokumen-f4 dokumen-watermark-pratinjau');
                @if ($butuhSpd)
                    setPreview('preview-spd', DokumenPerjadin.renderSpd(data), 'dokumen-f4');
                @endif
                setPreview('preview-rincian-biaya', DokumenPerjadin.renderRincianBiaya(data), 'dokumen-a4 dokumen-rincian-biaya');
                setPreview('preview-pengeluaran-riil', DokumenPerjadin.renderPengeluaranRiil(data), 'dokumen-a4');
                setPreview('preview-kuitansi', DokumenPerjadin.renderKuitansi(data), 'dokumen-a4');
                sinkronUraianPembayaran(data);
                setPreview('preview-pernyataan', DokumenPerjadin.renderPernyataan(data), 'dokumen-a4');
                setPreview('preview-laporan', DokumenPerjadin.renderLaporan(data), 'dokumen-a4');
                renderReview();
                perbaruiRekomendasiAkomodasi();
                perbaruiRekomendasiUangHarian();
                periksaPeringatanTransport();
            }

            // Preview dokumen di modal Review: tab per dokumen + Custom Preview, isinya ditampilkan
            // lewat penampil PDF (sama persis dengan hasil Export) — sama seperti modal Lihat
            // dokumen di tabel rekap (_rekap-table.blade.php). Data diambil dari isian form saat
            // modal dibuka (belum perlu disimpan), lewat event shown.bs.modal.
            let reviewDocs = {};
            let reviewData = null;
            let reviewCachePdf = {};    // kunci dokumen / 'custom:a,b' -> Promise<bytes PDF>
            let reviewPenampil = null;
            let reviewTampilKe = 0;

            function paperClassForReview(key) {
                if (key === 'surat-tugas') return 'dokumen-f4 dokumen-watermark-pratinjau';
                if (key === 'spd') return 'dokumen-f4';
                return 'dokumen-a4' + (key === 'rincian' ? ' dokumen-rincian-biaya' : '');
            }

            function paperSizeForReview(key) {
                return (key === 'surat-tugas' || key === 'spd') ? 'f4' : 'a4';
            }

            function extraClassForReview(key) {
                if (key === 'rincian') return 'dokumen-rincian-biaya';
                if (key === 'surat-tugas') return 'dokumen-watermark-pratinjau';
                return '';
            }

            const btnReviewExport = document.getElementById('btn-review-export');
            const btnReviewCustom = document.getElementById('btn-review-custom');
            const reviewTabsEl = document.getElementById('modal-review-tabs');
            const reviewWadah = document.getElementById('modal-review-wadah');
            const reviewPilihanEl = document.getElementById('review-custom-pilihan');
            const reviewHitungEl = document.getElementById('review-custom-hitung');
            const btnReviewTampilkan = document.getElementById('btn-review-custom-tampilkan');

            function itemPdfReview(keys) {
                return keys.map(function (k) { return { html: reviewDocs[k].html, paperSize: paperSizeForReview(k), extraClass: extraClassForReview(k) }; });
            }

            function ambilPdfReview(kunci) {
                if (!reviewCachePdf[kunci]) {
                    const keys = kunci.indexOf('custom:') === 0 ? kunci.slice(7).split(',') : [kunci];
                    reviewCachePdf[kunci] = DokumenPerjadin.buatPdfGabunganHd(itemPdfReview(keys), namaFileDokumenReview('Preview'),
                        cssUrlDokumenReview, exportPdfUrlReview, csrfTokenReview);
                    reviewCachePdf[kunci].catch(function () { delete reviewCachePdf[kunci]; });
                }
                return reviewCachePdf[kunci];
            }

            function tutupPenampilReview() {
                if (reviewPenampil) { reviewPenampil.tutup(); reviewPenampil = null; }
            }

            async function tampilkanDokumenReview(kunci) {
                const ke = ++reviewTampilKe;
                const custom = kunci.indexOf('custom:') === 0;
                reviewTabsEl.querySelectorAll('.nav-link').forEach(function (b) { b.classList.toggle('active', b.dataset.key === kunci); });
                btnReviewCustom.classList.toggle('active', custom);
                tutupPenampilReview();

                // Surat Tugas: hanya pratinjau (ber-watermark), tidak dibuat PDF.
                if (kunci === 'surat-tugas') {
                    reviewWadah.innerHTML = '<div class="review-st">'
                        + '<div class="review-info"><i class="ti ti-info-circle"></i> Surat Tugas hanya pratinjau, tidak bisa dicetak atau diunduh.</div>'
                        + '<div class="dokumen-preview-pages">' + DokumenPerjadin.renderPaginated(reviewDocs[kunci].html, paperClassForReview(kunci)) + '</div></div>';
                    DokumenPerjadin.applyPageMinHeights(reviewWadah);
                    return;
                }
                if (!custom && String(reviewDocs[kunci].html || '').indexOf('data-dokumen-kosong') !== -1) {
                    reviewWadah.innerHTML = '<div class="review-kosong"><i class="ti ti-file-off"></i><div>Tidak ada surat pernyataan yang dicentang.</div></div>';
                    return;
                }

                PenampilPdf.tampilMemuat(reviewWadah, 'Menyiapkan PDF...');
                try {
                    const bytes = await ambilPdfReview(kunci);
                    if (ke !== reviewTampilKe) return;
                    const label = custom
                        ? (kunci.slice(7).split(',').length === DokumenPerjadin.dokumenUntukCetak(reviewDocs, null).length ? 'Dokumen Lengkap' : 'Dokumen Pilihan')
                        : reviewDocs[kunci].label;
                    reviewPenampil = await PenampilPdf.buka(reviewWadah, bytes, { namaFile: namaFileDokumenReview(label) });
                    if (ke !== reviewTampilKe) tutupPenampilReview();
                } catch (e) {
                    if (ke !== reviewTampilKe) return;
                    reviewWadah.innerHTML = '<div class="review-kosong"><i class="ti ti-alert-triangle"></i><div>PDF belum bisa ditampilkan. '
                        + DokumenPerjadin.esc(pesanUntukPengguna(e, 'Silakan tutup lalu buka lagi; jika masih gagal, hubungi admin.')) + '</div></div>';
                }
            }

            // ----- Custom Preview: centang dokumen yang mau ditampilkan sekaligus. -----
            function dipilihCustomReview() {
                return Array.from(reviewPilihanEl.querySelectorAll('.custom-preview-cek:checked')).map(function (c) { return c.value; });
            }

            function sinkronCustomReview() {
                const semua = reviewPilihanEl.querySelectorAll('.custom-preview-cek');
                const jumlah = dipilihCustomReview().length;
                const cekSemua = document.getElementById('review-custom-cek-semua');
                cekSemua.checked = jumlah === semua.length;
                cekSemua.indeterminate = jumlah > 0 && jumlah < semua.length;
                reviewHitungEl.textContent = jumlah + ' dari ' + semua.length;
                btnReviewTampilkan.disabled = jumlah === 0;
            }

            reviewPilihanEl.addEventListener('change', function (e) {
                if (e.target.id === 'review-custom-cek-semua') {
                    reviewPilihanEl.querySelectorAll('.custom-preview-cek').forEach(function (c) { c.checked = e.target.checked; });
                }
                sinkronCustomReview();
            });

            btnReviewTampilkan.addEventListener('click', function () {
                const keys = dipilihCustomReview();
                if (!keys.length) return;
                bootstrap.Dropdown.getOrCreateInstance(btnReviewCustom).hide();
                tampilkanDokumenReview('custom:' + keys.join(','));
                gulirKePratinjauReview();
            });

            // Gulir modal supaya penampil tampil utuh tepat di bawah baris tab yang menempel.
            function gulirKePratinjauReview() {
                const body = reviewModalEl.querySelector('.modal-body');
                const sticky = document.getElementById('modal-review-toolbar-sticky');
                const atas = body.scrollTop + reviewWadah.getBoundingClientRect().top - body.getBoundingClientRect().top;
                body.scrollTo({ top: atas - sticky.offsetHeight - 8, behavior: 'smooth' });
            }

            reviewTabsEl.addEventListener('click', function (e) {
                const btn = e.target.closest('.nav-link');
                if (!btn) return;
                tampilkanDokumenReview(btn.dataset.key);
                gulirKePratinjauReview();
            });

            function renderModalReviewDocuments() {
                reviewData = collectFormData();
                reviewCachePdf = {};
                reviewDocs = { 'surat-tugas': { label: 'Surat Tugas', html: DokumenPerjadin.renderSuratTugas(reviewData) } };
                @if ($butuhSpd)
                    reviewDocs['spd'] = { label: 'SPD', html: DokumenPerjadin.renderSpd(reviewData) };
                @endif
                reviewDocs['rincian'] = { label: 'Rincian Biaya', html: DokumenPerjadin.renderRincianBiaya(reviewData) };
                reviewDocs['pengeluaran'] = { label: 'Pengeluaran Riil', html: DokumenPerjadin.renderPengeluaranRiil(reviewData) };
                reviewDocs['kuitansi'] = { label: 'Kuitansi', html: DokumenPerjadin.renderKuitansi(reviewData) };
                reviewDocs['pernyataan'] = { label: 'Pernyataan', html: DokumenPerjadin.renderPernyataan(reviewData) };
                reviewDocs['laporan'] = { label: 'Laporan', html: DokumenPerjadin.renderLaporan(reviewData) };
                reviewDocs = DokumenPerjadin.urutkanTabDokumen(reviewDocs);

                reviewTabsEl.innerHTML = Object.keys(reviewDocs).map(function (key) {
                    return '<li class="nav-item"><button type="button" class="nav-link" data-key="' + key + '">'
                        + DokumenPerjadin.esc(reviewDocs[key].label) + '</button></li>';
                }).join('');

                const keys = DokumenPerjadin.dokumenUntukCetak(reviewDocs, null);
                reviewPilihanEl.innerHTML = '<label class="form-check custom-preview-semua"><input type="checkbox" class="form-check-input" id="review-custom-cek-semua" checked>'
                    + '<span class="form-check-label">Pilih semua</span></label>'
                    + keys.map(function (k) {
                        return '<label class="form-check"><input type="checkbox" class="form-check-input custom-preview-cek" value="' + k + '" checked>'
                            + '<span class="form-check-label">' + DokumenPerjadin.esc(reviewDocs[k].label) + '</span></label>';
                    }).join('');
                sinkronCustomReview();
                tampilkanDokumenReview('surat-tugas');
            }
            if (reviewModalEl) {
                reviewModalEl.addEventListener('shown.bs.modal', renderModalReviewDocuments);
                reviewModalEl.addEventListener('hidden.bs.modal', function () {
                    reviewTampilKe++;
                    tutupPenampilReview();
                    reviewWadah.innerHTML = '';
                    reviewCachePdf = {};
                });
            }

            // ----- Export PDF (HD, server-side) langsung dari modal Review — tidak perlu
            // data tersimpan dulu, karena endpoint export cuma butuh HTML yang sudah
            // di-render (sama seperti preview di atas), bukan id record dari database. -----
            const cssUrlDokumenReview = '{{ asset("assets/css/dokumen-perjadin.css") }}?v={{ filemtime(public_path("assets/css/dokumen-perjadin.css")) }}';
            const exportPdfUrlReview = '{{ route("dokumen.export-pdf") }}';
            const csrfTokenReview = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            const urlWordTemplateReview = '{{ route("perjalanan-dinas.word", "__ID__") }}';
            // Id record yang sedang dilihat (mode Lihat); di mode buat/edit dipakai idPerjalananDinasIni.
            const idPerjalananDinasTampil = @json($mode === 'view' ? $perjalananDinas?->id_perjalanan_dinas : null);

            function namaFileDokumenReview(labelDokumen) {
                const noSuratTugas = (reviewData && reviewData.no_surat_tugas) || '';
                const angkaMatch = noSuratTugas.match(/^B-(\d+)/);
                const nomor = angkaMatch ? angkaMatch[1] : ((noSuratTugas || '').replace(/[\\/:*?"<>|]/g, '-').trim() || 'TanpaNomor');
                const namaPelaksana = (reviewData && reviewData.pelaksana && reviewData.pelaksana.nama) || 'TanpaNama';
                return (nomor + '-' + namaPelaksana + '-' + labelDokumen).replace(/[\\/:*?"<>|]/g, '-').trim();
            }

            async function eksporSatuDokumenReview(key) {
                const doc = reviewDocs[key];
                if (!doc) return;
                await DokumenPerjadin.exportAsPdfHd(
                    doc.html, namaFileDokumenReview(doc.label), cssUrlDokumenReview,
                    paperSizeForReview(key), extraClassForReview(key), exportPdfUrlReview, csrfTokenReview
                );
            }

            // Export: pilih dokumen dulu (Surat Tugas tidak ditawarkan), tiap dokumen jadi PDF terpisah.
            btnReviewExport.addEventListener('click', async function () {
                // Word dibuat server dari data TERSIMPAN, jadi hanya bisa setelah form pernah disimpan.
                const idWord = idPerjalananDinasIni || idPerjalananDinasTampil;
                const pilihan = await DokumenPerjadin.pilihDokumenExport(reviewDocs, {
                    word: idWord
                        ? { bisa: true, catatan: form.dataset.mode === 'view' ? '' : 'Word memakai data yang terakhir disimpan. Simpan dulu kalau ada perubahan.' }
                        : { bisa: false, catatan: 'Word bisa dipakai setelah data disimpan (tombol Simpan).' },
                });
                if (!pilihan) return;
                const labelAsli = btnReviewExport.innerHTML;
                btnReviewExport.disabled = true;
                btnReviewExport.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Mengekspor...';
                try {
                    if (pilihan.format === 'word') {
                        const urlWord = urlWordTemplateReview.replace('__ID__', idWord);
                        if (pilihan.gabung) {
                            await DokumenPerjadin.exportWord(urlWord, pilihan.keys, namaFileDokumenReview('Dokumen Lengkap'));
                        } else {
                            for (const key of pilihan.keys) {
                                await DokumenPerjadin.exportWord(urlWord, [key], namaFileDokumenReview(reviewDocs[key].label));
                            }
                        }
                    } else if (pilihan.gabung) {
                        await DokumenPerjadin.exportGabunganPdfHd(pilihan.keys.map(function (key) {
                            return { html: reviewDocs[key].html, paperSize: paperSizeForReview(key), extraClass: extraClassForReview(key) };
                        }), namaFileDokumenReview('Dokumen Lengkap'), cssUrlDokumenReview, exportPdfUrlReview, csrfTokenReview);
                    } else {
                        for (const key of pilihan.keys) {
                            await eksporSatuDokumenReview(key);
                        }
                    }
                } catch (e) {
                    swalError(pesanUntukPengguna(e, 'Silakan coba lagi; jika masih gagal, hubungi admin.'), 'Export ' + (pilihan.format === 'word' ? 'Word' : 'PDF') + ' gagal');
                } finally {
                    btnReviewExport.disabled = false;
                    btnReviewExport.innerHTML = labelAsli;
                }
            });

            // Tanggal Laporan idealnya antara tanggal selesai pelaksanaan s.d. H+1 hari kerja.
            // Di luar rentang itu tampilkan peringatan (tidak memblokir simpan); kosong = otomatis H+1.
            function cekTanggalLaporan() {
                const wadah = document.getElementById('warning-tanggal_laporan');
                const tanggal = val('input-tanggal_laporan');
                const selesai = val('input-tanggal_selesai');
                if (!tanggal || !selesai) { wadah.classList.add('d-none'); return; }
                const batas = DokumenPerjadin.tambahHariKerja(selesai, 1);
                const fmt = DokumenPerjadin.fmtTanggalPanjang;
                let pesan = '';
                if (tanggal < selesai) {
                    pesan = 'Tanggal laporan mendahului tanggal selesai pelaksanaan kegiatan.';
                } else if (tanggal > batas) {
                    pesan = 'Tanggal laporan melewati batas H+1 hari kerja dari pelaksanaan kegiatan.';
                }
                // if (pesan) pesan += ' Tanggal yang sesuai adalah ' + fmt(selesai) + ' atau ' + fmt(batas) + '.';
                document.getElementById('warning-tanggal_laporan-teks').textContent = pesan;
                wadah.classList.toggle('d-none', !pesan);
            }
            cekTanggalLaporan();

            form.addEventListener('input', renderAllPreviews);
            form.addEventListener('change', renderAllPreviews);
            form.addEventListener('input', cekTanggalLaporan);
            form.addEventListener('change', cekTanggalLaporan);
            stepperEl.addEventListener('shown.bs-stepper', renderAllPreviews);

            // ----- Isi ulang baris dari data lama (validasi gagal) -----
            const oldPengeluaran = @json(old('pengeluaran', []));
            oldPengeluaran.forEach(function (r) { addPengeluaranRow(r); });
            toggleEmptyState();

            renderAllPreviews();

            // Dipanggil paling akhir (bukan pas pasangValidasiRealtime tadi) — perlu
            // nunggu dokumentasiGabungan/pengeluaran-rows/dst yang disetel belakangan
            // di script ini sudah siap semua, supaya status awal stepper (mis. mode edit
            // yang datanya sudah lengkap dari awal) langsung benar dari render pertama.
            updateStepperStatus();

            // ----- Mode "view": kunci semua input & tombol aksi (kecuali navigasi step),
            // dipasang paling akhir supaya baris-baris yang ditambah lewat JS di atas
            // (Pengeluaran Riil) ikut terkunci juga. -----
            if (form.dataset.mode === 'view') {
                form.querySelectorAll('input, select, textarea, button').forEach(function (el) {
                    if (el.classList.contains('btn-wizard-prev') || el.classList.contains('btn-wizard-next') || el.classList.contains('step-trigger')) {
                        return;
                    }
                    el.disabled = true;
                });
            }
        });
    </script>
@endpush
@endif
