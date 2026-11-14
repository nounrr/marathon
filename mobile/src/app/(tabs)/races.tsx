import { useTranslation } from 'react-i18next';

import { ComingSoon } from '@/components/coming-soon';

export default function RacesScreen() {
  const { t } = useTranslation();

  return <ComingSoon icon="flag-outline" title={t('races.title')} body={t('races.body')} />;
}
