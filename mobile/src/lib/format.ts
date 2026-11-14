import type { Locale } from '@/i18n/locales';
import { formatNumber } from '@/i18n/locales';

const TIME_ZONE = 'Africa/Casablanca';

function tag(locale: Locale): string {
  return `${locale === 'ary' ? 'ar-MA' : locale}-u-nu-latn`;
}

/** Montant en dirhams à partir de centimes. */
export function formatMoney(cents: number, locale: Locale): string {
  const amount = cents / 100;
  const unit = locale === 'ar' || locale === 'ary' ? 'درهم' : 'MAD';
  return `${formatNumber(Number.isInteger(amount) ? amount : Number(amount.toFixed(2)), locale)} ${unit}`;
}

export function formatDate(iso: string, locale: Locale): string {
  return new Intl.DateTimeFormat(tag(locale), {
    day: 'numeric',
    month: 'long',
    year: 'numeric',
    timeZone: TIME_ZONE,
  }).format(new Date(iso));
}

export function formatDateTime(iso: string, locale: Locale): string {
  return new Intl.DateTimeFormat(tag(locale), {
    weekday: 'short',
    day: 'numeric',
    month: 'short',
    hour: '2-digit',
    minute: '2-digit',
    timeZone: TIME_ZONE,
  }).format(new Date(iso));
}

export function formatTime(iso: string, locale: Locale): string {
  return new Intl.DateTimeFormat(tag(locale), {
    hour: '2-digit',
    minute: '2-digit',
    timeZone: TIME_ZONE,
  }).format(new Date(iso));
}

/** Distance d'une course : « 21,1 » + km, ou « 800 » + m. */
export function splitDistance(meters: number, locale: Locale): { value: string; unit: 'km' | 'm' } {
  if (meters >= 5000) {
    return { value: formatNumber(Math.round(meters / 100) / 10, locale), unit: 'km' };
  }
  return { value: formatNumber(meters, locale), unit: 'm' };
}

/** « 02/05/2017 » → « 2017-05-02 » (null si la date est invalide). */
export function parseDateInput(value: string): string | null {
  const match = /^(\d{1,2})[/.-](\d{1,2})[/.-](\d{4})$/.exec(value.trim());
  if (!match) return null;
  const [day, month, year] = [Number(match[1]), Number(match[2]), Number(match[3])];
  const date = new Date(Date.UTC(year, month - 1, day));
  const valid =
    date.getUTCFullYear() === year && date.getUTCMonth() === month - 1 && date.getUTCDate() === day;
  return valid ? `${year}-${String(month).padStart(2, '0')}-${String(day).padStart(2, '0')}` : null;
}

/** « 2017-05-02 » → « 02/05/2017 ». */
export function toDateInput(iso: string | null | undefined): string {
  if (!iso) return '';
  const [year, month, day] = iso.slice(0, 10).split('-');
  return `${day}/${month}/${year}`;
}

/** Âge à une date donnée, pour l'aide à la saisie (le serveur recontrôle toujours). */
export function ageOn(birthDate: string, at: string): number {
  const birth = new Date(birthDate);
  const date = new Date(at);
  let age = date.getUTCFullYear() - birth.getUTCFullYear();
  const beforeBirthday =
    date.getUTCMonth() < birth.getUTCMonth() ||
    (date.getUTCMonth() === birth.getUTCMonth() && date.getUTCDate() < birth.getUTCDate());
  if (beforeBirthday) age -= 1;
  return age;
}
