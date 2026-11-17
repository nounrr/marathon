import type { ReactNode } from 'react';
import { ScrollView, StyleSheet, View } from 'react-native';

import { colors, spacing } from '@/theme';

type Props = {
  /** Barre du haut (PageHeader), fixe au-dessus du contenu qui défile. */
  header?: ReactNode;
  children: ReactNode;
};

/** Fond sable, barre du haut fixe et contenu limité en largeur pour les tablettes. */
export function Screen({ header, children }: Props) {
  return (
    <View style={styles.root}>
      {header}
      <ScrollView
        style={styles.scrollView}
        contentContainerStyle={styles.scroll}
        showsVerticalScrollIndicator={false}
      >
        <View style={styles.content}>{children}</View>
      </ScrollView>
    </View>
  );
}

const styles = StyleSheet.create({
  root: { flex: 1, backgroundColor: colors.background },
  scrollView: { flex: 1 },
  scroll: { flexGrow: 1, paddingTop: spacing.md, paddingBottom: spacing.xl },
  content: {
    width: '100%',
    maxWidth: 640,
    alignSelf: 'center',
    paddingHorizontal: spacing.md,
    gap: spacing.md,
  },
});
