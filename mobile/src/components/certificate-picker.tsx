import { View } from 'react-native';
import { useTranslation } from 'react-i18next';

import type { LocalFile } from '@/api/types';
import { AppText } from '@/components/ui/app-text';
import { Button } from '@/components/ui/button';
import { Banner } from '@/components/ui/feedback';
import { pickPdf, pickPhoto } from '@/lib/files';
import { spacing } from '@/theme';

type Props = {
  file: LocalFile | null;
  onChange: (file: LocalFile | null) => void;
};

/** Choix du certificat médical : photo (appareil ou galerie) ou PDF. */
export function CertificatePicker({ file, onChange }: Props) {
  const { t } = useTranslation();
  const pick = (picker: () => Promise<LocalFile | null>) => {
    void picker().then((picked) => {
      if (picked) onChange(picked);
    });
  };

  if (file) {
    return (
      <View style={{ gap: spacing.sm }}>
        <Banner tone="success">{t('reg.fileSelected', { name: file.name })}</Banner>
        <Button variant="outline" label={t('reg.removeFile')} onPress={() => onChange(null)} />
      </View>
    );
  }

  return (
    <View style={{ gap: spacing.sm }}>
      <AppText variant="caption" muted>
        {t('reg.certificateHint')}
      </AppText>
      <Button
        variant="outline"
        label={t('reg.takePhoto')}
        onPress={() => pick(() => pickPhoto('camera'))}
      />
      <Button
        variant="outline"
        label={t('reg.choosePhoto')}
        onPress={() => pick(() => pickPhoto('library'))}
      />
      <Button variant="outline" label={t('reg.choosePdf')} onPress={() => pick(pickPdf)} />
    </View>
  );
}
