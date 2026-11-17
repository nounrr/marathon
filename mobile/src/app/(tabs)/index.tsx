import { Ionicons } from '@expo/vector-icons';
import { useRouter } from 'expo-router';
import { useEffect, useState } from 'react';
import { Pressable, StyleSheet, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { trackPost, useFeed } from '@/api/feed';
import { useEdition, useRaces } from '@/api/races';
import { PostCard, plainText, SponsorBanners } from '@/components/post-card';
import { AppText } from '@/components/ui/app-text';
import { Button } from '@/components/ui/button';
import { Loading } from '@/components/ui/feedback';
import { ListGroup, ListRow } from '@/components/ui/list-row';
import { PageHeader } from '@/components/ui/page-header';
import { PhotoBanner } from '@/components/ui/photo-banner';
import { Screen } from '@/components/ui/screen';
import { formatNumber } from '@/i18n/locales';
import { openLink } from '@/lib/files';
import { formatDate, formatDateTime, formatMoney, splitDistance } from '@/lib/format';
import { useAuth } from '@/stores/auth';
import { useSettings } from '@/stores/settings';
import { colors, palette, radius, spacing } from '@/theme';
import { photos } from '@/theme/photos';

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

  // Épreuves de la plus longue à la plus courte ; la première donne la date du compte à rebours.
  const sorted = [...(races.data ?? [])].sort((a, b) => b.distance_m - a.distance_m);
  const main = sorted[0];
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
          eyebrow={user ? t('home.welcomeName', { name: user.name.split(' ')[0] }) : undefined}
          subtitle={edition.data?.name}
        />
      }
    >
      <PhotoBanner
        source={edition.data?.image_url ? { uri: edition.data.image_url } : photos.hero}
        height={340}
        rounded={false}
        style={styles.hero}
      >
        <AppText variant="caption" color={palette.white} style={styles.heroMeta}>
          {main
            ? `${formatDate(main.starts_at, locale)} · ${t('home.location')}`
            : t('home.location')}
        </AppText>
        <AppText variant="display" color={palette.white}>
          {t('common.appName')}
        </AppText>
        {days !== null ? (
          <View style={styles.countdown}>
            <AppText variant="display" color={palette.orange} style={styles.days}>
              {formatNumber(days, locale)}
            </AppText>
            <AppText variant="subtitle" color={palette.white}>
              {t('home.daysToGo')}
            </AppText>
          </View>
        ) : null}
        <View style={styles.heroAction}>
          <Button label={t('home.actionRegister')} onPress={() => router.push('/races')} />
        </View>
      </PhotoBanner>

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
            <AppText variant="subtitle">{alert.title}</AppText>
            {alert.body ? <AppText muted>{plainText(alert.body)}</AppText> : null}
          </View>
        </Pressable>
      ) : null}

      <SponsorBanners screen="home" banners={feed.data?.banners} />

      <View style={styles.sectionHead}>
        <AppText variant="section" accessibilityRole="header">
          {t('home.racesTitle')}
        </AppText>
        <Pressable accessibilityRole="link" onPress={() => router.push('/races')} hitSlop={8}>
          <AppText variant="caption" color={colors.primary}>
            {t('home.seeAll')}
          </AppText>
        </Pressable>
      </View>
      {races.isPending ? <Loading /> : null}
      {sorted.length > 0 ? (
        <ListGroup>
          {sorted.map((race) => {
            const distance = splitDistance(race.distance_m, locale);
            return (
              <ListRow
                key={race.id}
                leading={
                  <View style={styles.distance}>
                    <AppText variant="title" color={colors.primary} style={styles.distanceValue}>
                      {distance.value}
                    </AppText>
                    <AppText variant="caption" color={colors.primary}>
                      {t(`home.${distance.unit}`)}
                    </AppText>
                  </View>
                }
                title={race.name}
                subtitle={formatDateTime(race.starts_at, locale)}
                trailing={
                  race.is_full ? (
                    <AppText variant="caption" color={colors.danger}>
                      {t('races.full')}
                    </AppText>
                  ) : race.price ? (
                    <AppText variant="subtitle">
                      {formatMoney(race.price.amount_cents, locale)}
                    </AppText>
                  ) : undefined
                }
                onPress={() => router.push('/races')}
              />
            );
          })}
        </ListGroup>
      ) : null}

      <AppText variant="section" accessibilityRole="header">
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
  // Photo pleine largeur, collée sous la barre du haut.
  hero: { marginHorizontal: -spacing.md, marginTop: -spacing.md },
  heroMeta: { opacity: 0.9 },
  countdown: {
    flexDirection: 'row',
    alignItems: 'baseline',
    gap: spacing.sm,
    marginTop: spacing.xs,
  },
  days: { fontSize: 40, lineHeight: 42 },
  heroAction: { marginTop: spacing.md, alignSelf: 'flex-start', minWidth: 220 },
  alert: {
    flexDirection: 'row',
    gap: spacing.sm + 2,
    backgroundColor: colors.surface,
    borderRadius: radius.lg,
    borderWidth: StyleSheet.hairlineWidth,
    borderColor: colors.border,
    borderStartWidth: 3,
    borderStartColor: colors.danger,
    padding: spacing.md,
  },
  sectionHead: { flexDirection: 'row', alignItems: 'baseline', justifyContent: 'space-between' },
  distance: { width: 64, flexDirection: 'row', alignItems: 'baseline', gap: 2 },
  distanceValue: { fontSize: 26, lineHeight: 30 },
});
