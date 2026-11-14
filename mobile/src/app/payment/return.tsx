import { useLocalSearchParams, useRouter } from 'expo-router';
import * as WebBrowser from 'expo-web-browser';
import { useEffect, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { useQueryClient } from '@tanstack/react-query';

import { errorMessage } from '@/api/client';
import { useCheckout, useOrder } from '@/api/races';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Banner, EmptyState, ErrorState, Loading } from '@/components/ui/feedback';
import { AppText } from '@/components/ui/app-text';
import { PageHeader } from '@/components/ui/page-header';
import { Screen } from '@/components/ui/screen';
import { formatMoney } from '@/lib/format';
import { useSettings } from '@/stores/settings';

/**
 * Retour après la page de paiement (lien profond deuxmers://payment/return).
 * L'app ne décide jamais qu'un panier est payé : elle relit son état sur le serveur.
 */
export default function PaymentReturnScreen() {
  const { t } = useTranslation();
  const router = useRouter();
  const queryClient = useQueryClient();
  const locale = useSettings((state) => state.locale);
  const { order: orderId } = useLocalSearchParams<{ order?: string }>();
  const [waiting, setWaiting] = useState(true);
  const order = useOrder(orderId, waiting);
  const checkout = useCheckout();
  const status = order.data?.status;

  // On laisse 20 secondes au callback de la banque avant de proposer de reprendre le paiement.
  useEffect(() => {
    if (!waiting) return;
    const timer = setTimeout(() => setWaiting(false), 20_000);
    return () => clearTimeout(timer);
  }, [waiting]);

  useEffect(() => {
    if (status === 'paid') {
      void queryClient.invalidateQueries({ queryKey: ['registrations'] });
    }
  }, [status, queryClient]);

  const retry = () => {
    if (!orderId) return;
    checkout.mutate(orderId, {
      onSuccess: async ({ data }) => {
        if (data.url) await WebBrowser.openAuthSessionAsync(data.url, data.return_url);
        setWaiting(true);
        void order.refetch();
      },
    });
  };

  return (
    <Screen header={<PageHeader icon="card" title={t('payment.title')} />}>
      {order.isError ? (
        <ErrorState error={order.error} onRetry={() => void order.refetch()} />
      ) : null}
      {order.isPending && orderId ? <Loading /> : null}
      {order.data ? (
        <Card>
          {status === 'paid' ? (
            <>
              <EmptyState
                icon="checkmark-circle"
                title={t('payment.paid')}
                body={t('payment.paidBody')}
              />
              <AppText variant="title" style={{ textAlign: 'center' }}>
                {formatMoney(order.data.total_cents, locale)}
              </AppText>
            </>
          ) : status === 'pending_payment' && waiting ? (
            <>
              <Loading />
              <AppText style={{ textAlign: 'center' }}>{t('payment.checking')}</AppText>
            </>
          ) : status === 'pending_payment' ? (
            <>
              <EmptyState
                icon="time"
                title={t('payment.pending')}
                body={t('payment.pendingBody')}
              />
              {checkout.isError ? (
                <Banner tone="danger">{errorMessage(checkout.error, t)}</Banner>
              ) : null}
              <Button label={t('payment.retry')} loading={checkout.isPending} onPress={retry} />
            </>
          ) : (
            <EmptyState
              icon="alert-circle"
              title={t('payment.expired')}
              body={t('payment.expiredBody')}
            />
          )}
        </Card>
      ) : null}
      <Button
        variant={status === 'paid' ? 'action' : 'outline'}
        label={t('payment.seeBibs')}
        onPress={() => router.replace('/registrations')}
      />
    </Screen>
  );
}
