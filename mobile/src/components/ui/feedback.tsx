import { Ionicons } from '@expo/vector-icons';
import type { ComponentProps, ReactNode } from 'react';
import { ActivityIndicator, StyleSheet, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { errorMessage } from '@/api/client';
import { colors, radius, spacing } from '@/theme';

import { AppText } from './app-text';
import { Button } from './button';

type Tone = 'info' | 'success' | 'warning' | 'danger';

const TONES: Record<
  Tone,
  { background: string; color: string; icon: ComponentProps<typeof Ionicons>['name'] }
> = {
  info: {
    background: 'rgba(19, 163, 168, 0.12)',
    color: colors.primary,
    icon: 'information-circle',
  },
  success: {
    background: 'rgba(27, 127, 92, 0.12)',
    color: colors.success,
    icon: 'checkmark-circle',
  },
  warning: { background: 'rgba(244, 162, 89, 0.22)', color: colors.primary, icon: 'time' },
  danger: { background: 'rgba(179, 38, 30, 0.1)', color: colors.danger, icon: 'alert-circle' },
};

/** Message d'information, de succès ou d'erreur affiché dans la page. */
export function Banner({ tone = 'info', children }: { tone?: Tone; children: ReactNode }) {
  const style = TONES[tone];

  return (
    <View
      style={[styles.banner, { backgroundColor: style.background }]}
      accessibilityRole={tone === 'danger' ? 'alert' : undefined}
    >
      <Ionicons name={style.icon} size={20} color={style.color} />
      <AppText style={styles.bannerText} color={style.color}>
        {children}
      </AppText>
    </View>
  );
}

export function Badge({ label, tone = 'info' }: { label: string; tone?: Tone }) {
  const style = TONES[tone];

  return (
    <View style={[styles.badge, { backgroundColor: style.background }]}>
      <AppText variant="caption" color={style.color} style={styles.badgeText}>
        {label}
      </AppText>
    </View>
  );
}

export function Loading() {
  const { t } = useTranslation();

  return (
    <View style={styles.center} accessibilityLabel={t('common.loading')}>
      <ActivityIndicator size="large" color={colors.accent} />
    </View>
  );
}

export function EmptyState({
  icon,
  title,
  body,
  action,
}: {
  icon: ComponentProps<typeof Ionicons>['name'];
  title: string;
  body?: string;
  action?: ReactNode;
}) {
  return (
    <View style={styles.center}>
      <View style={styles.emptyIcon}>
        <Ionicons name={icon} size={30} color={colors.accent} />
      </View>
      <AppText variant="subtitle" style={styles.centerText}>
        {title}
      </AppText>
      {body ? (
        <AppText muted style={styles.centerText}>
          {body}
        </AppText>
      ) : null}
      {action}
    </View>
  );
}

export function ErrorState({ error, onRetry }: { error: unknown; onRetry?: () => void }) {
  const { t } = useTranslation();

  return (
    <View style={styles.center}>
      <Ionicons name="cloud-offline-outline" size={36} color={colors.danger} />
      <AppText style={styles.centerText}>{errorMessage(error, t)}</AppText>
      {onRetry ? <Button variant="outline" label={t('common.retry')} onPress={onRetry} /> : null}
    </View>
  );
}

const styles = StyleSheet.create({
  banner: {
    flexDirection: 'row',
    alignItems: 'flex-start',
    gap: spacing.sm,
    padding: spacing.md,
    borderRadius: radius.md,
  },
  bannerText: { flex: 1 },
  badge: {
    alignSelf: 'flex-start',
    borderRadius: radius.pill,
    paddingHorizontal: spacing.sm + 4,
    paddingVertical: 3,
  },
  badgeText: { fontWeight: '700' },
  center: { alignItems: 'center', justifyContent: 'center', gap: spacing.md, padding: spacing.xl },
  centerText: { textAlign: 'center' },
  emptyIcon: {
    width: 64,
    height: 64,
    borderRadius: radius.pill,
    backgroundColor: 'rgba(19, 163, 168, 0.12)',
    alignItems: 'center',
    justifyContent: 'center',
  },
});
