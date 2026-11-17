import { zodResolver } from '@hookform/resolvers/zod';
import { useRouter } from 'expo-router';
import { Controller, useForm } from 'react-hook-form';
import { useTranslation } from 'react-i18next';
import { z } from 'zod';

import { useRegister } from '@/api/auth';
import { errorMessage, fieldErrors } from '@/api/client';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Banner } from '@/components/ui/feedback';
import { PageHeader } from '@/components/ui/page-header';
import { AppText } from '@/components/ui/app-text';
import { PhotoBanner } from '@/components/ui/photo-banner';
import { Screen } from '@/components/ui/screen';
import { TextField } from '@/components/ui/text-field';
import { useSettings } from '@/stores/settings';
import { palette, spacing } from '@/theme';
import { photos } from '@/theme/photos';

type Form = {
  first_name: string;
  last_name: string;
  email: string;
  phone: string;
  password: string;
  accept_terms: boolean;
  marketing: boolean;
};

export default function RegisterScreen() {
  const { t } = useTranslation();
  const router = useRouter();
  const locale = useSettings((state) => state.locale);
  const register = useRegister();
  const schema = z.object({
    first_name: z.string().trim().min(1, t('common.required')),
    last_name: z.string().trim().min(1, t('common.required')),
    email: z.string().trim().email(t('auth.invalidEmail')),
    phone: z.string().trim(),
    password: z.string().min(8, t('auth.passwordHint')),
    accept_terms: z.boolean().refine((value) => value, t('auth.termsRequired')),
    marketing: z.boolean(),
  });
  const { control, handleSubmit, setError } = useForm<Form>({
    resolver: zodResolver(schema),
    defaultValues: {
      first_name: '',
      last_name: '',
      email: '',
      phone: '',
      password: '',
      accept_terms: false,
      marketing: false,
    },
  });

  const submit = handleSubmit((values) =>
    register.mutate(
      { ...values, phone: values.phone ? values.phone : null, locale },
      {
        onSuccess: () => router.replace('/verify'),
        onError: (error) => {
          for (const [field, message] of Object.entries(fieldErrors(error))) {
            setError(field as keyof Form, { message });
          }
        },
      },
    ),
  );

  const text = (
    name: 'first_name' | 'last_name' | 'email' | 'phone' | 'password',
    label: string,
    extra: object = {},
  ) => (
    <Controller
      control={control}
      name={name}
      render={({ field, fieldState }) => (
        <TextField
          label={label}
          value={field.value}
          onChangeText={field.onChange}
          onBlur={field.onBlur}
          error={fieldState.error?.message}
          {...extra}
        />
      )}
    />
  );

  return (
    <Screen header={<PageHeader back title={t('auth.createAccount')} />}>
      <PhotoBanner source={photos.coast} height={140}>
        <AppText variant="subtitle" color={palette.white}>
          {t('auth.registerSubtitle')}
        </AppText>
      </PhotoBanner>
      <Card style={{ padding: spacing.lg, gap: spacing.md }}>
        {register.isError && Object.keys(fieldErrors(register.error)).length === 0 ? (
          <Banner tone="danger">{errorMessage(register.error, t)}</Banner>
        ) : null}
        {text('first_name', t('auth.firstName'), { autoComplete: 'given-name' })}
        {text('last_name', t('auth.lastName'), { autoComplete: 'family-name' })}
        {text('email', t('auth.email'), {
          ltr: true,
          keyboardType: 'email-address',
          autoCapitalize: 'none',
          autoComplete: 'email',
        })}
        {text('phone', t('auth.phone'), {
          ltr: true,
          keyboardType: 'phone-pad',
          hint: t('auth.phoneHint'),
          autoComplete: 'tel',
        })}
        {text('password', t('auth.password'), {
          ltr: true,
          secureTextEntry: true,
          hint: t('auth.passwordHint'),
          autoComplete: 'new-password',
        })}
        <Controller
          control={control}
          name="accept_terms"
          render={({ field, fieldState }) => (
            <Checkbox
              label={t('auth.acceptTerms')}
              checked={field.value}
              onChange={field.onChange}
              error={fieldState.error?.message}
            />
          )}
        />
        <Controller
          control={control}
          name="marketing"
          render={({ field }) => (
            <Checkbox label={t('auth.marketing')} checked={field.value} onChange={field.onChange} />
          )}
        />
        <Button
          label={t('auth.createAccount')}
          onPress={() => void submit()}
          loading={register.isPending}
        />
      </Card>
      <Button
        variant="ghost"
        label={`${t('auth.haveAccount')} ${t('auth.login')}`}
        onPress={() => router.replace('/login')}
      />
    </Screen>
  );
}
