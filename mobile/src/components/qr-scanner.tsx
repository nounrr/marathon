import { CameraView, useCameraPermissions } from 'expo-camera';
import { useRef } from 'react';
import { Platform, StyleSheet, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { AppText } from '@/components/ui/app-text';
import { Button } from '@/components/ui/button';
import { Banner } from '@/components/ui/feedback';
import { colors, radius, spacing } from '@/theme';

type Props = {
  onScan: (data: string) => void;
  paused?: boolean;
};

/** Lecteur de QR code (expo-camera). Ignore le même code relu dans les 3 secondes. */
export function QrScanner({ onScan, paused }: Props) {
  const { t } = useTranslation();
  const [permission, requestPermission] = useCameraPermissions();
  const last = useRef<{ data: string; at: number }>({ data: '', at: 0 });

  if (Platform.OS === 'web') {
    return <Banner tone="info">{t('scan.unavailable')}</Banner>;
  }
  if (!permission) return null;
  if (!permission.granted) {
    return (
      <View style={styles.permission}>
        <AppText style={styles.center}>{t('scan.permission')}</AppText>
        <Button label={t('scan.allow')} onPress={() => void requestPermission()} />
      </View>
    );
  }

  return (
    <View style={styles.frame}>
      <CameraView
        style={StyleSheet.absoluteFill}
        facing="back"
        barcodeScannerSettings={{ barcodeTypes: ['qr'] }}
        onBarcodeScanned={
          paused
            ? undefined
            : ({ data }) => {
                const now = Date.now();
                if (data === last.current.data && now - last.current.at < 3000) return;
                last.current = { data, at: now };
                onScan(data);
              }
        }
      />
      <View style={styles.target} pointerEvents="none" />
    </View>
  );
}

const styles = StyleSheet.create({
  frame: {
    height: 320,
    borderRadius: radius.lg,
    overflow: 'hidden',
    backgroundColor: colors.primary,
    alignItems: 'center',
    justifyContent: 'center',
  },
  target: {
    width: 210,
    height: 210,
    borderRadius: radius.md,
    borderWidth: 4,
    borderColor: colors.highlight,
  },
  permission: { gap: spacing.md, padding: spacing.lg, alignItems: 'center' },
  center: { textAlign: 'center' },
});
