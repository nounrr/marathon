import { Ionicons } from '@expo/vector-icons';
import type { ComponentProps, ReactNode } from 'react';
import { Pressable, StyleSheet, View } from 'react-native';

import { colors, radius, spacing } from '@/theme';

import { AppText } from './app-text';
import { DirectionalIcon } from './directional-icon';

type Props = {
  icon?: ComponentProps<typeof Ionicons>['name'];
  /** Conservé pour compatibilité : toutes les icônes sont bleues, sauf les actions destructives. */
  tint?: string;
  title: string;
  subtitle?: string;
  trailing?: ReactNode;
  onPress?: () => void;
  danger?: boolean;
};

/** Ligne de liste sobre : icône bleue sur fond bleu clair, titre, sous-titre, chevron. */
export function ListRow({ icon, title, subtitle, trailing, onPress, danger }: Props) {
  const tone = danger ? colors.danger : colors.primary;
  const content = (
    <>
      {icon ? (
        <View
          style={[
            styles.icon,
            { backgroundColor: danger ? colors.dangerSoft : colors.primarySoft },
          ]}
        >
          <Ionicons name={icon} size={20} color={tone} />
        </View>
      ) : null}
      <View style={styles.text}>
        <AppText variant="subtitle" color={danger ? colors.danger : undefined} style={styles.title}>
          {title}
        </AppText>
        {subtitle ? (
          <AppText variant="caption" muted numberOfLines={2}>
            {subtitle}
          </AppText>
        ) : null}
      </View>
      {trailing}
      {onPress && !trailing ? (
        <DirectionalIcon name="chevron-forward" size={18} color={colors.textMuted} />
      ) : null}
    </>
  );

  if (!onPress) {
    return <View style={styles.row}>{content}</View>;
  }

  return (
    <Pressable
      accessibilityRole="button"
      accessibilityLabel={subtitle ? `${title}, ${subtitle}` : title}
      onPress={onPress}
      style={({ pressed }) => [styles.row, pressed && styles.pressed]}
    >
      {content}
    </Pressable>
  );
}

const styles = StyleSheet.create({
  row: {
    minHeight: 64,
    flexDirection: 'row',
    alignItems: 'center',
    gap: spacing.md,
    backgroundColor: colors.surface,
    borderRadius: radius.lg,
    borderWidth: 1,
    borderColor: colors.border,
    paddingHorizontal: spacing.md,
    paddingVertical: spacing.sm + 4,
  },
  pressed: { backgroundColor: colors.background },
  icon: {
    width: 40,
    height: 40,
    borderRadius: radius.md,
    alignItems: 'center',
    justifyContent: 'center',
  },
  text: { flex: 1, gap: 2 },
  title: { fontSize: 16 },
});
