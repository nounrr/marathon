import { Image } from 'expo-image';
import { useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { StyleSheet, View } from 'react-native';
import { useTranslation } from 'react-i18next';
import QRCode from 'react-native-qrcode-svg';

import { errorMessage } from '@/api/client';
import {
  fetchReceiptUrl,
  useRegistration,
  useRequestTransfer,
  useUploadCertificate,
} from '@/api/races';
import type { LocalFile } from '@/api/types';
import { CertificatePicker } from '@/components/certificate-picker';
import { AppText } from '@/components/ui/app-text';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Badge, Banner, ErrorState, Loading } from '@/components/ui/feedback';
import { PageHeader } from '@/components/ui/page-header';
import { Screen } from '@/components/ui/screen';
import { TextField } from '@/components/ui/text-field';
import { useRequireAuth } from '@/hooks/use-require-auth';
import { openLink } from '@/lib/files';
import { formatDateTime, formatMoney } from '@/lib/format';
import { useSettings } from '@/stores/settings';
import { colors, palette, radius, shadow, spacing } from '@/theme';

import { STATUS_TONES } from './index';

/** Mon dossard : numéro, sas, QR code (disponible hors ligne), certificat médical, reçu et transfert. */
export default function RegistrationScreen() {
  const { t } = useTranslation();
  useRequireAuth();
  const locale = useSettings((state) => state.locale);
  const { id } = useLocalSearchParams<{ id: string }>();
  const { data: registration, isPending, isError, error, refetch } = useRegistration(id);
  const upload = useUploadCertificate();
  const transfer = useRequestTransfer();
  const [file, setFile] = useState<LocalFile | null>(null);
  const [consent, setConsent] = useState(false);
  const [transferEmail, setTransferEmail] = useState('');
  const [transferOpen, setTransferOpen] = useState(false);
  const [receiptError, setReceiptError] = useState<string>();

  if (isPending || isError || !registration) {
    return (
      <Screen header={<PageHeader back title={t('regs.bibTitle')} />}>
        {isPending ? <Loading /> : <ErrorState error={error} onRetry={() => void refetch()} />}
      </Screen>
    );
  }

  const certificate = registration.certificate;
  const canSendCertificate =
    registration.race.requires_certificate &&
    (registration.status === 'paid' || registration.status === 'pending_payment') &&
    certificate?.status !== 'approved';

  return (
    <Screen
      header={<PageHeader back title={t('regs.bibTitle')} subtitle={registration.race.name} />}
    >
      {/* Dossard : bandeau bleu avec le logo, numéro, sas, QR code (gardé hors ligne). */}
      <View style={[styles.bib, shadow]}>
        <View style={styles.bibBand}>
          <Image source={LOGO} style={styles.bibLogo} contentFit="contain" />
          <View style={styles.flex}>
            <AppText variant="subtitle" color={palette.white} numberOfLines={1}>
              {registration.race.name}
            </AppText>
            <AppText variant="caption" color={palette.white}>
              {formatDateTime(registration.race.starts_at, locale)}
            </AppText>
          </View>
        </View>
        <View style={styles.bibBody}>
          <View style={styles.bibTop}>
            <AppText variant="subtitle" style={styles.flex}>
              {`${registration.participant.first_name} ${registration.participant.last_name}`}
            </AppText>
            <Badge
              tone={STATUS_TONES[registration.status]}
              label={t(`regs.status.${registration.status}`)}
            />
          </View>
          {registration.bib_number !== null ? (
            <AppText style={styles.numberText}>{registration.bib_number}</AppText>
          ) : (
            <AppText muted style={styles.center}>
              {t('regs.bibPending')}
            </AppText>
          )}
          {registration.start_wave ? (
            <AppText variant="label" color={colors.action} style={styles.center}>
              {t('regs.wave', { wave: registration.start_wave })}
            </AppText>
          ) : null}
          {registration.qr_token ? (
            <View
              style={styles.qr}
              accessible
              accessibilityRole="image"
              accessibilityLabel={t('regs.qrHint')}
            >
              <QRCode
                value={registration.qr_token}
                size={180}
                backgroundColor={palette.white}
                color={palette.navy}
              />
            </View>
          ) : null}
          {registration.qr_token ? (
            <AppText variant="caption" muted style={styles.center}>
              {t('regs.qrHint')}
            </AppText>
          ) : null}
          {registration.kit_collected ? (
            <Badge tone="success" label={t('regs.kitCollected')} />
          ) : null}
        </View>
        <View style={styles.bibStripe} />
      </View>

      <Card style={styles.card}>
        <AppText variant="subtitle">{t('reg.certificate')}</AppText>
        {!registration.race.requires_certificate ? (
          <Banner tone="info">{t('regs.certNotRequired')}</Banner>
        ) : certificate === null ? (
          <Banner tone="warning">{t('regs.certMissing')}</Banner>
        ) : certificate.status === 'approved' ? (
          <Banner tone="success">{t('regs.certApproved')}</Banner>
        ) : certificate.status === 'rejected' ? (
          <Banner tone="danger">
            {t('regs.certRejected', { reason: certificate.reject_reason ?? '' })}
          </Banner>
        ) : (
          <Banner tone="info">{t('regs.certUploaded')}</Banner>
        )}
        {upload.isSuccess ? <Banner tone="success">{t('regs.certSent')}</Banner> : null}
        {upload.isError ? <Banner tone="danger">{errorMessage(upload.error, t)}</Banner> : null}
        {canSendCertificate ? (
          <>
            <CertificatePicker file={file} onChange={setFile} />
            {file ? (
              <>
                <Checkbox label={t('reg.healthConsent')} checked={consent} onChange={setConsent} />
                <Button
                  label={t('regs.sendCert')}
                  disabled={!consent}
                  loading={upload.isPending}
                  onPress={() =>
                    upload.mutate(
                      { registrationId: registration.id, file },
                      {
                        onSuccess: () => {
                          setFile(null);
                          setConsent(false);
                        },
                      },
                    )
                  }
                />
              </>
            ) : null}
          </>
        ) : null}
      </Card>

      {registration.status === 'paid' || registration.status === 'confirmed' ? (
        <Card style={styles.card}>
          {receiptError ? <Banner tone="danger">{receiptError}</Banner> : null}
          <Button
            variant="outline"
            label={t('regs.receipt')}
            onPress={() => {
              setReceiptError(undefined);
              fetchReceiptUrl(registration.order_id)
                .then(openLink)
                .catch((failure: unknown) => setReceiptError(errorMessage(failure, t)));
            }}
          />
          {registration.can_transfer ? (
            transferOpen ? (
              <>
                <AppText muted>{t('regs.transferBody')}</AppText>
                {transfer.isError ? (
                  <Banner tone="danger">{errorMessage(transfer.error, t)}</Banner>
                ) : null}
                {transfer.isSuccess ? (
                  <Banner tone="success">
                    {t('regs.transferSent', { email: transfer.data.data.to_email })}
                  </Banner>
                ) : (
                  <>
                    {transfer.data === undefined ? null : null}
                    <TextField
                      ltr
                      label={t('regs.transferEmail')}
                      value={transferEmail}
                      onChangeText={setTransferEmail}
                      keyboardType="email-address"
                      autoCapitalize="none"
                    />
                    <Button
                      label={t('regs.sendTransfer')}
                      disabled={!/^\S+@\S+\.\S+$/.test(transferEmail.trim())}
                      loading={transfer.isPending}
                      onPress={() =>
                        transfer.mutate({
                          registrationId: registration.id,
                          email: transferEmail.trim(),
                        })
                      }
                    />
                  </>
                )}
              </>
            ) : (
              <Button
                variant="outline"
                label={t('regs.transfer')}
                onPress={() => setTransferOpen(true)}
              />
            )
          ) : null}
          <AppText variant="caption" muted>
            {formatMoney(registration.price_cents, locale)}
          </AppText>
        </Card>
      ) : null}
    </Screen>
  );
}

const LOGO = require('../../../assets/images/logo.png');

const styles = StyleSheet.create({
  bib: {
    backgroundColor: colors.surface,
    borderRadius: radius.lg,
    borderWidth: 1,
    borderColor: colors.border,
    overflow: 'hidden',
  },
  bibBand: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: spacing.md,
    backgroundColor: colors.primary,
    paddingHorizontal: spacing.md,
    paddingVertical: spacing.sm + 4,
  },
  bibLogo: { width: 75, height: 36 },
  bibBody: { padding: spacing.lg, gap: spacing.sm, alignItems: 'stretch' },
  bibTop: { flexDirection: 'row', alignItems: 'center', gap: spacing.md },
  bibStripe: { height: 6, backgroundColor: colors.action },
  flex: { flex: 1 },
  numberText: {
    fontSize: 72,
    lineHeight: 80,
    fontFamily: 'Inter_800ExtraBold',
    color: palette.navy,
    textAlign: 'center',
    writingDirection: 'ltr',
    letterSpacing: -1,
  },
  qr: { alignSelf: 'center', backgroundColor: palette.white, padding: spacing.sm },
  center: { textAlign: 'center' },
  card: { padding: spacing.lg, gap: spacing.md },
});
