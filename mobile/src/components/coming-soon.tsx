import { Ionicons } from '@expo/vector-icons';
import type { ComponentProps } from 'react';
import { StyleSheet, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { AppText } from '@/components/ui/app-text';
import { Card } from '@/components/ui/card';
import { PageHeader } from '@/components/ui/page-header';
import { Screen } from '@/components/ui/screen';
import { colors, radius, spacing } from '@/theme';

type Props = {
  icon: ComponentProps<typeof Ionicons>['name'];
  title: string;
  subtitle: string;
  features: readonly string[];
};

/** Écran d'attente pour un module livré dans une étape suivante. */
export function ComingSoon({ icon, title, subtitle, features }: Props) {
  const { t } = useTranslation();

  return (
    <Screen header={<PageHeader title={title} subtitle={subtitle} icon={icon} />}>
      <Card style={styles.card}>
        <View style={styles.badge}>
          <Ionicons name="time-outline" size={16} color={colors.primary} />
          <AppText variant="caption" color={colors.primary} style={styles.badgeLabel}>
            {t('common.comingSoon')}
          </AppText>
        </View>
        {features.map((feature) => (
          <View key={feature} style={styles.row}>
            <View style={styles.check}>
              <Ionicons name="checkmark" size={16} color={colors.accent} />
            </View>
            <AppText style={styles.feature}>{feature}</AppText>
          </View>
        ))}
      </Card>
    </Screen>
  );
}

const styles = StyleSheet.create({
  card: { padding: spacing.lg, gap: spacing.md },
  badge: {
    flexDirection: 'row',
    alignItems: 'center',
    alignSelf: 'flex-start',
    gap: spacing.xs,
    backgroundColor: colors.highlight,
    borderRadius: radius.pill,
    paddingHorizontal: spacing.md,
    paddingVertical: spacing.xs,
  },
  badgeLabel: { fontWeight: '700' },
  row: { flexDirection: 'row', alignItems: 'center', gap: spacing.md },
  check: {
    width: 32,
    height: 32,
    borderRadius: radius.pill,
    backgroundColor: 'rgba(19, 163, 168, 0.12)',
    alignItems: 'center',
    justifyContent: 'center',
  },
  feature: { flex: 1 },
});
