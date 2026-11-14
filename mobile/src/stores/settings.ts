import { getLocales } from 'expo-localization';
import { create } from 'zustand';

import { initI18n } from '@/i18n';
import { applyDirection, restartApp } from '@/i18n/direction';
import { isLocale, pickLocale, type Locale } from '@/i18n/locales';
import { storage, STORAGE_KEYS } from '@/lib/storage';

type SettingsState = {
  locale: Locale;
  ready: boolean;
  /** Lit la langue enregistrée, sinon détecte celle du téléphone (premier lancement). */
  bootstrap: () => Promise<void>;
  setLocale: (locale: Locale) => Promise<void>;
};

export const useSettings = create<SettingsState>((set, get) => ({
  locale: 'fr',
  ready: false,

  bootstrap: async () => {
    const saved = await storage.get(STORAGE_KEYS.locale).catch(() => null);
    const locale = isLocale(saved)
      ? saved
      : pickLocale(getLocales().map((item) => item.languageCode));

    initI18n(locale);
    set({ locale });

    if (applyDirection(locale)) {
      await restartApp();
      return;
    }
    set({ ready: true });
  },

  setLocale: async (locale) => {
    if (locale === get().locale) return;

    await storage.set(STORAGE_KEYS.locale, locale);
    initI18n(locale);
    set({ locale });

    if (applyDirection(locale)) {
      await restartApp();
    }
  },
}));
