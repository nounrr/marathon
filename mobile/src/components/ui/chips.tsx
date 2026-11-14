import { Pressable, StyleSheet, View } from 'react-native';

import { colors, radius, spacing } from '@/theme';

import { AppText } from './app-text';

type Option<T extends string> = { value: T; label: string; disabled?: boolean };

type Props<T extends string> = {
  label?: string;
  options: readonly Option<T>[];
  /** Valeurs choisies (une seule si `multiple` est faux). */
  value: readonly T[];
  onChange: (value: T[]) => void;
  multiple?: boolean;
  error?: string;
};

/** Choix parmi quelques valeurs, sous forme de pastilles (taille, langues, compétences…). */
export function Chips<T extends string>({
  label,
  options,
  value,
  onChange,
  multiple,
  error,
}: Props<T>) {
  const toggle = (option: T) => {
    if (!multiple) {
      onChange([option]);
      return;
    }
    onChange(value.includes(option) ? value.filter((item) => item !== option) : [...value, option]);
  };

  return (
    <View style={styles.wrapper}>
      {label ? (
        <AppText variant="caption" style={styles.label}>
          {label}
        </AppText>
      ) : null}
      <View style={styles.row} accessibilityRole={multiple ? undefined : 'radiogroup'}>
        {options.map((option) => {
          const selected = value.includes(option.value);
          return (
            <Pressable
              key={option.value}
              accessibilityRole={multiple ? 'checkbox' : 'radio'}
              accessibilityState={{ selected, checked: selected, disabled: option.disabled }}
              accessibilityLabel={option.label}
              disabled={option.disabled}
              onPress={() => toggle(option.value)}
              style={[styles.chip, selected && styles.selected, option.disabled && styles.disabled]}
            >
              <AppText
                variant="caption"
                color={selected ? colors.onPrimary : colors.text}
                style={styles.chipLabel}
              >
                {option.label}
              </AppText>
            </Pressable>
          );
        })}
      </View>
      {error ? (
        <AppText variant="caption" color={colors.danger}>
          {error}
        </AppText>
      ) : null}
    </View>
  );
}

const styles = StyleSheet.create({
  wrapper: { gap: spacing.xs },
  label: { fontWeight: '600' },
  row: { flexDirection: 'row', flexWrap: 'wrap', gap: spacing.sm },
  chip: {
    minHeight: 40,
    justifyContent: 'center',
    paddingHorizontal: spacing.md,
    borderRadius: radius.pill,
    borderWidth: 1.5,
    borderColor: colors.border,
    backgroundColor: colors.surface,
  },
  selected: { backgroundColor: colors.primary, borderColor: colors.primary },
  disabled: { opacity: 0.4 },
  chipLabel: { fontWeight: '600' },
});
