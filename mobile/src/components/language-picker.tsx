import { Ionicons } from '@expo/vector-icons';
import { Pressable, StyleSheet, View } from 'react-native';

import { AppText } from '@/components/ui/app-text';
import { LOCALE_NAMES, LOCALES, type Locale } from '@/i18n/locales';
import { colors, radius, spacing } from '@/theme';

type Props = {
  value: Locale;
  onChange: (locale: Locale) => void;
};

export function LanguagePicker({ value, onChange }: Props) {
  return (
    <View accessibilityRole="radiogroup" style={styles.list}>
      {LOCALES.map((locale) => {
        const selected = locale === value;
        return (
          <Pressable
            key={locale}
            accessibilityRole="radio"
            accessibilityState={{ selected }}
            accessibilityLabel={LOCALE_NAMES[locale]}
            onPress={() => onChange(locale)}
            style={[styles.row, selected && styles.selected]}
          >
            <AppText variant="subtitle">{LOCALE_NAMES[locale]}</AppText>
            <Ionicons
              name={selected ? 'checkmark-circle' : 'ellipse-outline'}
              size={24}
              color={selected ? colors.accent : colors.textMuted}
            />
          </Pressable>
        );
      })}
    </View>
  );
}

const styles = StyleSheet.create({
  list: { gap: spacing.sm },
  row: {
    minHeight: 52,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingHorizontal: spacing.md,
    borderRadius: radius.md,
    borderWidth: 1.5,
    borderColor: colors.border,
  },
  selected: { borderColor: colors.accent, backgroundColor: 'rgba(19, 163, 168, 0.08)' },
});
