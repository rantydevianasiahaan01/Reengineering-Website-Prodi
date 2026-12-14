// Pengelola tema tampilan terang/gelap (client-side via localStorage, di luar lingkup SRS).
import { useCallback, useEffect, useState } from 'react';

const KUNCI_TEMA = 'prodi-theme';
const EVENT_TEMA = 'prodi-tema-ubah';

function bacaTemaAwal() {
    if (typeof document === 'undefined') {
        return 'light';
    }
    const dariDom = document.documentElement.dataset.theme;
    if (dariDom === 'dark' || dariDom === 'light') {
        return dariDom;
    }
    try {
        const tersimpan = localStorage.getItem(KUNCI_TEMA);
        if (tersimpan === 'dark' || tersimpan === 'light') {
            return tersimpan;
        }
    } catch {
        // Abaikan bila localStorage diblokir browser.
    }
    if (typeof window !== 'undefined' && window.matchMedia?.('(prefers-color-scheme: dark)').matches) {
        return 'dark';
    }
    return 'light';
}

function terapkanTemaDom(tema) {
    if (typeof document === 'undefined') {
        return;
    }
    document.documentElement.dataset.theme = tema;
    document.documentElement.style.colorScheme = tema;
}

/**
 * Hook React untuk membaca dan mengubah tema terang/gelap secara sinkron antar komponen.
 */
export function useTema() {
    const [tema, setTema] = useState(bacaTemaAwal);

    useEffect(() => {
        terapkanTemaDom(tema);
    }, [tema]);

    useEffect(() => {
        const saatUbahLokal = (e) => {
            if (e.detail === 'dark' || e.detail === 'light') {
                setTema(e.detail);
            }
        };
        const saatStorage = (e) => {
            if (e.key === KUNCI_TEMA && (e.newValue === 'dark' || e.newValue === 'light')) {
                setTema(e.newValue);
            }
        };
        const mq = window.matchMedia?.('(prefers-color-scheme: dark)');
        const saatSistemUbah = (e) => {
            try {
                if (localStorage.getItem(KUNCI_TEMA)) {
                    return;
                }
            } catch {
                // Abaikan error akses storage.
            }
            const baru = e.matches ? 'dark' : 'light';
            terapkanTemaDom(baru);
            setTema(baru);
        };

        window.addEventListener(EVENT_TEMA, saatUbahLokal);
        window.addEventListener('storage', saatStorage);
        mq?.addEventListener?.('change', saatSistemUbah);

        return () => {
            window.removeEventListener(EVENT_TEMA, saatUbahLokal);
            window.removeEventListener('storage', saatStorage);
            mq?.removeEventListener?.('change', saatSistemUbah);
        };
    }, []);

    const toggleTema = useCallback(() => {
        setTema((sekarang) => {
            const berikutnya = sekarang === 'dark' ? 'light' : 'dark';
            terapkanTemaDom(berikutnya);
            try {
                localStorage.setItem(KUNCI_TEMA, berikutnya);
            } catch {
                // Abaikan bila penyimpanan lokal tidak tersedia.
            }
            window.dispatchEvent(new CustomEvent(EVENT_TEMA, { detail: berikutnya }));
            return berikutnya;
        });
    }, []);

    return {
        tema,
        gelap: tema === 'dark',
        toggleTema,
    };
}
