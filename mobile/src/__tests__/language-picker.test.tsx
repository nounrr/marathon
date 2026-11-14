import { fireEvent, render, screen } from '@testing-library/react-native';

import { LanguagePicker } from '@/components/language-picker';

describe('LanguagePicker', () => {
  it('affiche les 5 langues et signale celle qui est choisie', async () => {
    await render(<LanguagePicker value="fr" onChange={jest.fn()} />);

    expect(screen.getAllByRole('radio')).toHaveLength(5);
    expect(screen.getByRole('radio', { name: 'Français' })).toBeSelected();
    expect(screen.getByRole('radio', { name: 'الدارجة' })).not.toBeSelected();
  });

  it('prévient quand on choisit une autre langue', async () => {
    const onChange = jest.fn();
    await render(<LanguagePicker value="fr" onChange={onChange} />);

    await fireEvent.press(screen.getByRole('radio', { name: 'العربية' }));

    expect(onChange).toHaveBeenCalledWith('ar');
  });
});
