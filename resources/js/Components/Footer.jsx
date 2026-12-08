// Footer situs publik — padanan partials/footer.blade.php.
// PB-34 · tautan HIMASTI (alamat dari config prodi.site.himasti_url) dibuka di tab baru.
import { Link, usePage } from '@inertiajs/react';

export default function Footer() {
    const { site, url } = usePage().props;
    return (
        <footer className="site-footer"><div className="container">
            <div className="grid-4">
                <div>
                    <span className="footer-logo"><img src={url.logo} width="45" height="46" alt="" loading="lazy" /></span>
                    <h3>{site.prodi}</h3>
                    <span>{site.alamat}<br />{site.kota}</span>
                    <span>{site.kontak}</span>
                    <span>Layanan: Senin–Jumat, {site.jam_layanan}</span>
                </div>
                <div><h3>Akademik</h3><Link href={url.kurikulum}>Kurikulum &amp; RPS</Link><Link href={url.kalender}>Kalender Akademik</Link><Link href={`${url.layanan}#ta`}>Panduan Skripsi</Link><Link href={`${url.layanan}#unduhan`}>Unduhan Formulir</Link></div>
                <div><h3>Tautan</h3><a href="#">Universitas</a><a href="#">Fakultas</a><a href="#">PDDikti</a>{site.himasti_url && <a href={site.himasti_url} target="_blank" rel="noopener noreferrer">HIMASTI (Himpunan Mahasiswa Informatika) ↗<span className="sr-only"> (membuka tab baru)</span></a>}</div>
                <div><h3>Layanan &amp; Aduan</h3><Link href={url.helpdesk}>Helpdesk akademik</Link><Link href={url.saran}>Kotak saran &amp; pengaduan</Link><Link href={`${url.layanan}#faq`}>FAQ</Link></div>
            </div>
            <div className="copy">© {site.tahun} Program Studi {site.prodi}, {site.universitas}</div>
        </div></footer>
    );
}
