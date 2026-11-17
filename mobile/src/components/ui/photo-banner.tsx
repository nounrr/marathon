import { Image, type ImageProps } from 'expo-image';
import { LinearGradient } from 'expo-linear-gradient';
import type { ReactNode } from 'react';
import { StyleSheet, View, type StyleProp, type ViewStyle } from 'react-native';

import { photoOverlay, radius, spacing } from '@/theme';

type Props = {
  source: ImageProps['source'];
  height?: number;
  rounded?: boolean;
  style?: StyleProp<ViewStyle>;
  children?: ReactNode;
};

/** Photo avec un voile sombre en bas ; le contenu (texte blanc) est posé dessus. */
export function PhotoBanner({ source, height = 180, rounded = true, style, children }: Props) {
  return (
    <View style={[styles.frame, { height }, rounded && styles.rounded, style]}>
      <Image source={source} style={StyleSheet.absoluteFill} contentFit="cover" transition={200} />
      <LinearGradient
        colors={photoOverlay}
        locations={[0.25, 0.65, 1]}
        style={StyleSheet.absoluteFill}
      />
      <View style={styles.content}>{children}</View>
    </View>
  );
}

const styles = StyleSheet.create({
  frame: { overflow: 'hidden', justifyContent: 'flex-end', backgroundColor: '#0B1B33' },
  rounded: { borderRadius: radius.lg },
  content: { padding: spacing.md, gap: spacing.xs },
});
