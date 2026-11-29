{{-- Partial tabel rekap + modal Lihat/Copy/Export, dipakai oleh dashboard, "Semua Perjalanan Dinas", dan "Perjalanan Dinas Saya" --}}
@push('page-css')
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/datatables-buttons-bs5/buttons.bootstrap5.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/datatables-fixedcolumns-bs5/fixedcolumns.bootstrap5.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/css/dokumen-perjadin.css') }}?v={{ filemtime(public_path('assets/css/dokumen-perjadin.css')) }}" />
    <style>
        /* Modal Lihat dokumen: tab dokumen + Custom Preview di atas, isi = penampil PDF
           (public/assets/js/penampil-pdf.js). Surat Tugas tetap pratinjau HTML ber-watermark. */
        #modal-dokumen .modal-dialog { max-width: min(1200px, calc(100vw - 2rem)); }
        #modal-dokumen .modal-content { height: calc(100vh - 3.5rem); }
        #modal-dokumen .modal-body { flex: 1 1 auto; min-height: 0; padding: .75rem; }
        #dokumen-wadah { height: 100%; }
        .dokumen-st { height: 100%; display: flex; flex-direction: column; border-radius: 10px; overflow: hidden; border: 1px solid #d5dae5; }
        .dokumen-st .dokumen-preview-pages { flex: 1; overflow: auto; border-radius: 0; }
        .dokumen-info { display: flex; align-items: center; gap: .4rem; padding: .45rem .85rem; font-size: .8rem; background: #fff8e6; color: #8a6d1d; }
        .dokumen-kosong { height: 100%; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: .5rem; color: #8a8d93; background: #f1f0f2; border-radius: 10px; text-align: center; padding: 1rem; }
        .dokumen-kosong i { font-size: 2rem; }
        .custom-preview-menu { min-width: 260px; }
        .custom-preview-judul { font-size: .72rem; font-weight: 600; text-transform: uppercase; letter-spacing: .5px; color: #8a8d93; }
        .custom-preview-hitung { font-size: .75rem; color: #8a8d93; }
        .custom-preview-menu .form-check { margin: 0; padding: .4rem 1rem .4rem 2.6rem; cursor: pointer; }
        .custom-preview-menu .form-check:hover { background: rgba(37, 99, 235, .06); }
        .custom-preview-menu .form-check-label { cursor: pointer; width: 100%; }
        .custom-preview-menu .custom-preview-semua { font-weight: 600; border-bottom: 1px solid rgba(0, 0, 0, .06); }
        .dark-style .dokumen-st { border-color: #434968; }
        .dark-style .dokumen-info { background: #3d3520; color: #e8c872; }
        .dark-style .dokumen-kosong { background: #1c1f2e; color: #a0a6c8; }
        .dark-style .custom-preview-menu .custom-preview-semua { border-color: #434968; }

        /* Badge jenis perjadin: sengaja bukan kuning/hijau supaya tidak tertukar dengan badge
           status (Draft = kuning, Selesai = hijau). */
        .badge-jenis-biasa { background-color: #e0f5f3; color: #0f8f84; }
        .badge-jenis-kurang { background-color: #efe9fb; color: #6f42c1; }
        .badge-jenis-lebih { background-color: #fde8f1; color: #c2185b; }
        .badge-jenis-lain { background-color: #eceef1; color: #6f6b7d; }
        /* Kolom Aksi menempel (sticky) — sel yang dropdown "⋮"-nya terbuka dinaikkan supaya
           menunya tidak tertutup sel Aksi baris di bawahnya. */
        #table-rekap-perjadin td:has(.dropdown-menu.show) { z-index: 10 !important; }
        #table-rekap-perjadin_wrapper .dataTables_filter input {
            min-width: 220px;
        }

        #table-rekap-perjadin_wrapper .dt-action-buttons {
            margin-bottom: 0.75rem;
        }

        /* Lebar minimum tiap kolom menempel ke kolomnya sendiri (kelas kol-{index asli},
           dipasang lewat columnDefs), bukan ke urutan tampil (nth-child) — jadi saat ada
           kolom yang disembunyikan lewat "Atur Kolom", kolom lain tetap selebar aslinya. */
        #table-rekap-perjadin .kol-0 { min-width: 50px; }
        #table-rekap-perjadin .kol-1 { min-width: 90px; }
        #table-rekap-perjadin .kol-2 { min-width: 120px; }
        #table-rekap-perjadin .kol-3 { min-width: 140px; }
        #table-rekap-perjadin .kol-4 { min-width: 90px; }
        #table-rekap-perjadin .kol-5 { min-width: 140px; }
        #table-rekap-perjadin .kol-6 { min-width: 350px; }
        #table-rekap-perjadin .kol-7 { min-width: 120px; }
        #table-rekap-perjadin .kol-8 { min-width: 130px; }
        #table-rekap-perjadin .kol-9 { min-width: 100px; }
        #table-rekap-perjadin .kol-10 { min-width: 140px; }
        #table-rekap-perjadin .kol-11 { min-width: 160px; }
        #table-rekap-perjadin .kol-12 { min-width: 150px; }
        #table-rekap-perjadin .kol-13 { min-width: 150px; }
        #table-rekap-perjadin .kol-14 { min-width: 150px; }
        #table-rekap-perjadin .kol-15 { min-width: 120px; }

        #table-rekap-perjadin thead th {
            text-transform: uppercase;
            font-size: var(--bs-body-font-size);
            letter-spacing: 0.4px;
            color: #fff;
            background-color: #1B449C;
            border-bottom: 2px solid #1B449C;
            white-space: nowrap;
        }

        #table-rekap-perjadin tbody tr:nth-child(even) {
            background-color: #f8f7fc;
        }

        #table-rekap-perjadin tbody tr:hover {
            background-color: #eef0fb;
        }

        #table-rekap-perjadin td {
            vertical-align: middle;
        }

        #table-rekap-perjadin .rekap-nomor {
            font-family: 'SFMono-Regular', Consolas, monospace;
            font-size: 0.8rem;
        }

        #table-rekap-perjadin .rekap-orang {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
    </style>
@endpush

<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between">
        <h5 class="mb-0"><i class="ti ti-table me-1"></i> {{ $cardTitle ?? 'Rekap Perjalanan Dinas' }}</h5>
        {{-- <div id="rekap-perjadin-export"></div> --}}
        <div class="d-flex gap-2">
            {{-- Dipindah ke sebelah tombol "Kolom" oleh atur-kolom.js (data-filter-tabel). --}}
            <div data-filter-tabel="table-rekap-perjadin">
                <select id="filter-jenis-perjadin" class="form-select" title="Filter jenis perjadin">
                    <option value="">Semua Jenis Perjadin</option>
                    <option value="Biasa">Biasa</option>
                    <option value="Dalam Kota ≤8 Jam">Dalam Kota ≤8 Jam</option>
                    <option value="Dalam Kota >8 Jam">Dalam Kota &gt;8 Jam</option>
                </select>
            </div>
            <div class="dropdown">
                <button class="btn btn-primary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="ti ti-plus ti-sm me-1"></i> Buat Dokumen
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li>
                        <a class="dropdown-item" href="{{ route('perjalanan-dinas.create', ['jenis' => 'biasa']) }}">
                            Perjalanan Dinas Biasa
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item" href="{{ route('perjalanan-dinas.create', ['jenis' => 'dalam_kota_kurang_8_jam']) }}">
                            Dalam Kota ≤ 8 Jam
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item" href="{{ route('perjalanan-dinas.create', ['jenis' => 'dalam_kota_lebih_8_jam']) }}">
                            Dalam Kota &gt; 8 Jam
                        </a>
                    </li>
                </ul>
            </div>
            <div class="dropdown">
                <button class="btn btn-label-primary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="ti ti-file-spreadsheet ti-sm me-1"></i> Import Excel
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li>
                        <a class="dropdown-item" href="{{ route('perjalanan-dinas.import-template') }}">
                            <i class="ti ti-download me-1"></i> Unduh Template
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#modal-import-perjalanan-dinas">
                            <i class="ti ti-upload me-1"></i> Import Data
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </div>
    <div class="card-datatable pt-0">
        <table class="table" id="table-rekap-perjadin">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Status</th>
                    <th>Jenis</th>
                    <th>Nama Pemohon</th>
                    <th>Tanggal</th>
                    <th>Nama Pelaksana</th>
                    <th>Tugas</th>
                    <th>Daerah Asal</th>
                    <th>Daerah Tujuan</th>
                    <th>Angkutan</th>
                    <th>Tanggal Pelaksanaan</th>
                    <th>Pembebanan</th>
                    <th>No Surat Tugas</th>
                    <th>No SPD</th>
                    <th>No Form Permintaan</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($daftarPerjalananDinas as $item)
                    <tr>
                        <td class="rekap-nomor">{{ $item->id_perjalanan_dinas }}</td>
                        <td>
                            @if ($item->status_draft === 'selesai')
                                <span class="badge rounded-pill bg-label-success"><i class="ti ti-circle-check ti-xs me-1"></i>Selesai</span>
                            @else
                                <span class="badge rounded-pill bg-label-warning"><i class="ti ti-pencil ti-xs me-1"></i>Draft</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge rounded-pill badge-jenis-{{ ['biasa' => 'biasa', 'dalam_kota_kurang_8_jam' => 'kurang', 'dalam_kota_lebih_8_jam' => 'lebih'][$item->jenis_perjadin] ?? 'lain' }}">
                                {{ $item->jenis_perjadin_label }}
                            </span>
                        </td>
                        <td>
                            <div class="rekap-orang">
                                {{-- <span class="avatar avatar-sm"><span class="avatar-initial rounded-circle bg-label-{{ ['primary', 'success', 'info', 'warning', 'danger'][crc32($item->pemohon->nama ?? '?') % 5] }}">{{ strtoupper(substr($item->pemohon->nama ?? '-', 0, 1)) }}</span></span> --}}
                                <span>{{ $item->pemohon->nama ?? '-' }}</span>
                            </div>
                        </td>
                        <td>{{ $item->created_at->format('d/m/Y') }}</td>
                        <td>
                            <div class="rekap-orang">
                                {{-- <span class="avatar avatar-sm"><span class="avatar-initial rounded-circle bg-label-{{ ['primary', 'success', 'info', 'warning', 'danger'][crc32($item->pelaksana->nama ?? '?') % 5] }}">{{ strtoupper(substr($item->pelaksana->nama ?? '-', 0, 1)) }}</span></span> --}}
                                <span>{{ $item->pelaksana->nama ?? '-' }}</span>
                            </div>
                        </td>
                        <td>{{ $item->perihal }}</td>
                        <td>{{ $item->desa_asal }}{{ $item->kabupaten_asal !== $item->kabupaten_tujuan ? ', ' . $item->kabupaten_asal : '' }}</td>
                        <td>{{ $item->desa_tujuan }}{{ $item->kabupaten_asal !== $item->kabupaten_tujuan ? ', ' . $item->kabupaten_tujuan : '' }}</td>
                        <td>{{ $item->angkutan ?? '-' }}</td>
                        <td>
                            @if ($item->tanggal_mulai)
                                {{ $item->tanggal_mulai->format('d/m/Y') }}
                                @if ($item->tanggal_selesai && $item->tanggal_mulai->ne($item->tanggal_selesai))
                                    s.d. {{ $item->tanggal_selesai->format('d/m/Y') }}
                                @endif
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td>{{ $item->pembebanan }}</td>
                        <td class="text-nowrap">{{ $item->no_surat_tugas }}</td>
                        <td>
                            @if ($item->no_spd)
                                <span class="text-nowrap">{{ $item->no_spd }}</span>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td>
                            @if ($item->no_form_permintaan)
                                <span class="text-nowrap">{{ $item->no_form_permintaan }}</span>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td class="text-nowrap">
                            @php
                                $bisaUbah = $item->bisaDiubahOleh(auth()->user()->id_pegawai_mitra ?? null);
                                $bisaBukaKembali = !$bisaUbah && $item->status_draft === 'selesai' && $item->dimilikiOleh(auth()->user()->id_pegawai_mitra ?? null);
                            @endphp
                            {{-- Selalu 3 tombol: Lihat, 1 aksi utama (Edit kalau bisa diedit, selain itu Copy),
                                 dan "⋮" berisi aksi sisanya. --}}
                            <div class="d-inline-flex align-items-center gap-1">
                                {{-- Lihat = modal pratinjau dokumen (sekaligus tempat unduh/cetak). --}}
                                <button type="button" class="btn btn-icon btn-sm btn-text-primary rounded-pill" title="Lihat" data-bs-toggle="tooltip"
                                    onclick="openDokumenModal({{ $item->id_perjalanan_dinas }})">
                                    <i class="ti ti-eye ti-sm"></i>
                                </button>
                                @if ($bisaUbah)
                                    <a href="{{ route('perjalanan-dinas.edit', $item) }}" class="btn btn-icon btn-sm btn-text-warning rounded-pill" title="Edit" data-bs-toggle="tooltip">
                                        <i class="ti ti-edit ti-sm"></i>
                                    </a>
                                @else
                                    <a href="{{ route('perjalanan-dinas.create', ['jenis' => $item->jenis_perjadin, 'from' => $item->id_perjalanan_dinas]) }}"
                                        class="btn btn-icon btn-sm btn-text-info rounded-pill" title="Copy sebagai Draft" data-bs-toggle="tooltip">
                                        <i class="ti ti-copy ti-sm"></i>
                                    </a>
                                @endif
                                <div class="dropdown d-inline-block">
                                    <button type="button" class="btn btn-icon btn-sm btn-text-secondary rounded-pill" data-bs-toggle="dropdown"
                                        data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" title="Aksi lainnya"
                                        @unless ($bisaUbah || $bisaBukaKembali) disabled @endunless>
                                        <i class="ti ti-dots-vertical ti-sm"></i>
                                    </button>
                                    @if ($bisaUbah || $bisaBukaKembali)
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            @if ($bisaUbah)
                                                <li>
                                                    <a class="dropdown-item" href="{{ route('perjalanan-dinas.create', ['jenis' => $item->jenis_perjadin, 'from' => $item->id_perjalanan_dinas]) }}">
                                                        <i class="ti ti-copy me-2"></i> Copy sebagai Draft
                                                    </a>
                                                </li>
                                                <li><hr class="dropdown-divider"></li>
                                                <li>
                                                    <form action="{{ route('perjalanan-dinas.destroy', $item) }}" method="POST"
                                                        onsubmit="return confirmSubmit(this, 'Hapus draft perjalanan dinas ini? Tindakan ini tidak bisa dibatalkan.');">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="dropdown-item text-danger">
                                                            <i class="ti ti-trash me-2"></i> Hapus
                                                        </button>
                                                    </form>
                                                </li>
                                            @else
                                                {{-- Data selesai: buka kembali jadi draft dulu supaya bisa diedit. --}}
                                                <li>
                                                    <form action="{{ route('perjalanan-dinas.buka-kembali', $item) }}" method="POST"
                                                        onsubmit="return confirmSubmit(this, 'Buka kembali perjalanan dinas ini untuk diedit? Status akan kembali jadi draft.', { icon: 'question', confirmButtonColor: '#2563eb' });">
                                                        @csrf
                                                        @method('PATCH')
                                                        <button type="submit" class="dropdown-item">
                                                            <i class="ti ti-lock-open me-2"></i> Buka Kembali untuk Diedit
                                                        </button>
                                                    </form>
                                                </li>
                                            @endif
                                        </ul>
                                    @endif
                                </div>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

{{-- Modal Lihat/Export dokumen perjalanan dinas: tab per dokumen + Custom Preview (centang
     dokumen yang mau ditampilkan sekaligus). Isinya ditampilkan lewat penampil PDF — PDF-nya
     sama persis dengan hasil Export; print & unduh dari toolbar penampil ikut dokumen yang tampil. --}}
<div class="modal fade" id="modal-dokumen" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header pb-2">
                <div>
                    <h5 class="modal-title mb-0" id="modal-dokumen-title">Dokumen Perjalanan Dinas</h5>
                    <small class="text-muted" id="modal-dokumen-sub"></small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="px-4 py-2 border-bottom">
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <div class="dropdown">
                        <button type="button" class="btn btn-sm btn-outline-primary dropdown-toggle" id="btn-custom-preview"
                            data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">
                            <i class="ti ti-stack-2 me-1"></i> Custom Preview
                        </button>
                        <div class="dropdown-menu p-0 custom-preview-menu">
                            <div class="d-flex align-items-center justify-content-between px-3 pt-3 pb-1">
                                <span class="custom-preview-judul">Dokumen yang ditampilkan</span>
                                <span class="custom-preview-hitung" id="custom-preview-hitung"></span>
                            </div>
                            <div id="custom-preview-pilihan" class="py-1"></div>
                            <div class="d-flex justify-content-end p-2 border-top">
                                <button type="button" class="btn btn-sm btn-primary" id="btn-custom-preview-tampilkan">
                                    <i class="ti ti-eye me-1"></i> Tampilkan
                                </button>
                            </div>
                        </div>
                    </div>
                    <ul class="nav nav-pills mb-0" id="dokumen-tabs" role="tablist"></ul>
                    <button type="button" class="btn btn-primary ms-auto" id="btn-export-pdf" title="Unduh dokumen sebagai PDF atau Word">
                        <i class="ti ti-file-export me-1"></i> Export
                    </button>
                </div>
            </div>
            <div class="modal-body">
                <div id="dokumen-wadah"></div>
            </div>
        </div>
    </div>
</div>

{{-- Modal Import banyak Perjalanan Dinas sekaligus dari Excel --}}
<div class="modal fade" id="modal-import-perjalanan-dinas" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="{{ route('perjalanan-dinas.import') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Import Data Perjalanan Dinas</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted small">
                        Belum punya filenya? <a href="{{ route('perjalanan-dinas.import-template') }}">Unduh template Excel</a> terlebih dahulu, isi datanya (1 baris = 1 perjalanan dinas), baru unggah di sini.
                    </p>
                    <ul class="text-muted small ps-3 mb-3">
                        <li>Baris contoh (kuning, Perihal diawali <b>[CONTOH]</b>) tidak ikut diimport — boleh dibiarkan.</li>
                        <li>No SPD tidak perlu diisi, sistem memberikannya otomatis.</li>
                        <li>Dokumentasi (foto/file) tidak ikut diimport — lengkapi lewat menu Edit setelah data masuk.</li>
                    </ul>
                    <div class="mb-0">
                        <label class="form-label">File Excel (.xlsx)</label>
                        <input type="file" name="file" class="form-control" accept=".xlsx,.xls" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="ti ti-upload ti-sm me-1"></i> Import</button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('page-js')
    <script src="{{ asset('assets/vendor/libs/datatables-buttons/datatables-buttons.js') }}"></script>
    <script src="{{ asset('assets/vendor/libs/datatables-buttons-bs5/buttons.bootstrap5.js') }}"></script>
    <script src="{{ asset('assets/vendor/libs/jszip/jszip.js') }}"></script>
    <script src="{{ asset('assets/vendor/libs/datatables-buttons/buttons.html5.js') }}"></script>
    <script src="{{ asset('assets/vendor/libs/datatables-buttons/buttons.print.js') }}"></script>
    <script src="{{ asset('assets/vendor/libs/datatables-fixedcolumns/datatables.fixedcolumns.js') }}"></script>
    <script src="{{ asset('assets/vendor/libs/datatables-fixedcolumns-bs5/fixedcolumns.bootstrap5.js') }}"></script>
    <script src="{{ asset('assets/js/dokumen-perjadin.js') }}?v={{ filemtime(public_path('assets/js/dokumen-perjadin.js')) }}"></script>
    <script src="{{ asset('assets/js/penampil-pdf.js') }}?v={{ filemtime(public_path('assets/js/penampil-pdf.js')) }}"></script>

    <script>
        window.dokumenDataByRow = @json($dokumenDataById);

        document.addEventListener('DOMContentLoaded', function () {
            const tabelRekap = $('#table-rekap-perjadin').DataTable({
                scrollX: true,
                autoWidth: false,
                fixedColumns: {
                    rightColumns: 1,
                },
                // Data dari server sudah diurutkan terbaru duluan (lihat ->latest() di
                // controller), tapi DataTables tetap butuh "order" eksplisit — tanpa ini
                // dia default sort kolom pertama (No) menaik, jadi yang PALING LAMA malah
                // tampil di atas. Kolom 0 ("No" = id_perjalanan_dinas) descending ekuivalen
                // dengan terbaru di atas karena ID auto-increment.
                order: [[0, 'desc']],
                columnDefs: [
                    { orderable: false, targets: -1 },
                    { className: 'kol-0', targets: 0 },
                    { className: 'kol-1', targets: 1 },
                    { className: 'kol-2', targets: 2 },
                    { className: 'kol-3', targets: 3 },
                    { className: 'kol-4', targets: 4 },
                    { className: 'kol-5', targets: 5 },
                    { className: 'kol-6', targets: 6 },
                    { className: 'kol-7', targets: 7 },
                    { className: 'kol-8', targets: 8 },
                    { className: 'kol-9', targets: 9 },
                    { className: 'kol-10', targets: 10 },
                    { className: 'kol-11', targets: 11 },
                    { className: 'kol-12', targets: 12 },
                    { className: 'kol-13', targets: 13 },
                    { className: 'kol-14', targets: 14 },
                    { className: 'kol-15', targets: 15 },
                ],
                language: {
                    search: '',
                    searchPlaceholder: 'Cari data...',
                    info: 'Menampilkan _START_ - _END_ dari _TOTAL_ data',
                    lengthMenu: 'Tampilkan _MENU_ data',
                    paginate: { previous: 'Sebelumnya', next: 'Selanjutnya' },
                    emptyTable: 'Belum ada data perjalanan dinas.',
                },
                dom: '<"row mx-1 mt-3 align-items-center"' +
                    '<"col-md-6"<"me-3"l>>' +
                    '<"col-md-6 d-flex justify-content-md-end"f>' +
                    '>' +
                    't' +
                    '<"row mx-1"<"col-sm-12 col-md-6"i><"col-sm-12 col-md-6"p>>',
                displayLength: 10,
                lengthMenu: [10, 25, 50, 75, 100],
                buttons: [
                    {
                        extend: 'collection',
                        className: 'btn btn-label-primary dropdown-toggle me-2',
                        text: '<i class="ti ti-file-export me-sm-1"></i> <span class="d-none d-sm-inline-block">Export</span>',
                        buttons: [
                            {
                                extend: 'print',
                                text: '<i class="ti ti-printer me-1"></i>Print',
                                className: 'dropdown-item',
                                customize: function (win) {
                                    $(win.document.body)
                                        .css('color', '#697a8d')
                                        .css('border-color', '#dbdade')
                                        .css('background-color', '#fff');
                                    $(win.document.body)
                                        .find('table')
                                        .addClass('compact')
                                        .css('color', 'inherit')
                                        .css('border-color', 'inherit')
                                        .css('background-color', 'inherit');
                                },
                            },
                            {
                                extend: 'csv',
                                text: '<i class="ti ti-file-text me-1"></i>Csv',
                                className: 'dropdown-item',
                            },
                            {
                                extend: 'excel',
                                text: '<i class="ti ti-file-spreadsheet me-1"></i>Excel',
                                className: 'dropdown-item',
                                title: 'Rekap Perjalanan Dinas',
                                exportOptions: {
                                    columns: ':not(:last-child)',
                                    format: { body: SimpelExportExcel.isiSel },
                                },
                                customize: SimpelExportExcel.rapikan,
                            },
                            {
                                extend: 'copy',
                                text: '<i class="ti ti-copy me-1"></i>Copy',
                                className: 'dropdown-item',
                            },
                        ],
                    },
                ],
                initComplete: function () {
                    window.SimpelAturKolom.pasang(this.api());
                    this.api().buttons().container().appendTo('#rekap-perjadin-export');
                },
            });

            // ----- Filter kolom "Jenis Perjadin" — substring biasa (bukan regex exact
            // match) supaya tidak keganggu spasi/baris baru di sekitar teks badge;
            // aman dipakai karena ketiga labelnya cukup beda tidak saling tumpang
            // tindih ("Biasa" vs "Dalam Kota ≤8 Jam" vs "Dalam Kota >8 Jam"). Kolom
            // index 2 sesuai urutan header (No, Status, Jenis Perjadin, ...). -----
            document.getElementById('filter-jenis-perjadin').addEventListener('change', function () {
                tabelRekap.column(2).search(this.value, false, false).draw();
            });

            // ----- Modal Lihat/Export dokumen -----
            const modalEl = document.getElementById('modal-dokumen');
            const dokumenModal = new bootstrap.Modal(modalEl);
            const tabsEl = document.getElementById('dokumen-tabs');
            const wadahDokumen = document.getElementById('dokumen-wadah');
            const btnCustomPreview = document.getElementById('btn-custom-preview');
            const pilihanCustomEl = document.getElementById('custom-preview-pilihan');
            const hitungCustomEl = document.getElementById('custom-preview-hitung');
            const btnCustomTampilkan = document.getElementById('btn-custom-preview-tampilkan');
            let currentDocs = {};
            let cachePdf = {};      // kunci dokumen / 'custom:a,b' -> Promise<bytes PDF>
            let penampil = null;
            let tampilKe = 0;       // menandai permintaan tampil terbaru (hasil yang telat diabaikan)
            let currentData = null;
            let currentId = null;
            const urlWordTemplate = '{{ route("perjalanan-dinas.word", "__ID__") }}';

            // Nama file export: "{nomor surat tugas}-{nama pelaksana}-{nama dokumen}",
            // mis. "1122-Luthfiani Nur Aisyah, S.Tr.Stat.-Kuitansi". Nomornya diambil
            // angkanya saja dari format "B-{angka}/62130/KU.340/{tahun}" biar ringkas.
            function sanitasiNamaFile(teks) {
                return (teks || '').replace(/[\\/:*?"<>|]/g, '-').trim();
            }

            function namaFileDokumen(labelDokumen) {
                const noSuratTugas = (currentData && currentData.no_surat_tugas) || '';
                const angkaMatch = noSuratTugas.match(/^B-(\d+)/);
                const nomor = angkaMatch ? angkaMatch[1] : (sanitasiNamaFile(noSuratTugas) || 'TanpaNomor');
                const namaPelaksana = (currentData && currentData.pelaksana && currentData.pelaksana.nama) || 'TanpaNama';
                return sanitasiNamaFile(nomor + '-' + namaPelaksana + '-' + labelDokumen);
            }

            function paperClassFor(key) {
                if (key === 'surat-tugas') return 'dokumen-f4 dokumen-watermark-pratinjau';
                if (key === 'spd') return 'dokumen-f4';
                return 'dokumen-a4' + (key === 'rincian' ? ' dokumen-rincian-biaya' : '');
            }

            function paperSizeFor(key) {
                return (key === 'surat-tugas' || key === 'spd') ? 'f4' : 'a4';
            }

            // Kelas tambahan yang cuma dipakai buat nentuin margin dokumen tertentu (lihat
            // dokumen-perjadin.css) — Perincian Biaya khusus 1,27cm, dokumen A4 lain 2,54cm.
            function extraClassFor(key) {
                if (key === 'rincian') return 'dokumen-rincian-biaya';
                if (key === 'surat-tugas') return 'dokumen-watermark-pratinjau';
                return '';
            }

            const cssUrlDokumenPratinjau = '{{ asset("assets/css/dokumen-perjadin.css") }}?v={{ filemtime(public_path("assets/css/dokumen-perjadin.css")) }}';
            const exportPdfUrlPratinjau = '{{ route("dokumen.export-pdf") }}';
            const csrfTokenPratinjau = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

            function dokumenKosong(key) {
                return String(currentDocs[key].html || '').indexOf('data-dokumen-kosong') !== -1;
            }

            function itemPdf(keys) {
                return keys.map(function (k) { return { html: currentDocs[k].html, paperSize: paperSizeFor(k), extraClass: extraClassFor(k) }; });
            }

            // PDF per tampilan dibuat sekali lalu disimpan selama modal terbuka.
            function ambilPdf(kunci) {
                if (!cachePdf[kunci]) {
                    const keys = kunci.indexOf('custom:') === 0 ? kunci.slice(7).split(',') : [kunci];
                    cachePdf[kunci] = DokumenPerjadin.buatPdfGabunganHd(itemPdf(keys), namaFileDokumen('Preview'),
                        cssUrlDokumenPratinjau, exportPdfUrlPratinjau, csrfTokenPratinjau);
                    cachePdf[kunci].catch(function () { delete cachePdf[kunci]; });
                }
                return cachePdf[kunci];
            }

            function tutupPenampil() {
                if (penampil) { penampil.tutup(); penampil = null; }
            }

            async function tampilkanDokumen(kunci) {
                const ke = ++tampilKe;
                const custom = kunci.indexOf('custom:') === 0;
                tabsEl.querySelectorAll('.nav-link').forEach(function (b) { b.classList.toggle('active', b.dataset.key === kunci); });
                btnCustomPreview.classList.toggle('active', custom);
                tutupPenampil();

                // Surat Tugas: hanya pratinjau (ber-watermark), tidak dibuat PDF.
                if (kunci === 'surat-tugas') {
                    wadahDokumen.innerHTML = '<div class="dokumen-st">'
                        + '<div class="dokumen-info"><i class="ti ti-info-circle"></i> Surat Tugas hanya pratinjau, tidak bisa dicetak atau diunduh.</div>'
                        + '<div class="dokumen-preview-pages">' + DokumenPerjadin.renderPaginated(currentDocs[kunci].html, paperClassFor(kunci)) + '</div></div>';
                    DokumenPerjadin.applyPageMinHeights(wadahDokumen);
                    return;
                }
                if (!custom && dokumenKosong(kunci)) {
                    wadahDokumen.innerHTML = '<div class="dokumen-kosong"><i class="ti ti-file-off"></i><div>Tidak ada surat pernyataan yang dicentang.</div></div>';
                    return;
                }

                PenampilPdf.tampilMemuat(wadahDokumen, 'Menyiapkan PDF...');
                try {
                    const bytes = await ambilPdf(kunci);
                    if (ke !== tampilKe) return;
                    const label = custom
                        ? (kunci.slice(7).split(',').length === DokumenPerjadin.dokumenUntukCetak(currentDocs, null).length ? 'Dokumen Lengkap' : 'Dokumen Pilihan')
                        : currentDocs[kunci].label;
                    penampil = await PenampilPdf.buka(wadahDokumen, bytes, { namaFile: namaFileDokumen(label) });
                    if (ke !== tampilKe) tutupPenampil();
                } catch (e) {
                    if (ke !== tampilKe) return;
                    wadahDokumen.innerHTML = '<div class="dokumen-kosong"><i class="ti ti-alert-triangle"></i><div>PDF belum bisa ditampilkan. '
                        + DokumenPerjadin.esc(pesanUntukPengguna(e, 'Silakan tutup lalu buka lagi; jika masih gagal, hubungi admin.')) + '</div></div>';
                }
            }

            // ----- Custom Preview: centang dokumen yang mau ditampilkan sekaligus (tanpa Surat
            // Tugas & pernyataan kosong), urut sesuai kelengkapan, awalnya tercentang semua. -----
            function isiPilihanCustom() {
                const keys = DokumenPerjadin.dokumenUntukCetak(currentDocs, null);
                pilihanCustomEl.innerHTML = '<label class="form-check custom-preview-semua"><input type="checkbox" class="form-check-input" id="custom-preview-cek-semua" checked>'
                    + '<span class="form-check-label">Pilih semua</span></label>'
                    + keys.map(function (k) {
                        return '<label class="form-check"><input type="checkbox" class="form-check-input custom-preview-cek" value="' + k + '" checked>'
                            + '<span class="form-check-label">' + DokumenPerjadin.esc(currentDocs[k].label) + '</span></label>';
                    }).join('');
                sinkronPilihanCustom();
            }

            function dipilihCustom() {
                return Array.from(pilihanCustomEl.querySelectorAll('.custom-preview-cek:checked')).map(function (c) { return c.value; });
            }

            function sinkronPilihanCustom() {
                const semua = pilihanCustomEl.querySelectorAll('.custom-preview-cek');
                const jumlah = dipilihCustom().length;
                const cekSemua = document.getElementById('custom-preview-cek-semua');
                cekSemua.checked = jumlah === semua.length;
                cekSemua.indeterminate = jumlah > 0 && jumlah < semua.length;
                hitungCustomEl.textContent = jumlah + ' dari ' + semua.length;
                btnCustomTampilkan.disabled = jumlah === 0;
            }

            pilihanCustomEl.addEventListener('change', function (e) {
                if (e.target.id === 'custom-preview-cek-semua') {
                    pilihanCustomEl.querySelectorAll('.custom-preview-cek').forEach(function (c) { c.checked = e.target.checked; });
                }
                sinkronPilihanCustom();
            });

            btnCustomTampilkan.addEventListener('click', function () {
                const keys = dipilihCustom();
                if (!keys.length) return;
                bootstrap.Dropdown.getOrCreateInstance(btnCustomPreview).hide();
                tampilkanDokumen('custom:' + keys.join(','));
            });

            tabsEl.addEventListener('click', function (e) {
                const btn = e.target.closest('.nav-link');
                if (btn) tampilkanDokumen(btn.dataset.key);
            });

            window.openDokumenModal = function (id) {
                const data = window.dokumenDataByRow[id];
                if (!data) return;
                currentData = data;
                currentId = id;
                cachePdf = {};

                const butuhSpd = data.jenis_perjadin === 'biasa' || data.jenis_perjadin === 'dalam_kota_lebih_8_jam';
                currentDocs = { 'surat-tugas': { label: 'Surat Tugas', html: DokumenPerjadin.renderSuratTugas(data) } };
                if (butuhSpd) {
                    currentDocs['spd'] = { label: 'SPD', html: DokumenPerjadin.renderSpd(data) };
                }
                currentDocs['rincian'] = { label: 'Rincian Biaya', html: DokumenPerjadin.renderRincianBiaya(data) };
                currentDocs['pengeluaran'] = { label: 'Pengeluaran Riil', html: DokumenPerjadin.renderPengeluaranRiil(data) };
                currentDocs['kuitansi'] = { label: 'Kuitansi', html: DokumenPerjadin.renderKuitansi(data) };
                currentDocs['pernyataan'] = { label: 'Pernyataan', html: DokumenPerjadin.renderPernyataan(data) };
                currentDocs['laporan'] = { label: 'Laporan', html: DokumenPerjadin.renderLaporan(data) };
                currentDocs = DokumenPerjadin.urutkanTabDokumen(currentDocs);

                document.getElementById('modal-dokumen-sub').textContent =
                    ((data.pelaksana && data.pelaksana.nama) || '-') + (data.no_surat_tugas ? ' · ' + data.no_surat_tugas : '');
                tabsEl.innerHTML = Object.keys(currentDocs).map(function (key) {
                    return '<li class="nav-item"><button type="button" class="nav-link" data-key="' + key + '">'
                        + DokumenPerjadin.esc(currentDocs[key].label) + '</button></li>';
                }).join('');
                isiPilihanCustom();
                dokumenModal.show();
                tampilkanDokumen('surat-tugas');
            };

            modalEl.addEventListener('hidden.bs.modal', function () {
                tampilKe++;
                tutupPenampil();
                wadahDokumen.innerHTML = '';
                cachePdf = {};
            });

            const btnExportPdf = document.getElementById('btn-export-pdf');
            const cssUrlDokumen = '{{ asset("assets/css/dokumen-perjadin.css") }}?v={{ filemtime(public_path("assets/css/dokumen-perjadin.css")) }}';
            const exportPdfUrl = '{{ route("dokumen.export-pdf") }}';
            const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

            async function eksporSatuDokumen(key) {
                const doc = currentDocs[key];
                if (!doc) return;
                await DokumenPerjadin.exportAsPdfHd(
                    doc.html, namaFileDokumen(doc.label), cssUrlDokumen,
                    paperSizeFor(key), extraClassFor(key), exportPdfUrl, csrfToken
                );
            }

            // "Export" — buka popup pilih dokumen (Surat Tugas tidak ditawarkan), lalu
            // tiap dokumen yang dicentang diekspor satu-satu (berurutan, biar server tidak
            // kebanjiran) sebagai PDF terpisah, TANPA dibundel jadi zip.
            btnExportPdf.addEventListener('click', async function () {
                const pilihan = await DokumenPerjadin.pilihDokumenExport(currentDocs, { word: { bisa: !!currentId } });
                if (!pilihan) return;
                const labelAsli = btnExportPdf.innerHTML;
                btnExportPdf.disabled = true;
                btnExportPdf.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Mengekspor...';
                try {
                    if (pilihan.format === 'word') {
                        const urlWord = urlWordTemplate.replace('__ID__', currentId);
                        if (pilihan.gabung) {
                            await DokumenPerjadin.exportWord(urlWord, pilihan.keys, namaFileDokumen('Dokumen Lengkap'));
                        } else {
                            for (const key of pilihan.keys) {
                                await DokumenPerjadin.exportWord(urlWord, [key], namaFileDokumen(currentDocs[key].label));
                            }
                        }
                    } else if (pilihan.gabung) {
                        await DokumenPerjadin.exportGabunganPdfHd(pilihan.keys.map(function (key) {
                            return { html: currentDocs[key].html, paperSize: paperSizeFor(key), extraClass: extraClassFor(key) };
                        }), namaFileDokumen('Dokumen Lengkap'), cssUrlDokumen, exportPdfUrl, csrfToken);
                    } else {
                        for (const key of pilihan.keys) {
                            await eksporSatuDokumen(key);
                        }
                    }
                } catch (e) {
                    swalError(pesanUntukPengguna(e, 'Silakan coba lagi; jika masih gagal, hubungi admin.'), 'Export ' + (pilihan.format === 'word' ? 'Word' : 'PDF') + ' gagal');
                } finally {
                    btnExportPdf.disabled = false;
                    btnExportPdf.innerHTML = labelAsli;
                }
            });
        });
    </script>
@endpush
