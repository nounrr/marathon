import { Ionicons } from '@expo/vector-icons';
import { useRouter } from 'expo-router';
import type { ComponentProps } from 'react';
import { useTranslation } from 'react-i18next';

import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { EmptyState } from '@/components/ui/feedback';

type Props = {
  icon: ComponentProps<typeof Ionicons>['name'];
  body: string;
};

/** Invite à se connecter, affichée à la place d'un contenu réservé aux comptes. */
export function AuthGate({ icon, body }: Props) {
  const { t } = useTranslation();
  const router = useRouter();

  return (
    <Card>
      <EmptyState icon={icon} title={t('profile.guestTitle')} body={body} />
      <Button label={t('auth.login')} onPress={() => router.push('/login')} />
      <Button
        variant="outline"
        label={t('auth.createAccount')}
        onPress={() => router.push('/register')}
      />
    </Card>
  );
}
