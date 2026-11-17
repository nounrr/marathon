import { zodResolver } from '@hookform/resolvers/zod';
import { useRouter } from 'expo-router';
import { Controller, useForm } from 'react-hook-form';
import { useTranslation } from 'react-i18next';
import { z } from 'zod';

import { useLogin } from '@/api/auth';
import { errorMessage } from '@/api/client';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Banner } from '@/components/ui/feedback';
import { PageHeader } from '@/components/ui/page-header';
import { AppText } from '@/components/ui/app-text';
import { PhotoBanner } from '@/components/ui/photo-banner';
import { Screen } from '@/components/ui/screen';
import { TextField } from '@/components/ui/text-field';
import { palette, spacing } from '@/theme';
import { photos } from '@/theme/photos';

type Form = { email: string; password: string };

export default function LoginScreen() {
  const { t } = useTranslation();
  const router = useRouter();
  const login = useLogin();
  const schema = z.object({
    email: z.string().trim().email(t('auth.invalidEmail')),
    password: z.string().min(1, t('common.required')),
  });
  const { control, handleSubmit } = useForm<Form>({
    resolver: zodResolver(schema),
    defaultValues: { email: '', password: '' },
  });

  const submit = handleSubmit((values) =>
    login.mutate(values, {
      onSuccess: () => (router.canGoBack() ? router.back() : router.replace('/')),
    }),
  );

  return (
    <Screen header={<PageHeader back title={t('auth.loginTitle')} />}>
      <PhotoBanner source={photos.coast} height={140}>
        <AppText variant="subtitle" color={palette.white}>
          {t('auth.loginSubtitle')}
        </AppText>
      </PhotoBanner>
      <Card style={{ padding: spacing.lg, gap: spacing.md }}>
        {login.isError ? <Banner tone="danger">{errorMessage(login.error, t)}</Banner> : null}
        <Controller
          control={control}
          name="email"
          render={({ field, fieldState }) => (
            <TextField
              ltr
              label={t('auth.email')}
              value={field.value}
              onChangeText={field.onChange}
              onBlur={field.onBlur}
              error={fieldState.error?.message}
              keyboardType="email-address"
              autoCapitalize="none"
              autoComplete="email"
            />
          )}
        />
        <Controller
          control={control}
          name="password"
          render={({ field, fieldState }) => (
            <TextField
              ltr
              label={t('auth.password')}
              value={field.value}
              onChangeText={field.onChange}
              onBlur={field.onBlur}
              error={fieldState.error?.message}
              secureTextEntry
              autoComplete="current-password"
              onSubmitEditing={() => void submit()}
            />
          )}
        />
        <Button label={t('auth.login')} onPress={() => void submit()} loading={login.isPending} />
        <Button variant="outline" label={t('auth.forgot')} onPress={() => router.push('/forgot')} />
      </Card>
      <Button
        variant="ghost"
        label={`${t('auth.noAccount')} ${t('auth.createAccount')}`}
        onPress={() => router.replace('/register')}
      />
    </Screen>
  );
}
