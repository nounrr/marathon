import { ageOn, formatMoney, parseDateInput, splitDistance, toDateInput } from '@/lib/format';

describe('format', () => {
  it('affiche les montants en dirhams avec des chiffres occidentaux', () => {
    expect(formatMoney(25000, 'fr')).toBe('250 MAD');
    expect(formatMoney(12550, 'en')).toBe('125.5 MAD');
    expect(formatMoney(25000, 'ar')).toBe('250 درهم');
  });

  it('découpe la distance en km ou en m', () => {
    expect(splitDistance(21097, 'fr')).toEqual({ value: '21,1', unit: 'km' });
    expect(splitDistance(800, 'ar')).toEqual({ value: '800', unit: 'm' });
  });

  it('lit une date saisie JJ/MM/AAAA et refuse une date impossible', () => {
    expect(parseDateInput('2/5/2017')).toBe('2017-05-02');
    expect(parseDateInput('31/02/2017')).toBeNull();
    expect(parseDateInput('2017-05-02')).toBeNull();
    expect(toDateInput('2017-05-02')).toBe('02/05/2017');
  });

  it("calcule l'âge le jour de la course", () => {
    expect(ageOn('2017-05-02', '2026-05-01T08:00:00Z')).toBe(8);
    expect(ageOn('2017-05-02', '2026-05-02T08:00:00Z')).toBe(9);
  });
});
