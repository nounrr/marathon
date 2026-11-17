import { useRouter } from 'expo-router';
import { StyleSheet, View } from 'react-native';
import { useTranslation } from 'react-i18next';
import QRCode from 'react-native-qrcode-svg';

import { errorMessage } from '@/api/client';
import {
  fetchVolunteerCertificateUrl,
  useMyTasks,
  useSetTaskStatus,
  useVolunteerGroups,
  useVolunteerPoints,
  useVolunteerProfile,
  useVolunteerQr,
} from '@/api/volunteer';
import { AuthGate } from '@/components/auth-gate';
import { TaskItem } from '@/components/task-item';
import { VolunteerApplication } from '@/components/volunteer-application';
import { AppText } from '@/components/ui/app-text';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Banner, EmptyState, ErrorState, Loading } from '@/components/ui/feedback';
import { ListRow } from '@/components/ui/list-row';
import { PageHeader } from '@/components/ui/page-header';
import { PhotoBanner } from '@/components/ui/photo-banner';
import { Screen } from '@/components/ui/screen';
import { openLink } from '@/lib/files';
import { formatDateTime } from '@/lib/format';
import { useAuth } from '@/stores/auth';
import { useSettings } from '@/stores/settings';
import { colors, palette, radius, spacing } from '@/theme';
import { photos } from '@/theme/photos';

export default function VolunteerScreen() {
  const { t } = useTranslation();
  const router = useRouter();
  const token = useAuth((state) => state.token);
  const locale = useSettings((state) => state.locale);
  const profile = useVolunteerProfile();
  const active = profile.data?.status === 'approved' || profile.data?.status === 'assigned';
  const groups = useVolunteerGroups(active);
  const tasks = useMyTasks(active);
  const qr = useVolunteerQr(active);
  const points = useVolunteerPoints(active);
  const setStatus = useSetTaskStatus();

  const header = <PageHeader title={t('volunteer.title')} subtitle={t('volunteer.subtitle')} />;

  if (token === null) {
    return (
      <Screen header={header}>
        <PhotoBanner source={photos.volunteers} height={150}>
          <AppText variant="title" color={palette.white}>
            {t('vol.applyTitle')}
          </AppText>
          <AppText color={palette.white}>{t('volunteer.subtitle')}</AppText>
        </PhotoBanner>
        <AuthGate icon="hand-left-outline" body={t('vol.loginBody')} />
      </Screen>
    );
  }
  if (profile.isPending) {
    return (
      <Screen header={header}>
        <Loading />
      </Screen>
    );
  }
  if (profile.isError) {
    return (
      <Screen header={header}>
        <ErrorState error={profile.error} onRetry={() => void profile.refetch()} />
      </Screen>
    );
  }

  const status = profile.data?.status;

  return (
    <Screen header={header}>
      <PhotoBanner source={photos.volunteers} height={150}>
        <AppText variant="title" color={palette.white}>
          {t('vol.applyTitle')}
        </AppText>
        <AppText color={palette.white}>{t('volunteer.subtitle')}</AppText>
      </PhotoBanner>
      {status === undefined ? <VolunteerApplication /> : null}
      {status === 'applied' ? (
        <Card>
          <EmptyState icon="hourglass" title={t('vol.applied')} body={t('vol.appliedBody')} />
        </Card>
      ) : null}
      {status === 'rejected' ? (
        <Card>
          <EmptyState icon="heart" title={t('vol.rejected')} body={t('vol.rejectedBody')} />
        </Card>
      ) : null}
      {status === 'approved' && groups.data?.length === 0 ? (
        <Card>
          <EmptyState
            icon="checkmark-circle"
            title={t('vol.approvedNoGroup')}
            body={t('vol.approvedNoGroupBody')}
          />
        </Card>
      ) : null}

      {active ? (
        <>
          {groups.data?.map((group) => (
            <ListRow
              key={group.id}
              icon={group.my_role === 'lead' ? 'star' : 'people'}
              tint={group.color}
              title={group.name}
              subtitle={`${group.zone ?? ''}${group.zone ? ' · ' : ''}${formatDateTime(group.shift.starts_at, locale)}`}
              onPress={() =>
                router.push({ pathname: '/volunteer/group/[id]', params: { id: group.id } })
              }
            />
          ))}

          <AppText variant="subtitle" accessibilityRole="header">
            {t('vol.myTasks')}
          </AppText>
          {tasks.isError ? <Banner tone="danger">{errorMessage(tasks.error, t)}</Banner> : null}
          {tasks.data?.length === 0 ? <AppText muted>{t('vol.noTasks')}</AppText> : null}
          {tasks.data?.map((task) => (
            <TaskItem
              key={task.id}
              task={task}
              onToggle={(next) => setStatus.mutate({ taskId: task.id, status: next })}
            />
          ))}

          <Card style={styles.qrCard}>
            <AppText variant="subtitle">{t('vol.myQr')}</AppText>
            {qr.data ? (
              <View
                style={styles.qr}
                accessible
                accessibilityRole="image"
                accessibilityLabel={t('vol.myQr')}
              >
                <QRCode
                  value={qr.data}
                  size={200}
                  color={colors.primary}
                  backgroundColor={palette.white}
                />
              </View>
            ) : (
              <Loading />
            )}
            <AppText variant="caption" muted style={styles.center}>
              {t('vol.qrHint')}
            </AppText>
          </Card>

          {points.data ? (
            <Card style={styles.card}>
              <AppText variant="title" color={colors.action}>
                {t('vol.points', { count: points.data.points })}
              </AppText>
              <AppText muted>
                {t('vol.pointsHint', {
                  done: points.data.completed_shifts,
                  per: points.data.shifts_per_free_bib,
                })}
              </AppText>
              {profile.data?.has_certificate ? (
                <Button
                  variant="outline"
                  label={t('vol.certificate')}
                  onPress={() => void fetchVolunteerCertificateUrl().then(openLink)}
                />
              ) : null}
            </Card>
          ) : null}

          <Button
            variant="danger"
            label={t('vol.help')}
            onPress={() => router.push('/volunteer/help')}
          />
        </>
      ) : null}
    </Screen>
  );
}

const styles = StyleSheet.create({
  card: { padding: spacing.lg, gap: spacing.sm },
  qrCard: { padding: spacing.lg, gap: spacing.md, alignItems: 'center' },
  qr: { padding: spacing.md, backgroundColor: palette.white, borderRadius: radius.md },
  center: { textAlign: 'center' },
});
