import { usePage } from '@inertiajs/react';
import { useCallback } from 'react';

type Dictionary = Record<string, string>;

export type Replacements = Record<string, string | number>;

/**
 * The same JSON files the server reads with __(): lang/{locale}.json for the
 * core and modules/{Name}/lang/{locale}.json for each module. Keys are the
 * English text, so a missing translation shows the English.
 */
const files = import.meta.glob<Dictionary>(
    ['../../../lang/*.json', '../../../modules/*/lang/*.json'],
    { eager: true, import: 'default' },
);

const dictionaries: Record<string, Dictionary> = {};

for (const [path, dictionary] of Object.entries(files)) {
    const locale = path.slice(path.lastIndexOf('/') + 1, -'.json'.length);

    dictionaries[locale] = { ...dictionaries[locale], ...dictionary };
}

/**
 * Replaces :name placeholders, longest names first so :names wins over
 * :name, the same way Laravel does.
 */
function replace(text: string, replacements: Replacements): string {
    return Object.keys(replacements)
        .sort((a, b) => b.length - a.length)
        .reduce(
            (result, name) =>
                result.replaceAll(`:${name}`, String(replacements[name])),
            text,
        );
}

export function translate(
    locale: string,
    key: string,
    replacements: Replacements = {},
): string {
    return replace(dictionaries[locale]?.[key] ?? key, replacements);
}

/**
 * Locale tag for Intl date and number formatting.
 */
export function intlLocale(locale: string): string {
    return locale === 'vi' ? 'vi-VN' : 'en-US';
}

export function useTranslation() {
    const { locale } = usePage().props;
    const t = useCallback(
        (key: string, replacements?: Replacements) =>
            translate(locale, key, replacements),
        [locale],
    );

    return { locale, intlLocale: intlLocale(locale), t };
}
