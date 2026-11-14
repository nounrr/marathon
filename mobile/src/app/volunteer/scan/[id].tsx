import * as Crypto from 'expo-crypto';
import { useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { StyleSheet, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { QrScanner } from '@/components/qr-scanner';
import { AppText } from '@/components/ui/app-text';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Banner } from '@/components/ui/feedback';
import { PageHeader } from '@/components/ui/page-header';
import { Screen } from '@/components/ui/screen';
import { useRequireAuth } from '@/hooks/use-require-auth';
import { formatTime } from '@/lib/format';
import { useScanQueue } from '@/stores/scan-queue';
import { useSettings } from '@/stores/settings';
import { colors, spacing } from '@/theme';

const RESULT_TONE = {
  ok: 'success',
  duplicate: 'info',
  not_member: 'warning',
  invalid: 'danger',
} as const;

/**
 * Pointage par le responsable : chaque scan est gardé sur le téléphone avec son heure,
 * puis envoyé ; sans réseau, il part automatiquement au retour de la connexion.
 */
export default function ScanScreen() {
  const { t } = useTranslation();
  useRequireAuth();
  const locale = useSettings((state) => state.locale);
  const { id } = useLocalSearchParams<{ id: string }>();
  const [type, setType] = useState<'in' | 'out'>('in');
  const [flash, setFlash] = useState<string>();
  const pending = useScanQueue(
    (state) => state.pending.filter((scan) => scan.group_id === id).length,
  );
  const results = useScanQueue((state) => state.results);
  const enqueue = useScanQueue((state) => state.enqueue);
  const flush = useScanQueue((state) => state.flush);

  const onScan = (token: string) => {
    setFlash(t('scan.queued'));
    void enqueue({
      group_id: id,
      token,
      type,
      scanned_at: new Date().toISOString(),
      client_uuid: Crypto.randomUUID(),
    });
  };

  const label = (status: keyof typeof RESULT_TONE, name?: string) =>
    ({
      ok: t('scan.ok', { name }),
      duplicate: t('scan.duplicate', { name }),
      not_member: t('scan.notMember', { name }),
      invalid: t('scan.invalid'),
    })[status];

  return (
    <Screen header={<PageHeader back icon="qr-code" title={t('scan.title')} />}>
      <View style={styles.toggle}>
        {(['in', 'out'] as const).map((value) => (
          <View key={value} style={styles.flex}>
            <Button
              variant={type === value ? (value === 'in' ? 'action' : 'primary') : 'outline'}
              label={value === 'in' ? t('scan.arrival') : t('scan.departure')}
              onPress={() => setType(value)}
              accessibilityState={{ selected: type === value }}
            />
          </View>
        ))}
      </View>

      <QrScanner onScan={onScan} />
      {flash ? <Banner tone="info">{flash}</Banner> : null}

      <Card style={styles.card}>
        <AppText variant="caption" muted>
          {t('scan.offline')}
        </AppText>
        {pending > 0 ? (
          <>
            <Banner tone="warning">{t('scan.pending', { count: pending })}</Banner>
            <Button variant="outline" label={t('common.retry')} onPress={() => void flush()} />
          </>
        ) : null}
        {results.slice(0, 10).map((result, index) => (
          <View key={`${result.client_uuid ?? index}-${result.at}`} style={styles.result}>
            <View
              style={[
                styles.dot,
                {
                  backgroundColor:
                    result.status === 'ok'
                      ? colors.success
                      : result.status === 'invalid'
                        ? colors.danger
                        : colors.highlight,
                },
              ]}
            />
            <AppText style={styles.flex}>{label(result.status, result.name)}</AppText>
            <AppText variant="caption" muted>
              {formatTime(result.at, locale)}
            </AppText>
          </View>
        ))}
      </Card>
    </Screen>
  );
}

const styles = StyleSheet.create({
  toggle: { flexDirection: 'row', gap: spacing.sm },
  flex: { flex: 1 },
  card: { padding: spacing.lg, gap: spacing.sm },
  result: { flexDirection: 'row', alignItems: 'center', gap: spacing.sm, minHeight: 32 },
  dot: { width: 10, height: 10, borderRadius: 5 },
});
