import { Ionicons } from '@expo/vector-icons';
import { useRouter } from 'expo-router';
import * as WebBrowser from 'expo-web-browser';
import { useMemo, useState } from 'react';
import { Pressable, StyleSheet, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { useParticipants, useUpdateMe } from '@/api/auth';
import { api, appendFile, errorMessage } from '@/api/client';
import { useCheckout, useCheckPromo, useCreateOrder, useRaces } from '@/api/races';
import type { Participant, Race } from '@/api/types';
import { CertificatePicker } from '@/components/certificate-picker';
import { ParticipantForm } from '@/components/participant-form';
import { RaceSummary } from '@/components/race-summary';
import { AppText } from '@/components/ui/app-text';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Chips } from '@/components/ui/chips';
import { Banner, ErrorState, Loading } from '@/components/ui/feedback';
import { PageHeader } from '@/components/ui/page-header';
import { Screen } from '@/components/ui/screen';
import { TextField } from '@/components/ui/text-field';
import { useRequireAuth } from '@/hooks/use-require-auth';
import { ageOn, formatMoney, toDateInput } from '@/lib/format';
import { useAuth } from '@/stores/auth';
import { useCart, type CartLine } from '@/stores/cart';
import { useSettings } from '@/stores/settings';
import { colors, radius, spacing } from '@/theme';

const STEPS = [
  'reg.stepRaces',
  'reg.stepParticipants',
  'reg.stepInfo',
  'reg.stepDocs',
  'reg.stepSummary',
] as const;
const ADULT_SIZES = ['XS', 'S', 'M', 'L', 'XL', 'XXL'] as const;
const KID_SIZES = ['6A', '8A', '10A', '12A'] as const;

/** Pourquoi un participant ne peut pas courir cette course (contrôle indicatif, refait par le serveur). */
function ineligibility(
  race: Race,
  participant: Participant,
): 'reg.needBirthDate' | 'reg.notEligible' | null {
  if (!participant.birth_date) return 'reg.needBirthDate';
  const age = ageOn(participant.birth_date, race.starts_at);
  return age < race.min_age || (race.max_age !== null && age > race.max_age)
    ? 'reg.notEligible'
    : null;
}

function isMinor(race: Race, participant: Participant): boolean {
  return participant.birth_date !== null && ageOn(participant.birth_date, race.starts_at) < 18;
}

