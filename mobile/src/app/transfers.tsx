import { useRouter } from 'expo-router';
import * as WebBrowser from 'expo-web-browser';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { useParticipants } from '@/api/auth';
import { errorMessage } from '@/api/client';
import { useAcceptTransfer, useCheckout, useIncomingTransfers } from '@/api/races';
import { AppText } from '@/components/ui/app-text';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Chips } from '@/components/ui/chips';
import { Banner, EmptyState, ErrorState, Loading } from '@/components/ui/feedback';
import { PageHeader } from '@/components/ui/page-header';
import { Screen } from '@/components/ui/screen';
import { useRequireAuth } from '@/hooks/use-require-auth';
import { formatDateTime, formatMoney } from '@/lib/format';
import { useSettings } from '@/stores/settings';
import { spacing } from '@/theme';

/** Dossards proposés à mon email : j'accepte pour l'un de mes participants, puis je paie les frais. */
export default function TransfersScreen() {
  const { t } = useTranslation();
  const router = useRouter();
  useRequireAuth();
  const locale = useSettings((state) => state.locale);
  const transfers = useIncomingTransfers();
  const participants = useParticipants();
  const accept = useAcceptTransfer();
  const checkout = useCheckout();
  const [choice, setChoice] = useState<Record<string, string>>({});

  const confirm = (transferId: string, participantId: string) => {
    accept.mutate(
      { transferId, participant_id: participantId },
      {
        onSuccess: async ({ data: order }) => {
          if (order.status !== 'paid') {
            const { data: session } = await checkout.mutateAsync(order.id);
            if (session.url) await WebBrowser.openAuthSessionAsync(session.url, session.return_url);
          }
          router.replace({ pathname: '/payment/return', params: { order: order.id } });
        },
      },
    );
  };

  return (
    <Screen header={<PageHeader back icon="swap-horizontal" title={t('profile.transfers')} />}>
      {transfers.isPending ? <Loading /> : null}
      {transfers.isError ? (
        <ErrorState error={transfers.error} onRetry={() => void transfers.refetch()} />
      ) : null}
      {transfers.data?.length === 0 ? (
        <EmptyState icon="swap-horizontal-outline" title={t('transfers.empty')} />
      ) : null}
      {accept.isError ? <Banner tone="danger">{errorMessage(accept.error, t)}</Banner> : null}
      {transfers.data?.map((transfer) => {
        const selected =
          choice[transfer.id] ?? participants.data?.find((participant) => participant.is_self)?.id;
        return (
          <Card key={transfer.id} style={{ padding: spacing.lg, gap: spacing.md }}>
            <AppText variant="subtitle">
              {t('transfers.from', { name: transfer.from_name })}
            </AppText>
            <AppText
              muted
            >{`${transfer.race.name} · ${formatDateTime(transfer.race.starts_at, locale)}`}</AppText>
            <AppText>
              {transfer.fee_cents > 0
                ? t('transfers.fee', { amount: formatMoney(transfer.fee_cents, locale) })
                : t('transfers.free')}
            </AppText>
            <Chips
              label={t('transfers.chooseParticipant')}
              options={(participants.data ?? []).map((participant) => ({
                value: participant.id,
                label: participant.is_self ? t('common.me') : participant.first_name,
              }))}
              value={selected ? [selected] : []}
              onChange={(value) => setChoice({ ...choice, [transfer.id]: value[0] ?? '' })}
            />
            <Button
              label={t('transfers.accept')}
              disabled={!selected}
              loading={accept.isPending && accept.variables?.transferId === transfer.id}
              onPress={() => selected && confirm(transfer.id, selected)}
            />
          </Card>
        );
      })}
    </Screen>
  );
}
