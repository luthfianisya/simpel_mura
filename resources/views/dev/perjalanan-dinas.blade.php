@extends('layouts.app')

@section('title', '(dev) Semua Perjalanan Dinas')

@push('page-css')
    <link rel="stylesheet" href="{{ asset('assets/css/dokumen-perjadin.css') }}?v={{ filemtime(public_path('assets/css/dokumen-perjadin.css')) }}" />
@endpush

@section('content')
    <style>
        .badge-jenis-biasa { background-color: #e0f5f3; color: #0f8f84; }
        .badge-jenis-kurang { background-color: #efe9fb; color: #6f42c1; }
        .badge-jenis-lebih { background-color: #fde8f1; color: #c2185b; }
        .badge-jenis-lain { background-color: #eceef1; color: #6f6b7d; }
        .table .dropdown-menu { z-index: 1060; }

        /* Modal Preview (uji coba): tab dokumen di atas, isi = penampil PDF. */
        #modal-preview-dev .modal-dialog { max-width: min(1200px, calc(100vw - 2rem)); }
        #modal-preview-dev .modal-content { height: calc(100vh - 3.5rem); }
        #modal-preview-dev .modal-body { flex: 1 1 auto; min-height: 0; padding: .75rem; }
        #preview-dev-wadah { height: 100%; }
        .preview-dev-st { height: 100%; display: flex; flex-direction: column; border-radius: 10px; overflow: hidden; border: 1px solid #d5dae5; }
        .preview-dev-st .dokumen-preview-pages { flex: 1; overflow: auto; border-radius: 0; }
        .preview-dev-info { display: flex; align-items: center; gap: .4rem; padding: .45rem .85rem; font-size: .8rem; background: #fff8e6; color: #8a6d1d; }
        .preview-dev-kosong { height: 100%; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: .5rem; color: #8a8d93; background: #f1f0f2; border-radius: 10px; }
        .preview-dev-kosong i { font-size: 2rem; }
        .preview-dev-menu { min-width: 260px; }
        .preview-dev-menu-judul { font-size: .72rem; font-weight: 600; text-transform: uppercase; letter-spacing: .5px; color: #8a8d93; }
        .preview-dev-menu-hitung { font-size: .75rem; color: #8a8d93; }
        .preview-dev-menu .form-check { margin: 0; padding: .4rem 1rem .4rem 2.6rem; cursor: pointer; }
        .preview-dev-menu .form-check:hover { background: rgba(37, 99, 235, .06); }
        .preview-dev-menu .form-check-label { cursor: pointer; width: 100%; }
        .preview-dev-menu .preview-dev-semua-baris { font-weight: 600; border-bottom: 1px solid rgba(0, 0, 0, .06); }
        .dark-style .preview-dev-st { border-color: #434968; }
        .dark-style .preview-dev-info { background: #3d3520; color: #e8c872; }
        .dark-style .preview-dev-kosong { background: #1c1f2e; color: #a0a6c8; }
    </style>

    <div class="mb-4">
        <h4 class="fw-bold mb-1">(dev) Semua Perjalanan Dinas</h4>
        <p class="text-muted mb-0">Halaman uji coba khusus administrator, tidak tampil untuk pengguna lain. Saat ini untuk mencoba export dokumen ke Word (.docx) dan Preview dengan penampil PDF (lihat, print, unduh).</p>
    </div>

    <div class="alert alert-warning d-flex gap-2" role="alert">
        <i class="ti ti-flask ti-sm mt-1"></i>
        <div>Fitur di halaman ini masih tahap uji coba. Catat bagian yang perlu diperbaiki.</div>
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
                        <th>Preview</th>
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
                                <button type="button" class="btn btn-sm btn-primary text-nowrap" data-preview-dev="{{ $item->id_perjalanan_dinas }}">
                                    <i class="ti ti-eye ti-xs me-1"></i> Preview
                                </button>
                            </td>
                            <td>
                                <div class="dropdown">
                                    <button type="button" class="btn btn-sm btn-outline-primary dropdown-toggle text-nowrap" data-bs-toggle="dropdown" data-bs-boundary="viewport" aria-expanded="false">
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

    {{-- Modal Preview (uji coba): tab dokumen seperti modal Lihat dokumen, tapi isinya
         ditampilkan lewat penampil PDF (PDF sama persis dengan hasil Export). Surat Tugas
         tetap pratinjau HTML ber-watermark karena memang tidak untuk diunduh. --}}
    <div class="modal fade" id="modal-preview-dev" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header pb-2">
                    <div>
                        <h5 class="modal-title mb-0">Preview Dokumen</h5>
                        <small class="text-muted" id="preview-dev-sub"></small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="px-4 py-2 border-bottom">
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                        <div class="d-flex align-items-center flex-wrap gap-2">
                            {{-- Custom Preview: centang dokumen yang mau ditampilkan sekaligus (gabung
                                 jadi 1 PDF). Print/unduh di toolbar penampil ikut dokumen yang tampil. --}}
                            <div class="dropdown">
                                <button type="button" class="btn btn-sm btn-outline-primary dropdown-toggle" id="preview-dev-custom"
                                    data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">
                                    <i class="ti ti-stack-2 me-1"></i> Custom Preview
                                </button>
                                <div class="dropdown-menu p-0 preview-dev-menu">
                                    <div class="d-flex align-items-center justify-content-between px-3 pt-3 pb-1">
                                        <span class="preview-dev-menu-judul">Dokumen yang ditampilkan</span>
                                        <span class="preview-dev-menu-hitung" id="preview-dev-hitung"></span>
                                    </div>
                                    <div id="preview-dev-pilihan" class="py-1"></div>
                                    <div class="d-flex justify-content-end p-2 border-top">
                                        <button type="button" class="btn btn-sm btn-primary" id="preview-dev-tampilkan">
                                            <i class="ti ti-eye me-1"></i> Tampilkan
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <ul class="nav nav-pills mb-0" id="preview-dev-tabs" role="tablist"></ul>
                        </div>
                        <button type="button" class="btn btn-primary" id="preview-dev-aksi" title="Unduh dokumen sebagai PDF atau Word">
                            <i class="ti ti-file-export me-1"></i> Export
                        </button>
                    </div>
                </div>
                <div class="modal-body">
                    <div id="preview-dev-wadah"></div>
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
            const D = DokumenPerjadin;
            const dataDokumen = @json($dokumenDataById);
            const cssUrl = '{{ asset("assets/css/dokumen-perjadin.css") }}?v={{ filemtime(public_path("assets/css/dokumen-perjadin.css")) }}';
            const exportUrl = '{{ route("dokumen.export-pdf") }}';
            const urlWordTemplate = '{{ route("perjalanan-dinas.word", "__ID__") }}';
            const csrf = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

            const modalEl = document.getElementById('modal-preview-dev');
            const modal = new bootstrap.Modal(modalEl);
            const wadah = document.getElementById('preview-dev-wadah');
            const tabsEl = document.getElementById('preview-dev-tabs');
            const btnCustom = document.getElementById('preview-dev-custom');
            const pilihanEl = document.getElementById('preview-dev-pilihan');
            const hitungEl = document.getElementById('preview-dev-hitung');
            const btnTampilkan = document.getElementById('preview-dev-tampilkan');
            const btnAksi = document.getElementById('preview-dev-aksi');

            let idAktif = null;
            let data = null;
            let docs = {};
            let cachePdf = {};      // kunci dokumen / 'custom:a,b' -> Promise<bytes PDF>
            let penampil = null;
            let tampilKe = 0;       // menandai permintaan tampil terbaru (abaikan hasil yang telat)

            // Ukuran kertas & kelas tambahan per dokumen — sama seperti tabel rekap.
            function ukuranKertas(k) { return (k === 'surat-tugas' || k === 'spd') ? 'f4' : 'a4'; }
            function kelasTambahan(k) { return k === 'rincian' ? 'dokumen-rincian-biaya' : ''; }
            function kosong(k) { return String(docs[k].html || '').indexOf('data-dokumen-kosong') !== -1; }

            function namaFile(label) {
                const no = (data.no_surat_tugas || '').match(/^B-(\d+)/);
                const nomor = no ? no[1] : ((data.no_surat_tugas || '').trim() || 'TanpaNomor');
                const nama = (data.pelaksana && data.pelaksana.nama) || 'TanpaNama';
                return (nomor + '-' + nama + '-' + label).replace(/[\\/:*?"<>|]/g, '-').trim();
            }

            function susunDokumen() {
                docs = { 'surat-tugas': { label: 'Surat Tugas', html: D.renderSuratTugas(data) } };
                if (data.jenis_perjadin !== 'dalam_kota_kurang_8_jam') docs.spd = { label: 'SPD', html: D.renderSpd(data) };
                docs.rincian = { label: 'Rincian Biaya', html: D.renderRincianBiaya(data) };
                docs.pengeluaran = { label: 'Pengeluaran Riil', html: D.renderPengeluaranRiil(data) };
                docs.kuitansi = { label: 'Kuitansi', html: D.renderKuitansi(data) };
                docs.pernyataan = { label: 'Pernyataan', html: D.renderPernyataan(data) };
                docs.laporan = { label: 'Laporan', html: D.renderLaporan(data) };
                docs = D.urutkanTabDokumen(docs);
            }

            function itemPdf(keys) {
                return keys.map(function (k) { return { html: docs[k].html, paperSize: ukuranKertas(k), extraClass: kelasTambahan(k) }; });
            }

            // PDF per tab dibuat sekali lalu disimpan selama modal terbuka.
            function ambilPdf(kunci) {
                if (!cachePdf[kunci]) {
                    const keys = kunci.indexOf('custom:') === 0 ? kunci.slice(7).split(',') : [kunci];
                    cachePdf[kunci] = D.buatPdfGabunganHd(itemPdf(keys), namaFile('Preview'), cssUrl, exportUrl, csrf);
                    cachePdf[kunci].catch(function () { delete cachePdf[kunci]; });
                }
                return cachePdf[kunci];
            }

            function tandaiTab(kunci) {
                tabsEl.querySelectorAll('.nav-link').forEach(function (b) { b.classList.toggle('active', b.dataset.key === kunci); });
                btnCustom.classList.toggle('active', kunci.indexOf('custom:') === 0);
            }

            function tutupPenampil() {
                if (penampil) { penampil.tutup(); penampil = null; }
            }

            async function tampilkan(kunci) {
                const ke = ++tampilKe;
                tandaiTab(kunci);
                tutupPenampil();

                // Surat Tugas: hanya pratinjau (ber-watermark), tidak dibuat PDF.
                if (kunci === 'surat-tugas') {
                    wadah.innerHTML = '<div class="preview-dev-st">'
                        + '<div class="preview-dev-info"><i class="ti ti-info-circle"></i> Surat Tugas hanya pratinjau, tidak bisa dicetak atau diunduh.</div>'
                        + '<div class="dokumen-preview-pages">' + D.renderPaginated(docs[kunci].html, 'dokumen-f4 dokumen-watermark-pratinjau') + '</div></div>';
                    D.applyPageMinHeights(wadah);
                    return;
                }
                const custom = kunci.indexOf('custom:') === 0;
                if (!custom && kosong(kunci)) {
                    wadah.innerHTML = '<div class="preview-dev-kosong"><i class="ti ti-file-off"></i><div>Tidak ada surat pernyataan yang dicentang.</div></div>';
                    return;
                }

                PenampilPdf.tampilMemuat(wadah, 'Menyiapkan PDF...');
                try {
                    const bytes = await ambilPdf(kunci);
                    if (ke !== tampilKe) return;
                    const label = custom
                        ? (kunci.slice(7).split(',').length === D.dokumenUntukCetak(docs, null).length ? 'Dokumen Lengkap' : 'Dokumen Pilihan')
                        : docs[kunci].label;
                    penampil = await PenampilPdf.buka(wadah, bytes, { namaFile: namaFile(label) });
                    if (ke !== tampilKe) tutupPenampil();
                } catch (e) {
                    if (ke !== tampilKe) return;
                    wadah.innerHTML = '<div class="preview-dev-kosong"><i class="ti ti-alert-triangle"></i><div>PDF belum bisa ditampilkan. '
                        + D.esc(pesanUntukPengguna(e, 'Silakan tutup lalu buka lagi; jika masih gagal, hubungi admin.')) + '</div></div>';
                }
            }

            function bukaPreview(id) {
                idAktif = id;
                data = dataDokumen[id];
                if (!data) return;
                cachePdf = {};
                susunDokumen();
                document.getElementById('preview-dev-sub').textContent =
                    ((data.pelaksana && data.pelaksana.nama) || '-') + (data.no_surat_tugas ? ' · ' + data.no_surat_tugas : '');
                tabsEl.innerHTML = Object.keys(docs).map(function (k) {
                    return '<li class="nav-item"><button type="button" class="nav-link" data-key="' + k + '">' + D.esc(docs[k].label) + '</button></li>';
                }).join('');
                isiPilihanCustom();
                modal.show();
                tampilkan('surat-tugas');
            }

            // Daftar centang Custom Preview: semua dokumen yang bisa dibuat PDF (tanpa Surat
            // Tugas & pernyataan kosong), urut sesuai kelengkapan, awalnya tercentang semua.
            function isiPilihanCustom() {
                const keys = D.dokumenUntukCetak(docs, null);
                pilihanEl.innerHTML = '<label class="form-check preview-dev-semua-baris"><input type="checkbox" class="form-check-input" id="preview-dev-cek-semua" checked>'
                    + '<span class="form-check-label">Pilih semua</span></label>'
                    + keys.map(function (k) {
                        return '<label class="form-check"><input type="checkbox" class="form-check-input preview-dev-cek" value="' + k + '" checked>'
                            + '<span class="form-check-label">' + D.esc(docs[k].label) + '</span></label>';
                    }).join('');
                sinkronPilihan();
            }

            function dipilihCustom() {
                return Array.from(pilihanEl.querySelectorAll('.preview-dev-cek:checked')).map(function (c) { return c.value; });
            }

            function sinkronPilihan() {
                const semua = pilihanEl.querySelectorAll('.preview-dev-cek');
                const jumlah = dipilihCustom().length;
                const cekSemua = document.getElementById('preview-dev-cek-semua');
                cekSemua.checked = jumlah === semua.length;
                cekSemua.indeterminate = jumlah > 0 && jumlah < semua.length;
                hitungEl.textContent = jumlah + ' dari ' + semua.length;
                btnTampilkan.disabled = jumlah === 0;
            }

            pilihanEl.addEventListener('change', function (e) {
                if (e.target.id === 'preview-dev-cek-semua') {
                    pilihanEl.querySelectorAll('.preview-dev-cek').forEach(function (c) { c.checked = e.target.checked; });
                }
                sinkronPilihan();
            });

            btnTampilkan.addEventListener('click', function () {
                const keys = dipilihCustom();
                if (!keys.length) return;
                bootstrap.Dropdown.getOrCreateInstance(btnCustom).hide();
                tampilkan('custom:' + keys.join(','));
            });

            document.querySelectorAll('[data-preview-dev]').forEach(function (btn) {
                btn.addEventListener('click', function () { bukaPreview(btn.dataset.previewDev); });
            });
            tabsEl.addEventListener('click', function (e) {
                const btn = e.target.closest('.nav-link');
                if (btn) tampilkan(btn.dataset.key);
            });

            // Export: sama seperti Export di menu utama (PDF/Word, terpisah atau gabung).
            btnAksi.addEventListener('click', async function () {
                const pilihan = await D.pilihDokumenExport(docs, { word: { bisa: true, catatan: '' } });
                if (!pilihan) return;
                const labelAsli = btnAksi.innerHTML;
                btnAksi.disabled = true;
                btnAksi.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Mengekspor...';
                try {
                    if (pilihan.format === 'word') {
                        const urlWord = urlWordTemplate.replace('__ID__', idAktif);
                        if (pilihan.gabung) {
                            await D.exportWord(urlWord, pilihan.keys, namaFile('Dokumen Lengkap'));
                        } else {
                            for (const k of pilihan.keys) await D.exportWord(urlWord, [k], namaFile(docs[k].label));
                        }
                    } else if (pilihan.gabung) {
                        await D.exportGabunganPdfHd(itemPdf(pilihan.keys), namaFile('Dokumen Lengkap'), cssUrl, exportUrl, csrf);
                    } else {
                        for (const k of pilihan.keys) {
                            await D.exportAsPdfHd(docs[k].html, namaFile(docs[k].label), cssUrl, ukuranKertas(k), kelasTambahan(k), exportUrl, csrf);
                        }
                    }
                } catch (e) {
                    swalError(pesanUntukPengguna(e, 'Silakan coba lagi; jika masih gagal, hubungi admin.'), 'Export ' + (pilihan.format === 'word' ? 'Word' : 'PDF') + ' gagal');
                } finally {
                    btnAksi.disabled = false;
                    btnAksi.innerHTML = labelAsli;
                }
            });

            modalEl.addEventListener('hidden.bs.modal', function () {
                tampilKe++;
                tutupPenampil();
                wadah.innerHTML = '';
                cachePdf = {};
            });
        });
    </script>
@endpush
