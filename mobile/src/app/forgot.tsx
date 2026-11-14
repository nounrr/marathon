import { useRouter } from 'expo-router';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { useForgotPassword, useResetPassword } from '@/api/auth';
import { errorMessage } from '@/api/client';
import { AppText } from '@/components/ui/app-text';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Banner } from '@/components/ui/feedback';
import { PageHeader } from '@/components/ui/page-header';
import { Screen } from '@/components/ui/screen';
import { TextField } from '@/components/ui/text-field';
import { spacing } from '@/theme';

/** Mot de passe oublié : un code par email, puis le nouveau mot de passe. */
export default function ForgotScreen() {
  const { t } = useTranslation();
  const router = useRouter();
  const forgot = useForgotPassword();
  const reset = useResetPassword();
  const [email, setEmail] = useState('');
  const [code, setCode] = useState('');
  const [password, setPassword] = useState('');
  const [errors, setErrors] = useState<Record<string, string>>({});
  const codeSent = forgot.isSuccess;

  const sendCode = () => {
    if (!/^\S+@\S+\.\S+$/.test(email.trim())) {
      setErrors({ email: t('auth.invalidEmail') });
      return;
    }
    setErrors({});
    forgot.mutate(email.trim());
  };

  const changePassword = () => {
    const next: Record<string, string> = {};
    if (!/^\d{6}$/.test(code)) next.code = t('auth.invalidCode');
    if (password.length < 8) next.password = t('auth.passwordHint');
    setErrors(next);
    if (Object.keys(next).length > 0) return;
    reset.mutate({ email: email.trim(), code, password });
  };

  return (
    <Screen header={<PageHeader back icon="key" title={t('auth.forgotTitle')} />}>
      <Card style={{ padding: spacing.lg, gap: spacing.md }}>
        {reset.isSuccess ? (
          <>
            <Banner tone="success">{t('auth.passwordChanged')}</Banner>
            <Button label={t('auth.login')} onPress={() => router.replace('/login')} />
          </>
        ) : (
          <>
            <AppText>{t('auth.forgotBody')}</AppText>
            {forgot.isError ? <Banner tone="danger">{errorMessage(forgot.error, t)}</Banner> : null}
            {reset.isError ? <Banner tone="danger">{errorMessage(reset.error, t)}</Banner> : null}
            <TextField
              ltr
              label={t('auth.email')}
              value={email}
              onChangeText={setEmail}
              editable={!codeSent}
              keyboardType="email-address"
              autoCapitalize="none"
              error={errors.email}
            />
            {codeSent ? (
              <>
                <Banner tone="success">{t('auth.codeSent')}</Banner>
                <TextField
                  ltr
                  label={t('auth.code')}
                  value={code}
                  onChangeText={(value) => setCode(value.replace(/\D/g, '').slice(0, 6))}
                  keyboardType="number-pad"
                  maxLength={6}
                  error={errors.code}
                />
                <TextField
                  ltr
                  label={t('auth.newPassword')}
                  value={password}
                  onChangeText={setPassword}
                  secureTextEntry
                  hint={t('auth.passwordHint')}
                  error={errors.password}
                />
                <Button
                  label={t('auth.resetPassword')}
                  onPress={changePassword}
                  loading={reset.isPending}
                />
              </>
            ) : (
              <Button label={t('auth.sendCode')} onPress={sendCode} loading={forgot.isPending} />
            )}
          </>
        )}
      </Card>
    </Screen>
  );
}
