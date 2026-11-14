import { Ionicons } from '@expo/vector-icons';
import type { ComponentProps } from 'react';

import { isRtlLocale } from '@/i18n/locales';
import { useSettings } from '@/stores/settings';

type Props = ComponentProps<typeof Ionicons>;

/**
 * Icône qui indique une direction (flèche, chevron, retour) : elle est
 * retournée en arabe et en darija pour pointer dans le bon sens.
 */
export function DirectionalIcon({ style, ...rest }: Props) {
  const rtl = useSettings((state) => isRtlLocale(state.locale));

  return <Ionicons {...rest} style={[style, rtl && { transform: [{ scaleX: -1 }] }]} />;
}
