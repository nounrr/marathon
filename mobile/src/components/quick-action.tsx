import type { Ionicons } from '@expo/vector-icons';
import type { ComponentProps } from 'react';

import { ListRow } from '@/components/ui/list-row';

type Props = {
  icon: ComponentProps<typeof Ionicons>['name'];
  label: string;
  subtitle?: string;
  /** Ignoré : style unique bleu. */
  tint?: string;
  onPress: () => void;
};

export function QuickAction({ icon, label, subtitle, onPress }: Props) {
  return <ListRow icon={icon} title={label} subtitle={subtitle} onPress={onPress} />;
}
