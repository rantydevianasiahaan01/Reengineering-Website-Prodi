// Pengaturan Situs (khusus Super Admin) — mengubah identitas & kontak resmi prodi di tabel pengaturan_situs.
import { useForm } from '@inertiajs/react';
import Field from '../../../Components/Field';
import LayoutAdmin from '../../../Layouts/LayoutAdmin';
import { tanggalJam } from '../../../lib/format';

export default function PengaturanIndex({ pengaturan = {}, url = {} }) {
    const form = useForm({
        nama_situs: pengaturan.nama_situs ?? '',
        nama_institusi: pengaturan.nama_institusi ?? '',
        email_kontak: pengaturan.email_kontak ?? '',
        telepon: pengaturan.telepon ?? '',
        alamat: pengaturan.alamat ?? '',
        jam_layanan: pengaturan.jam_layanan ?? '',
        url_instagram: pengaturan.url_instagram ?? '',
        url_youtube: pengaturan.url_youtube ?? '',
        url_linkedin: pengaturan.url_linkedin ?? '',
        url_facebook: pengaturan.url_facebook ?? '',
    });
    const { data, setData, errors, processing } = form;

    function kirim(e) {
        e.preventDefault();
        form.post(url.simpan, { preserveScroll: true });
    }

    return (
        <LayoutAdmin
            judul="Pengaturan Situs"
            subjudul="Identitas, kontak resmi, alamat, jam layanan, dan tautan media sosial program studi"
            aksi={
                <a className="btn btn-outline" href={url.kontak} target="_blank" rel="noopener">
                    Lihat halaman kontak<span className="sr-only"> (membuka tab baru)</span>
                </a>
            }
        >
            <form className="panel stack" onSubmit={kirim} noValidate>
                <div className="row-between">
                    <h2 style={{ margin: 0 }}>Identitas &amp; Kontak Resmi</h2>
                    {pengaturan.updated_at && (
                        <span className="muted" style={{ fontSize: 13 }}>Terakhir diperbarui {tanggalJam(pengaturan.updated_at)}</span>
                    )}
                </div>

                <div className="form-grid">
                    <Field label="Nama situs / program studi *" error={errors.nama_situs}>
                        <input className="input" value={data.nama_situs} onChange={(e) => setData('nama_situs', e.target.value)} maxLength={150} />
                    </Field>
                    <Field label="Nama institusi *" error={errors.nama_institusi}>
                        <input className="input" value={data.nama_institusi} onChange={(e) => setData('nama_institusi', e.target.value)} maxLength={150} />
                    </Field>
                    <Field label="Email kontak resmi" error={errors.email_kontak}>
                        <input className="input" type="email" value={data.email_kontak} onChange={(e) => setData('email_kontak', e.target.value)} placeholder="informatika@del.ac.id" maxLength={255} />
                    </Field>
                    <Field label="Nomor telepon" error={errors.telepon}>
                        <input className="input" value={data.telepon} onChange={(e) => setData('telepon', e.target.value)} placeholder="+62 632 331234" maxLength={25} />
                    </Field>
                    <Field label="Jam layanan" error={errors.jam_layanan}>
                        <input className="input" value={data.jam_layanan} onChange={(e) => setData('jam_layanan', e.target.value)} placeholder="Senin–Jumat 08.00–16.00 WIB" maxLength={100} />
                    </Field>
                    <Field label="Alamat kampus" error={errors.alamat} full>
                        <input className="input" value={data.alamat} onChange={(e) => setData('alamat', e.target.value)} maxLength={300} />
                    </Field>
                </div>

                <h3 style={{ margin: '12px 0 0' }}>Media Sosial</h3>
                <div className="form-grid">
                    <Field label="Instagram URL" error={errors.url_instagram}>
                        <input className="input" type="url" value={data.url_instagram} onChange={(e) => setData('url_instagram', e.target.value)} placeholder="https://instagram.com/..." maxLength={255} />
                    </Field>
                    <Field label="YouTube URL" error={errors.url_youtube}>
                        <input className="input" type="url" value={data.url_youtube} onChange={(e) => setData('url_youtube', e.target.value)} placeholder="https://youtube.com/..." maxLength={255} />
                    </Field>
                    <Field label="LinkedIn URL" error={errors.url_linkedin}>
                        <input className="input" type="url" value={data.url_linkedin} onChange={(e) => setData('url_linkedin', e.target.value)} placeholder="https://linkedin.com/..." maxLength={255} />
                    </Field>
                    <Field label="Facebook URL" error={errors.url_facebook}>
                        <input className="input" type="url" value={data.url_facebook} onChange={(e) => setData('url_facebook', e.target.value)} placeholder="https://facebook.com/..." maxLength={255} />
                    </Field>
                </div>

                <div className="form-actions">
                    <button className="btn btn-solid" type="submit" disabled={processing}>
                        {processing ? 'Menyimpan…' : 'Simpan pengaturan'}
                    </button>
                </div>
            </form>
        </LayoutAdmin>
    );
}
