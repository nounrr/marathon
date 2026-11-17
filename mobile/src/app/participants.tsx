import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { useParticipants } from '@/api/auth';
import type { Participant } from '@/api/types';
import { ParticipantForm } from '@/components/participant-form';
import { AppText } from '@/components/ui/app-text';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Badge, ErrorState, Loading } from '@/components/ui/feedback';
import { ListGroup, ListRow } from '@/components/ui/list-row';
import { PageHeader } from '@/components/ui/page-header';
import { Screen } from '@/components/ui/screen';
import { useRequireAuth } from '@/hooks/use-require-auth';
import { toDateInput } from '@/lib/format';
import { spacing } from '@/theme';

/** Moi et mes enfants : les personnes que ce compte peut inscrire aux courses. */
export default function ParticipantsScreen() {
  const { t } = useTranslation();
  useRequireAuth();
  const participants = useParticipants();
  const [editing, setEditing] = useState<Participant | 'new' | null>(null);

  return (
    <Screen header={<PageHeader back title={t('profile.myParticipants')} />}>
      {participants.isPending ? <Loading /> : null}
      {participants.isError ? (
        <ErrorState error={participants.error} onRetry={() => void participants.refetch()} />
      ) : null}

      {editing !== null ? (
        <Card style={{ padding: spacing.lg, gap: spacing.md }}>
          <AppText variant="subtitle">
            {editing === 'new'
              ? t('participants.addChild')
              : `${editing.first_name} ${editing.last_name}`}
          </AppText>
          <ParticipantForm
            key={editing === 'new' ? 'new' : editing.id}
            full
            participant={editing === 'new' ? undefined : editing}
            onSaved={() => setEditing(null)}
            onCancel={() => setEditing(null)}
          />
        </Card>
      ) : (
        <>
          {participants.data && participants.data.length > 0 ? (
            <ListGroup>
              {participants.data.map((participant) => (
                <ListRow
                  key={participant.id}
                  icon={participant.is_self ? 'person' : 'happy'}
                  title={`${participant.first_name} ${participant.last_name}`}
                  subtitle={`${participant.is_self ? t('common.me') : t('participants.child')}${participant.birth_date ? ` · ${toDateInput(participant.birth_date)}` : ''}`}
                  trailing={
                    participant.birth_date ? undefined : (
                      <Badge tone="warning" label={t('participants.incomplete')} />
                    )
                  }
                  onPress={() => setEditing(participant)}
                />
              ))}
            </ListGroup>
          ) : null}
          {participants.data ? (
            <Button label={t('participants.addChild')} onPress={() => setEditing('new')} />
          ) : null}
        </>
      )}
    </Screen>
  );
}
