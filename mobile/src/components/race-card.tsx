import { LinearGradient } from 'expo-linear-gradient';
import { Pressable, StyleSheet, View } from 'react-native';

import { AppText } from '@/components/ui/app-text';
import { palette, radius, spacing } from '@/theme';

type Props = {
  distance: string;
  unit: string;
  name: string;
  audience: string;
  gradient: readonly [string, string, ...string[]];
  onPress: () => void;
};

export function RaceCard({ distance, unit, name, audience, gradient, onPress }: Props) {
  return (
    <Pressable
      accessibilityRole="button"
      accessibilityLabel={`${name}, ${distance} ${unit}, ${audience}`}
      onPress={onPress}
      style={({ pressed }) => [styles.pressable, pressed && styles.pressed]}
    >
      <LinearGradient
        colors={gradient}
        start={{ x: 0, y: 0 }}
        end={{ x: 1, y: 1 }}
        style={styles.card}
      >
        <View style={styles.bubble} />
        <View style={styles.badge}>
          <AppText variant="caption" color={palette.white} style={styles.badgeLabel}>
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
        <AppText color={palette.white} numberOfLines={2}>
          {name}
        </AppText>
      </LinearGradient>
    </Pressable>
  );
}

const styles = StyleSheet.create({
  pressable: { borderRadius: radius.lg },
  pressed: { opacity: 0.85, transform: [{ scale: 0.98 }] },
  card: {
    width: 160,
    height: 184,
    borderRadius: radius.lg,
    padding: spacing.md,
    justifyContent: 'space-between',
    overflow: 'hidden',
  },
  bubble: {
    position: 'absolute',
    bottom: -40,
    insetInlineEnd: -40,
    width: 130,
    height: 130,
    borderRadius: radius.pill,
    backgroundColor: 'rgba(255, 255, 255, 0.14)',
  },
  badge: {
    alignSelf: 'flex-start',
    backgroundColor: 'rgba(255, 255, 255, 0.22)',
    borderRadius: radius.pill,
    paddingHorizontal: spacing.sm + 2,
    paddingVertical: 2,
  },
  badgeLabel: { fontWeight: '700' },
  distance: { flexDirection: 'row', alignItems: 'baseline', gap: spacing.xs },
});
