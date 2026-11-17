import { Pressable, StyleSheet, View } from 'react-native';

import { AppText } from '@/components/ui/app-text';
import { PhotoBanner } from '@/components/ui/photo-banner';
import { palette, radius, spacing } from '@/theme';
import type { Photo } from '@/theme/photos';

type Props = {
  distance: string;
  unit: string;
  name: string;
  audience: string;
  photo: Photo;
  onPress: () => void;
};

/** Carte photo d'une épreuve (carrousel de l'accueil). */
export function RaceCard({ distance, unit, name, audience, photo, onPress }: Props) {
  return (
    <Pressable
      accessibilityRole="button"
      accessibilityLabel={`${name}, ${distance} ${unit}, ${audience}`}
      onPress={onPress}
      style={({ pressed }) => [styles.pressable, pressed && styles.pressed]}
    >
      <PhotoBanner source={photo} height={200} style={styles.card}>
        <View style={styles.badge}>
          <AppText variant="label" color={palette.white}>
            {audience}
          </AppText>
        </View>
        <View style={styles.distance}>
          <AppText variant="hero" color={palette.white}>
            {distance}
          </AppText>
          <AppText variant="subtitle" color={palette.white}>
            {unit}
          </AppText>
        </View>
        <AppText variant="caption" color={palette.white} numberOfLines={1}>
          {name}
        </AppText>
      </PhotoBanner>
    </Pressable>
  );
}

const styles = StyleSheet.create({
  pressable: { borderRadius: radius.lg },
  pressed: { opacity: 0.9 },
  card: { width: 168 },
  badge: {
    alignSelf: 'flex-start',
    backgroundColor: palette.orange,
    borderRadius: radius.sm,
    paddingHorizontal: spacing.sm,
    paddingVertical: 2,
    marginBottom: spacing.xs,
  },
  distance: { flexDirection: 'row', alignItems: 'baseline', gap: spacing.xs },
});
