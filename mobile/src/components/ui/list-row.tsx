import { Ionicons } from '@expo/vector-icons';
import type { ComponentProps, ReactNode } from 'react';
import { Pressable, StyleSheet, View } from 'react-native';

import { colors, radius, shadow, spacing } from '@/theme';

import { AppText } from './app-text';
import { DirectionalIcon } from './directional-icon';

type Props = {
  icon?: ComponentProps<typeof Ionicons>['name'];
  tint?: string;
  title: string;
  subtitle?: string;
  trailing?: ReactNode;
  onPress?: () => void;
  danger?: boolean;
};

/** Ligne de liste : icône, titre, sous-titre et chevron si elle ouvre un écran. */
export function ListRow({
  icon,
  tint = colors.primary,
  title,
  subtitle,
  trailing,
  onPress,
  danger,
}: Props) {
  const content = (
    <>
      {icon ? (
        <View style={[styles.icon, { backgroundColor: danger ? colors.danger : tint }]}>
          <Ionicons name={icon} size={20} color={colors.onPrimary} />
        </View>
      ) : null}
      <View style={styles.text}>
        <AppText variant="subtitle" color={danger ? colors.danger : undefined}>
          {title}
        </AppText>
        {subtitle ? (
          <AppText variant="caption" muted>
            {subtitle}
          </AppText>
        ) : null}
      </View>
      {trailing}
      {onPress && !trailing ? (
        <DirectionalIcon name="chevron-forward" size={20} color={colors.textMuted} />
      ) : null}
    </>
  );

  if (!onPress) {
    return <View style={[styles.row, shadow]}>{content}</View>;
  }

  return (
    <Pressable
      accessibilityRole="button"
      accessibilityLabel={subtitle ? `${title}, ${subtitle}` : title}
      onPress={onPress}
      style={({ pressed }) => [styles.row, shadow, pressed && styles.pressed]}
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
    paddingHorizontal: spacing.md,
    paddingVertical: spacing.sm + 2,
  },
  pressed: { opacity: 0.8 },
  icon: {
    width: 40,
    height: 40,
    borderRadius: radius.md,
    alignItems: 'center',
    justifyContent: 'center',
  },
  text: { flex: 1 },
});
