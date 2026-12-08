// PB-30 · Navigasi halaman untuk data paginasi Laravel (->paginate()).
// <Paginasi halaman={berita} label="Halaman berita" />
import { Link } from '@inertiajs/react';

export default function Paginasi({ halaman, label = 'Navigasi halaman' }) {
    if (!halaman || halaman.last_page <= 1) return null;
    // links[0] = sebelumnya, links[akhir] = berikutnya; di tengah = nomor halaman / "..."
    const nomor = (halaman.links ?? []).slice(1, -1);
    return (
        <nav className="paginasi" aria-label={label}>
            {halaman.prev_page_url
                ? <Link className="chip" href={halaman.prev_page_url} preserveScroll={false} rel="prev">‹ Sebelumnya</Link>
                : <span className="chip" aria-disabled="true">‹ Sebelumnya</span>}
            {nomor.map((l, i) => (
                l.url
                    ? <Link key={i} className="chip" href={l.url} aria-current={l.active ? 'page' : undefined} aria-label={`Halaman ${l.label}`}>{l.label}</Link>
                    : <span key={i} className="chip" aria-hidden="true">…</span>
            ))}
            {halaman.next_page_url
                ? <Link className="chip" href={halaman.next_page_url} rel="next">Berikutnya ›</Link>
                : <span className="chip" aria-disabled="true">Berikutnya ›</span>}
            <span className="muted paginasi-info">{halaman.from}–{halaman.to} dari {halaman.total}</span>
        </nav>
    );
}
