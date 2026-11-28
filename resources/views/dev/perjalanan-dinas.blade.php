@extends('layouts.app')

@section('title', '(dev) Semua Perjalanan Dinas')

@section('content')
    <style>
        .badge-jenis-biasa { background-color: #e0f5f3; color: #0f8f84; }
        .badge-jenis-kurang { background-color: #efe9fb; color: #6f42c1; }
        .badge-jenis-lebih { background-color: #fde8f1; color: #c2185b; }
        .badge-jenis-lain { background-color: #eceef1; color: #6f6b7d; }
        .table .dropdown-menu { z-index: 1060; }
    </style>

    <div class="mb-4">
        <h4 class="fw-bold mb-1">(dev) Semua Perjalanan Dinas</h4>
        <p class="text-muted mb-0">Halaman uji coba khusus administrator, tidak tampil untuk pengguna lain. Saat ini untuk mencoba export dokumen ke Word (.docx) dan penampil PDF (lihat, print, unduh).</p>
    </div>

    <div class="alert alert-warning d-flex gap-2" role="alert">
        <i class="ti ti-flask ti-sm mt-1"></i>
        <div>Fitur Word masih tahap uji coba: tata letaknya disusun mengikuti tampilan PDF, mungkin masih ada yang belum rapi. Catat bagian yang perlu diperbaiki.</div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table" data-datatable data-kosong="Belum ada perjalanan dinas.">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>No. Surat Tugas</th>
                        <th>Pelaksana</th>
                        <th>Perihal</th>
                        <th>Tanggal</th>
                        <th>Jenis</th>
                        <th>Status</th>
                        <th>PDF</th>
                        <th>Word</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($daftarPerjalananDinas as $item)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td class="text-nowrap">{{ $item->no_surat_tugas ?: '-' }}</td>
                            <td>{{ $item->pelaksana->nama ?? '-' }}</td>
                            <td style="min-width: 280px;">{{ $item->perihal ?: '-' }}</td>
                            <td class="text-nowrap">{{ optional($item->tanggal_mulai)->format('d/m/Y') ?? '-' }}</td>
                            <td>
                                <span class="badge rounded-pill badge-jenis-{{ ['biasa' => 'biasa', 'dalam_kota_kurang_8_jam' => 'kurang', 'dalam_kota_lebih_8_jam' => 'lebih'][$item->jenis_perjadin] ?? 'lain' }}">
                                    {{ ['biasa' => 'Biasa', 'dalam_kota_kurang_8_jam' => 'Dalam Kota < 8 Jam', 'dalam_kota_lebih_8_jam' => 'Dalam Kota > 8 Jam'][$item->jenis_perjadin] ?? $item->jenis_perjadin }}
                                </span>
                            </td>
                            <td>
                                <span class="badge bg-label-{{ $item->status_draft === 'selesai' ? 'success' : 'warning' }}">{{ $item->status_draft === 'selesai' ? 'Selesai' : 'Draft' }}</span>
                            </td>
                            <td>
                                <div class="dropdown">
                                    <button type="button" class="btn btn-sm btn-outline-primary dropdown-toggle text-nowrap" data-bs-toggle="dropdown" data-bs-boundary="viewport" aria-expanded="false">
                                        <i class="ti ti-file-type-pdf ti-xs me-1"></i> Lihat PDF
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end">
                                        <li>
                                            <a class="dropdown-item fw-semibold" href="javascript:void(0);" data-lihat-pdf="{{ $item->id_perjalanan_dinas }}" data-kunci="">
                                                <i class="ti ti-files ti-xs me-1"></i> Semua dokumen <small class="text-muted">(tanpa Surat Tugas)</small>
                                            </a>
                                        </li>
                                        <li><hr class="dropdown-divider"></li>
                                        @foreach (\App\Services\DokumenWord::jenisTersedia($item) as $kunci => $label)
                                            @continue($kunci === 'surat-tugas')
                                            <li><a class="dropdown-item" href="javascript:void(0);" data-lihat-pdf="{{ $item->id_perjalanan_dinas }}" data-kunci="{{ $kunci }}">{{ $label }}</a></li>
                                        @endforeach
                                    </ul>
                                </div>
                            </td>
                            <td>
                                <div class="dropdown">
                                    <button type="button" class="btn btn-sm btn-primary dropdown-toggle text-nowrap" data-bs-toggle="dropdown" data-bs-boundary="viewport" aria-expanded="false">
                                        <i class="ti ti-file-word ti-xs me-1"></i> Word
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end">
                                        <li>
                                            <a class="dropdown-item fw-semibold" href="{{ route('dev.perjalanan-dinas.word', [$item, 'semua']) }}">
                                                <i class="ti ti-files ti-xs me-1"></i> Gabung jadi 1 file <small class="text-muted">(tanpa Surat Tugas &amp; SPD)</small>
                                            </a>
                                        </li>
                                        <li><hr class="dropdown-divider"></li>
                                        @foreach (\App\Services\DokumenWord::jenisTersedia($item) as $kunci => $label)
                                            <li><a class="dropdown-item" href="{{ route('dev.perjalanan-dinas.word', [$item, $kunci]) }}">{{ $label }}</a></li>
                                        @endforeach
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal uji coba penampil PDF: PDF-nya sama persis dengan hasil Export (dibuat server). --}}
    <div class="modal fade" id="modal-penampil-pdf" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header py-3">
                    <h5 class="modal-title mb-0" id="penampil-pdf-judul">Lihat PDF</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body p-2">
                    <div id="penampil-pdf-wadah" style="height: calc(100vh - 140px);"></div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('page-js')
    <script src="{{ asset('assets/js/dokumen-perjadin.js') }}?v={{ filemtime(public_path('assets/js/dokumen-perjadin.js')) }}"></script>
    <script src="{{ asset('assets/js/penampil-pdf.js') }}?v={{ filemtime(public_path('assets/js/penampil-pdf.js')) }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const dataDokumen = @json($dokumenDataById);
            const cssUrl = '{{ asset("assets/css/dokumen-perjadin.css") }}?v={{ filemtime(public_path("assets/css/dokumen-perjadin.css")) }}';
            const exportUrl = '{{ route("dokumen.export-pdf") }}';
            const csrf = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            const modalEl = document.getElementById('modal-penampil-pdf');
            const modal = new bootstrap.Modal(modalEl);
            const wadah = document.getElementById('penampil-pdf-wadah');
            const judul = document.getElementById('penampil-pdf-judul');
            let penampil = null;
            let permintaan = 0;

            // Ukuran kertas & kelas tambahan per dokumen — sama seperti tabel rekap.
            function ukuranKertas(k) { return (k === 'surat-tugas' || k === 'spd') ? 'f4' : 'a4'; }
            function kelasTambahan(k) { return k === 'rincian' ? 'dokumen-rincian-biaya' : ''; }

            function susunDokumen(data) {
                const D = DokumenPerjadin;
                const docs = {};
                if (data.jenis_perjadin !== 'dalam_kota_kurang_8_jam') docs.spd = { label: 'SPD', html: D.renderSpd(data) };
                docs.rincian = { label: 'Rincian Biaya', html: D.renderRincianBiaya(data) };
                docs.pengeluaran = { label: 'Pengeluaran Riil', html: D.renderPengeluaranRiil(data) };
                docs.kuitansi = { label: 'Kuitansi', html: D.renderKuitansi(data) };
                docs.pernyataan = { label: 'Surat Pernyataan', html: D.renderPernyataan(data) };
                docs.laporan = { label: 'Laporan', html: D.renderLaporan(data) };
                return docs;
            }

            document.querySelectorAll('[data-lihat-pdf]').forEach(function (el) {
                el.addEventListener('click', async function () {
                    const data = dataDokumen[el.dataset.lihatPdf];
                    if (!data) return;
                    const docs = susunDokumen(data);
                    const keys = DokumenPerjadin.dokumenUntukCetak(docs, el.dataset.kunci || null);
                    if (!keys.length) {
                        swalError('Dokumen ini kosong, tidak ada yang bisa ditampilkan.');
                        return;
                    }
                    const nama = ((data.pelaksana && data.pelaksana.nama) || 'Perjalanan Dinas') + ' - '
                        + (keys.length > 1 ? 'Dokumen Lengkap' : docs[keys[0]].label);
                    judul.textContent = nama;
                    if (penampil) { penampil.tutup(); penampil = null; }
                    PenampilPdf.tampilMemuat(wadah, 'Menyiapkan PDF (sama dengan hasil Export)...');
                    modal.show();
                    const ke = ++permintaan;
                    try {
                        const bytes = await DokumenPerjadin.buatPdfGabunganHd(keys.map(function (k) {
                            return { html: docs[k].html, paperSize: ukuranKertas(k), extraClass: kelasTambahan(k) };
                        }), nama, cssUrl, exportUrl, csrf);
                        if (ke !== permintaan) return;
                        penampil = await PenampilPdf.buka(wadah, bytes, { namaFile: nama.replace(/[\\/:*?"<>|]/g, '-') });
                    } catch (e) {
                        if (ke !== permintaan) return;
                        wadah.innerHTML = '<div class="alert alert-danger m-3">Gagal menyiapkan PDF: ' + DokumenPerjadin.esc(e.message) + '</div>';
                    }
                });
            });

            modalEl.addEventListener('hidden.bs.modal', function () {
                permintaan++;
                if (penampil) { penampil.tutup(); penampil = null; }
                wadah.innerHTML = '';
            });
        });
    </script>
@endpush
