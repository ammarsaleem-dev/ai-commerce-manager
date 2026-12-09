import { useEffect } from 'react';
import { usePage } from '@inertiajs/react';

type SharedProps = {
    locale: 'ar' | 'en';
    direction: 'rtl' | 'ltr';
    translations: Record<string, string>;
};

export function useTranslation() {
    const { locale, direction, translations } =
        usePage<SharedProps>().props;

    useEffect(() => {
        document.documentElement.lang = locale;
        document.documentElement.dir = direction;
    }, [locale, direction]);

    const t = (key: string): string => {
        return translations[key] ?? key;
    };

    return {
        t,
        locale,
        direction,
    };
}