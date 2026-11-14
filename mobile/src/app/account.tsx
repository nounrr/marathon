import { useRouter } from 'expo-router';
import { useEffect, useState } from 'react';
import { Switch, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { useDeleteAccount, useUpdateMe } from '@/api/auth';
import { errorMessage, fieldErrors } from '@/api/client';
import { AppText } from '@/components/ui/app-text';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Banner } from '@/components/ui/feedback';
import { PageHeader } from '@/components/ui/page-header';
import { Screen } from '@/components/ui/screen';
import { TextField } from '@/components/ui/text-field';
import { useRequireAuth } from '@/hooks/use-require-auth';
import { useAuth } from '@/stores/auth';
import { colors, spacing } from '@/theme';

const PREFS = [
  ['marketing', 'account.notifMarketing'],
  ['chat', 'account.notifChat'],
  ['reminders', 'account.notifReminders'],
] as const;

/** Mon compte : profil, réglages de notifications et suppression du compte. */
export default function AccountScreen() {
  const { t } = useTranslation();
  const router = useRouter();
  useRequireAuth();
  const user = useAuth((state) => state.user);
  const update = useUpdateMe();
  const remove = useDeleteAccount();
  const [name, setName] = useState(user?.name ?? '');
  const [phone, setPhone] = useState(user?.phone ?? '');
  const [password, setPassword] = useState('');
  const [deleting, setDeleting] = useState(false);
  const errors = update.isError ? fieldErrors(update.error) : {};

  useEffect(() => {
    if (user) {
      setName(user.name);
      setPhone(user.phone ?? '');
    }
  }, [user]);

  if (!user) return null;

  return (
    <Screen
      header={
        <PageHeader back icon="settings" title={t('profile.account')} subtitle={user.email} />
      }
    >
      <Card style={{ padding: spacing.lg, gap: spacing.md }}>
        {update.isSuccess ? <Banner tone="success">{t('account.saved')}</Banner> : null}
        <TextField
          label={t('account.name')}
          value={name}
          onChangeText={setName}
          error={errors.name}
        />
        <TextField
          ltr
          label={t('account.phone')}
          value={phone}
          onChangeText={setPhone}
          keyboardType="phone-pad"
          hint={t('auth.phoneHint')}
          error={errors.phone}
        />
        <Button
          label={t('common.save')}
          onPress={() => update.mutate({ name: name.trim(), phone: phone.trim() || null })}
          loading={update.isPending}
        />
      </Card>

      <Card style={{ padding: spacing.lg, gap: spacing.md }}>
        <AppText variant="subtitle">{t('account.notifications')}</AppText>
        {PREFS.map(([key, label]) => (
          <View
            key={key}
            style={{ flexDirection: 'row', alignItems: 'center', gap: spacing.md, minHeight: 44 }}
          >
            <AppText style={{ flex: 1 }}>{t(label)}</AppText>
            <Switch
              accessibilityLabel={t(label)}
              value={user.notification_prefs[key]}
              onValueChange={(value) => update.mutate({ notification_prefs: { [key]: value } })}
              trackColor={{ true: colors.accent, false: colors.border }}
            />
          </View>
        ))}
        <AppText variant="caption" muted>
          {t('account.notifUrgent')}
        </AppText>
      </Card>

      <Card style={{ padding: spacing.lg, gap: spacing.md }}>
        <AppText variant="subtitle" color={colors.danger}>
          {t('account.deleteTitle')}
        </AppText>
        <AppText muted>{t('account.deleteBody')}</AppText>
        {deleting ? (
          <>
            {remove.isError ? <Banner tone="danger">{errorMessage(remove.error, t)}</Banner> : null}
            <TextField
              ltr
              label={t('account.deleteConfirm')}
              value={password}
              onChangeText={setPassword}
              secureTextEntry
            />
            <Button
              variant="danger"
              label={t('account.deleteButton')}
              disabled={password.length === 0}
              loading={remove.isPending}
              onPress={() => remove.mutate(password, { onSuccess: () => router.replace('/') })}
            />
            <Button
              variant="outline"
              label={t('common.cancel')}
              onPress={() => setDeleting(false)}
            />
          </>
        ) : (
          <Button
            variant="outline"
            label={t('account.deleteTitle')}
            onPress={() => setDeleting(true)}
          />
        )}
      </Card>
    </Screen>
  );
}
