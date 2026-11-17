import { useRouter } from 'expo-router';
import { useTranslation } from 'react-i18next';

import { useRegistrations } from '@/api/races';
import type { Registration } from '@/api/types';
import { Button } from '@/components/ui/button';
import { Badge, EmptyState, ErrorState, Loading } from '@/components/ui/feedback';
import { ListGroup, ListRow } from '@/components/ui/list-row';
import { PageHeader } from '@/components/ui/page-header';
import { Screen } from '@/components/ui/screen';
import { useRequireAuth } from '@/hooks/use-require-auth';
import { formatDateTime } from '@/lib/format';
import { useSettings } from '@/stores/settings';

export const STATUS_TONES: Record<
  Registration['status'],
  'success' | 'info' | 'warning' | 'danger'
> = {
  confirmed: 'success',
  paid: 'info',
  pending_payment: 'warning',
  draft: 'warning',
  cancelled: 'danger',
  refunded: 'danger',
  transferred: 'danger',
};

export default function RegistrationsScreen() {
  const { t } = useTranslation();
  const router = useRouter();
  useRequireAuth();
  const locale = useSettings((state) => state.locale);
  const registrations = useRegistrations();

  return (
    <Screen header={<PageHeader back title={t('profile.myRegistrations')} />}>
      {registrations.isPending ? <Loading /> : null}
      {registrations.isError ? (
        <ErrorState error={registrations.error} onRetry={() => void registrations.refetch()} />
      ) : null}
      {registrations.data?.length === 0 ? (
        <EmptyState
          icon="ticket-outline"
          title={t('regs.empty')}
          body={t('regs.emptyBody')}
          action={<Button label={t('races.register')} onPress={() => router.replace('/races')} />}
        />
      ) : null}
      {registrations.data && registrations.data.length > 0 ? (
        <ListGroup>
          {registrations.data.map((registration) => (
            <ListRow
              key={registration.id}
              icon={registration.race.is_kids ? 'happy' : 'ribbon'}
              title={registration.race.name}
              subtitle={`${registration.participant.first_name} ${registration.participant.last_name} · ${formatDateTime(registration.race.starts_at, locale)}`}
              trailing={
                <Badge
                  tone={STATUS_TONES[registration.status]}
                  label={t(`regs.status.${registration.status}`)}
                />
              }
              onPress={() =>
                router.push({ pathname: '/registrations/[id]', params: { id: registration.id } })
              }
            />
          ))}
        </ListGroup>
      ) : null}
    </Screen>
  );
}
