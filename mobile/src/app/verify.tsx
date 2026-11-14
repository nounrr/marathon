import { useRouter } from 'expo-router';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { useSendOtp, useVerifyOtp } from '@/api/auth';
import { errorMessage } from '@/api/client';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Banner } from '@/components/ui/feedback';
import { AppText } from '@/components/ui/app-text';
import { PageHeader } from '@/components/ui/page-header';
import { Screen } from '@/components/ui/screen';
import { TextField } from '@/components/ui/text-field';
import { useRequireAuth } from '@/hooks/use-require-auth';
import { useAuth } from '@/stores/auth';
import { spacing } from '@/theme';

/** Vérification de l'email par code à 6 chiffres. */
export default function VerifyScreen() {
  const { t } = useTranslation();
  const router = useRouter();
  useRequireAuth();
  const user = useAuth((state) => state.user);
  const verify = useVerifyOtp();
  const resend = useSendOtp();
  const [code, setCode] = useState('');
  const [error, setError] = useState<string>();

  const leave = () => router.replace('/');
  const submit = () => {
    if (!/^\d{6}$/.test(code)) {
      setError(t('auth.invalidCode'));
      return;
    }
    setError(undefined);
    verify.mutate({ channel: 'email', code }, { onSuccess: leave });
  };

  return (
    <Screen header={<PageHeader icon="mail-open" title={t('auth.verifyTitle')} />}>
      <Card style={{ padding: spacing.lg, gap: spacing.md }}>
        <AppText>{t('auth.verifyBody', { email: user?.email ?? '' })}</AppText>
        {verify.isError ? <Banner tone="danger">{errorMessage(verify.error, t)}</Banner> : null}
        {resend.isSuccess ? <Banner tone="success">{t('auth.codeSent')}</Banner> : null}
        <TextField
          ltr
          label={t('auth.code')}
          value={code}
          onChangeText={(value) => setCode(value.replace(/\D/g, '').slice(0, 6))}
          keyboardType="number-pad"
          autoComplete="one-time-code"
          maxLength={6}
          error={error}
        />
        <Button label={t('auth.verify')} onPress={submit} loading={verify.isPending} />
        <Button
          variant="outline"
          label={t('auth.resend')}
          onPress={() => resend.mutate('email')}
          loading={resend.isPending}
        />
        <Button variant="outline" label={t('auth.later')} onPress={leave} />
      </Card>
    </Screen>
  );
}
