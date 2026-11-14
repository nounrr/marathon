import { useState } from 'react';
import { View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { useSaveParticipant } from '@/api/auth';
import { errorMessage, fieldErrors } from '@/api/client';
import type { Participant } from '@/api/types';
import { Button } from '@/components/ui/button';
import { Chips } from '@/components/ui/chips';
import { Banner } from '@/components/ui/feedback';
import { TextField } from '@/components/ui/text-field';
import { parseDateInput, toDateInput } from '@/lib/format';
import { spacing } from '@/theme';

type Props = {
  /** Participant à modifier ; absent pour ajouter un enfant. */
  participant?: Participant;
  /** Affiche aussi nationalité, ville, club et contact d'urgence. */
  full?: boolean;
  submitLabel?: string;
  onSaved: (participant: Participant) => void;
  onCancel?: () => void;
};

/** Formulaire d'un participant (moi ou un enfant). */
export function ParticipantForm({ participant, full, submitLabel, onSaved, onCancel }: Props) {
  const { t } = useTranslation();
  const save = useSaveParticipant();
  const [firstName, setFirstName] = useState(participant?.first_name ?? '');
  const [lastName, setLastName] = useState(participant?.last_name ?? '');
  const [birthDate, setBirthDate] = useState(toDateInput(participant?.birth_date));
  const [gender, setGender] = useState<('m' | 'f')[]>(
    participant?.gender ? [participant.gender] : [],
  );
  const [nationality, setNationality] = useState(participant?.nationality ?? '');
  const [city, setCity] = useState(participant?.city ?? '');
  const [club, setClub] = useState(participant?.club ?? '');
  const [emergencyName, setEmergencyName] = useState(participant?.emergency_contact?.name ?? '');
  const [emergencyPhone, setEmergencyPhone] = useState(participant?.emergency_contact?.phone ?? '');
  const [errors, setErrors] = useState<Record<string, string>>({});

  const submit = () => {
    const next: Record<string, string> = {};
    const isoDate = parseDateInput(birthDate);
    if (!firstName.trim()) next.first_name = t('common.required');
    if (!lastName.trim()) next.last_name = t('common.required');
    if (!isoDate) next.birth_date = t('participants.invalidDate');
    if (gender.length === 0) next.gender = t('common.required');
    if (full && (!emergencyName.trim() || !emergencyPhone.trim()))
      next.emergency_contact = t('common.required');
    setErrors(next);
    if (Object.keys(next).length > 0 || !isoDate) return;

    save.mutate(
      {
        id: participant?.id,
        first_name: firstName.trim(),
        last_name: lastName.trim(),
        birth_date: isoDate,
        gender: gender[0],
        ...(full
          ? {
              nationality: nationality.trim().toUpperCase() || null,
              city: city.trim() || null,
              club: club.trim() || null,
              emergency_contact: { name: emergencyName.trim(), phone: emergencyPhone.trim() },
            }
          : {}),
      },
      {
        onSuccess: ({ data }) => onSaved(data),
        onError: (error) => setErrors(fieldErrors(error)),
      },
    );
  };

  return (
    <View style={{ gap: spacing.md }}>
      {save.isError && Object.keys(errors).length === 0 ? (
        <Banner tone="danger">{errorMessage(save.error, t)}</Banner>
      ) : null}
      <TextField
        label={t('auth.firstName')}
        value={firstName}
        onChangeText={setFirstName}
        error={errors.first_name}
        autoComplete="given-name"
      />
      <TextField
        label={t('auth.lastName')}
        value={lastName}
        onChangeText={setLastName}
        error={errors.last_name}
        autoComplete="family-name"
      />
      <TextField
        ltr
        label={t('participants.birthDate')}
        placeholder={t('participants.birthDateHint')}
        value={birthDate}
        onChangeText={setBirthDate}
        error={errors.birth_date}
        keyboardType="numbers-and-punctuation"
      />
      <Chips
        label={t('participants.gender')}
        options={[
          { value: 'f', label: t('participants.female') },
          { value: 'm', label: t('participants.male') },
        ]}
        value={gender}
        onChange={setGender}
        error={errors.gender}
      />
      {full ? (
        <>
          <TextField
            ltr
            label={t('participants.nationality')}
            value={nationality}
            onChangeText={setNationality}
            maxLength={2}
            autoCapitalize="characters"
            error={errors.nationality}
          />
          <TextField label={t('participants.city')} value={city} onChangeText={setCity} />
          <TextField label={t('participants.club')} value={club} onChangeText={setClub} />
          <TextField
            label={t('participants.emergencyName')}
            value={emergencyName}
            onChangeText={setEmergencyName}
            error={errors.emergency_contact ?? errors['emergency_contact.name']}
          />
          <TextField
            ltr
            label={t('participants.emergencyPhone')}
            value={emergencyPhone}
            onChangeText={setEmergencyPhone}
            keyboardType="phone-pad"
            error={errors['emergency_contact.phone']}
          />
        </>
      ) : null}
      <Button label={submitLabel ?? t('common.save')} onPress={submit} loading={save.isPending} />
      {onCancel ? <Button variant="outline" label={t('common.cancel')} onPress={onCancel} /> : null}
    </View>
  );
}
