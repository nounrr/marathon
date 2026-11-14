import { Ionicons } from '@expo/vector-icons';
import type { ComponentProps } from 'react';
import { StyleSheet, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { AppText } from '@/components/ui/app-text';
import { Card } from '@/components/ui/card';
import { Screen } from '@/components/ui/screen';
import { colors, radius, spacing } from '@/theme';

type Props = {
  icon: ComponentProps<typeof Ionicons>['name'];
  title: string;
  body: string;
};

/** Écran d'attente pour un module livré dans une étape suivante. */
export function ComingSoon({ icon, title, body }: Props) {
  const { t } = useTranslation();

  return (
    <Screen>
      <AppText variant="title" accessibilityRole="header">
        {title}
      </AppText>
      <Card style={styles.card}>
        <View style={styles.icon}>
          <Ionicons name={icon} size={32} color={colors.accent} />
        </View>
        <View style={styles.badge}>
          <AppText variant="caption" color={colors.primary}>
            {t('common.comingSoon')}
          </AppText>
        </View>
        <AppText muted style={styles.body}>
          {body}
        </AppText>
      </Card>
    </Screen>
  );
}

const styles = StyleSheet.create({
  card: { alignItems: 'center', paddingVertical: spacing.xl, gap: spacing.md },
  icon: {
    width: 64,
    height: 64,
    borderRadius: radius.pill,
    backgroundColor: colors.background,
    alignItems: 'center',
    justifyContent: 'center',
  },
  badge: {
    backgroundColor: colors.highlight,
    borderRadius: radius.pill,
    paddingHorizontal: spacing.md,
    paddingVertical: spacing.xs,
  },
  body: { textAlign: 'center' },
});
