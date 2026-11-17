import { ActivityIndicator, Pressable, StyleSheet, type PressableProps } from 'react-native';

import { colors, radius, spacing } from '@/theme';

import { AppText } from './app-text';

type Variant = 'action' | 'primary' | 'outline' | 'ghost' | 'danger';

type Props = Omit<PressableProps, 'children' | 'style'> & {
  label: string;
  /** action = orange (action principale), primary = bleu, outline = contour bleu. */
  variant?: Variant;
  loading?: boolean;
};

const TEXT: Record<Variant, string> = {
  action: colors.onAction,
  primary: colors.onPrimary,
  danger: colors.onPrimary,
  outline: colors.primary,
  ghost: colors.primary,
};

export function Button({ label, variant = 'action', loading, disabled, ...rest }: Props) {
  return (
    <Pressable
      accessibilityRole="button"
      accessibilityState={{ disabled: !!disabled, busy: !!loading }}
      disabled={disabled || loading}
      style={({ pressed }) => [
        styles.base,
        styles[variant],
        (pressed || disabled) && styles.dimmed,
      ]}
      {...rest}
    >
      {loading ? (
        <ActivityIndicator color={TEXT[variant]} />
      ) : (
        <AppText variant="subtitle" color={TEXT[variant]} style={styles.label}>
          {label}
        </AppText>
      )}
    </Pressable>
  );
}

const styles = StyleSheet.create({
  base: {
    minHeight: 50,
    borderRadius: radius.md,
    paddingHorizontal: spacing.lg,
    alignItems: 'center',
    justifyContent: 'center',
  },
  label: { fontSize: 16 },
  action: { backgroundColor: colors.action },
  primary: { backgroundColor: colors.primary },
  danger: { backgroundColor: colors.danger },
  outline: { borderWidth: 1.5, borderColor: colors.primary, backgroundColor: colors.surface },
  ghost: { backgroundColor: colors.primarySoft },
  dimmed: { opacity: 0.6 },
});
