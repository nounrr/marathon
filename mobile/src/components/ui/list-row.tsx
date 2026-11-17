import { Ionicons } from '@expo/vector-icons';
import { Children, Fragment, isValidElement, type ComponentProps, type ReactNode } from 'react';
import { Pressable, StyleSheet, View } from 'react-native';

import { colors, radius, spacing } from '@/theme';

import { AppText } from './app-text';
import { DirectionalIcon } from './directional-icon';

type Props = {
  icon?: ComponentProps<typeof Ionicons>['name'];
  /** Couleur de l'icône (gris par défaut). */
  tint?: string;
  title: string;
  subtitle?: string;
  /** Élément à gauche à la place de l'icône (distance, avatar…). */
  leading?: ReactNode;
  trailing?: ReactNode;
  onPress?: () => void;
  danger?: boolean;
};

/** Ligne d'une liste groupée (à placer dans un ListGroup). */
export function ListRow({
  icon,
  tint,
  title,
  subtitle,
  leading,
  trailing,
  onPress,
  danger,
}: Props) {
  const content = (
    <>
      {leading ??
        (icon ? (
          <Ionicons
            name={icon}
            size={22}
            color={danger ? colors.danger : (tint ?? colors.textMuted)}
          />
        ) : null)}
      <View style={styles.text}>
        <AppText variant="subtitle" color={danger ? colors.danger : undefined}>
          {title}
        </AppText>
        {subtitle ? (
          <AppText variant="caption" muted numberOfLines={2}>
            {subtitle}
          </AppText>
        ) : null}
      </View>
      {trailing}
      {onPress ? <DirectionalIcon name="chevron-forward" size={16} color={colors.border} /> : null}
    </>
  );

  if (!onPress) {
    return <View style={styles.row}>{content}</View>;
  }

  return (
    <Pressable
      accessibilityRole="button"
      accessibilityLabel={subtitle ? `${title}, ${subtitle}` : title}
      onPress={onPress}
      style={({ pressed }) => [styles.row, pressed && styles.pressed]}
    >
      {content}
    </Pressable>
  );
}

/** Liste groupée : un seul bloc blanc, lignes séparées par un trait fin. */
export function ListGroup({ title, children }: { title?: string; children: ReactNode }) {
  const items = Children.toArray(children).filter(isValidElement);

  return (
    <View style={styles.groupWrap}>
      {title ? (
        <AppText variant="caption" muted style={styles.groupTitle}>
          {title}
        </AppText>
      ) : null}
      <View style={styles.group}>
        {items.map((item, index) => (
          <Fragment key={item.key ?? index}>
            {index > 0 ? <View style={styles.divider} /> : null}
            {item}
          </Fragment>
        ))}
      </View>
    </View>
  );
}

const styles = StyleSheet.create({
  row: {
    minHeight: 56,
    flexDirection: 'row',
    alignItems: 'center',
    gap: spacing.md,
    paddingHorizontal: spacing.md,
    paddingVertical: spacing.sm + 4,
    backgroundColor: colors.surface,
  },
  pressed: { backgroundColor: colors.background },
  text: { flex: 1, gap: 2 },
  groupWrap: { gap: spacing.xs + 2 },
  groupTitle: { paddingHorizontal: spacing.xs },
  group: {
    backgroundColor: colors.surface,
    borderRadius: radius.lg,
    borderWidth: StyleSheet.hairlineWidth,
    borderColor: colors.border,
    overflow: 'hidden',
  },
  divider: {
    height: StyleSheet.hairlineWidth,
    backgroundColor: colors.border,
    marginStart: spacing.md,
  },
});
