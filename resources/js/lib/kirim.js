// PB-32 · Permintaan AJAX ke Laravel tanpa axios (Inertia v3 tidak menyertakan axios).
// Token CSRF diambil dari cookie XSRF-TOKEN yang dibuat Laravel dan dikirim sebagai header X-XSRF-TOKEN.
export function tokenCsrf() {
    const m = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
    return m ? decodeURIComponent(m[1]) : '';
}

function kepala(xhr) {
    xhr.setRequestHeader('X-XSRF-TOKEN', tokenCsrf());
    xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
    xhr.setRequestHeader('Accept', 'application/json');
}

/**
 * Kirim data (FormData atau objek JSON) dengan XMLHttpRequest agar progres unggah bisa dipantau.
 * Selalu resolve: { ok, status, data } — tidak pernah reject, supaya satu file gagal tidak menghentikan yang lain.
 */
export function kirim(url, isi, { onProgres } = {}) {
    return new Promise((selesai) => {
        const xhr = new XMLHttpRequest();
        xhr.open('POST', url);
        kepala(xhr);
        if (onProgres) {
            xhr.upload.onprogress = (e) => e.lengthComputable && onProgres(Math.round((e.loaded / e.total) * 100));
        }
        xhr.onload = () => {
            let data = null;
            try { data = JSON.parse(xhr.responseText); } catch { /* bukan JSON */ }
            selesai({ ok: xhr.status >= 200 && xhr.status < 300, status: xhr.status, data });
        };
        xhr.onerror = () => selesai({ ok: false, status: 0, data: { pesan: 'Koneksi terputus saat mengunggah.' } });
        xhr.ontimeout = () => selesai({ ok: false, status: 0, data: { pesan: 'Waktu unggah habis.' } });
        if (isi instanceof FormData) {
            xhr.send(isi);
        } else {
            xhr.setRequestHeader('Content-Type', 'application/json');
            xhr.send(JSON.stringify(isi ?? {}));
        }
    });
}

/** Pesan error yang ramah dari respons Laravel (422 validasi, 403, 413, 419, 500, ...). */
export function pesanGagal(r) {
    if (r.data?.pesan) return r.data.pesan;
    if (r.data?.errors) return Object.values(r.data.errors).flat()[0];
    return ({
        0: 'Koneksi terputus.',
        403: 'Anda tidak punya akses.',
        409: 'File ini sudah diproses.',
        413: 'File terlalu besar untuk server (cek post_max_size di php.ini).',
        419: 'Sesi kedaluwarsa. Muat ulang halaman lalu coba lagi.',
    })[r.status] ?? r.data?.message ?? `Gagal (kode ${r.status}).`;
}
