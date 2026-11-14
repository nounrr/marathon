import Constants from 'expo-constants';
import { StyleSheet, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { LanguagePicker } from '@/components/language-picker';
import { AppText } from '@/components/ui/app-text';
import { Card } from '@/components/ui/card';
import { PageHeader } from '@/components/ui/page-header';
import { Screen } from '@/components/ui/screen';
import { useSettings } from '@/stores/settings';
import { spacing } from '@/theme';

export default function ProfileScreen() {
  const { t } = useTranslation();
  const locale = useSettings((state) => state.locale);
  const setLocale = useSettings((state) => state.setLocale);

  return (
    <Screen
      header={
        <PageHeader title={t('profile.title')} subtitle={t('profile.subtitle')} icon="person" />
      }
    >
      <Card style={styles.card}>
        <View>
          <AppText variant="subtitle">{t('profile.language')}</AppText>
          <AppText muted>{t('profile.languageHint')}</AppText>
        </View>
        <LanguagePicker value={locale} onChange={(next) => void setLocale(next)} />
        <AppText variant="caption" muted>
          {t('profile.restartNotice')}
        </AppText>
      </Card>

      <Card style={styles.card}>
        <AppText variant="subtitle">{t('profile.about')}</AppText>
        <AppText muted>
          {t('profile.version', { version: Constants.expoConfig?.version ?? '1.0.0' })}
        </AppText>
      </Card>
    </Screen>
  );
}

const styles = StyleSheet.create({
  card: { padding: spacing.lg, gap: spacing.md },
});
