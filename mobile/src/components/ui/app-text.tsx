import { StyleSheet, Text, type TextProps } from 'react-native';

import { isRtlLocale } from '@/i18n/locales';
import { useSettings } from '@/stores/settings';
import { arabicFont, colors, fontSize, latinFont } from '@/theme';

type Variant = 'hero' | 'title' | 'subtitle' | 'body' | 'caption' | 'label';

type Props = TextProps & {
  variant?: Variant;
  muted?: boolean;
  color?: string;
};

const LATIN: Record<Variant, string> = {
  hero: latinFont.bold,
  title: latinFont.bold,
  subtitle: latinFont.semibold,
  body: latinFont.regular,
  caption: latinFont.regular,
  label: latinFont.semibold,
};

/** Texte de l'app : Inter en alphabet latin, IBM Plex Sans Arabic en ar et ary. */
export function AppText({ variant = 'body', muted, color, style, ...rest }: Props) {
  const rtl = useSettings((state) => isRtlLocale(state.locale));
  const bold = variant !== 'body' && variant !== 'caption';
  const family = rtl ? (bold ? arabicFont.bold : arabicFont.regular) : LATIN[variant];

  return (
    <Text
      {...rest}
      style={[
        styles.base,
        styles[variant],
        { fontFamily: family },
        muted && styles.muted,
        color ? { color } : null,
        style,
      ]}
    />
  );
}

const styles = StyleSheet.create({
  base: { color: colors.text, textAlign: 'auto' },
  muted: { color: colors.textMuted },
  hero: { fontSize: fontSize.hero, lineHeight: 34, letterSpacing: -0.4 },
  title: { fontSize: fontSize.title, lineHeight: 28, letterSpacing: -0.3 },
  subtitle: { fontSize: fontSize.subtitle, lineHeight: 24, letterSpacing: -0.1 },
  body: { fontSize: fontSize.body, lineHeight: 22 },
  caption: { fontSize: fontSize.caption, lineHeight: 18 },
  label: { fontSize: 12, lineHeight: 16, letterSpacing: 0.6, textTransform: 'uppercase' },
});
