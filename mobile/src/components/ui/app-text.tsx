import { StyleSheet, Text, type TextProps } from 'react-native';

import { isRtlLocale } from '@/i18n/locales';
import { useSettings } from '@/stores/settings';
import { arabicFont, colors, fontSize } from '@/theme';

type Variant = 'hero' | 'title' | 'subtitle' | 'body' | 'caption';

type Props = TextProps & {
  variant?: Variant;
  muted?: boolean;
  color?: string;
};

const BOLD: readonly Variant[] = ['hero', 'title', 'subtitle'];

/** Texte de l'app : tailles de la charte, police arabe en ar et ary. */
export function AppText({ variant = 'body', muted, color, style, ...rest }: Props) {
  const locale = useSettings((state) => state.locale);
  const bold = BOLD.includes(variant);
  const arabic = isRtlLocale(locale)
    ? { fontFamily: bold ? arabicFont.bold : arabicFont.regular, fontWeight: undefined }
    : null;

  return (
    <Text
      {...rest}
      style={[
        styles.base,
        styles[variant],
        muted && styles.muted,
        color ? { color } : null,
        arabic,
        style,
      ]}
    />
  );
}

const styles = StyleSheet.create({
  base: { color: colors.text, textAlign: 'auto' },
  muted: { color: colors.textMuted },
  hero: { fontSize: fontSize.hero, lineHeight: 40, fontWeight: '700' },
  title: { fontSize: fontSize.title, lineHeight: 34, fontWeight: '700' },
  subtitle: { fontSize: fontSize.subtitle, lineHeight: 28, fontWeight: '600' },
  body: { fontSize: fontSize.body, lineHeight: 26 },
  caption: { fontSize: fontSize.caption, lineHeight: 20 },
});
