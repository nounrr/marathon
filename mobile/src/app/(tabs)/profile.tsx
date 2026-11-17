import Constants from 'expo-constants';
import { useRouter } from 'expo-router';
import { StyleSheet, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { useLogout } from '@/api/auth';
import { useIncomingTransfers } from '@/api/races';
import { AuthGate } from '@/components/auth-gate';
import { LanguagePicker } from '@/components/language-picker';
import { AppText } from '@/components/ui/app-text';
import { Card } from '@/components/ui/card';
import { Badge } from '@/components/ui/feedback';
import { ListRow } from '@/components/ui/list-row';
import { PageHeader } from '@/components/ui/page-header';
import { Screen } from '@/components/ui/screen';
import { useAuth } from '@/stores/auth';
import { useSettings } from '@/stores/settings';
import { colors, spacing } from '@/theme';

export default function ProfileScreen() {
  const { t } = useTranslation();
  const router = useRouter();
  const user = useAuth((state) => state.user);
  const token = useAuth((state) => state.token);
  const locale = useSettings((state) => state.locale);
  const setLocale = useSettings((state) => state.setLocale);
  const logout = useLogout();
  const transfers = useIncomingTransfers();
  const isStaff = user?.roles.some((role) => role === 'admin' || role === 'super_admin') ?? false;

  return (
    <Screen
      header={
        <PageHeader
          title={user?.name ?? t('profile.title')}
          subtitle={user?.email ?? t('profile.subtitle')}
        />
      }
    >
      {token === null ? (
        <AuthGate icon="person-circle-outline" body={t('profile.guestBody')} />
      ) : (
        <>
          {user && !user.email_verified ? (
            <ListRow
              icon="mail-unread"
              tint={colors.highlight}
              title={t('profile.emailNotVerified')}
              subtitle={t('auth.verify')}
              onPress={() => router.push('/verify')}
            />
          ) : null}
          <ListRow
            icon="ticket"
            tint={colors.action}
            title={t('profile.myRegistrations')}
            onPress={() => router.push('/registrations')}
          />
          <ListRow
            icon="people"
            tint={colors.accent}
            title={t('profile.myParticipants')}
            onPress={() => router.push('/participants')}
          />
          <ListRow
            icon="swap-horizontal"
            title={t('profile.transfers')}
            trailing={
              transfers.data?.length ? (
                <Badge tone="warning" label={String(transfers.data.length)} />
              ) : undefined
            }
            onPress={() => router.push('/transfers')}
          />
          <ListRow
            icon="settings"
            title={t('profile.account')}
            subtitle={t('account.notifications')}
            onPress={() => router.push('/account')}
          />
          {isStaff ? (
            <ListRow
              icon="qr-code"
              tint={colors.accent}
              title={t('profile.scanBibs')}
              onPress={() => router.push('/staff/scan-bib')}
            />
          ) : null}
        </>
      )}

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

      {token !== null ? (
        <ListRow
          danger
          icon="log-out"
          title={t('profile.logout')}
          onPress={() => logout.mutate()}
        />
      ) : null}

      <ListRow
        icon="images-outline"
        title={t('profile.photoCredits')}
        onPress={() => router.push('/credits')}
      />

      <AppText variant="caption" muted style={styles.version}>
        {t('profile.version', { version: Constants.expoConfig?.version ?? '1.0.0' })}
      </AppText>
    </Screen>
  );
}

const styles = StyleSheet.create({
  card: { padding: spacing.lg, gap: spacing.md },
  version: { textAlign: 'center' },
});
