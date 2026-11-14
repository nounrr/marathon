import { Ionicons } from '@expo/vector-icons';
import { useRouter } from 'expo-router';
import { StyleSheet, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { usePing } from '@/api/meta';
import { AppText } from '@/components/ui/app-text';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { DirectionalIcon } from '@/components/ui/directional-icon';
import { Screen } from '@/components/ui/screen';
import { colors, radius, spacing } from '@/theme';

export default function HomeScreen() {
  const { t } = useTranslation();
  const router = useRouter();
  const ping = usePing();

  const status = ping.isPending
    ? { label: t('home.serverChecking'), color: colors.textMuted, icon: 'ellipse-outline' as const }
    : ping.isSuccess
      ? { label: t('home.serverOnline'), color: colors.success, icon: 'checkmark-circle' as const }
      : { label: t('home.serverOffline'), color: colors.danger, icon: 'alert-circle' as const };

  return (
    <Screen>
      <View style={styles.hero}>
        <AppText variant="caption" color={colors.highlight}>
          {t('home.welcome')}
        </AppText>
        <AppText variant="hero" color={colors.onPrimary} accessibilityRole="header">
          {t('common.appName')}
        </AppText>
        <AppText color={colors.onPrimary}>{t('common.tagline')}</AppText>
        <View style={styles.wave} />
      </View>

      <Card>
        <AppText>{t('home.intro')}</AppText>
        <Button label={t('home.discover')} onPress={() => router.push('/races')} />
      </Card>

      <Card>
        <AppText variant="caption" muted>
          {t('home.serverStatus')}
        </AppText>
        <View style={styles.statusRow}>
          <Ionicons name={status.icon} size={22} color={status.color} />
          <AppText style={styles.statusLabel}>{status.label}</AppText>
          {ping.isError ? (
            <DirectionalIcon
              name="refresh"
              size={22}
              color={colors.primary}
              accessibilityRole="button"
              accessibilityLabel={t('common.retry')}
              onPress={() => void ping.refetch()}
            />
          ) : null}
        </View>
      </Card>
    </Screen>
  );
}

const styles = StyleSheet.create({
  hero: {
    backgroundColor: colors.primary,
    borderRadius: radius.lg,
    padding: spacing.lg,
    paddingBottom: spacing.xl,
    gap: spacing.xs,
    overflow: 'hidden',
  },
  wave: {
    position: 'absolute',
    bottom: 0,
    start: 0,
    end: 0,
    height: 8,
    backgroundColor: colors.accent,
  },
  statusRow: { flexDirection: 'row', alignItems: 'center', gap: spacing.sm },
  statusLabel: { flex: 1 },
});
