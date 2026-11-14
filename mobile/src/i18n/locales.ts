export const LOCALES = ['fr', 'ar', 'ary', 'en', 'es'] as const;

export type Locale = (typeof LOCALES)[number];

export const DEFAULT_LOCALE: Locale = 'fr';

export const RTL_LOCALES: readonly Locale[] = ['ar', 'ary'];

/** Nom de chaque langue, écrit dans sa propre langue (jamais traduit). */
export const LOCALE_NAMES: Record<Locale, string> = {
  fr: 'Français',
  ar: 'العربية',
  ary: 'الدارجة',
  en: 'English',
  es: 'Español',
};

export function isLocale(value: unknown): value is Locale {
  return typeof value === 'string' && (LOCALES as readonly string[]).includes(value);
}

export function isRtlLocale(locale: Locale): boolean {
  return RTL_LOCALES.includes(locale);
}

/**
 * Choisit la langue de l'app d'après les langues du téléphone.
 * Le darija (ary) n'est jamais détecté : c'est un choix manuel dans les réglages.
 */
export function pickLocale(deviceLanguageCodes: readonly (string | null | undefined)[]): Locale {
  for (const code of deviceLanguageCodes) {
    const language = code?.toLowerCase().split(/[-_]/)[0];
    if (isLocale(language)) {
      return language;
    }
  }
  return DEFAULT_LOCALE;
}

/** Chiffres occidentaux (0-9) dans toutes les langues, y compris l'arabe. */
export function formatNumber(value: number, locale: Locale): string {
  const tag = locale === 'ary' ? 'ar-MA' : locale;
  return new Intl.NumberFormat(`${tag}-u-nu-latn`).format(value);
}
