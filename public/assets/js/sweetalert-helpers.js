'use strict';

/**
 * Konfirmasi berbasis SweetAlert2 untuk <form onsubmit="return confirmSubmit(this, '...')">.
 * form.submit() tidak memicu event 'submit' lagi, jadi aman dari infinite loop.
 */
function confirmSubmit(form, message, options) {
    options = options || {};
    Swal.fire({
        title: message,
        icon: options.icon || 'warning',
        showCancelButton: true,
        confirmButtonText: options.confirmButtonText || 'Ya',
        cancelButtonText: 'Batal',
        confirmButtonColor: options.confirmButtonColor || '#dc3545',
        reverseButtons: true,
    }).then(function (result) {
        if (result.isConfirmed) {
            form.submit();
        }
    });
    return false;
}

/** Pengganti confirm() biasa, dipakai di kode async (mengembalikan Promise<boolean>). */
function swalConfirm(message, options) {
    options = options || {};
    return Swal.fire({
        title: message,
        icon: options.icon || 'warning',
        showCancelButton: true,
        confirmButtonText: options.confirmButtonText || 'Ya',
        cancelButtonText: 'Batal',
        confirmButtonColor: options.confirmButtonColor || '#dc3545',
        reverseButtons: true,
    }).then(function (result) {
        return result.isConfirmed;
    });
}

/**
 * Notifikasi gagal (toastr, kanan atas). judul = apa yang gagal (singkat), pesan = kenapa +
 * solusinya. Tampil lebih lama dari notifikasi sukses supaya sempat dibaca.
 */
function swalError(pesan, judul) {
    return swalToast(pesan, 'error', 7000, judul);
}

/** Notifikasi peringatan (toastr kuning). */
function swalWarning(pesan, judul) {
    return swalToast(pesan, 'warning', 7000, judul);
}

/**
 * Notifikasi kecil di kanan atas yang hilang sendiri (toastr bawaan tema, tampilannya
 * dirapikan di assets/css/notifikasi.css). icon: success | error | warning | info. judul
 * opsional (default: Berhasil / Gagal / Perhatian / Info). Kalau toastr belum termuat,
 * jatuh ke toast SweetAlert.
 */
function swalToast(title, icon, timer, judul) {
    if (window.toastr) {
        const jenis = { success: 'success', error: 'error', warning: 'warning', info: 'info' }[icon] || 'success';
        judul = judul || { success: 'Berhasil', error: 'Gagal', warning: 'Perhatian', info: 'Info' }[jenis];
        return toastr[jenis](title, judul, {
            closeButton: true,
            progressBar: false,
            newestOnTop: true,
            preventDuplicates: true,
            positionClass: 'toast-top-right',
            timeOut: timer || 3000,
            extendedTimeOut: 2000,
            showMethod: 'fadeIn',
            hideMethod: 'fadeOut',
            toastClass: 'toast notifikasi-simpel',
        });
    }
    return Swal.fire({
        toast: true,
        position: 'top-end',
        icon: icon || 'success',
        title: judul ? judul + ': ' + title : title,
        showConfirmButton: false,
        timer: timer || 2500,
        timerProgressBar: false,
    });
}

/*
 * Pesan error yang dimengerti user. Error teknis (status HTTP, "Failed to fetch", pesan
 * bawaan Laravel berbahasa Inggris) diterjemahkan jadi kalimat sederhana + solusinya.
 *   - errorDariRespons(res)          → Error berisi pesan ramah dari Response fetch yang gagal
 *   - pesanUntukPengguna(e, cadangan) → teks untuk ditampilkan dari error apa pun
 */
const PESAN_KONEKSI_PUTUS = 'Tidak dapat terhubung ke server. Periksa koneksi internet Anda, lalu coba lagi.';
const PESAN_STATUS_HTTP = {
    401: 'Sesi login Anda sudah berakhir. Silakan muat ulang halaman lalu masuk kembali.',
    403: 'Anda tidak memiliki izin untuk melakukan tindakan ini.',
    404: 'Data tidak ditemukan, mungkin sudah dihapus. Silakan muat ulang halaman.',
    413: 'Ukuran data terlalu besar untuk dikirim. Kurangi jumlah atau ukuran foto, lalu coba lagi.',
    419: 'Sesi halaman sudah berakhir karena terlalu lama dibiarkan. Silakan muat ulang halaman (F5), lalu ulangi.',
    429: 'Terlalu banyak permintaan dalam waktu singkat. Tunggu sebentar lalu coba lagi.',
    503: 'SIMPEL sedang dalam pemeliharaan. Silakan coba lagi dalam beberapa menit.',
};
const PESAN_SERVER_GANGGUAN = 'Terjadi gangguan di server. Silakan coba lagi; jika masih gagal, hubungi admin.';
// Pesan bawaan Laravel/server berbahasa Inggris — tidak ditampilkan apa adanya.
const PESAN_BAWAAN_INGGRIS = /^(server error|csrf token mismatch|unauthenticated|this action is unauthorized|not found|forbidden|too many attempts|service unavailable|the given data was invalid|the post data is too large)/i;

async function errorDariRespons(res) {
    let data = {};
    try { data = await res.clone().json(); } catch (e) { /* bukan JSON */ }
    let pesan = '';
    if (res.status === 422 && data.errors) {
        pesan = Object.values(data.errors).flat()[0] || '';
    }
    if (!pesan && [401, 413, 419, 429, 503].indexOf(res.status) === -1 && res.status < 500
        && data.message && !PESAN_BAWAAN_INGGRIS.test(data.message)) {
        pesan = data.message;
    }
    if (!pesan) {
        pesan = PESAN_STATUS_HTTP[res.status]
            || (res.status >= 500 ? PESAN_SERVER_GANGGUAN : 'Permintaan tidak dapat diproses. Silakan muat ulang halaman lalu coba lagi.');
    }
    const err = new Error(pesan);
    err.pengguna = true;
    err.status = res.status;
    return err;
}

function pesanUntukPengguna(e, cadangan) {
    if (e && e.pengguna) return e.message;
    if (navigator.onLine === false
        || (e && e.name === 'TypeError' && /fetch|network|load failed/i.test(e.message || ''))) {
        return PESAN_KONEKSI_PUTUS;
    }
    return cadangan || 'Terjadi kesalahan. Silakan muat ulang halaman lalu coba lagi.';
}

/** Pengganti alert() untuk pesan sukses. */
function swalSuccess(message) {
    return Swal.fire({
        title: 'Berhasil',
        text: message,
        icon: 'success',
        confirmButtonText: 'OK',
    });
}
