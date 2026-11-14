import { Ionicons } from '@expo/vector-icons';
import { LinearGradient } from 'expo-linear-gradient';
import type { ComponentProps, ReactNode } from 'react';
import { useRouter } from 'expo-router';
import { Pressable, StyleSheet, View } from 'react-native';
import { useTranslation } from 'react-i18next';
import { useSafeAreaInsets } from 'react-native-safe-area-context';

import { colors, gradients, palette, radius, spacing } from '@/theme';

import { AppText } from './app-text';
import { DirectionalIcon } from './directional-icon';

type Props = {
  title: string;
  subtitle?: string;
  eyebrow?: string;
  icon?: ComponentProps<typeof Ionicons>['name'];
  large?: boolean;
  /** Affiche un bouton retour (écrans ouverts depuis un onglet). */
  back?: boolean;
  children?: ReactNode;
};

/** En-tête en dégradé « deux mers », avec un soleil et une vague en décor. */
export function PageHeader({ title, subtitle, eyebrow, icon, large, back, children }: Props) {
  const insets = useSafeAreaInsets();
  const router = useRouter();
  const { t } = useTranslation();

  return (
    <LinearGradient
      colors={gradients.sea}
      start={{ x: 0, y: 0 }}
      end={{ x: 1, y: 1 }}
      style={[styles.header, { paddingTop: insets.top + spacing.lg }, large && styles.large]}
    >
      <View style={styles.sun} />
      <View style={styles.sunHalo} />
      {back ? (
        <Pressable
          accessibilityRole="button"
          accessibilityLabel={t('common.back')}
          hitSlop={12}
          onPress={() => (router.canGoBack() ? router.back() : router.replace('/'))}
          style={styles.back}
        >
          <DirectionalIcon name="chevron-back" size={24} color={palette.white} />
        </Pressable>
      ) : null}
      {icon ? (
        <View style={styles.icon}>
          <Ionicons name={icon} size={26} color={palette.white} />
        </View>
      ) : null}
      {eyebrow ? (
        <AppText variant="caption" color={palette.sand} style={styles.eyebrow}>
          {eyebrow}
        </AppText>
      ) : null}
      <AppText
        variant={large ? 'hero' : 'title'}
        color={colors.onPrimary}
        accessibilityRole="header"
      >
        {title}
      </AppText>
      {subtitle ? (
        <AppText color={colors.onPrimary} style={styles.subtitle}>
          {subtitle}
        </AppText>
      ) : null}
      {children}
      <View style={styles.waveBack} />
      <View style={styles.waveFront} />
    </LinearGradient>
  );
}

const styles = StyleSheet.create({
  header: {
    paddingStart: spacing.lg,
    paddingEnd: spacing.xl * 2,
    paddingBottom: spacing.xl + spacing.lg,
    gap: spacing.xs,
    overflow: 'hidden',
  },
  large: { paddingBottom: spacing.xl * 2 },
  sun: {
    position: 'absolute',
    top: -50,
    insetInlineEnd: -50,
    width: 130,
    height: 130,
    borderRadius: radius.pill,
    backgroundColor: palette.orange,
    opacity: 0.9,
  },
  sunHalo: {
    position: 'absolute',
    top: -90,
    insetInlineEnd: -90,
    width: 210,
    height: 210,
    borderRadius: radius.pill,
    backgroundColor: palette.orange,
    opacity: 0.18,
  },
  back: {
    width: 44,
    height: 44,
    borderRadius: radius.pill,
    backgroundColor: 'rgba(255, 255, 255, 0.16)',
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: spacing.sm,
  },
  icon: {
    width: 48,
    height: 48,
    borderRadius: radius.md,
    backgroundColor: 'rgba(255, 255, 255, 0.16)',
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: spacing.sm,
  },
  eyebrow: { fontWeight: '700', letterSpacing: 0.4 },
  subtitle: { opacity: 0.92, maxWidth: '80%' },
  waveBack: {
    position: 'absolute',
    bottom: -44,
    insetInlineStart: '-20%',
    width: '90%',
    height: 80,
    borderRadius: radius.pill,
    backgroundColor: 'rgba(246, 239, 226, 0.35)',
  },
  waveFront: {
    position: 'absolute',
    bottom: -52,
    insetInlineStart: '-10%',
    width: '120%',
    height: 80,
    borderRadius: radius.pill,
    backgroundColor: colors.background,
  },
});
