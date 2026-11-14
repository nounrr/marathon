import { useTranslation } from 'react-i18next';

import { ComingSoon } from '@/components/coming-soon';

export default function CommunityScreen() {
  const { t } = useTranslation();

  return (
    <ComingSoon
      icon="chatbubbles-outline"
      title={t('community.title')}
      body={t('community.body')}
    />
  );
}
