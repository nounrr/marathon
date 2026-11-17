import { Ionicons } from '@expo/vector-icons';
import { Pressable, StyleSheet, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import type { Task, TaskStatus } from '@/api/types';
import { AppText } from '@/components/ui/app-text';
import { Badge } from '@/components/ui/feedback';
import { formatTime } from '@/lib/format';
import { useSettings } from '@/stores/settings';
import { colors, radius, shadow, spacing } from '@/theme';

const NEXT: Record<TaskStatus, TaskStatus> = {
  todo: 'in_progress',
  in_progress: 'done',
  done: 'todo',
};

type Props = {
  task: Task;
  /** Coche la tâche : todo → in_progress → done. Absent : lecture seule. */
  onToggle?: (status: TaskStatus) => void;
  onPress?: () => void;
};

export function TaskItem({ task, onToggle, onPress }: Props) {
  const { t } = useTranslation();
  const locale = useSettings((state) => state.locale);
  const icon =
    task.status === 'done'
      ? 'checkmark-circle'
      : task.status === 'in_progress'
        ? 'ellipse-outline'
        : 'ellipse-outline';

  return (
    <View style={[styles.row, shadow, task.status === 'done' && styles.done]}>
      <Pressable
        accessibilityRole="checkbox"
        accessibilityState={{ checked: task.status === 'done', disabled: !onToggle }}
        accessibilityLabel={t('task.markDone', { title: task.title })}
        disabled={!onToggle}
        hitSlop={8}
        onPress={() => onToggle?.(NEXT[task.status])}
        style={styles.check}
      >
        <Ionicons
          name={icon}
          size={30}
          color={
            task.status === 'done'
              ? colors.success
              : task.status === 'in_progress'
                ? colors.highlight
                : colors.textMuted
          }
        />
      </Pressable>
      <Pressable
        style={styles.text}
        disabled={!onPress}
        onPress={onPress}
        accessibilityRole={onPress ? 'button' : undefined}
      >
        <AppText variant="subtitle" style={task.status === 'done' && styles.strike}>
          {task.title}
        </AppText>
        {task.description ? (
          <AppText variant="caption" muted numberOfLines={2}>
            {task.description}
          </AppText>
        ) : null}
        <View style={styles.meta}>
          <Badge
            tone={
              task.status === 'done'
                ? 'success'
                : task.status === 'in_progress'
                  ? 'warning'
                  : 'info'
            }
            label={t(`task.status.${task.status}`)}
          />
          {task.priority === 'high' ? <Badge tone="warning" label={t('task.high')} /> : null}
          {task.starts_at ? (
            <AppText variant="caption" muted>
              {formatTime(task.starts_at, locale)}
            </AppText>
          ) : null}
          <AppText variant="caption" muted>
            {task.for_whole_group
              ? t('group.wholeGroup')
              : task.assignees.map((person) => person.name).join(', ')}
          </AppText>
        </View>
      </Pressable>
    </View>
  );
}

const styles = StyleSheet.create({
  row: {
    flexDirection: 'row',
    alignItems: 'flex-start',
    gap: spacing.md,
    backgroundColor: colors.surface,
    borderRadius: radius.lg,
    padding: spacing.md,
  },
  done: { opacity: 0.75 },
  check: { paddingTop: 2 },
  text: { flex: 1, gap: spacing.xs },
  strike: { textDecorationLine: 'line-through' },
  meta: { flexDirection: 'row', flexWrap: 'wrap', alignItems: 'center', gap: spacing.sm },
});
