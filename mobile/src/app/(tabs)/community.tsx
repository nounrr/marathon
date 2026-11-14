import { useTranslation } from 'react-i18next';

import { ComingSoon } from '@/components/coming-soon';

export default function CommunityScreen() {
  const { t } = useTranslation();

  return (
    <ComingSoon
      icon="chatbubbles"
      title={t('community.title')}
      subtitle={t('community.subtitle')}
      features={t('community.features', { returnObjects: true })}
    />
  );
}
