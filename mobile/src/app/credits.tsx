import { Image } from 'expo-image';
import { StyleSheet, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { AppText } from '@/components/ui/app-text';
import { Card } from '@/components/ui/card';
import { PageHeader } from '@/components/ui/page-header';
import { Screen } from '@/components/ui/screen';
import { openLink } from '@/lib/files';
import { colors, radius, spacing } from '@/theme';
import credits from '@/theme/photo-credits.json';
import { photos } from '@/theme/photos';

/** Auteurs et licences des photos par défaut (obligatoire pour les licences CC BY-SA). */
export default function CreditsScreen() {
  const { t } = useTranslation();

  return (
    <Screen header={<PageHeader back title={t('profile.photoCredits')} />}>
      {credits.map((credit) => (
        <Card key={credit.key} style={styles.row}>
          <Image
            source={photos[credit.key as keyof typeof photos]}
            style={styles.thumb}
            contentFit="cover"
          />
          <View style={styles.flex}>
            <AppText variant="subtitle" style={styles.title}>
              {credit.description}
            </AppText>
            <AppText variant="caption" muted>{`${credit.artist} · ${credit.license}`}</AppText>
            <AppText
              variant="caption"
              color={colors.primary}
              accessibilityRole="link"
              onPress={() => void openLink(credit.source)}
            >
              Wikimedia Commons
            </AppText>
          </View>
        </Card>
      ))}
    </Screen>
  );
}

const styles = StyleSheet.create({
  row: { flexDirection: 'row', alignItems: 'center', gap: spacing.md },
  thumb: { width: 72, height: 54, borderRadius: radius.sm },
  flex: { flex: 1, gap: 2 },
  title: { fontSize: 15 },
});
