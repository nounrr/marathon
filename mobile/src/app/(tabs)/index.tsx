import { Ionicons } from '@expo/vector-icons';
import { useRouter } from 'expo-router';
import { useEffect, useState } from 'react';
import { Pressable, ScrollView, StyleSheet, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { trackPost, useFeed } from '@/api/feed';
import { useEdition, useRaces } from '@/api/races';
import { PostCard, plainText, SponsorBanners } from '@/components/post-card';
import { QuickAction } from '@/components/quick-action';
import { RaceCard } from '@/components/race-card';
import { AppText } from '@/components/ui/app-text';
import { Button } from '@/components/ui/button';
import { Loading } from '@/components/ui/feedback';
import { PageHeader } from '@/components/ui/page-header';
import { PhotoBanner } from '@/components/ui/photo-banner';
import { Screen } from '@/components/ui/screen';
import { formatNumber } from '@/i18n/locales';
import { openLink } from '@/lib/files';
import { formatDate, splitDistance } from '@/lib/format';
import { useAuth } from '@/stores/auth';
import { useSettings } from '@/stores/settings';
import { colors, palette, radius, spacing } from '@/theme';
import { photos, racePhoto } from '@/theme/photos';

// Les 4 épreuves, affichées tant que l'API n'a pas répondu (ou hors ligne).
const FALLBACK = [
  { key: 'half', distance: '21,1', unit: 'km', name: 'raceHalf', kids: false, photo: photos.half },
  { key: 'tenk', distance: '10', unit: 'km', name: 'raceTenK', kids: false, photo: photos.tenk },
  {
    key: 'kids1500',
    distance: '1500',
    unit: 'm',
    name: 'raceKids',
    kids: true,
    photo: photos.kids,
  },
  { key: 'kids800', distance: '800', unit: 'm', name: 'raceKids', kids: true, photo: photos.kids },
] as const;

const DAY = 24 * 60 * 60 * 1000;

export default function HomeScreen() {
  const { t } = useTranslation();
  const router = useRouter();
  const locale = useSettings((state) => state.locale);
  const user = useAuth((state) => state.user);
  const races = useRaces();
  const edition = useEdition();
  const feed = useFeed();
  const alert = feed.data?.alert;

  // Date de l'épreuve principale (la plus longue) pour le compte à rebours.
  const main = races.data?.reduce<(typeof races.data)[number] | undefined>(
    (best, race) => (!best || race.distance_m > best.distance_m ? race : best),
    undefined,
  );
  // Heure lue une fois à l'ouverture de l'écran (le compte à rebours est en jours).
  const [now] = useState(() => Date.now());
  const days = main
    ? Math.max(0, Math.ceil((new Date(main.starts_at).getTime() - now) / DAY))
    : null;

  useEffect(() => {
    if (alert) trackPost(alert.id, 'viewed');
  }, [alert]);

  return (
    <Screen
      header={
        <PageHeader
          large
          title={t('common.appName')}
          eyebrow={
            user ? t('home.welcomeName', { name: user.name.split(' ')[0] }) : t('home.welcome')
          }
          subtitle={t('home.location')}
        />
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
          <Ionicons name="alert-circle" size={22} color={colors.danger} />
          <View style={styles.flex}>
            <AppText variant="label" color={colors.danger}>
              {t('feed.alert')}
            </AppText>
            <AppText variant="subtitle" style={styles.alertTitle}>
              {alert.title}
            </AppText>
            {alert.body ? <AppText muted>{plainText(alert.body)}</AppText> : null}
          </View>
        </Pressable>
      ) : null}

      <PhotoBanner
        source={edition.data?.image_url ? { uri: edition.data.image_url } : photos.hero}
        height={260}
      >
        {days !== null ? (
          <View style={styles.countdown}>
            <AppText variant="label" color={palette.white}>
              {t('home.countdown', { days: formatNumber(days, locale) })}
            </AppText>
          </View>
        ) : null}
        <AppText variant="hero" color={palette.white}>
          {t('common.appName')}
        </AppText>
        <AppText color={palette.white} style={styles.heroText}>
          {main
            ? `${formatDate(main.starts_at, locale)} · ${t('home.location')}`
            : t('common.tagline')}
        </AppText>
        <View style={styles.heroActions}>
          <View style={styles.flex}>
            <Button label={t('home.actionRegister')} onPress={() => router.push('/races')} />
          </View>
        </View>
      </PhotoBanner>

      <SponsorBanners screen="home" banners={feed.data?.banners} />

      <View style={styles.sectionHead}>
        <AppText variant="title" accessibilityRole="header">
          {t('home.racesTitle')}
        </AppText>
        <Pressable accessibilityRole="link" onPress={() => router.push('/races')} hitSlop={8}>
          <AppText variant="caption" color={colors.primary} style={styles.link}>
            {t('home.seeAll')}
          </AppText>
        </Pressable>
      </View>
      <ScrollView
        horizontal
        showsHorizontalScrollIndicator={false}
        style={styles.carousel}
        contentContainerStyle={styles.carouselContent}
      >
        {races.data
          ? [...races.data]
              .sort((a, b) => b.distance_m - a.distance_m)
              .map((race) => {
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
                    photo={racePhoto(race)}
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
                photo={race.photo}
                onPress={() => router.push('/races')}
              />
            ))}
      </ScrollView>

      <AppText variant="title" accessibilityRole="header">
        {t('home.quickTitle')}
      </AppText>
      {user ? (
        <QuickAction
          icon="ticket-outline"
          label={t('profile.myRegistrations')}
          onPress={() => router.push('/registrations')}
        />
      ) : null}
      <QuickAction
        icon="hand-left-outline"
        label={t('home.actionVolunteer')}
        onPress={() => router.push('/volunteer')}
      />
      <QuickAction
        icon="chatbubbles-outline"
        label={t('home.actionCommunity')}
        onPress={() => router.push('/community')}
      />

      <AppText variant="title" accessibilityRole="header">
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
  flex: { flex: 1 },
  link: { fontWeight: '600' },
  alert: {
    flexDirection: 'row',
    gap: spacing.sm + 2,
    backgroundColor: colors.surface,
    borderRadius: radius.lg,
    borderWidth: 1,
    borderColor: colors.border,
    borderStartWidth: 4,
    borderStartColor: colors.danger,
    padding: spacing.md,
  },
  alertTitle: { fontSize: 16 },
  countdown: {
    alignSelf: 'flex-start',
    backgroundColor: palette.orange,
    borderRadius: radius.sm,
    paddingHorizontal: spacing.sm,
    paddingVertical: 3,
    marginBottom: spacing.xs,
  },
  heroText: { opacity: 0.92 },
  heroActions: { flexDirection: 'row', marginTop: spacing.sm },
  sectionHead: { flexDirection: 'row', alignItems: 'baseline', justifyContent: 'space-between' },
  carousel: { marginHorizontal: -spacing.md, flexGrow: 0 },
  carouselContent: { paddingHorizontal: spacing.md, gap: spacing.sm + 4 },
});
