import { ActivityIndicator, Pressable, StyleSheet, type PressableProps } from 'react-native';

import { colors, radius, spacing } from '@/theme';

import { AppText } from './app-text';

type Props = Omit<PressableProps, 'children' | 'style'> & {
  label: string;
  variant?: 'action' | 'outline' | 'primary' | 'danger';
  loading?: boolean;
};

export function Button({ label, variant = 'action', loading, disabled, ...rest }: Props) {
  const outline = variant === 'outline';

  return (
    <Pressable
      accessibilityRole="button"
      accessibilityState={{ disabled: !!disabled, busy: !!loading }}
      disabled={disabled || loading}
      style={({ pressed }) => [
        styles.base,
        outline ? styles.outline : styles[variant],
        (pressed || disabled) && styles.dimmed,
      ]}
      {...rest}
    >
      {loading ? (
        <ActivityIndicator color={outline ? colors.primary : colors.onAction} />
      ) : (
        <AppText variant="subtitle" color={outline ? colors.primary : colors.onAction}>
          {label}
        </AppText>
      )}
    </Pressable>
  );
}

const styles = StyleSheet.create({
  base: {
    minHeight: 52,
    borderRadius: radius.pill,
    paddingHorizontal: spacing.lg,
    alignItems: 'center',
    justifyContent: 'center',
  },
  action: { backgroundColor: colors.action },
  primary: { backgroundColor: colors.primary },
  danger: { backgroundColor: colors.danger },
  outline: { borderWidth: 2, borderColor: colors.primary },
  dimmed: { opacity: 0.7 },
});
