import { useQueryClient } from '@tanstack/react-query';
import { useLocalSearchParams, useRouter } from 'expo-router';
import * as Linking from 'expo-linking';
import { useState } from 'react';
import { StyleSheet, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { errorMessage } from '@/api/client';
import type { Task } from '@/api/types';
import {
  useDeleteTask,
  useGroupTasks,
  useSaveTask,
  useSetTaskStatus,
  useVolunteerGroups,
} from '@/api/volunteer';
import { TaskItem } from '@/components/task-item';
import { AppText } from '@/components/ui/app-text';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Chips } from '@/components/ui/chips';
import { Badge, Banner, ErrorState, Loading } from '@/components/ui/feedback';
import { ListRow } from '@/components/ui/list-row';
import { PageHeader } from '@/components/ui/page-header';
import { Screen } from '@/components/ui/screen';
import { TextField } from '@/components/ui/text-field';
import { useRequireAuth } from '@/hooks/use-require-auth';
import { openDirections } from '@/lib/files';
import { formatDateTime, formatTime } from '@/lib/format';
import { useRealtime } from '@/lib/realtime';
import { useSettings } from '@/stores/settings';
import { colors, radius, spacing } from '@/theme';

const COVERAGE_TONE = { green: 'success', orange: 'warning', red: 'danger' } as const;

