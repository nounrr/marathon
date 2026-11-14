import { resources } from '@/i18n';
import { formatNumber, isRtlLocale, LOCALES, pickLocale } from '@/i18n/locales';

function keysOf(value: unknown, prefix = ''): string[] {
  if (typeof value !== 'object' || value === null) return [prefix];
  return Object.entries(value).flatMap(([key, child]) =>
    keysOf(child, prefix ? `${prefix}.${key}` : key),
  );
}

describe('traductions', () => {
  const reference = keysOf(resources.fr.translation).sort();

  it.each(LOCALES)('%s contient exactement les mêmes clés que le français', (locale) => {
    expect(keysOf(resources[locale].translation).sort()).toEqual(reference);
  });

  it.each(LOCALES)('%s ne contient aucun texte vide', (locale) => {
    const flat = JSON.stringify(resources[locale].translation);
    expect(flat).not.toMatch(/:""/);
  });

  it('écrit le darija en écriture arabe', () => {
    expect(resources.ary.translation.tabs.home).toMatch(/[\u0600-\u06FF]/);
  });
});

describe('langues', () => {
  it('passe en droite à gauche pour ar et ary seulement', () => {
    expect(LOCALES.filter(isRtlLocale)).toEqual(['ar', 'ary']);
  });

  it('détecte la langue du téléphone et revient au français', () => {
    expect(pickLocale(['es-ES', 'en'])).toBe('es');
    expect(pickLocale(['ar'])).toBe('ar');
    expect(pickLocale(['de', null, 'en-GB'])).toBe('en');
    expect(pickLocale(['de', 'it'])).toBe('fr');
    expect(pickLocale([])).toBe('fr');
  });

  it('garde les chiffres occidentaux en arabe', () => {
    expect(formatNumber(2026, 'ar')).toMatch(/^[0-9.,\u066C\s]+$/);
    expect(formatNumber(42, 'ary')).toBe('42');
  });
});
