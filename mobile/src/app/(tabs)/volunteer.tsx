import { useTranslation } from 'react-i18next';

import { ComingSoon } from '@/components/coming-soon';

export default function VolunteerScreen() {
  const { t } = useTranslation();

  return (
    <ComingSoon
      icon="hand-left"
      title={t('volunteer.title')}
      subtitle={t('volunteer.subtitle')}
      features={t('volunteer.features', { returnObjects: true })}
    />
  );
}