/** Mon groupe : poste, créneau, rendez-vous, responsable, membres, tâches ; outils du responsable. */
export default function GroupScreen() {
  const { t } = useTranslation();
  const router = useRouter();
  useRequireAuth();
  const queryClient = useQueryClient();
  const locale = useSettings((state) => state.locale);
  const { id } = useLocalSearchParams<{ id: string }>();
  const groups = useVolunteerGroups(true);
  const group = groups.data?.find((item) => item.id === id);
  const isLead = group?.my_role === 'lead';
  const tasks = useGroupTasks(id, isLead);
  const save = useSaveTask(id);
  const remove = useDeleteTask(id);
  const setStatus = useSetTaskStatus();
  const [editing, setEditing] = useState<Task | 'new' | null>(null);
  const [title, setTitle] = useState('');
  const [description, setDescription] = useState('');
  const [priority, setPriority] = useState<Task['priority'][]>(['normal']);
  const [assignees, setAssignees] = useState<string[]>([]);

  // Avancement des tâches et pointages en temps réel.
  useRealtime(id ? `group.${id}` : null, {
    TaskUpdated: () => void queryClient.invalidateQueries({ queryKey: ['volunteer'] }),
    CheckinRecorded: () =>
      void queryClient.invalidateQueries({ queryKey: ['volunteer', 'attendance', id] }),
  });

  if (!group) {
    return (
      <Screen header={<PageHeader back title={t('vol.myGroups')} />}>
        {groups.isError ? (
          <ErrorState error={groups.error} onRetry={() => void groups.refetch()} />
        ) : (
          <Loading />
        )}
      </Screen>
    );
  }

  const openEditor = (task: Task | 'new') => {
    setEditing(task);
    setTitle(task === 'new' ? '' : task.title);
    setDescription(task === 'new' ? '' : (task.description ?? ''));
    setPriority([task === 'new' ? 'normal' : task.priority]);
    setAssignees(task === 'new' ? [] : task.assignees.map((person) => person.id));
  };

  const submitTask = () => {
    if (!title.trim() || editing === null) return;
    save.mutate(
      {
        id: editing === 'new' ? undefined : editing.id,
        title: title.trim(),
        description: description.trim() || null,
        priority: priority[0] ?? 'normal',
        assignee_ids: assignees,
      },
      { onSuccess: () => setEditing(null) },
    );
  };

  const groupTasks = isLead ? tasks.data : undefined;

  return (
    <Screen
      header={
        <PageHeader
          back
          icon={isLead ? 'star' : 'people'}
          eyebrow={isLead ? t('group.lead') : undefined}
          title={group.name}
          subtitle={`${group.shift.name} · ${formatDateTime(group.shift.starts_at, locale)}–${formatTime(group.shift.ends_at, locale)}`}
        />
      }
    >
      <View style={[styles.colorBar, { backgroundColor: group.color }]} />
      {group.description ? <AppText muted>{group.description}</AppText> : null}

      {group.meeting_point || group.lat !== null ? (
        <Card style={styles.card}>
          <AppText variant="caption" muted>
            {t('group.meetingPoint')}
          </AppText>
          <AppText variant="subtitle">{group.meeting_point ?? group.zone}</AppText>
          {group.lat !== null && group.lng !== null ? (
            <Button
              variant="outline"
              label={t('group.directions')}
              onPress={() =>
                void openDirections(
                  group.lat as number,
                  group.lng as number,
                  group.meeting_point ?? group.name,
                )
              }
            />
          ) : null}
        </Card>
      ) : null}

      {group.leads.map((lead) => (
        <Card key={lead.id} style={styles.card}>
          <View style={styles.leadRow}>
            <View style={styles.avatar}>
              <AppText variant="subtitle" color={colors.onPrimary}>
                {lead.name.slice(0, 1).toUpperCase()}
              </AppText>
            </View>
            <View style={styles.flex}>
              <AppText variant="caption" muted>
                {t('group.lead')}
              </AppText>
              <AppText variant="subtitle">{lead.name}</AppText>
            </View>
          </View>
          <View style={styles.actions}>
            {lead.phone ? (
              <View style={styles.flex}>
                <Button
                  variant="primary"
                  label={t('group.call')}
                  onPress={() => void Linking.openURL(`tel:${lead.phone}`)}
                />
              </View>
            ) : null}
            {group.chat_channel_id ? (
              <View style={styles.flex}>
                <Button
                  variant="outline"
                  label={t('group.write')}
                  onPress={() =>
                    router.push({
                      pathname: '/chat/[id]',
                      params: { id: group.chat_channel_id as string },
                    })
                  }
                />
              </View>
            ) : null}
          </View>
        </Card>
      ))}

      {group.chat_channel_id ? (
        <ListRow
          icon="chatbubbles"
          tint={colors.accent}
          title={t('group.chat')}
          onPress={() =>
            router.push({ pathname: '/chat/[id]', params: { id: group.chat_channel_id as string } })
          }
        />
      ) : null}

      {isLead ? (
        <>
          <AppText variant="subtitle" accessibilityRole="header">
            {t('group.leadTools')}
          </AppText>
          {group.coverage ? (
            <Badge
              tone={COVERAGE_TONE[group.coverage.level]}
              label={t('group.coverage', {
                present: group.coverage.present,
                required: group.coverage.required,
              })}
            />
          ) : null}
          <ListRow
            icon="qr-code"
            tint={colors.action}
            title={t('group.scan')}
            onPress={() =>
              router.push({ pathname: '/volunteer/scan/[id]', params: { id: group.id } })
            }
          />
          <ListRow
            icon="list"
            tint={colors.primary}
            title={t('group.attendance')}
            onPress={() =>
              router.push({ pathname: '/volunteer/attendance/[id]', params: { id: group.id } })
            }
          />

          <AppText variant="subtitle" accessibilityRole="header">
            {t('group.tasks')}
          </AppText>
          {editing !== null ? (
            <Card style={styles.card}>
              {save.isError ? <Banner tone="danger">{errorMessage(save.error, t)}</Banner> : null}
              <TextField label={t('task.title')} value={title} onChangeText={setTitle} />
              <TextField
                label={t('task.description')}
                value={description}
                onChangeText={setDescription}
                multiline
              />
              <Chips
                label={t('task.priority')}
                options={(['low', 'normal', 'high'] as const).map((value) => ({
                  value,
                  label: t(`task.${value}`),
                }))}
                value={priority}
                onChange={setPriority}
              />
              <Chips
                multiple
                label={`${t('task.assignees')} (${t('group.wholeGroup')} : —)`}
                options={group.members.map((member) => ({ value: member.id, label: member.name }))}
                value={assignees}
                onChange={setAssignees}
              />
              <Button
                label={editing === 'new' ? t('task.create') : t('common.save')}
                disabled={!title.trim()}
                loading={save.isPending}
                onPress={submitTask}
              />
              {editing !== 'new' ? (
                <Button
                  variant="danger"
                  label={t('common.delete')}
                  loading={remove.isPending}
                  onPress={() => remove.mutate(editing.id, { onSuccess: () => setEditing(null) })}
                />
              ) : null}
              <Button
                variant="outline"
                label={t('common.cancel')}
                onPress={() => setEditing(null)}
              />
            </Card>
          ) : (
            <Button label={t('group.newTask')} onPress={() => openEditor('new')} />
          )}
          {tasks.isPending ? <Loading /> : null}
          {groupTasks?.map((task) => (
            <TaskItem
              key={task.id}
              task={task}
              onToggle={(next) => setStatus.mutate({ taskId: task.id, status: next })}
              onPress={() => openEditor(task)}
            />
          ))}
        </>
      ) : null}

      <AppText variant="subtitle" accessibilityRole="header">
        {t('group.members', { count: group.members.length })}
      </AppText>
      <Card style={styles.card}>
        {group.members.map((member) => (
          <View key={member.id} style={styles.member}>
            <AppText style={styles.flex}>{member.name}</AppText>
            {member.role === 'lead' ? <Badge tone="warning" label={t('group.lead')} /> : null}
            <AppText variant="caption" muted>
              {member.languages.map((language) => language.toUpperCase()).join(' · ')}
            </AppText>
          </View>
        ))}
      </Card>
    </Screen>
  );
}

const styles = StyleSheet.create({
  colorBar: { height: 6, borderRadius: radius.pill },
  card: { padding: spacing.lg, gap: spacing.md },
  leadRow: { flexDirection: 'row', alignItems: 'center', gap: spacing.md },
  avatar: {
    width: 52,
    height: 52,
    borderRadius: radius.pill,
    backgroundColor: colors.accent,
    alignItems: 'center',
    justifyContent: 'center',
  },
  flex: { flex: 1 },
  actions: { flexDirection: 'row', gap: spacing.sm },
  member: { flexDirection: 'row', alignItems: 'center', gap: spacing.sm, minHeight: 36 },
});
