import { StyleSheet, Text, type TextProps } from 'react-native';

import { isRtlLocale } from '@/i18n/locales';
import { useSettings } from '@/stores/settings';
import { arabicFont, colors, displayFont, latinFont } from '@/theme';

/**
 * display : grands titres et chiffres (condensé, majuscules).
 * section : titres de section (condensé, majuscules).
 * title : titre d'écran ou de carte (condensé).
 */
type Variant = 'display' | 'hero' | 'section' | 'title' | 'subtitle' | 'body' | 'caption' | 'label';

type Props = TextProps & {
  variant?: Variant;
  muted?: boolean;
  color?: string;
};

const LATIN: Record<Variant, string> = {
  display: displayFont.extrabold,
  hero: displayFont.bold,
  section: displayFont.bold,
  title: displayFont.bold,
  subtitle: latinFont.semibold,
  body: latinFont.regular,
  caption: latinFont.regular,
  label: latinFont.medium,
};

/** Texte de l'app : Barlow Condensed pour les titres, Inter pour le texte, IBM Plex Sans Arabic en ar et ary. */
export function AppText({ variant = 'body', muted, color, style, ...rest }: Props) {
  const rtl = useSettings((state) => isRtlLocale(state.locale));
  const bold = variant !== 'body' && variant !== 'caption' && variant !== 'label';
  const family = rtl ? (bold ? arabicFont.bold : arabicFont.regular) : LATIN[variant];

  return (
    <Text
      {...rest}
      style={[
        styles.base,
        styles[variant],
        { fontFamily: family },
        rtl && styles.noCase,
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
  // L'arabe n'a pas de majuscules ni d'espacement de lettres.
  noCase: { textTransform: 'none', letterSpacing: 0 },
  display: { fontSize: 44, lineHeight: 46, textTransform: 'uppercase', letterSpacing: 0.2 },
  hero: { fontSize: 34, lineHeight: 36, textTransform: 'uppercase', letterSpacing: 0.3 },
  section: { fontSize: 20, lineHeight: 24, textTransform: 'uppercase', letterSpacing: 0.6 },
  title: { fontSize: 24, lineHeight: 28, letterSpacing: 0.2 },
  subtitle: { fontSize: 16, lineHeight: 22 },
  body: { fontSize: 15, lineHeight: 22 },
  caption: { fontSize: 13, lineHeight: 18 },
  label: { fontSize: 13, lineHeight: 18 },
});
