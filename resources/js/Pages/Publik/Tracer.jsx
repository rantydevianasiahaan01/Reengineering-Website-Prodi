// PB-24 · Kuesioner Tracer Study Alumni (padanan public/tracer.blade.php).
import { Link, router, useForm, usePage } from '@inertiajs/react';
import { gayaHeroFoto } from '../../Components/PageHero';
import Kosong from '../../Components/Kosong';
import { useEffect, useState } from 'react';
import DialogSukses from '../../Components/DialogSukses';
import LayoutPublik from '../../Layouts/LayoutPublik';
import { tanggalPanjang } from '../../lib/format';

export default function Tracer({
    periode = null,
    pertanyaan = [],
    statusKerja = {},
    kesesuaian = {},
    gaji = {},
    tahunSekarang = new Date().getFullYear(),
    urlCek = '/alumni/tracer/cek',
    urlKirim = '/alumni/tracer',
    urlAlumni = '/alumni',
}) {
    const { flash, errors: pageErrors } = usePage().props;
    const tracerOk = Boolean(flash?.tracer_ok);
    const [dialog, setDialog] = useState(false);
    useEffect(() => { if (tracerOk) setDialog(true); }, [tracerOk]);
    const semuaError = Object.values(pageErrors ?? {});

    const form = useForm({
        periode_id: periode?.id ?? '',
        nim: '',
        tahun_lulus: '',
        status_kerja: '',
        masa_tunggu_bulan: '',
        kesesuaian_bidang: '',
        rentang_gaji: '',
        jawaban: {},
        setuju: false,
        perbarui: false,
    });

    useEffect(() => {
        const s = flash?.tracer_sudah_isi;
        if (!s) return;
        form.setData((prev) => ({
            ...prev,
            nim: s.nim ?? prev.nim,
            tahun_lulus: s.tahun_lulus ?? prev.tahun_lulus,
            status_kerja: s.status_kerja ?? '',
            masa_tunggu_bulan: s.masa_tunggu_bulan ?? '',
            kesesuaian_bidang: s.kesesuaian_bidang ?? '',
            rentang_gaji: s.rentang_gaji ?? '',
            jawaban: s.jawaban ?? {},
            setuju: true,
            perbarui: true,
        }));
    }, [flash?.tracer_sudah_isi]);

    function cekIdentitas() {
        router.post(urlCek, {
            periode_id: form.data.periode_id,
            nim: form.data.nim,
            tahun_lulus: form.data.tahun_lulus,
        }, { preserveScroll: true });
    }

    function kirim(e) {
        e.preventDefault();
        form.post(urlKirim, { preserveScroll: true });
    }

    return (
        <LayoutPublik judul="Tracer Study Alumni" deskripsi="Kuesioner tracer study alumni Program Studi S1 Informatika">
            <section className="page-hero ph-foto" style={gayaHeroFoto('tracer')}>
                <div className="container">
                    <div className="breadcrumb"><Link href="/">Beranda</Link> / <Link href={urlAlumni}>Alumni</Link> / Tracer Study</div>
                    <h1>Tracer Study Alumni</h1>
                    <p className="lead">
                        {periode
                            ? `${periode.nama} · untuk lulusan ${periode.tahun_lulus_dari}–${periode.tahun_lulus_sampai} · dibuka sampai ${tanggalPanjang(periode.tanggal_tutup)}`
                            : 'Bantu prodi meningkatkan kualitas lulusan.'}
                    </p>
                </div>
            </section>
            <div className="container" style={{ paddingTop: 40, paddingBottom: 56, maxWidth: 820 }}>
                {tracerOk ? (
                    <div className="alert alert-ok" role="status">
                        <b>Terima kasih!</b> Jawaban tracer study Anda sudah tersimpan. Setiap alumni cukup mengisi satu kali per periode.
                    </div>
                ) : !periode ? (
                    <Kosong
                        judul="Tracer study sedang tidak dibuka"
                        pesan="Formulir hanya dapat diisi selama periode tracer study aktif. Pantau pengumuman prodi."
                        ikon="dokumen"
                    />
                ) : periode.tautan_kuesioner ? (
                    <div className="card stack">
                        <p style={{ margin: 0 }}>{periode.pesan_undangan ?? 'Periode ini memakai kuesioner eksternal.'}</p>
                        <a className="btn btn-solid" href={periode.tautan_kuesioner} target="_blank" rel="noopener">
                            Buka kuesioner<span className="sr-only"> (tab baru)</span>
                        </a>
                    </div>
                ) : (
                    <>
                        {periode.pesan_undangan && <p style={{ fontSize: 17 }}>{periode.pesan_undangan}</p>}
                        {flash?.ok && <div className="alert alert-ok" role="status" style={{ marginBottom: 16 }}>{flash.ok}</div>}
                        {form.data.perbarui && (
                            <div className="alert alert-info" role="status" style={{ marginBottom: 16 }}>
                                Anda sudah mengisi tracer study untuk periode ini. Anda dapat memperbarui jawaban di bawah ini.
                            </div>
                        )}
                        {semuaError.length > 0 && (
                            <div className="alert alert-error" role="alert" style={{ marginBottom: 16 }}>
                                {semuaError.map((err, i) => <div key={i}>{err}</div>)}
                            </div>
                        )}
                        <form className="card stack" onSubmit={kirim} noValidate>
                            <fieldset className="group">
                                <legend>Verifikasi alumni</legend>
                                <div className="form-grid">
                                    <label className="field">NIM *
                                        <input className="input" type="text" name="nim" value={form.data.nim} onChange={(e) => form.setData('nim', e.target.value)} maxLength={20} required autoComplete="off" aria-invalid={Boolean(form.errors.nim)} />
                                    </label>
                                    <label className="field">Tahun lulus *
                                        <input className="input" type="number" name="tahun_lulus" value={form.data.tahun_lulus} onChange={(e) => form.setData('tahun_lulus', e.target.value)} min={2000} max={tahunSekarang} required />
                                    </label>
                                </div>
                                <div style={{ marginTop: 12 }}>
                                    <button className="btn btn-outline" type="button" onClick={cekIdentitas}>Cek Identitas / Muat Jawaban</button>
                                </div>
                            </fieldset>
                            <fieldset className="group">
                                <legend>Kondisi saat ini</legend>
                                <div className="form-grid">
                                    <label className="field">Status saat ini *
                                        <select className="input" name="status_kerja" value={form.data.status_kerja} onChange={(e) => form.setData('status_kerja', e.target.value)} required>
                                            <option value="">Pilih</option>
                                            {Object.entries(statusKerja).map(([k, l]) => <option key={k} value={k}>{l}</option>)}
                                        </select>
                                    </label>
                                    <label className="field">Masa tunggu kerja pertama (bulan)
                                        <input className="input" type="number" name="masa_tunggu_bulan" value={form.data.masa_tunggu_bulan} onChange={(e) => form.setData('masa_tunggu_bulan', e.target.value)} min={0} max={120} />
                                    </label>
                                    <label className="field">Kesesuaian pekerjaan dengan bidang informatika
                                        <select className="input" name="kesesuaian_bidang" value={form.data.kesesuaian_bidang} onChange={(e) => form.setData('kesesuaian_bidang', e.target.value)}>
                                            <option value="">–</option>
                                            {Object.entries(kesesuaian).map(([k, l]) => <option key={k} value={k}>{l}</option>)}
                                        </select>
                                    </label>
                                    <label className="field">Rentang penghasilan per bulan (opsional, hanya direkap)
                                        <select className="input" name="rentang_gaji" value={form.data.rentang_gaji} onChange={(e) => form.setData('rentang_gaji', e.target.value)}>
                                            <option value="">Tidak ingin menjawab</option>
                                            {Object.entries(gaji).map(([k, l]) => <option key={k} value={k}>{l}</option>)}
                                        </select>
                                    </label>
                                </div>
                            </fieldset>
                            {pertanyaan.length > 0 && (
                                <fieldset className="group">
                                    <legend>Pertanyaan lanjutan</legend>
                                    <div className="stack">
                                        {pertanyaan.map((q) => {
                                            const val = form.data.jawaban[q.id] ?? '';
                                            const ubah = (nilai) => form.setData('jawaban', { ...form.data.jawaban, [q.id]: nilai });
                                            let opsi = [];
                                            if (q.tipe === 'pilihan') {
                                                try { opsi = JSON.parse(q.opsi || '[]') || []; } catch { opsi = []; }
                                            }
                                            return (
                                                <label key={q.id} className="field">
                                                    {q.teks}{q.wajib ? ' *' : ''}
                                                    {q.tipe === 'skala' ? (
                                                        <select className="input" value={val} onChange={(e) => ubah(e.target.value)} required={Boolean(q.wajib)}>
                                                            <option value="">Pilih 1–5</option>
                                                            {[1, 2, 3, 4, 5].map((i) => <option key={i} value={String(i)}>{i}</option>)}
                                                        </select>
                                                    ) : q.tipe === 'pilihan' ? (
                                                        <select className="input" value={val} onChange={(e) => ubah(e.target.value)} required={Boolean(q.wajib)}>
                                                            <option value="">Pilih</option>
                                                            {opsi.map((o) => <option key={o} value={o}>{o}</option>)}
                                                        </select>
                                                    ) : q.tipe === 'angka' ? (
                                                        <input className="input" type="number" value={val} onChange={(e) => ubah(e.target.value)} required={Boolean(q.wajib)} />
                                                    ) : (
                                                        <textarea className="input" rows={2} maxLength={2000} value={val} onChange={(e) => ubah(e.target.value)} required={Boolean(q.wajib)} />
                                                    )}
                                                </label>
                                            );
                                        })}
                                    </div>
                                </fieldset>
                            )}
                            <label className="check">
                                <input type="checkbox" name="setuju" checked={form.data.setuju} onChange={(e) => form.setData('setuju', e.target.checked)} required />
                                {' '}Saya setuju jawaban ini dipakai prodi untuk evaluasi &amp; akreditasi (data pribadi tidak dipublikasikan). *
                            </label>
                            <div><button className="btn btn-solid" type="submit" disabled={form.processing}>{form.processing ? 'Mengirim…' : (form.data.perbarui ? 'Perbarui jawaban' : 'Kirim jawaban')}</button></div>
                        </form>
                    </>
                )}
            </div>
            <DialogSukses buka={dialog} judul="Tracer study terkirim" onTutup={() => setDialog(false)}>
                Terima kasih telah mengisi tracer study. Data Anda membantu prodi meningkatkan kualitas lulusan.
            </DialogSukses>
        </LayoutPublik>
    );
}
