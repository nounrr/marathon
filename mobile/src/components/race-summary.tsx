import { Ionicons } from '@expo/vector-icons';
import { LinearGradient } from 'expo-linear-gradient';
import type { ReactNode } from 'react';
import { StyleSheet, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import type { Race } from '@/api/types';
import { AppText } from '@/components/ui/app-text';
import { Badge } from '@/components/ui/feedback';
import { formatDate, formatDateTime, formatMoney, splitDistance } from '@/lib/format';
import { useSettings } from '@/stores/settings';
import { colors, gradients, palette, radius, shadow, spacing } from '@/theme';

/** Couleur de la course : bleu et turquoise pour les adultes, tons chauds pour les enfants. */
export function raceGradient(
  race: Pick<Race, 'is_kids' | 'distance_m'>,
): readonly [string, string, ...string[]] {
  if (race.is_kids) return race.distance_m > 1000 ? gradients.sunset : gradients.dune;
  return race.distance_m > 15000 ? gradients.atlantic : gradients.mediterranean;
}

type Props = {
  race: Race;
  selected?: boolean;
  children?: ReactNode;
};

/** Carte d'une course : distance, date, prix, places restantes et âge autorisé. */
export function RaceSummary({ race, selected, children }: Props) {
  const { t } = useTranslation();
  const locale = useSettings((state) => state.locale);
  const distance = splitDistance(race.distance_m, locale);

  return (
    <View style={[styles.card, shadow, selected && styles.selected]}>
      <LinearGradient
        colors={raceGradient(race)}
        start={{ x: 0, y: 0 }}
        end={{ x: 1, y: 1 }}
        style={styles.band}
      >
        <View style={styles.distance}>
          <AppText variant="title" color={palette.white}>
            {distance.value}
          </AppText>
          <AppText color={palette.white}>{t(`home.${distance.unit}`)}</AppText>
        </View>
        <View style={styles.bandText}>
          <AppText variant="subtitle" color={palette.white}>
            {race.name}
          </AppText>
          <AppText variant="caption" color={palette.white}>
            {formatDateTime(race.starts_at, locale)}
          </AppText>
        </View>
        {selected ? <Ionicons name="checkmark-circle" size={26} color={palette.white} /> : null}
      </LinearGradient>
      <View style={styles.body}>
        <View style={styles.row}>
          {race.price ? (
            <AppText variant="subtitle">{formatMoney(race.price.amount_cents, locale)}</AppText>
          ) : null}
          {race.is_full ? (
            <Badge tone="danger" label={`${t('races.full')} · ${t('races.waitlist')}`} />
          ) : race.registration_open ? (
            <Badge tone="success" label={t('races.places', { count: race.remaining })} />
          ) : (
            <Badge tone="warning" label={t('races.closed')} />
          )}
        </View>
        <AppText variant="caption" muted>
          {race.max_age !== null
            ? t('races.ages', { min: race.min_age, max: race.max_age })
            : t('races.agesFrom', { min: race.min_age })}
          {race.price
            ? ` · ${t('races.priceUntil', { label: race.price.label, date: formatDate(race.price.ends_at, locale) })}`
            : ''}
        </AppText>
        {children}
      </View>
    </View>
  );
}

const styles = StyleSheet.create({
  card: {
    backgroundColor: colors.surface,
    borderRadius: radius.lg,
    overflow: 'hidden',
    borderWidth: 2,
    borderColor: 'transparent',
  },
  selected: { borderColor: colors.accent },
  band: { flexDirection: 'row', alignItems: 'center', gap: spacing.md, padding: spacing.md },
  distance: { flexDirection: 'row', alignItems: 'baseline', gap: spacing.xs, minWidth: 84 },
  bandText: { flex: 1 },
  body: { padding: spacing.md, gap: spacing.sm },
  row: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    gap: spacing.sm,
    flexWrap: 'wrap',
  },
});
