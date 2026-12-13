// PB-08 · Dosen mengedit profilnya sendiri (padanan admin/profil-saya.blade.php).
import { useForm } from '@inertiajs/react';
import Badge from '../../Components/Badge';
import Field from '../../Components/Field';
import Kosong from '../../Components/Kosong';
import LayoutAdmin from '../../Layouts/LayoutAdmin';
import InputBerkas from '../../Components/InputBerkas';
import KelolaBuku from '../../Components/KelolaBuku';

export default function ProfilSaya({ dosen = null, pengajuanTerakhir = null, urlSimpan, buku = [], urlBuku }) {
    const form = useForm({
        gelar_depan: dosen?.gelar_depan ?? '',
        gelar_belakang: dosen?.gelar_belakang ?? '',
        no_telepon: dosen?.no_telepon ?? '',
        bidang_keahlian: dosen?.bidang_keahlian ?? '',
        sinta_id: dosen?.sinta_id ?? '',
        scopus_id: dosen?.scopus_id ?? '',
        google_scholar: dosen?.google_scholar ?? '',
        orcid: dosen?.orcid ?? '',
        garuda_id: dosen?.garuda_id ?? '',
        foto: null,
        biografi: dosen?.biografi ?? '',
        tampil_email: dosen?.tampil_email ? '1' : '0',
    });

    const isi = (k) => (e) => form.setData(k, e.target.value);

    function kirim(e) {
        e.preventDefault();
        form.post(urlSimpan, { forceFormData: true, preserveScroll: true });
    }

    return (
        <LayoutAdmin
            judul="Profil Saya"
            subjudul="Perubahan dikirim untuk verifikasi Admin Prodi sebelum tampil di situs publik."
            aksi={dosen && dosen.aktif && dosen.tampil_publik ? (
                <a className="btn btn-outline" href={dosen.url_publik} target="_blank" rel="noopener">Lihat profil publik ↗<span className="sr-only"> (membuka tab baru)</span></a>
            ) : null}
        >
            {pengajuanTerakhir && (
                <section
                    id="status-pengajuan-profil"
                    className={`alert ${pengajuanTerakhir.status === 'ditolak' ? 'alert-error' : pengajuanTerakhir.status === 'disetujui' ? 'alert-ok' : 'alert-warn'}`}
                    role="status"
                >
                    <div className="row" style={{ gap: 8, alignItems: 'center' }}>
                        <strong>Status pengajuan terakhir:</strong>
                        <Badge nilai={pengajuanTerakhir.status} />
                        {pengajuanTerakhir.status === 'menunggu' && <span>Menunggu Verifikasi Admin Prodi. Data publik tetap memakai versi sebelumnya.</span>}
                        {pengajuanTerakhir.status === 'ditolak' && pengajuanTerakhir.catatan_penolakan && (
                            <span>Catatan revisi: {pengajuanTerakhir.catatan_penolakan}</span>
                        )}
                    </div>
                </section>
            )}
            {!dosen ? (
                <section className="panel">
                    <Kosong
                        ikon="orang"
                        judul="Akun Anda belum terhubung ke data dosen"
                        pesan='Minta Admin Prodi membuka Data Dosen → Edit → centang "Beri akses login dosen" memakai email akun ini.'
                    />
                </section>
            ) : (
                <form className="panel stack" onSubmit={kirim} noValidate>
                    <div className="row-between">
                        <h2 style={{ margin: 0 }}>{dosen.nama_lengkap}</h2>
                        <span className="muted" style={{ fontSize: 13 }}>NIDN {dosen.nidn}</span>
                    </div>
                    <p className="muted" style={{ margin: 0, fontSize: 13 }}>
                        Nama, NIDN, status kepegawaian, jabatan fungsional, dan kelompok keahlian diatur Admin Prodi. Hubungi admin bila ada yang keliru.
                    </p>

                    <fieldset className="group">
                        <legend>Identitas</legend>
                        <div className="form-grid">
                            <Field label="Gelar depan" error={form.errors.gelar_depan}>
                                <input className="input" type="text" value={form.data.gelar_depan} onChange={isi('gelar_depan')} maxLength={30} placeholder="Dr." />
                            </Field>
                            <Field label="Gelar belakang" error={form.errors.gelar_belakang}>
                                <input className="input" type="text" value={form.data.gelar_belakang} onChange={isi('gelar_belakang')} maxLength={50} placeholder="S.Kom., M.Kom." />
                            </Field>
                            <Field label="No. telepon" error={form.errors.no_telepon}>
                                <input className="input" type="tel" value={form.data.no_telepon} onChange={isi('no_telepon')} placeholder="08xx" />
                            </Field>
                            <Field label="Bidang keahlian * (pisahkan koma)" error={form.errors.bidang_keahlian} lebar="span 2">
                                <input className="input" type="text" value={form.data.bidang_keahlian} onChange={isi('bidang_keahlian')} maxLength={255} required />
                            </Field>
                        </div>
                    </fieldset>

                    <fieldset className="group">
                        <legend>Identitas Akademik Daring</legend>
                        <div className="form-grid">
                            <Field label="ID SINTA" error={form.errors.sinta_id}><input className="input" type="text" value={form.data.sinta_id} onChange={isi('sinta_id')} inputMode="numeric" /></Field>
                            <Field label="Scopus Author ID" error={form.errors.scopus_id}><input className="input" type="text" value={form.data.scopus_id} onChange={isi('scopus_id')} inputMode="numeric" /></Field>
                            <Field label="Google Scholar URL" error={form.errors.google_scholar}><input className="input" type="url" value={form.data.google_scholar} onChange={isi('google_scholar')} placeholder="https://scholar.google.com/…" /></Field>
                            <Field label="ORCID" error={form.errors.orcid}><input className="input" type="text" value={form.data.orcid} onChange={isi('orcid')} placeholder="0000-0000-0000-0000" /></Field>
                            <Field label="ID GARUDA" error={form.errors.garuda_id}><input className="input" type="text" value={form.data.garuda_id} onChange={isi('garuda_id')} /></Field>
                        </div>
                    </fieldset>

                    <fieldset className="group stack">
                        <legend>Foto &amp; Biografi</legend>
                        <div className="form-grid" style={{ gridTemplateColumns: 'repeat(auto-fit,minmax(min(100%,220px),1fr))' }}>
                            <Field label="Foto resmi (JPG/PNG, maks. 2 MB)" error={form.errors.foto}>
                                {dosen.foto_url ? (
                                    <img src={dosen.foto_url} alt="Foto Anda saat ini" style={{ width: 120, aspectRatio: '3/4', objectFit: 'cover', borderRadius: 8 }} />
                                ) : <span className="dropzone">Belum ada foto</span>}
                                <InputBerkas jenis="foto" className="" onPilih={(f) => form.setData('foto', f)} />
                            </Field>
                            <Field label="Biografi singkat" error={form.errors.biografi} lebar="span 2">
                                <textarea className="input" rows={7} maxLength={5000} value={form.data.biografi} onChange={isi('biografi')} placeholder="Fokus riset, pengalaman, minat pengajaran" />
                            </Field>
                        </div>
                        <label className="check">
                            <input type="checkbox" checked={form.data.tampil_email === '1'} onChange={(e) => form.setData('tampil_email', e.target.checked ? '1' : '0')} />
                            {' '}Tampilkan email saya di situs publik
                        </label>
                    </fieldset>
                    <div className="form-actions">
                        <button className="btn" type="submit" disabled={form.processing}>{form.processing ? 'Mengirim…' : 'Simpan Perubahan'}</button>
                    </div>
                </form>
            )}
            {dosen && <KelolaBuku buku={buku} url={urlBuku} />}
        </LayoutAdmin>
    );
}