/** Inscription aux courses en 5 étapes : courses, participants, informations, documents et options, paiement. */
export default function RegisterRaceScreen() {
  const { t } = useTranslation();
  const router = useRouter();
  useRequireAuth();
  const locale = useSettings((state) => state.locale);
  const user = useAuth((state) => state.user);
  const races = useRaces();
  const participants = useParticipants();
  const cart = useCart();
  const updateMe = useUpdateMe();
  const checkPromo = useCheckPromo();
  const createOrder = useCreateOrder();
  const checkout = useCheckout();

  const [step, setStep] = useState(0);
  const [stepError, setStepError] = useState<string>();
  const [addingChild, setAddingChild] = useState(false);
  const [editing, setEditing] = useState<string | null>(null);
  const [phone, setPhone] = useState(user?.phone ?? '');
  const [terms, setTerms] = useState(false);
  const [paying, setPaying] = useState(false);
  const [payError, setPayError] = useState<string>();

  const raceById = useMemo(() => new Map(races.data?.map((race) => [race.id, race])), [races.data]);
  const participantById = useMemo(
    () => new Map(participants.data?.map((participant) => [participant.id, participant])),
    [participants.data],
  );
  const selectedRaces = cart.raceIds
    .map((id) => raceById.get(id))
    .filter((race): race is Race => !!race);
  const lines = cart.lines.filter(
    (line) => raceById.has(line.raceId) && participantById.has(line.participantId),
  );
  const lineParticipants = [...new Set(lines.map((line) => line.participantId))]
    .map((id) => participantById.get(id))
    .filter((participant): participant is Participant => !!participant);

  const linePrice = (line: CartLine): number => {
    const race = raceById.get(line.raceId);
    if (!race?.price) return 0;
    const options = line.options.reduce(
      (sum, key) => sum + (race.options.find((option) => option.key === key)?.price_cents ?? 0),
      0,
    );
    return race.price.amount_cents + options;
  };
  const subtotal = lines.reduce((sum, line) => sum + linePrice(line), 0);
  const promo = checkPromo.data?.data;
  const discount = promo
    ? Math.min(
        subtotal,
        (() => {
          const eligible = lines
            .filter((line) => promo.race_ids.includes(line.raceId))
            .reduce((sum, line) => sum + linePrice(line), 0);
          return promo.type === 'percent'
            ? Math.floor((eligible * Math.min(100, promo.value)) / 100)
            : Math.min(eligible, promo.value);
        })(),
      )
    : 0;

  if (races.isPending || participants.isPending) {
    return (
      <Screen header={<PageHeader back title={t('reg.title')} />}>
        <Loading />
      </Screen>
    );
  }
  if (races.isError || participants.isError) {
    return (
      <Screen header={<PageHeader back title={t('reg.title')} />}>
        <ErrorState
          error={races.error ?? participants.error}
          onRetry={() => void Promise.all([races.refetch(), participants.refetch()])}
        />
      </Screen>
    );
  }

  const validate = (): string | undefined => {
    if (step === 0 && selectedRaces.length === 0) return t('reg.selectRace');
    if (step === 1 && selectedRaces.some((race) => !lines.some((line) => line.raceId === race.id)))
      return t('reg.selectOne');
    if (step === 2) {
      if (
        lineParticipants.some(
          (participant) => !participant.birth_date || !participant.emergency_contact,
        )
      )
        return t('common.required');
      if (lines.some((line) => line.targetTime && !/^\d{1,2}:[0-5]\d$/.test(line.targetTime)))
        return t('reg.invalidTime');
    }
    if (step === 3) {
      const consentMissing = lines.some((line) => {
        const race = raceById.get(line.raceId);
        const participant = participantById.get(line.participantId);
        return (
          race &&
          participant &&
          isMinor(race, participant) &&
          (!line.consent || !line.consentName.trim())
        );
      });
      if (consentMissing) return t('reg.consentRequired');
      if (lines.some((line) => line.certificate && !line.healthConsent))
        return t('reg.healthConsent');
    }
    return undefined;
  };

  const next = () => {
    const error = validate();
    setStepError(error);
    if (error) return;
    if (step === 2 && phone.trim() && phone.trim() !== (user?.phone ?? '')) {
      updateMe.mutate({ phone: phone.trim() });
    }
    setStep(step + 1);
  };

  const pay = async () => {
    if (!terms) {
      setPayError(t('auth.termsRequired'));
      return;
    }
    setPaying(true);
    setPayError(undefined);

    try {
      const { data: order } = await createOrder.mutateAsync({
        accept_terms: true,
        promo_code: promo ? promo.code : null,
        items: lines.map((line) => ({
          race_id: line.raceId,
          participant_id: line.participantId,
          tshirt_size: line.tshirt,
          target_time: line.targetTime || null,
          options: line.options,
          parental_consent: line.consent,
          parental_consent_name: line.consentName.trim() || null,
        })),
      });

      // Les certificats choisis à l'étape 4 sont envoyés dès que les inscriptions existent.
      for (const line of lines) {
        const registration = order.registrations.find(
          (item) => item.race.id === line.raceId && item.participant.id === line.participantId,
        );
        if (line.certificate && registration) {
          const form = new FormData();
          appendFile(form, 'file', line.certificate);
          form.append('health_data_consent', '1');
          await api(`/registrations/${registration.id}/certificate`, {
            method: 'POST',
            body: form,
          }).catch(() => undefined);
        }
      }

      const { data: session } = await checkout.mutateAsync(order.id);
      if (session.url) {
        await WebBrowser.openAuthSessionAsync(session.url, session.return_url);
      }
      cart.reset();
      router.replace({ pathname: '/payment/return', params: { order: order.id } });
    } catch (error) {
      setPayError(errorMessage(error, t));
    } finally {
      setPaying(false);
    }
  };

  return (
    <Screen
      header={
        <PageHeader
          back
          title={t(STEPS[step])}
          eyebrow={`${t('reg.title')} · ${t('reg.step', { current: step + 1, total: STEPS.length })}`}
        />
      }
    >
      <View
        style={styles.progress}
        accessibilityRole="progressbar"
        accessibilityValue={{ min: 1, max: STEPS.length, now: step + 1 }}
      >
        {STEPS.map((key, index) => (
          <View key={key} style={[styles.dot, index <= step && styles.dotDone]} />
        ))}
      </View>

      {step === 0 ? (
        <>
          <AppText muted>{t('reg.chooseRace')}</AppText>
          {races.data
            .filter((race) => race.registration_open && !race.is_full)
            .map((race) => (
              <Pressable
                key={race.id}
                accessibilityRole="checkbox"
                accessibilityState={{ checked: cart.raceIds.includes(race.id) }}
                accessibilityLabel={race.name}
                onPress={() => cart.toggleRace(race.id)}
              >
                <RaceSummary compact race={race} selected={cart.raceIds.includes(race.id)} />
              </Pressable>
            ))}
        </>
      ) : null}

      {step === 1 ? (
        <>
          {selectedRaces.map((race) => (
            <Card key={race.id} style={styles.card}>
              <Chips
                multiple
                label={t('reg.whoRuns', { race: race.name })}
                value={lines
                  .filter((line) => line.raceId === race.id)
                  .map((line) => line.participantId)}
                onChange={(ids) => {
                  const current = lines
                    .filter((line) => line.raceId === race.id)
                    .map((line) => line.participantId);
                  for (const id of [
                    ...ids.filter((id) => !current.includes(id)),
                    ...current.filter((id) => !ids.includes(id)),
                  ]) {
                    cart.toggleLine(race.id, id);
                  }
                }}
                options={participants.data.map((participant) => {
                  const reason = ineligibility(race, participant);
                  const name = participant.is_self
                    ? `${t('common.me')} (${participant.first_name})`
                    : participant.first_name;
                  return {
                    value: participant.id,
                    label: reason === 'reg.notEligible' ? `${name} — ${t(reason)}` : name,
                    disabled: reason === 'reg.notEligible',
                  };
                })}
              />
            </Card>
          ))}
          {addingChild ? (
            <Card style={styles.card}>
              <AppText variant="subtitle">{t('participants.addChild')}</AppText>
              <ParticipantForm
                onSaved={() => setAddingChild(false)}
                onCancel={() => setAddingChild(false)}
              />
            </Card>
          ) : (
            <Button
              variant="outline"
              label={t('participants.addChild')}
              onPress={() => setAddingChild(true)}
            />
          )}
        </>
      ) : null}

      {step === 2 ? (
        <>
          <Card style={styles.card}>
            <TextField
              ltr
              label={t('reg.accountPhone')}
              value={phone}
              onChangeText={setPhone}
              keyboardType="phone-pad"
              hint={t('auth.phoneHint')}
            />
          </Card>
          {lineParticipants.map((participant) => {
            const complete = !!participant.birth_date && !!participant.emergency_contact;
            const open = editing === participant.id || !complete;
            return (
              <Card key={participant.id} style={styles.card}>
                <View style={styles.rowBetween}>
                  <AppText variant="subtitle" style={styles.flex}>
                    {t('reg.infoFor', { name: participant.first_name })}
                  </AppText>
                  {complete && !open ? (
                    <Pressable
                      accessibilityRole="button"
                      accessibilityLabel={`${t('common.edit')} — ${participant.first_name}`}
                      onPress={() => setEditing(participant.id)}
                      hitSlop={8}
                      style={styles.edit}
                    >
                      <Ionicons name="create-outline" size={18} color={colors.primary} />
                      <AppText variant="caption" style={styles.bold}>
                        {t('common.edit')}
                      </AppText>
                    </Pressable>
                  ) : null}
                </View>
                {open ? (
                  <ParticipantForm
                    key={participant.id}
                    full
                    participant={participant}
                    onSaved={() => setEditing(null)}
                  />
                ) : (
                  <View style={styles.summary}>
                    <AppText muted>
                      {[
                        participant.birth_date ? toDateInput(participant.birth_date) : null,
                        participant.city,
                        participant.nationality,
                        participant.club,
                      ]
                        .filter(Boolean)
                        .join(' · ')}
                    </AppText>
                    {participant.emergency_contact ? (
                      <AppText variant="caption" muted>
                        {`${t('reg.emergency')} : ${participant.emergency_contact.name} (${participant.emergency_contact.phone})`}
                      </AppText>
                    ) : null}
                  </View>
                )}
              </Card>
            );
          })}
          {lines
            .filter((line) => !raceById.get(line.raceId)?.is_kids)
            .map((line) => (
              <Card key={`${line.raceId}-${line.participantId}`} style={styles.card}>
                <TextField
                  ltr
                  label={`${t('reg.targetTime')} — ${raceById.get(line.raceId)?.name ?? ''} (${participantById.get(line.participantId)?.first_name ?? ''})`}
                  placeholder="1:55"
                  value={line.targetTime}
                  onChangeText={(value) =>
                    cart.updateLine(line.raceId, line.participantId, { targetTime: value })
                  }
                  keyboardType="numbers-and-punctuation"
                  hint={t('reg.targetTimeHint')}
                />
              </Card>
            ))}
        </>
      ) : null}

      {step === 3 ? (
        <>
          {lines.map((line) => {
            const race = raceById.get(line.raceId);
            const participant = participantById.get(line.participantId);
            if (!race || !participant) return null;
            const update = (patch: Partial<CartLine>) =>
              cart.updateLine(line.raceId, line.participantId, patch);

            return (
              <Card key={`${line.raceId}-${line.participantId}`} style={styles.card}>
                <AppText variant="subtitle">{`${participant.first_name} — ${race.name}`}</AppText>
                <Chips
                  label={t('reg.tshirt')}
                  options={(race.is_kids ? KID_SIZES : ADULT_SIZES).map((size) => ({
                    value: size,
                    label: size,
                  }))}
                  value={line.tshirt ? [line.tshirt] : []}
                  onChange={(value) => update({ tshirt: value[0] ?? null })}
                />
                {race.options.length > 0 ? (
                  <View>
                    <AppText variant="caption" style={styles.bold}>
                      {t('reg.options')}
                    </AppText>
                    {race.options.map((option) => (
                      <Checkbox
                        key={option.key}
                        label={`${option.name} (+${formatMoney(option.price_cents, locale)})`}
                        checked={line.options.includes(option.key)}
                        onChange={(checked) =>
                          update({
                            options: checked
                              ? [...line.options, option.key]
                              : line.options.filter((key) => key !== option.key),
                          })
                        }
                      />
                    ))}
                  </View>
                ) : null}
                {isMinor(race, participant) ? (
                  <>
                    <Checkbox
                      label={t('reg.parentalConsent', { name: participant.first_name })}
                      checked={line.consent}
                      onChange={(consent) => update({ consent })}
                    />
                    <TextField
                      label={t('reg.parentName')}
                      value={line.consentName}
                      onChangeText={(consentName) => update({ consentName })}
                    />
                  </>
                ) : null}
                {race.requires_certificate ? (
                  <>
                    <AppText variant="caption" style={styles.bold}>
                      {t('reg.certificate')}
                    </AppText>
                    <CertificatePicker
                      file={line.certificate}
                      onChange={(certificate) => update({ certificate, healthConsent: false })}
                    />
                    {line.certificate ? (
                      <Checkbox
                        label={t('reg.healthConsent')}
                        checked={line.healthConsent}
                        onChange={(healthConsent) => update({ healthConsent })}
                      />
                    ) : null}
                  </>
                ) : null}
              </Card>
            );
          })}
          <Card style={styles.card}>
            <TextField
              ltr
              label={t('reg.promo')}
              value={cart.promo}
              onChangeText={cart.setPromo}
              autoCapitalize="characters"
            />
            {checkPromo.isError ? (
              <Banner tone="danger">{errorMessage(checkPromo.error, t)}</Banner>
            ) : null}
            {promo ? (
              <Banner tone="success">{t('reg.promoApplied', { code: promo.code })}</Banner>
            ) : null}
            <Button
              variant="outline"
              label={t('reg.applyPromo')}
              disabled={!cart.promo.trim()}
              loading={checkPromo.isPending}
              onPress={() => checkPromo.mutate({ code: cart.promo.trim(), race_ids: cart.raceIds })}
            />
          </Card>
        </>
      ) : null}

      {step === 4 ? (
        <>
          <Card style={styles.card}>
            {lines.map((line) => (
              <View key={`${line.raceId}-${line.participantId}`} style={styles.rowBetween}>
                <AppText style={styles.flex}>
                  {`${participantById.get(line.participantId)?.first_name ?? ''} — ${raceById.get(line.raceId)?.name ?? ''}`}
                </AppText>
                <AppText style={styles.bold}>{formatMoney(linePrice(line), locale)}</AppText>
              </View>
            ))}
            {discount > 0 ? (
              <View style={styles.rowBetween}>
                <AppText style={styles.flex} color={colors.success}>
                  {t('reg.discount')}
                </AppText>
                <AppText color={colors.success}>{`- ${formatMoney(discount, locale)}`}</AppText>
              </View>
            ) : null}
            <View style={[styles.rowBetween, styles.total]}>
              <AppText variant="subtitle" style={styles.flex}>
                {t('reg.total')}
              </AppText>
              <AppText variant="title">{formatMoney(subtotal - discount, locale)}</AppText>
            </View>
          </Card>
          <Banner tone="info">{t('reg.reserved')}</Banner>
          <Card style={styles.card}>
            <Checkbox label={t('reg.terms')} checked={terms} onChange={setTerms} />
          </Card>
          {payError ? <Banner tone="danger">{payError}</Banner> : null}
          <Button
            label={t('reg.pay', { amount: formatMoney(subtotal - discount, locale) })}
            loading={paying}
            onPress={() => void pay()}
          />
        </>
      ) : null}

      {stepError ? <Banner tone="danger">{stepError}</Banner> : null}
      {step < 4 ? <Button label={t('common.continue')} onPress={next} /> : null}
      {step > 0 ? (
        <Button
          variant="outline"
          label={t('common.back')}
          onPress={() => {
            setStepError(undefined);
            setStep(step - 1);
          }}
        />
      ) : null}
    </Screen>
  );
}

const styles = StyleSheet.create({
  progress: { flexDirection: 'row', gap: spacing.xs },
  dot: { flex: 1, height: 6, borderRadius: radius.pill, backgroundColor: colors.border },
  dotDone: { backgroundColor: colors.accent },
  card: { padding: spacing.lg, gap: spacing.md },
  rowBetween: { flexDirection: 'row', alignItems: 'center', gap: spacing.md },
  flex: { flex: 1 },
  bold: { fontWeight: '700' },
  edit: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: spacing.xs,
    minHeight: 40,
    paddingHorizontal: spacing.sm + 4,
    borderRadius: radius.pill,
    borderWidth: 1.5,
    borderColor: colors.border,
  },
  summary: { gap: spacing.xs },
  total: { borderTopWidth: 1, borderTopColor: colors.border, paddingTop: spacing.md },
});
