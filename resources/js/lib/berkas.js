// PB-28 · Aturan unggah di sisi browser — SAMA dengan App\Support\Berkas::ATURAN di server.
// Pemeriksaan ini hanya agar pengguna langsung tahu kesalahannya sebelum mengirim;
// server tetap memvalidasi ulang (pemeriksaan di browser bisa dilewati).
export const ATURAN_BERKAS = {
    foto: { ekstensi: ['jpg', 'jpeg', 'png'], maksMb: 2, accept: '.jpg,.jpeg,.png,image/jpeg,image/png', label: 'JPG/PNG' },
    dokumentasi: { ekstensi: ['jpg', 'jpeg', 'png'], maksMb: 5, accept: '.jpg,.jpeg,.png,image/jpeg,image/png', label: 'JPG/PNG' },
    dokumen: { ekstensi: ['pdf'], maksMb: 5, accept: '.pdf,application/pdf', label: 'PDF' },
    bukti: { ekstensi: ['jpg', 'jpeg', 'png', 'pdf'], maksMb: 5, accept: '.jpg,.jpeg,.png,.pdf', label: 'JPG/PNG/PDF' },
};

export function ukuranFile(byte) {
    if (byte >= 1024 * 1024) return `${(byte / 1024 / 1024).toFixed(1).replace('.', ',')} MB`;
    return `${Math.max(1, Math.round(byte / 1024))} KB`;
}

/** Mengembalikan pesan kesalahan (string) atau null bila file boleh diunggah. */
export function periksaBerkas(file, jenis) {
    const a = ATURAN_BERKAS[jenis];
    if (!file || !a) return null;
    const ext = (file.name.split('.').pop() || '').toLowerCase();
    if (!a.ekstensi.includes(ext)) {
        return `"${file.name}" ditolak: format .${ext || '?'} tidak diizinkan. Gunakan ${a.label}.`;
    }
    // bukti berupa foto tetap dibatasi 2 MB (sama dengan server)
    const maks = jenis === 'bukti' && ext !== 'pdf' ? 2 : a.maksMb;
    if (file.size > maks * 1024 * 1024) {
        return `"${file.name}" ditolak: ukurannya ${ukuranFile(file.size)}, melebihi batas ${maks} MB.`;
    }
    return null;
}
