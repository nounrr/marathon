import { useTranslation } from 'react-i18next';

import { ComingSoon } from '@/components/coming-soon';

export default function RacesScreen() {
  const { t } = useTranslation();

  return (
    <ComingSoon
      icon="flag"
      title={t('races.title')}
      subtitle={t('races.subtitle')}
      features={t('races.features', { returnObjects: true })}
    />
  );
}
