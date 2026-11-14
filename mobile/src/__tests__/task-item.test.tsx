import { fireEvent, render, screen } from '@testing-library/react-native';

import type { Task } from '@/api/types';
import { TaskItem } from '@/components/task-item';
import { initI18n } from '@/i18n';

const task: Task = {
  id: 't1',
  group_id: 'g1',
  title: "Distribuer l'eau",
  description: null,
  starts_at: null,
  ends_at: null,
  priority: 'high',
  status: 'todo',
  for_whole_group: true,
  assignees: [],
};

beforeAll(() => {
  initI18n('fr');
});

describe('TaskItem', () => {
  it('fait avancer la tâche : à faire → en cours → terminée', async () => {
    const onToggle = jest.fn();
    await render(<TaskItem task={task} onToggle={onToggle} />);

    expect(screen.getByText('Haute')).toBeTruthy();
    await fireEvent.press(screen.getByRole('checkbox'));
    expect(onToggle).toHaveBeenCalledWith('in_progress');
  });

  it('reste en lecture seule sans action', async () => {
    await render(<TaskItem task={{ ...task, status: 'done' }} />);

    expect(screen.getByRole('checkbox')).toBeDisabled();
    expect(screen.getByText('Terminée')).toBeTruthy();
  });
});
