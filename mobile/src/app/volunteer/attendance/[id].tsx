import { useQueryClient } from '@tanstack/react-query';
import { useLocalSearchParams } from 'expo-router';
import { StyleSheet, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { useAttendance } from '@/api/volunteer';
import { AppText } from '@/components/ui/app-text';
import { Card } from '@/components/ui/card';
import { Badge, ErrorState, Loading } from '@/components/ui/feedback';
import { PageHeader } from '@/components/ui/page-header';
import { Screen } from '@/components/ui/screen';
import { useRequireAuth } from '@/hooks/use-require-auth';
import { formatTime } from '@/lib/format';
import { useRealtime } from '@/lib/realtime';
import { useSettings } from '@/stores/settings';
import { spacing } from '@/theme';

const TONE = { present: 'success', absent: 'danger', left: 'info' } as const;
const COVERAGE_TONE = { green: 'success', orange: 'warning', red: 'danger' } as const;

/** Présences du groupe : qui est là, qui manque. */
export default function AttendanceScreen() {
  const { t } = useTranslation();
  useRequireAuth();
  const queryClient = useQueryClient();
  const locale = useSettings((state) => state.locale);
  const { id } = useLocalSearchParams<{ id: string }>();
  const attendance = useAttendance(id);

  useRealtime(`group.${id}`, {
    CheckinRecorded: () =>
      void queryClient.invalidateQueries({ queryKey: ['volunteer', 'attendance', id] }),
  });

  return (
    <Screen header={<PageHeader back icon="list" title={t('group.attendance')} />}>
      {attendance.isPending ? <Loading /> : null}
      {attendance.isError ? (
        <ErrorState error={attendance.error} onRetry={() => void attendance.refetch()} />
      ) : null}
      {attendance.data ? (
        <>
          <Badge
            tone={COVERAGE_TONE[attendance.data.coverage.level]}
            label={t('group.coverage', {
              present: attendance.data.coverage.present,
              required: attendance.data.coverage.required,
            })}
          />
          <Card style={styles.card}>
            {attendance.data.members.map((member) => (
              <View key={member.id} style={styles.row}>
                <View style={styles.flex}>
                  <AppText variant="subtitle">{member.name}</AppText>
                  {member.checked_in_at ? (
                    <AppText variant="caption" muted>
                      {`${formatTime(member.checked_in_at, locale)}${member.checked_out_at ? ` → ${formatTime(member.checked_out_at, locale)}` : ''}`}
                    </AppText>
                  ) : null}
                </View>
                <Badge tone={TONE[member.status]} label={t(`attendance.${member.status}`)} />
              </View>
            ))}
          </Card>
        </>
      ) : null}
    </Screen>
  );
}

const styles = StyleSheet.create({
  card: { padding: spacing.lg, gap: spacing.md },
  row: { flexDirection: 'row', alignItems: 'center', gap: spacing.md },
  flex: { flex: 1 },
});
