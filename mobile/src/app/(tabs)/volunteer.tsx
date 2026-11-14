import { useTranslation } from 'react-i18next';

import { ComingSoon } from '@/components/coming-soon';

export default function VolunteerScreen() {
  const { t } = useTranslation();

  return (
    <ComingSoon icon="hand-left-outline" title={t('volunteer.title')} body={t('volunteer.body')} />
  );
}
