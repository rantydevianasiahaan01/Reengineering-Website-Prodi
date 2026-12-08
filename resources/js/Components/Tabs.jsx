// Tab yang aksesibel (role=tablist, panah kiri/kanan) — padanan tab di assets/js/app.js.
// <Tabs id="dosen" label="Rekam jejak" tabs={[{ kunci: 'bio', judul: 'Biodata', isi: <...> }, ...]} />
import { useEffect, useRef, useState } from 'react';

export default function Tabs({ id, label, tabs, awal }) {
    const [aktif, setAktif] = useState(() => awal && tabs.some((t) => t.kunci === awal) ? awal : tabs[0]?.kunci);
    const tombol = useRef({});

    useEffect(() => {
        if (awal && tabs.some((t) => t.kunci === awal)) {
            setAktif(awal);
        }
    }, [awal]);

    function geser(e, i) {
        // PB-29 · panah kiri/kanan berpindah tab, Home/End ke tab pertama/terakhir
        const tujuan = { ArrowRight: i + 1, ArrowLeft: i - 1, Home: 0, End: tabs.length - 1 }[e.key];
        if (tujuan === undefined) return;
        e.preventDefault();
        const berikut = tabs[(tujuan + tabs.length) % tabs.length].kunci;
        setAktif(berikut);
        tombol.current[berikut]?.focus();
    }

    return (
        <>
            <div className="tabs" role="tablist" aria-label={label}>
                {tabs.map((t, i) => (
                    <button key={t.kunci} ref={(el) => (tombol.current[t.kunci] = el)} className="tab" type="button" role="tab"
                        id={`${id}-t-${t.kunci}`} aria-controls={`${id}-p-${t.kunci}`} aria-selected={aktif === t.kunci}
                        tabIndex={aktif === t.kunci ? 0 : -1} onClick={() => setAktif(t.kunci)} onKeyDown={(e) => geser(e, i)}>
                        {t.judul}
                    </button>
                ))}
            </div>
            {tabs.map((t) => (
                <div key={t.kunci} role="tabpanel" id={`${id}-p-${t.kunci}`} aria-labelledby={`${id}-t-${t.kunci}`}
                    className="stack" hidden={aktif !== t.kunci}>
                    {t.isi}
                </div>
            ))}
        </>
    );
}
