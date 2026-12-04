// Kaki daftar + tombol halaman bernomor (Figma: div.table-foot > span.pager).
// paginasi = { total, halaman, terakhir, dari, sampai } (bentuk sama dengan admin Mahasiswa).
// keHalaman(n) dipanggil saat tombol ditekan (mis. router.get dengan ?halaman=n).
export default function Pager({ paginasi, satuan = 'data', keHalaman }) {
    const { total = 0, halaman = 1, terakhir = 1, dari = 0, sampai = 0 } = paginasi ?? {};
    const nomor = Array.from({ length: terakhir }, (_, i) => i + 1);
    return (
        <div className="table-foot pager-foot">
            <span>{total > 0 ? `Menampilkan ${dari}–${sampai} dari ${total} ${satuan}` : `0 ${satuan}`}</span>
            {terakhir > 1 && (
                <nav className="pager" aria-label="Navigasi halaman">
                    <button className="pager-btn" type="button" disabled={halaman <= 1} aria-label="Halaman sebelumnya" onClick={() => keHalaman(halaman - 1)}>‹</button>
                    {nomor.map((n) => (
                        <button key={n} className="pager-btn" type="button" aria-current={n === halaman ? 'page' : undefined} onClick={() => keHalaman(n)}>{n}</button>
                    ))}
                    <button className="pager-btn" type="button" disabled={halaman >= terakhir} aria-label="Halaman berikutnya" onClick={() => keHalaman(halaman + 1)}>›</button>
                </nav>
            )}
        </div>
    );
}
