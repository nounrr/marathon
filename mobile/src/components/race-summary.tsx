import { Ionicons } from '@expo/vector-icons';
import type { ReactNode } from 'react';
import { StyleSheet, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import type { Race } from '@/api/types';
import { AppText } from '@/components/ui/app-text';
import { Badge } from '@/components/ui/feedback';
import { PhotoBanner } from '@/components/ui/photo-banner';
import { formatDate, formatDateTime, formatMoney, splitDistance } from '@/lib/format';
import { useSettings } from '@/stores/settings';
import { colors, palette, radius, shadow, spacing } from '@/theme';
import { racePhoto } from '@/theme/photos';

type Props = {
  race: Race;
  selected?: boolean;
  /** Version compacte (sans photo), pour les listes de choix. */
  compact?: boolean;
  children?: ReactNode;
};

/** Carte d'une course : photo, distance, date, prix, places restantes et âge autorisé. */
export function RaceSummary({ race, selected, compact, children }: Props) {
  const { t } = useTranslation();
  const locale = useSettings((state) => state.locale);
  const distance = splitDistance(race.distance_m, locale);

  const heading = (light: boolean) => (
    <View style={styles.heading}>
      <View style={styles.flex}>
        <AppText variant="subtitle" color={light ? palette.white : undefined}>
          {race.name}
        </AppText>
        <AppText variant="caption" color={light ? palette.white : colors.textMuted}>
          {formatDateTime(race.starts_at, locale)}
        </AppText>
      </View>
      <View style={styles.distance}>
        <AppText variant="title" color={light ? palette.white : colors.primary}>
          {distance.value}
        </AppText>
        <AppText variant="caption" color={light ? palette.white : colors.primary}>
          {t(`home.${distance.unit}`)}
        </AppText>
      </View>
      {selected ? (
        <Ionicons
          name="checkmark-circle"
          size={24}
          color={light ? palette.white : colors.primary}
        />
      ) : null}
    </View>
  );

  return (
    <View style={[styles.card, shadow, selected && styles.selected]}>
      {compact ? (
        <View style={styles.compactHead}>{heading(false)}</View>
      ) : (
        <PhotoBanner source={racePhoto(race)} height={150} rounded={false}>
          {heading(true)}
        </PhotoBanner>
      )}
      <View style={styles.body}>
        <View style={styles.row}>
          {race.price ? (
            <AppText variant="title">{formatMoney(race.price.amount_cents, locale)}</AppText>
          ) : null}
          {race.is_full ? (
            <Badge tone="danger" label={`${t('races.full')} · ${t('races.waitlist')}`} />
          ) : race.registration_open ? (
            <Badge tone="info" label={t('races.places', { count: race.remaining })} />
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
    borderWidth: 1,
    borderColor: colors.border,
  },
  selected: { borderColor: colors.primary, borderWidth: 2 },
  heading: { flexDirection: 'row', alignItems: 'flex-end', gap: spacing.md },
  compactHead: { padding: spacing.md, paddingBottom: 0 },
  flex: { flex: 1 },
  distance: { flexDirection: 'row', alignItems: 'baseline', gap: 2 },
  body: { padding: spacing.md, gap: spacing.sm },
  row: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    gap: spacing.sm,
    flexWrap: 'wrap',
  },
});
