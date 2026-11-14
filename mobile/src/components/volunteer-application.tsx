import { useState } from 'react';
import { View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { errorMessage, fieldErrors } from '@/api/client';
import { useApplyVolunteer, useShifts } from '@/api/volunteer';
import { AppText } from '@/components/ui/app-text';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Chips } from '@/components/ui/chips';
import { Banner, Loading } from '@/components/ui/feedback';
import { TextField } from '@/components/ui/text-field';
import { ageOn, formatDateTime, formatTime, parseDateInput } from '@/lib/format';
import { useSettings } from '@/stores/settings';
import { spacing } from '@/theme';

const LANGUAGES = ['fr', 'ar', 'ary', 'en', 'es', 'amazigh', 'other'] as const;
const SKILLS = [
  'first_aid',
  'logistics',
  'reception',
  'photo',
  'medical',
  'driving',
  'other',
] as const;
const SIZES = ['XS', 'S', 'M', 'L', 'XL', 'XXL'] as const;

/** Formulaire de candidature bénévole (18 ans minimum). */
export function VolunteerApplication() {
  const { t } = useTranslation();
  const locale = useSettings((state) => state.locale);
  const shifts = useShifts();
  const apply = useApplyVolunteer();
  const [birthDate, setBirthDate] = useState('');
  const [languages, setLanguages] = useState<string[]>([]);
  const [skills, setSkills] = useState<string[]>([]);
  const [size, setSize] = useState<string[]>([]);
  const [diet, setDiet] = useState('');
  const [contactName, setContactName] = useState('');
  const [contactPhone, setContactPhone] = useState('');
  const [shiftIds, setShiftIds] = useState<string[]>([]);
  const [errors, setErrors] = useState<Record<string, string>>({});

  const submit = () => {
    const next: Record<string, string> = {};
    const iso = parseDateInput(birthDate);
    if (!iso) next.birth_date = t('participants.invalidDate');
    else if (ageOn(iso, new Date().toISOString()) < 18) next.birth_date = t('vol.applyIntro');
    if (languages.length === 0) next.languages = t('vol.chooseLanguage');
    if (size.length === 0) next.tshirt_size = t('common.required');
    if (!contactName.trim() || !contactPhone.trim()) next.emergency_contact = t('common.required');
    if (shiftIds.length === 0) next.shift_ids = t('vol.chooseShift');
    setErrors(next);
    if (Object.keys(next).length > 0 || !iso) return;

    apply.mutate(
      {
        birth_date: iso,
        languages,
        skills,
        tshirt_size: size[0] ?? 'M',
        diet: diet.trim() || null,
        emergency_contact: { name: contactName.trim(), phone: contactPhone.trim() },
        shift_ids: shiftIds,
      },
      { onError: (error) => setErrors(fieldErrors(error)) },
    );
  };

  return (
    <Card style={{ padding: spacing.lg, gap: spacing.md }}>
      <AppText variant="subtitle">{t('vol.applyTitle')}</AppText>
      <AppText muted>{t('vol.applyIntro')}</AppText>
      {apply.isError && Object.keys(errors).length === 0 ? (
        <Banner tone="danger">{errorMessage(apply.error, t)}</Banner>
      ) : null}
      <TextField
        ltr
        label={t('participants.birthDate')}
        placeholder={t('participants.birthDateHint')}
        value={birthDate}
        onChangeText={setBirthDate}
        keyboardType="numbers-and-punctuation"
        error={errors.birth_date}
      />
      <Chips
        multiple
        label={t('vol.languages')}
        options={LANGUAGES.map((value) => ({ value, label: t(`vol.lang.${value}`) }))}
        value={languages}
        onChange={setLanguages}
        error={errors.languages}
      />
      <Chips
        multiple
        label={t('vol.skills')}
        options={SKILLS.map((value) => ({ value, label: t(`vol.skill.${value}`) }))}
        value={skills}
        onChange={setSkills}
      />
      <Chips
        label={t('reg.tshirt')}
        options={SIZES.map((value) => ({ value, label: value }))}
        value={size}
        onChange={setSize}
        error={errors.tshirt_size}
      />
      <TextField label={t('vol.diet')} value={diet} onChangeText={setDiet} />
      <TextField
        label={t('participants.emergencyName')}
        value={contactName}
        onChangeText={setContactName}
        error={errors.emergency_contact ?? errors['emergency_contact.name']}
      />
      <TextField
        ltr
        label={t('participants.emergencyPhone')}
        value={contactPhone}
        onChangeText={setContactPhone}
        keyboardType="phone-pad"
        error={errors['emergency_contact.phone']}
      />
      {shifts.isPending ? (
        <Loading />
      ) : (
        <Chips
          multiple
          label={t('vol.shifts')}
          options={(shifts.data ?? []).map((shift) => ({
            value: shift.id,
            label: `${shift.name} · ${formatDateTime(shift.starts_at, locale)}–${formatTime(shift.ends_at, locale)}`,
          }))}
          value={shiftIds}
          onChange={setShiftIds}
          error={errors.shift_ids}
        />
      )}
      <View>
        <Button label={t('vol.apply')} onPress={submit} loading={apply.isPending} />
      </View>
    </Card>
  );
}
