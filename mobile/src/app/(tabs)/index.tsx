import { Ionicons } from '@expo/vector-icons';
import { useRouter } from 'expo-router';
import { useEffect } from 'react';
import { Pressable, ScrollView, StyleSheet, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { trackPost, useFeed } from '@/api/feed';
import { useRaces } from '@/api/races';
import { PostCard, plainText, SponsorBanners } from '@/components/post-card';
import { QuickAction } from '@/components/quick-action';
import { RaceCard } from '@/components/race-card';
import { raceGradient } from '@/components/race-summary';
import { AppText } from '@/components/ui/app-text';
import { Loading } from '@/components/ui/feedback';
import { PageHeader } from '@/components/ui/page-header';
import { Screen } from '@/components/ui/screen';
import { openLink } from '@/lib/files';
import { formatDate, splitDistance } from '@/lib/format';
import { useAuth } from '@/stores/auth';
import { useSettings } from '@/stores/settings';
import { colors, gradients, palette, radius, spacing } from '@/theme';

// Les 4 épreuves, affichées tant que l'API n'a pas répondu (ou hors ligne).
const FALLBACK = [
  {
    key: 'half',
    distance: '21,1',
    unit: 'km',
    name: 'raceHalf',
    kids: false,
    gradient: gradients.atlantic,
  },
  {
    key: 'tenk',
    distance: '10',
    unit: 'km',
    name: 'raceTenK',
    kids: false,
    gradient: gradients.mediterranean,
  },
  {
    key: 'kids1500',
    distance: '1500',
    unit: 'm',
    name: 'raceKids',
    kids: true,
    gradient: gradients.sunset,
  },
  {
    key: 'kids800',
    distance: '800',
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
  const user = useAuth((state) => state.user);
  const races = useRaces();
  const feed = useFeed();
  const alert = feed.data?.alert;

  useEffect(() => {
    if (alert) trackPost(alert.id, 'viewed');
  }, [alert]);

  return (
    <Screen
      header={
        <PageHeader
          large
          eyebrow={
            user ? t('home.welcomeName', { name: user.name.split(' ')[0] }) : t('home.welcome')
          }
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
      {alert ? (
        <Pressable
          accessibilityRole="alert"
          onPress={() => {
            trackPost(alert.id, 'clicked');
            if (alert.link) void openLink(alert.link);
          }}
          style={styles.alert}
        >
          <Ionicons name="warning" size={22} color={palette.white} />
          <View style={styles.flex}>
            <AppText variant="caption" color={palette.white} style={styles.bold}>
              {t('feed.alert')}
            </AppText>
            <AppText variant="subtitle" color={palette.white}>
              {alert.title}
            </AppText>
            {alert.body ? <AppText color={palette.white}>{plainText(alert.body)}</AppText> : null}
          </View>
        </Pressable>
      ) : null}

      <SponsorBanners screen="home" banners={feed.data?.banners} />

      <AppText variant="subtitle" accessibilityRole="header">
        {t('home.racesTitle')}
      </AppText>
      <ScrollView
        horizontal
        showsHorizontalScrollIndicator={false}
        style={styles.carousel}
        contentContainerStyle={styles.carouselContent}
      >
        {races.data
          ? races.data.map((race) => {
              const distance = splitDistance(race.distance_m, locale);
              return (
                <RaceCard
                  key={race.id}
                  distance={distance.value}
                  unit={t(`home.${distance.unit}`)}
                  name={race.name}
                  audience={
                    race.is_full ? t('races.full') : t(race.is_kids ? 'home.kids' : 'home.adults')
                  }
                  gradient={raceGradient(race)}
                  onPress={() => router.push('/races')}
                />
              );
            })
          : FALLBACK.map((race) => (
              <RaceCard
                key={race.key}
                distance={race.distance}
                unit={t(`home.${race.unit}`)}
                name={t(`home.${race.name}`)}
                audience={t(race.kids ? 'home.kids' : 'home.adults')}
                gradient={race.gradient}
                onPress={() => router.push('/races')}
              />
            ))}
      </ScrollView>
      {races.data?.[0] ? (
        <AppText variant="caption" muted>
          {`${t('races.start')} : ${formatDate(races.data[0].starts_at, locale)}`}
        </AppText>
      ) : null}

      <AppText variant="subtitle" accessibilityRole="header">
        {t('home.quickTitle')}
      </AppText>
      <QuickAction
        icon="flag"
        tint={colors.action}
        label={t('home.actionRegister')}
        onPress={() => router.push('/races')}
      />
      {user ? (
        <QuickAction
          icon="ticket"
          tint={colors.primary}
          label={t('profile.myRegistrations')}
          onPress={() => router.push('/registrations')}
        />
      ) : null}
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

      <AppText variant="subtitle" accessibilityRole="header">
        {t('feed.newsTitle')}
      </AppText>
      {feed.isPending ? <Loading /> : null}
      {feed.data?.items.length === 0 ? <AppText muted>{t('feed.noNews')}</AppText> : null}
      {feed.data?.items.slice(0, 6).map((post) => (
        <PostCard key={post.id} post={post} />
      ))}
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
  flex: { flex: 1 },
  alert: {
    flexDirection: 'row',
    gap: spacing.sm,
    backgroundColor: colors.danger,
    borderRadius: radius.lg,
    padding: spacing.md,
    marginTop: -spacing.lg,
  },
  carousel: { marginHorizontal: -spacing.md, flexGrow: 0 },
  carouselContent: { paddingHorizontal: spacing.md, gap: spacing.sm + 4 },
});
