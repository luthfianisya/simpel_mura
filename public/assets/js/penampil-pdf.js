/*
 * Penampil PDF (uji coba di menu "(dev) Semua Perjalanan Dinas").
 *
 * Menampilkan PDF di dalam halaman dengan toolbar sendiri: thumbnail, navigasi halaman,
 * zoom, putar, cari teks, print, unduh, dan layar penuh. Halaman digambar oleh PDF.js
 * (dimuat dari CDN saat pertama dibutuhkan). PDF-nya dibuat di tempat lain — mis. lewat
 * DokumenPerjadin.buatPdfGabunganHd, sama persis dengan hasil Export.
 *
 * Pakai:
 *   const penampil = await PenampilPdf.buka(elemenWadah, bytesPdf, { namaFile: 'Kuitansi' });
 *   penampil.tutup();
 */
(function (window) {
    'use strict';

    const PDFJS_VERSI = '3.11.174';
    const PDFJS_URL = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/' + PDFJS_VERSI + '/pdf.min.js';
    const PDFJS_WORKER = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/' + PDFJS_VERSI + '/pdf.worker.min.js';
    const ZOOM_MIN = 0.25;
    const ZOOM_MAKS = 4;

    let janjiPdfJs = null;
    function muatPdfJs() {
        if (window.pdfjsLib) return Promise.resolve(window.pdfjsLib);
        if (!janjiPdfJs) {
            janjiPdfJs = new Promise(function (resolve, reject) {
                const skrip = document.createElement('script');
                skrip.src = PDFJS_URL;
                skrip.onload = function () {
                    window.pdfjsLib.GlobalWorkerOptions.workerSrc = PDFJS_WORKER;
                    resolve(window.pdfjsLib);
                };
                skrip.onerror = function () {
                    janjiPdfJs = null;
                    const e = new Error('Penampil PDF tidak dapat dimuat. Periksa koneksi internet Anda, lalu coba lagi.');
                    e.pengguna = true;
                    reject(e);
                };
                document.head.appendChild(skrip);
            });
        }
        return janjiPdfJs;
    }

    let gayaTerpasang = false;
    function pasangGaya() {
        if (gayaTerpasang) return;
        gayaTerpasang = true;
        const css = ''
            + '.ppdf{display:flex;flex-direction:column;height:100%;min-height:420px;background:#e6e9f0;border-radius:10px;overflow:hidden;border:1px solid #d5dae5;}'
            + '.ppdf:fullscreen{border-radius:0;}'
            + '.ppdf-bar{display:flex;align-items:center;gap:4px;padding:6px 10px;background:#1e293b;color:#e2e8f0;flex-wrap:wrap;}'
            + '.ppdf-grup{display:flex;align-items:center;gap:2px;}'
            + '.ppdf-tengah{margin:0 auto;}'
            + '.ppdf-sekat{width:1px;height:18px;background:#475569;margin:0 6px;}'
            + '.ppdf-btn{border:0;background:transparent;color:#e2e8f0;width:30px;height:30px;border-radius:6px;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;font-size:1.05rem;}'
            + '.ppdf-btn:hover:not(:disabled){background:#334155;}'
            + '.ppdf-btn.aktif{background:#334155;color:#93c5fd;}'
            + '.ppdf-btn:disabled{opacity:.4;cursor:default;}'
            + '.ppdf-hal{width:42px;height:26px;border:1px solid #475569;background:#0f172a;color:#e2e8f0;border-radius:5px;text-align:center;font-size:.8rem;}'
            + '.ppdf-teks{font-size:.8rem;color:#cbd5e1;min-width:42px;text-align:center;}'
            + '.ppdf-cari{display:none;align-items:center;gap:4px;padding:6px 10px;background:#273449;}'
            + '.ppdf-cari.buka{display:flex;}'
            + '.ppdf-cari input{flex:1;max-width:280px;height:28px;border:1px solid #475569;background:#0f172a;color:#e2e8f0;border-radius:5px;padding:0 8px;font-size:.85rem;}'
            + '.ppdf-cari span{font-size:.78rem;color:#cbd5e1;}'
            + '.ppdf-isi{flex:1;display:flex;min-height:0;}'
            + '.ppdf-samping{width:150px;flex:0 0 auto;overflow:auto;background:#d9dee8;border-right:1px solid #c7cedb;padding:10px 0;display:none;}'
            + '.ppdf-samping.buka{display:block;}'
            + '.ppdf-gambar{display:block;margin:0 auto 4px;cursor:pointer;border:2px solid transparent;border-radius:3px;background:#fff;box-shadow:0 1px 3px rgba(0,0,0,.15);}'
            + '.ppdf-gambar.aktif{border-color:#2563eb;}'
            + '.ppdf-nomor{text-align:center;font-size:.72rem;color:#475569;margin-bottom:10px;}'
            + '.ppdf-gulir{flex:1;overflow:auto;padding:20px 12px;}'
            + '.ppdf-lembar{position:relative;margin:0 auto 16px;background:#fff;box-shadow:0 2px 8px rgba(15,23,42,.18);}'
            + '.ppdf-lembar canvas{display:block;width:100%;height:100%;}'
            + '.ppdf-lembar.cocok{outline:3px solid #f59e0b;outline-offset:2px;}'
            + '.ppdf-muat{flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:10px;color:#475569;font-size:.9rem;}'
            + '.dark-style .ppdf{background:#1c1f2e;border-color:#434968;}'
            + '.dark-style .ppdf-samping{background:#25293c;border-color:#434968;}'
            + '.dark-style .ppdf-nomor,.dark-style .ppdf-muat{color:#a0a6c8;}'
            + '@media (max-width:576px){.ppdf-samping{display:none!important;}.ppdf-tengah{margin:0;}}';
        const el = document.createElement('style');
        el.textContent = css;
        document.head.appendChild(el);
    }

    function ikon(nama) {
        return '<i class="ti ti-' + nama + '"></i>';
    }

    // Tampilan "sedang menyiapkan" sebelum PDF siap (dipanggil oleh halaman pemakai).
    function tampilMemuat(wadah, pesan) {
        pasangGaya();
        wadah.innerHTML = '<div class="ppdf"><div class="ppdf-muat"><span class="spinner-border text-primary"></span>'
            + '<div>' + (pesan || 'Menyiapkan PDF...') + '</div></div></div>';
    }

    async function buka(wadah, bytes, opsi) {
        opsi = opsi || {};
        pasangGaya();
        const pdfjsLib = await muatPdfJs();
        const data = bytes instanceof Blob ? new Uint8Array(await bytes.arrayBuffer()) : new Uint8Array(bytes);
        const blob = new Blob([data], { type: 'application/pdf' });
        const dokumen = await pdfjsLib.getDocument({ data: data.slice() }).promise;
        const jumlah = dokumen.numPages;

        wadah.innerHTML = ''
            + '<div class="ppdf" tabindex="-1">'
            + '<div class="ppdf-bar">'
            + '  <div class="ppdf-grup">'
            + '    <button type="button" class="ppdf-btn" data-aksi="samping" title="Thumbnail halaman">' + ikon('layout-sidebar') + '</button>'
            + '    <span class="ppdf-sekat"></span>'
            + '    <button type="button" class="ppdf-btn" data-aksi="sebelum" title="Halaman sebelumnya">' + ikon('chevron-left') + '</button>'
            + '    <input type="text" class="ppdf-hal" inputmode="numeric" aria-label="Nomor halaman" value="1">'
            + '    <span class="ppdf-teks">/ ' + jumlah + '</span>'
            + '    <button type="button" class="ppdf-btn" data-aksi="sesudah" title="Halaman berikutnya">' + ikon('chevron-right') + '</button>'
            + '  </div>'
            + '  <div class="ppdf-grup ppdf-tengah">'
            + '    <button type="button" class="ppdf-btn" data-aksi="perkecil" title="Perkecil">' + ikon('zoom-out') + '</button>'
            + '    <button type="button" class="ppdf-btn ppdf-teks" data-aksi="pas" title="Pas lebar layar" style="width:auto;padding:0 6px;"><span class="ppdf-zoom">100%</span></button>'
            + '    <button type="button" class="ppdf-btn" data-aksi="perbesar" title="Perbesar">' + ikon('zoom-in') + '</button>'
            + '    <span class="ppdf-sekat"></span>'
            + '    <button type="button" class="ppdf-btn" data-aksi="putar" title="Putar">' + ikon('rotate-clockwise') + '</button>'
            + '    <button type="button" class="ppdf-btn" data-aksi="cari" title="Cari teks">' + ikon('search') + '</button>'
            + '  </div>'
            + '  <div class="ppdf-grup">'
            + '    <button type="button" class="ppdf-btn" data-aksi="print" title="Print">' + ikon('printer') + '</button>'
            + '    <button type="button" class="ppdf-btn" data-aksi="unduh" title="Unduh PDF">' + ikon('download') + '</button>'
            + '    <button type="button" class="ppdf-btn" data-aksi="penuh" title="Layar penuh">' + ikon('maximize') + '</button>'
            + '  </div>'
            + '</div>'
            + '<div class="ppdf-cari"><input type="search" placeholder="Cari di dokumen..." aria-label="Cari di dokumen">'
            + '  <button type="button" class="ppdf-btn" data-aksi="cari-sebelum" title="Hasil sebelumnya">' + ikon('chevron-up') + '</button>'
            + '  <button type="button" class="ppdf-btn" data-aksi="cari-sesudah" title="Hasil berikutnya">' + ikon('chevron-down') + '</button>'
            + '  <span class="ppdf-hasil"></span></div>'
            + '<div class="ppdf-isi"><div class="ppdf-samping"></div><div class="ppdf-gulir"></div></div>'
            + '</div>';

        const akar = wadah.querySelector('.ppdf');
        const gulir = akar.querySelector('.ppdf-gulir');
        const samping = akar.querySelector('.ppdf-samping');
        const inputHal = akar.querySelector('.ppdf-hal');
        const labelZoom = akar.querySelector('.ppdf-zoom');
        const barCari = akar.querySelector('.ppdf-cari');
        const inputCari = barCari.querySelector('input');
        const labelHasil = barCari.querySelector('.ppdf-hasil');
        const tombol = function (aksi) { return akar.querySelector('[data-aksi="' + aksi + '"]'); };

        let zoom = 1;
        let gulirAwal = null;
        let putaran = 0;
        let halamanAktif = 1;
        let tugasGambar = 0;
        const lembar = [];
        const halamanPdf = [];
        for (let i = 1; i <= jumlah; i++) halamanPdf.push(await dokumen.getPage(i));

        function ukuranDasar(hal) {
            return hal.getViewport({ scale: 1, rotation: (hal.rotate + putaran) % 360 });
        }

        // Zoom awal: pas lebar area baca, maks 100% (halaman tampil utuh, tidak kebesaran).
        function zoomPasLebar() {
            const lebar = gulir.clientWidth - 40;
            const dasar = ukuranDasar(halamanPdf[0]);
            return Math.max(ZOOM_MIN, Math.min(1, lebar / dasar.width));
        }

        // Gambar ulang semua halaman (dipanggil saat zoom/putar berubah). Kanvas digambar
        // dengan resolusi layar (devicePixelRatio) supaya teks tetap tajam.
        async function gambarSemua() {
            const tugas = ++tugasGambar;
            const rasioLayar = window.devicePixelRatio || 1;
            const posisi = gulir.scrollHeight ? gulir.scrollTop / gulir.scrollHeight : 0;
            gulir.innerHTML = '';
            lembar.length = 0;
            halamanPdf.forEach(function (hal, i) {
                const vp = hal.getViewport({ scale: zoom, rotation: (hal.rotate + putaran) % 360 });
                const div = document.createElement('div');
                div.className = 'ppdf-lembar';
                div.style.width = Math.floor(vp.width) + 'px';
                div.style.height = Math.floor(vp.height) + 'px';
                div.dataset.hal = i + 1;
                gulir.appendChild(div);
                lembar.push(div);
            });
            if (gulirAwal !== null) { gulir.scrollTop = gulirAwal; gulirAwal = null; }
            else gulir.scrollTop = posisi * gulir.scrollHeight;
            labelZoom.textContent = Math.round(zoom * 100) + '%';
            for (let i = 0; i < halamanPdf.length; i++) {
                if (tugas !== tugasGambar) return;
                const hal = halamanPdf[i];
                const vp = hal.getViewport({ scale: zoom * rasioLayar, rotation: (hal.rotate + putaran) % 360 });
                const kanvas = document.createElement('canvas');
                kanvas.width = Math.floor(vp.width);
                kanvas.height = Math.floor(vp.height);
                await hal.render({ canvasContext: kanvas.getContext('2d'), viewport: vp }).promise;
                if (tugas !== tugasGambar) return;
                lembar[i].appendChild(kanvas);
            }
        }

        let thumbnailSiap = false;
        async function gambarThumbnail() {
            if (thumbnailSiap) return;
            thumbnailSiap = true;
            for (let i = 0; i < halamanPdf.length; i++) {
                const hal = halamanPdf[i];
                const dasar = hal.getViewport({ scale: 1 });
                const vp = hal.getViewport({ scale: (110 / dasar.width) * (window.devicePixelRatio || 1) });
                const kanvas = document.createElement('canvas');
                kanvas.width = Math.floor(vp.width);
                kanvas.height = Math.floor(vp.height);
                kanvas.style.width = '110px';
                kanvas.className = 'ppdf-gambar' + (i + 1 === halamanAktif ? ' aktif' : '');
                kanvas.dataset.hal = i + 1;
                kanvas.addEventListener('click', function () { keHalaman(i + 1); });
                const nomor = document.createElement('div');
                nomor.className = 'ppdf-nomor';
                nomor.textContent = i + 1;
                samping.appendChild(kanvas);
                samping.appendChild(nomor);
                await hal.render({ canvasContext: kanvas.getContext('2d'), viewport: vp }).promise;
            }
        }

        function tandaiHalaman(n) {
            halamanAktif = n;
            inputHal.value = n;
            tombol('sebelum').disabled = n <= 1;
            tombol('sesudah').disabled = n >= jumlah;
            samping.querySelectorAll('.ppdf-gambar').forEach(function (k) {
                k.classList.toggle('aktif', Number(k.dataset.hal) === n);
            });
        }

        function keHalaman(n) {
            n = Math.max(1, Math.min(jumlah, n));
            const el = lembar[n - 1];
            if (el) gulir.scrollTop = el.offsetTop - gulir.offsetTop - 12;
            tandaiHalaman(n);
        }

        // Halaman aktif = halaman yang paling banyak terlihat di area baca.
        gulir.addEventListener('scroll', function () {
            const tengah = gulir.scrollTop + gulir.clientHeight / 3;
            let n = 1;
            lembar.forEach(function (el, i) {
                if (el.offsetTop - gulir.offsetTop <= tengah) n = i + 1;
            });
            if (n !== halamanAktif) tandaiHalaman(n);
        });

        function aturZoom(nilai) {
            zoom = Math.max(ZOOM_MIN, Math.min(ZOOM_MAKS, nilai));
            gambarSemua();
        }

        inputHal.addEventListener('change', function () {
            const n = parseInt(inputHal.value, 10);
            if (isNaN(n)) inputHal.value = halamanAktif; else keHalaman(n);
        });

        // ----- Cari teks: lompat ke halaman yang memuat kata yang dicari. -----
        let teksHalaman = null;
        let hasilCari = [];
        let posisiCari = -1;
        async function siapkanTeks() {
            if (teksHalaman) return teksHalaman;
            teksHalaman = [];
            for (const hal of halamanPdf) {
                const isi = await hal.getTextContent();
                teksHalaman.push(isi.items.map(function (it) { return it.str; }).join(' ').toLowerCase());
            }
            return teksHalaman;
        }
        async function cari(arah) {
            const kata = inputCari.value.trim().toLowerCase();
            lembar.forEach(function (el) { el.classList.remove('cocok'); });
            if (!kata) { labelHasil.textContent = ''; hasilCari = []; return; }
            const teks = await siapkanTeks();
            hasilCari = teks.map(function (t, i) { return t.indexOf(kata) !== -1 ? i + 1 : 0; }).filter(Boolean);
            if (!hasilCari.length) { labelHasil.textContent = 'Tidak ditemukan'; return; }
            posisiCari = (posisiCari + arah + hasilCari.length) % hasilCari.length;
            const n = hasilCari[posisiCari];
            labelHasil.textContent = 'Halaman ' + n + ' (' + (posisiCari + 1) + ' dari ' + hasilCari.length + ' halaman)';
            keHalaman(n);
            lembar[n - 1].classList.add('cocok');
        }
        inputCari.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') { e.preventDefault(); cari(e.shiftKey ? -1 : 1); }
        });
        inputCari.addEventListener('input', function () { posisiCari = -1; });

        function print() { cetak(blob); }

        function unduh() {
            const a = document.createElement('a');
            a.href = URL.createObjectURL(blob);
            a.download = (opsi.namaFile || 'dokumen') + '.pdf';
            document.body.appendChild(a);
            a.click();
            setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 1000);
        }

        function layarPenuh() {
            if (document.fullscreenElement) document.exitFullscreen();
            else if (akar.requestFullscreen) akar.requestFullscreen();
        }
        document.addEventListener('fullscreenchange', function () {
            tombol('penuh').innerHTML = ikon(document.fullscreenElement === akar ? 'minimize' : 'maximize');
            setTimeout(function () { aturZoom(zoomPasLebar()); }, 100);
        });

        akar.querySelector('.ppdf-bar').addEventListener('click', function (e) {
            const btn = e.target.closest('[data-aksi]');
            if (!btn || btn.disabled) return;
            const aksi = btn.dataset.aksi;
            if (aksi === 'samping') {
                const buka = samping.classList.toggle('buka');
                btn.classList.toggle('aktif', buka);
                if (buka) gambarThumbnail();
            } else if (aksi === 'sebelum') keHalaman(halamanAktif - 1);
            else if (aksi === 'sesudah') keHalaman(halamanAktif + 1);
            else if (aksi === 'perkecil') aturZoom(Math.round((zoom - 0.1) * 10) / 10);
            else if (aksi === 'perbesar') aturZoom(Math.round((zoom + 0.1) * 10) / 10);
            else if (aksi === 'pas') aturZoom(zoomPasLebar());
            else if (aksi === 'putar') { putaran = (putaran + 90) % 360; gambarSemua(); }
            else if (aksi === 'cari') {
                const buka = barCari.classList.toggle('buka');
                btn.classList.toggle('aktif', buka);
                if (buka) inputCari.focus();
            } else if (aksi === 'print') print();
            else if (aksi === 'unduh') unduh();
            else if (aksi === 'penuh') layarPenuh();
        });
        barCari.addEventListener('click', function (e) {
            const btn = e.target.closest('[data-aksi]');
            if (!btn) return;
            cari(btn.dataset.aksi === 'cari-sebelum' ? -1 : 1);
        });

        // opsi.zoom / opsi.gulir: pertahankan zoom & posisi gulir dari tampilan sebelumnya
        // (mis. saat PDF diperbarui karena isian berubah), bukan kembali ke awal.
        zoom = opsi.zoom ? Math.max(ZOOM_MIN, Math.min(ZOOM_MAKS, opsi.zoom)) : zoomPasLebar();
        gulirAwal = typeof opsi.gulir === 'number' ? opsi.gulir : null;
        tandaiHalaman(1);
        await gambarSemua();

        return {
            jumlahHalaman: jumlah,
            print: print,
            zoom: function () { return zoom; },
            gulir: function () { return gulir.scrollTop; },
            tutup: function () {
                tugasGambar++;
                dokumen.destroy();
                wadah.innerHTML = '';
            },
        };
    }

    // Print PDF (bytes/Blob) lewat iframe tersembunyi — dialog print bawaan browser. Kalau
    // browser menolak print dari iframe, PDF dibuka di tab baru untuk dicetak dari sana.
    let urlCetakTerakhir = null;
    function cetak(bytes) {
        const blob = bytes instanceof Blob ? bytes : new Blob([bytes], { type: 'application/pdf' });
        if (urlCetakTerakhir) URL.revokeObjectURL(urlCetakTerakhir);
        const url = urlCetakTerakhir = URL.createObjectURL(blob);
        const lama = document.getElementById('ppdf-frame-cetak');
        if (lama) lama.remove();
        const frame = document.createElement('iframe');
        frame.id = 'ppdf-frame-cetak';
        frame.style.cssText = 'position:fixed;right:0;bottom:0;width:1px;height:1px;border:0;opacity:0;pointer-events:none;';
        frame.onload = function () {
            setTimeout(function () {
                try {
                    frame.contentWindow.focus();
                    frame.contentWindow.print();
                } catch (e) {
                    window.open(url, '_blank');
                }
            }, 300);
        };
        frame.src = url;
        document.body.appendChild(frame);
    }

    window.PenampilPdf = { buka: buka, tampilMemuat: tampilMemuat, cetak: cetak };
})(window);
