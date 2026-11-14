import { useRouter } from 'expo-router';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { useParticipants } from '@/api/auth';
import { errorMessage } from '@/api/client';
import { useJoinWaitlist, useRaces } from '@/api/races';
import type { Race } from '@/api/types';
import { RaceSummary } from '@/components/race-summary';
import { Button } from '@/components/ui/button';
import { Banner, EmptyState, ErrorState, Loading } from '@/components/ui/feedback';
import { PageHeader } from '@/components/ui/page-header';
import { Screen } from '@/components/ui/screen';
import { useAuth } from '@/stores/auth';
import { useCart } from '@/stores/cart';

export default function RacesScreen() {
  const { t } = useTranslation();
  const router = useRouter();
  const token = useAuth((state) => state.token);
  const races = useRaces();
  const participants = useParticipants();
  const waitlist = useJoinWaitlist();
  const [notice, setNotice] = useState<{
    raceId: string;
    tone: 'success' | 'danger';
    text: string;
  }>();

  const start = (race: Race) => {
    if (token === null) {
      router.push('/login');
      return;
    }
    const cart = useCart.getState();
    cart.reset();
    cart.toggleRace(race.id);
    router.push('/register-race');
  };

  const joinWaitlist = (race: Race) => {
    const me = participants.data?.find((participant) => participant.is_self);
    if (token === null || !me) {
      router.push('/login');
      return;
    }
    waitlist.mutate(
      { raceId: race.id, participantId: me.id },
      {
        onSuccess: ({ data }) =>
          setNotice({
            raceId: race.id,
            tone: 'success',
            text: t('races.waitlistJoined', { position: data.position }),
          }),
        onError: (error) =>
          setNotice({ raceId: race.id, tone: 'danger', text: errorMessage(error, t) }),
      },
    );
  };

  return (
    <Screen
      header={<PageHeader icon="flag" title={t('races.title')} subtitle={t('races.subtitle')} />}
    >
      {races.isPending ? <Loading /> : null}
      {races.isError ? (
        <ErrorState error={races.error} onRetry={() => void races.refetch()} />
      ) : null}
      {races.data?.length === 0 ? (
        <EmptyState icon="flag-outline" title={t('races.empty')} />
      ) : null}
      {races.data?.map((race) => (
        <RaceSummary key={race.id} race={race}>
          {notice?.raceId === race.id ? <Banner tone={notice.tone}>{notice.text}</Banner> : null}
          {race.is_full ? (
            <Button
              variant="outline"
              label={t('races.joinWaitlist')}
              loading={waitlist.isPending && waitlist.variables?.raceId === race.id}
              onPress={() => joinWaitlist(race)}
            />
          ) : race.registration_open ? (
            <Button label={t('races.register')} onPress={() => start(race)} />
          ) : null}
        </RaceSummary>
      ))}
    </Screen>
  );
}
