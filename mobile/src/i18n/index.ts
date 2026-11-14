import { createInstance } from 'i18next';
import { initReactI18next } from 'react-i18next';

import ar from './ar.json';
import ary from './ary.json';
import en from './en.json';
import es from './es.json';
import fr from './fr.json';
import { DEFAULT_LOCALE, LOCALES, type Locale } from './locales';

const i18n = createInstance();

export const resources = {
  fr: { translation: fr },
  ar: { translation: ar },
  ary: { translation: ary },
  en: { translation: en },
  es: { translation: es },
} as const;

export function initI18n(locale: Locale): typeof i18n {
  if (!i18n.isInitialized) {
    void i18n.use(initReactI18next).init({
      resources,
      lng: locale,
      fallbackLng: DEFAULT_LOCALE,
      supportedLngs: [...LOCALES],
      interpolation: { escapeValue: false },
      returnNull: false,
    });
  } else if (i18n.language !== locale) {
    void i18n.changeLanguage(locale);
  }
  return i18n;
}

export default i18n;
