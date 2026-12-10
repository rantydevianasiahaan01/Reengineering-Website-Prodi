// Utilitas dwibahasa (Bahasa Indonesia & Inggris) untuk komponen React (Inertia).
import { router, usePage } from '@inertiajs/react';

const KK_EN = {
    KCD: 'Artificial Intelligence & Data Science',
    RPL: 'Software Engineering',
    JKS: 'Networks & Cybersecurity',
    SIT: 'Information Systems & IT Governance',
};

export function useI18n() {
    const { locale = 'id', url = {} } = usePage().props;
    const isEn = locale === 'en';

    const t = (idText, enText) => (isEn ? enText : idText);
    const namaKk = (kode, nama) => {
        if (!isEn) return nama;
        if (nama === 'Belum ditetapkan') return 'Unassigned';
        return KK_EN[kode] ?? nama;
    };

    const gantiBahasa = (target) => {
        if (target === locale) return;
        const endpoint = target === 'en' ? url.bahasa_en : url.bahasa_id;
        if (endpoint) {
            router.post(endpoint, {}, { preserveScroll: true });
        }
    };

    return { locale, isEn, t, namaKk, gantiBahasa };
}
