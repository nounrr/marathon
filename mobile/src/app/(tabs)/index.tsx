import { Ionicons } from '@expo/vector-icons';
import { useRouter } from 'expo-router';
import { Pressable, ScrollView, StyleSheet, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { usePing } from '@/api/meta';
import { QuickAction } from '@/components/quick-action';
import { RaceCard } from '@/components/race-card';
import { AppText } from '@/components/ui/app-text';
import { PageHeader } from '@/components/ui/page-header';
import { Screen } from '@/components/ui/screen';
import { formatNumber } from '@/i18n/locales';
import { useSettings } from '@/stores/settings';
import { colors, gradients, palette, radius, spacing } from '@/theme';

// Les 4 épreuves de l'événement. Les dates, prix et places viendront de l'API (étape 3).
const RACES = [
  {
    key: 'half',
    distance: 21.1,
    unit: 'km',
    name: 'raceHalf',
    kids: false,
    gradient: gradients.atlantic,
  },
  {
    key: 'tenk',
    distance: 10,
    unit: 'km',
    name: 'raceTenK',
    kids: false,
    gradient: gradients.mediterranean,
  },
  {
    key: 'kids1500',
    distance: 1500,
    unit: 'm',
    name: 'raceKids',
    kids: true,
    gradient: gradients.sunset,
  },
  {
    key: 'kids800',
    distance: 800,
    unit: 'm',
    name: 'raceKids',
    kids: true,
    gradient: gradients.dune,
  },
] as const;

export default function HomeScreen() {
  const { t } = useTranslation();
  const router = useRouter();
  const locale = useSettings((state) => state.locale);
  const ping = usePing();

  const status = ping.isPending
    ? { label: t('home.serverChecking'), color: colors.textMuted, icon: 'ellipse-outline' as const }
    : ping.isSuccess
      ? { label: t('home.serverOnline'), color: colors.success, icon: 'checkmark-circle' as const }
      : { label: t('home.serverOffline'), color: colors.danger, icon: 'alert-circle' as const };

  return (
    <Screen
      header={
        <PageHeader
          large
          eyebrow={t('home.welcome')}
          title={t('common.appName')}
          subtitle={t('common.tagline')}
        >
          <View style={styles.location}>
            <Ionicons name="location" size={14} color={palette.white} />
            <AppText variant="caption" color={palette.white} style={styles.bold}>
              {t('home.location')}
            </AppText>
          </View>
        </PageHeader>
      }
    >
      <AppText muted>{t('home.intro')}</AppText>

      <AppText variant="subtitle" accessibilityRole="header">
        {t('home.racesTitle')}
      </AppText>
      <ScrollView
        horizontal
        showsHorizontalScrollIndicator={false}
        style={styles.carousel}
        contentContainerStyle={styles.carouselContent}
      >
        {RACES.map((race) => (
          <RaceCard
            key={race.key}
            distance={formatNumber(race.distance, locale)}
            unit={t(`home.${race.unit}`)}
            name={t(`home.${race.name}`)}
            audience={t(race.kids ? 'home.kids' : 'home.adults')}
            gradient={race.gradient}
            onPress={() => router.push('/races')}
          />
        ))}
      </ScrollView>

      <AppText variant="subtitle" accessibilityRole="header">
        {t('home.quickTitle')}
      </AppText>
      <QuickAction
        icon="flag"
        tint={colors.action}
        label={t('home.actionRegister')}
        onPress={() => router.push('/races')}
      />
      <QuickAction
        icon="hand-left"
        tint={colors.accent}
        label={t('home.actionVolunteer')}
        onPress={() => router.push('/volunteer')}
      />
      <QuickAction
        icon="chatbubbles"
        tint={colors.primary}
        label={t('home.actionCommunity')}
        onPress={() => router.push('/community')}
      />

      <Pressable
        accessibilityRole="button"
        accessibilityLabel={`${t('home.serverStatus')} : ${status.label}`}
        accessibilityHint={ping.isError ? t('common.retry') : undefined}
        disabled={!ping.isError}
        onPress={() => void ping.refetch()}
        style={styles.status}
      >
        <Ionicons name={status.icon} size={16} color={status.color} />
        <AppText variant="caption" muted>
          {status.label}
        </AppText>
        {ping.isError ? <Ionicons name="refresh" size={16} color={colors.primary} /> : null}
      </Pressable>
    </Screen>
  );
}

const styles = StyleSheet.create({
  location: {
    flexDirection: 'row',
    alignItems: 'center',
    alignSelf: 'flex-start',
    gap: spacing.xs,
    marginTop: spacing.sm,
    backgroundColor: 'rgba(255, 255, 255, 0.18)',
    borderRadius: radius.pill,
    paddingHorizontal: spacing.sm + 4,
    paddingVertical: spacing.xs,
  },
  bold: { fontWeight: '700' },
  // Le carrousel déborde des marges de l'écran pour défiler bord à bord.
  carousel: { marginHorizontal: -spacing.md, flexGrow: 0 },
  carouselContent: { paddingHorizontal: spacing.md, gap: spacing.sm + 4 },
  status: {
    flexDirection: 'row',
    alignItems: 'center',
    alignSelf: 'center',
    gap: spacing.xs,
    minHeight: 44,
    paddingHorizontal: spacing.md,
  },
});
