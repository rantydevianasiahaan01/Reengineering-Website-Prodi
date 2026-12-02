// Footer situs publik — padanan partials/footer.blade.php.
import { usePage } from '@inertiajs/react';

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
                <div><h3>Akademik</h3><a href={url.kurikulum}>Kurikulum &amp; RPS</a><a href={url.kalender}>Kalender Akademik</a><a href={`${url.layanan}#ta`}>Panduan Skripsi</a><a href={`${url.layanan}#unduhan`}>Unduhan Formulir</a></div>
                <div><h3>Tautan</h3><a href="#">Universitas</a><a href="#">Fakultas</a><a href="#">PDDikti</a><a href="#">Himpunan Mahasiswa</a></div>
                <div><h3>Layanan &amp; Aduan</h3><a href={url.helpdesk}>Helpdesk akademik</a><a href={url.saran}>Kotak saran &amp; pengaduan</a><a href={`${url.layanan}#faq`}>FAQ</a></div>
            </div>
            <div className="copy">© {site.tahun} Program Studi {site.prodi}, {site.universitas}</div>
        </div></footer>
    );
}
