import { DevSettings, I18nManager, Platform } from 'react-native';
import * as Updates from 'expo-updates';

import { isRtlLocale, type Locale } from './locales';

/**
 * Aligne le sens de lecture de l'app sur la langue.
 * Renvoie true si l'app doit redémarrer (iOS et Android appliquent le
 * changement de sens seulement au prochain démarrage).
 */
export function applyDirection(locale: Locale): boolean {
  const rtl = isRtlLocale(locale);

  if (Platform.OS === 'web') {
    if (typeof document !== 'undefined') {
      document.documentElement.dir = rtl ? 'rtl' : 'ltr';
      document.documentElement.lang = locale === 'ary' ? 'ar-MA' : locale;
    }
    return false;
  }

  if (I18nManager.isRTL === rtl) {
    return false;
  }

  I18nManager.allowRTL(rtl);
  I18nManager.forceRTL(rtl);
  return true;
}

export async function restartApp(): Promise<void> {
  try {
    await Updates.reloadAsync();
  } catch {
    // En développement (Expo Go), expo-updates ne peut pas recharger l'app.
    DevSettings.reload();
  }
}
