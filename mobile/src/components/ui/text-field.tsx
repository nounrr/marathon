import { StyleSheet, TextInput, View, type TextInputProps } from 'react-native';

import { isRtlLocale } from '@/i18n/locales';
import { useSettings } from '@/stores/settings';
import { arabicFont, colors, fontSize, latinFont, radius, spacing } from '@/theme';

import { AppText } from './app-text';

type Props = TextInputProps & {
  label: string;
  error?: string;
  hint?: string;
  /** Force le sens gauche à droite (email, téléphone, date, code). */
  ltr?: boolean;
};

export function TextField({ label, error, hint, ltr, style, ...rest }: Props) {
  const rtl = useSettings((state) => isRtlLocale(state.locale));

  return (
    <View style={styles.wrapper}>
      <AppText variant="caption" style={styles.label}>
        {label}
      </AppText>
      <TextInput
        accessibilityLabel={label}
        placeholderTextColor={colors.textMuted}
        style={[
          styles.input,
          { fontFamily: rtl && !ltr ? arabicFont.regular : latinFont.regular },
          ltr && styles.ltr,
          error ? styles.inputError : null,
          style,
        ]}
        {...rest}
      />
      {error ? (
        <AppText variant="caption" color={colors.danger} accessibilityLiveRegion="polite">
          {error}
        </AppText>
      ) : hint ? (
        <AppText variant="caption" muted>
          {hint}
        </AppText>
      ) : null}
    </View>
  );
}

const styles = StyleSheet.create({
  wrapper: { gap: spacing.xs },
  label: { fontWeight: '600', color: colors.text },
  input: {
    minHeight: 52,
    borderRadius: radius.md,
    borderWidth: 1,
    borderColor: colors.border,
    backgroundColor: colors.surface,
    paddingHorizontal: spacing.md,
    paddingVertical: spacing.sm + 2,
    fontSize: fontSize.body,
    color: colors.text,
    textAlign: 'auto',
  },
  ltr: { writingDirection: 'ltr', textAlign: 'left' },
  inputError: { borderColor: colors.danger },
});
