import * as Location from 'expo-location';
import { useRouter } from 'expo-router';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { errorMessage } from '@/api/client';
import { useRequestHelp } from '@/api/volunteer';
import { AppText } from '@/components/ui/app-text';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Banner } from '@/components/ui/feedback';
import { PageHeader } from '@/components/ui/page-header';
import { Screen } from '@/components/ui/screen';
import { TextField } from '@/components/ui/text-field';
import { useRequireAuth } from '@/hooks/use-require-auth';
import { spacing } from '@/theme';

/** Bouton « Besoin d'aide » : alerte le responsable et les admins, avec la position si autorisée. */
export default function HelpScreen() {
  const { t } = useTranslation();
  const router = useRouter();
  useRequireAuth();
  const help = useRequestHelp();
  const [message, setMessage] = useState('');
  const [share, setShare] = useState(true);
  const [sending, setSending] = useState(false);

  const send = async () => {
    setSending(true);
    let position: { lat: number; lng: number } | undefined;
    if (share) {
      try {
        const permission = await Location.requestForegroundPermissionsAsync();
        if (permission.granted) {
          const { coords } = await Location.getCurrentPositionAsync({
            accuracy: Location.Accuracy.High,
          });
          position = { lat: coords.latitude, lng: coords.longitude };
        }
      } catch {
        // Sans position, l'alerte part quand même.
      }
    }
    help.mutate(
      { message: message.trim() || undefined, ...position },
      { onSettled: () => setSending(false) },
    );
  };

  return (
    <Screen header={<PageHeader back icon="medkit" title={t('vol.help')} />}>
      <Card style={{ padding: spacing.lg, gap: spacing.md }}>
        {help.isSuccess ? (
          <>
            <Banner tone="success">{t('vol.helpSent')}</Banner>
            <Button variant="outline" label={t('common.close')} onPress={() => router.back()} />
          </>
        ) : (
          <>
            <AppText>{t('vol.helpBody')}</AppText>
            {help.isError ? <Banner tone="danger">{errorMessage(help.error, t)}</Banner> : null}
            <TextField
              label={t('vol.helpMessage')}
              value={message}
              onChangeText={setMessage}
              multiline
              maxLength={255}
            />
            <Checkbox label={t('vol.helpShare')} checked={share} onChange={setShare} />
            <Button
              variant="danger"
              label={t('vol.helpSend')}
              loading={sending || help.isPending}
              onPress={() => void send()}
            />
          </>
        )}
      </Card>
    </Screen>
  );
}
