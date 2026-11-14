import type { ReactNode } from 'react';
import { ScrollView, StyleSheet, View } from 'react-native';

import { colors, spacing } from '@/theme';

type Props = {
  /** En-tête pleine largeur (PageHeader), affiché au-dessus du contenu. */
  header?: ReactNode;
  children: ReactNode;
};

/** Fond sable, en-tête pleine largeur et contenu limité en largeur pour les tablettes. */
export function Screen({ header, children }: Props) {
  return (
    <ScrollView
      style={styles.root}
      contentContainerStyle={styles.scroll}
      showsVerticalScrollIndicator={false}
    >
      {header}
      <View style={styles.content}>{children}</View>
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  root: { flex: 1, backgroundColor: colors.background },
  scroll: { flexGrow: 1, paddingBottom: spacing.xl },
  content: {
    width: '100%',
    maxWidth: 640,
    alignSelf: 'center',
    paddingHorizontal: spacing.md,
    gap: spacing.md,
  },
});
