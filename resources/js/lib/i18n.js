// Utilitas dwibahasa (Bahasa Indonesia & Inggris) untuk komponen React (Inertia).
import { router, usePage } from '@inertiajs/react';

export function useI18n() {
    const { locale = 'id', url = {} } = usePage().props;
    const isEn = locale === 'en';

    const t = (idText, enText) => (isEn ? enText : idText);

    const gantiBahasa = (target) => {
        if (target === locale) return;
        const endpoint = target === 'en' ? url.bahasa_en : url.bahasa_id;
        if (endpoint) {
            router.post(endpoint, {}, { preserveScroll: true });
        }
    };

    return { locale, isEn, t, gantiBahasa };
}
