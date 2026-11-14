import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { errorMessage } from '@/api/client';
import { useScanBib } from '@/api/races';
import { QrScanner } from '@/components/qr-scanner';
import { Banner } from '@/components/ui/feedback';
import { PageHeader } from '@/components/ui/page-header';
import { Screen } from '@/components/ui/screen';
import { useRequireAuth } from '@/hooks/use-require-auth';

/** Retrait des dossards : un admin scanne le QR code du coureur pour marquer le kit comme remis. */
export default function ScanBibScreen() {
  const { t } = useTranslation();
  useRequireAuth();
  const scan = useScanBib();
  const [message, setMessage] = useState<{ tone: 'success' | 'danger'; text: string }>();

  return (
    <Screen header={<PageHeader back icon="ticket" title={t('scan.bibTitle')} />}>
      <QrScanner
        paused={scan.isPending}
        onScan={(token) =>
          scan.mutate(token, {
            onSuccess: ({ data }) =>
              setMessage({
                tone: 'success',
                text: t('scan.bibOk', {
                  name: `${data.participant.first_name} ${data.participant.last_name}`,
                  bib: data.bib_number ?? '-',
                }),
              }),
            onError: (error) => setMessage({ tone: 'danger', text: errorMessage(error, t) }),
          })
        }
      />
      {message ? <Banner tone={message.tone}>{message.text}</Banner> : null}
    </Screen>
  );
}
