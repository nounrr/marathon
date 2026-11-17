import { Image } from 'expo-image';
import { useRouter } from 'expo-router';
import type { ReactNode } from 'react';
import { Pressable, StyleSheet, View } from 'react-native';
import { useTranslation } from 'react-i18next';
import { useSafeAreaInsets } from 'react-native-safe-area-context';

import { brand, palette, radius, spacing } from '@/theme';

import { AppText } from './app-text';
import { DirectionalIcon } from './directional-icon';

const LOGO = require('../../../assets/images/logo.png');
/** Proportions du logo officiel (largeur / hauteur). */
const LOGO_RATIO = 1140 / 546;

type Props = {
  title: string;
  subtitle?: string;
  /** Petite ligne au-dessus du titre (étape, rôle, salutation). */
  eyebrow?: string;
  /** Accueil : logo seul, un peu plus grand, sans titre. */
  large?: boolean;
  /** Bouton retour (écrans ouverts depuis un onglet) ; sans lui, le logo est affiché. */
  back?: boolean;
  /** Élément affiché à droite de la barre (bouton, badge). */
  children?: ReactNode;
};

/**
 * Barre du haut compacte, aux couleurs du logo : fond noir, filets bleu et jaune.
 * Elle reste fixe en haut de l'écran (voir Screen).
 */
export function PageHeader({ title, subtitle, eyebrow, large, back, children }: Props) {
  const insets = useSafeAreaInsets();
  const router = useRouter();
  const { t } = useTranslation();
  const logoHeight = large ? 48 : 34;

  return (
    <View style={[styles.bar, { paddingTop: insets.top + spacing.sm }]}>
      <View style={styles.row}>
        {back ? (
          <Pressable
            accessibilityRole="button"
            accessibilityLabel={t('common.back')}
            hitSlop={10}
            onPress={() => (router.canGoBack() ? router.back() : router.replace('/'))}
            style={styles.back}
          >
            <DirectionalIcon name="chevron-back" size={22} color={palette.white} />
          </Pressable>
        ) : (
          <Image
            source={LOGO}
            style={{ height: logoHeight, width: logoHeight * LOGO_RATIO }}
            contentFit="contain"
            accessibilityLabel={t('common.appName')}
          />
        )}

        <View style={styles.text}>
          {eyebrow ? (
            <AppText variant="caption" color={brand.yellow} numberOfLines={1} style={styles.bold}>
              {eyebrow}
            </AppText>
          ) : null}
          {large ? null : (
            <AppText
              variant="subtitle"
              color={palette.white}
              numberOfLines={1}
              accessibilityRole="header"
            >
              {title}
            </AppText>
          )}
          {subtitle ? (
            <AppText variant="caption" color={brand.muted} numberOfLines={1}>
              {subtitle}
            </AppText>
          ) : null}
        </View>

        {children ? <View style={styles.trailing}>{children}</View> : null}
      </View>

      <View style={styles.stripes}>
        <View style={[styles.stripe, { backgroundColor: brand.blue }]} />
        <View style={[styles.stripe, styles.thin, { backgroundColor: brand.yellow }]} />
      </View>
    </View>
  );
}

const styles = StyleSheet.create({
  bar: { backgroundColor: brand.black },
  row: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: spacing.sm + 4,
    minHeight: 52,
    paddingHorizontal: spacing.md,
    paddingBottom: spacing.sm,
  },
  back: {
    width: 36,
    height: 36,
    borderRadius: radius.pill,
    backgroundColor: 'rgba(255, 255, 255, 0.14)',
    alignItems: 'center',
    justifyContent: 'center',
  },
  text: { flex: 1, justifyContent: 'center' },
  bold: { fontWeight: '700' },
  trailing: { flexShrink: 0 },
  stripes: { gap: 2, paddingBottom: 2 },
  stripe: { height: 3 },
  thin: { height: 2 },
});
