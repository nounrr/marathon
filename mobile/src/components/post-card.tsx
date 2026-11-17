import { Ionicons } from '@expo/vector-icons';
import { Image } from 'expo-image';
import { useEffect } from 'react';
import { Pressable, StyleSheet, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { trackPost } from '@/api/feed';
import type { Post } from '@/api/types';
import { AppText } from '@/components/ui/app-text';
import { Badge } from '@/components/ui/feedback';
import { openLink } from '@/lib/files';
import { formatDate } from '@/lib/format';
import { useSettings } from '@/stores/settings';
import { colors, palette, radius, shadow, spacing } from '@/theme';

/** Texte brut à partir du texte enrichi de l'admin (gras, listes, liens). */
export function plainText(html: string | null): string {
  if (!html) return '';
  return html
    .replace(/<\/(p|li|h\d)>/gi, '\n')
    .replace(/<br\s*\/?>/gi, '\n')
    .replace(/<li>/gi, '• ')
    .replace(/<[^>]+>/g, '')
    .replace(/&nbsp;/g, ' ')
    .replace(/&amp;/g, '&')
    .replace(/&quot;/g, '"')
    .replace(/&#039;|&apos;/g, "'")
    .replace(/&lt;/g, '<')
    .replace(/&gt;/g, '>')
    .replace(/\n{3,}/g, '\n\n')
    .trim();
}

/** Actualité ou carte « Sponsorisé » du fil. Les vues et les clics sont comptés pour les sponsors. */
export function PostCard({ post }: { post: Post }) {
  const { t } = useTranslation();
  const locale = useSettings((state) => state.locale);
  const sponsor = post.type === 'sponsor';
  const target = post.link ?? post.video_url;

  useEffect(() => {
    trackPost(post.id, 'viewed');
  }, [post.id]);

  const open = () => {
    if (!target) return;
    trackPost(post.id, 'clicked');
    void openLink(target);
  };

  return (
    <Pressable
      accessibilityRole={target ? 'link' : undefined}
      disabled={!target}
      onPress={open}
      style={({ pressed }) => [
        styles.card,
        shadow,
        sponsor && styles.sponsor,
        pressed && styles.pressed,
      ]}
    >
      {post.image_url ? (
        <Image
          source={post.image_url}
          style={styles.image}
          contentFit="cover"
          accessibilityIgnoresInvertColors
        />
      ) : null}
      <View style={styles.body}>
        <View style={styles.meta}>
          {sponsor ? (
            <Badge
              tone="warning"
              label={`${t('feed.sponsored')}${post.sponsor_name ? ` · ${post.sponsor_name}` : ''}`}
            />
          ) : null}
          {post.published_at ? (
            <AppText variant="caption" muted>
              {formatDate(post.published_at, locale)}
            </AppText>
          ) : null}
        </View>
        <AppText variant="subtitle">{post.title}</AppText>
        {post.body ? <AppText muted>{plainText(post.body)}</AppText> : null}
        {post.promo_code ? (
          <View style={styles.promo}>
            <AppText style={styles.bold} color={colors.primary}>
              {t('feed.promoCode', { code: post.promo_code })}
            </AppText>
          </View>
        ) : null}
        {target ? (
          <View style={styles.link}>
            <Ionicons
              name={post.video_url && !post.link ? 'play-circle' : 'open-outline'}
              size={18}
              color={colors.action}
            />
            <AppText color={colors.action} style={styles.bold}>
              {post.video_url && !post.link ? t('feed.video') : t('feed.learnMore')}
            </AppText>
          </View>
        ) : null}
      </View>
    </Pressable>
  );
}

/** Bannière sponsor en haut d'un écran (2 au plus). */
export function SponsorBanners({
  screen,
  banners,
}: {
  screen: string;
  banners?: Record<string, Post[]>;
}) {
  const { t } = useTranslation();
  const posts = banners?.[screen] ?? [];

  return (
    <>
      {posts.slice(0, 2).map((post) => (
        <SponsorBanner key={post.id} post={post} label={t('feed.sponsored')} />
      ))}
    </>
  );
}

function SponsorBanner({ post, label }: { post: Post; label: string }) {
  useEffect(() => {
    trackPost(post.id, 'viewed');
  }, [post.id]);

  return (
    <Pressable
      accessibilityRole="link"
      onPress={() => {
        trackPost(post.id, 'clicked');
        if (post.link) void openLink(post.link);
      }}
      style={[styles.banner, shadow]}
    >
      {post.image_url ? (
        <Image source={post.image_url} style={styles.bannerImage} contentFit="cover" />
      ) : null}
      <View style={styles.flex}>
        <AppText variant="caption" color={palette.orange} style={styles.bold}>
          {`${label}${post.sponsor_name ? ` · ${post.sponsor_name}` : ''}`}
        </AppText>
        <AppText color={palette.white} numberOfLines={2}>
          {post.title}
        </AppText>
      </View>
    </Pressable>
  );
}

const styles = StyleSheet.create({
  card: {
    backgroundColor: colors.surface,
    borderRadius: radius.lg,
    overflow: 'hidden',
    borderWidth: 1,
    borderColor: colors.border,
  },
  sponsor: { borderColor: colors.action },
  pressed: { opacity: 0.85 },
  image: { width: '100%', aspectRatio: 16 / 9 },
  body: { padding: spacing.md, gap: spacing.sm },
  meta: { flexDirection: 'row', alignItems: 'center', gap: spacing.sm, flexWrap: 'wrap' },
  promo: {
    alignSelf: 'flex-start',
    borderWidth: 1.5,
    borderStyle: 'dashed',
    borderColor: colors.primary,
    borderRadius: radius.sm,
    paddingHorizontal: spacing.md,
    paddingVertical: spacing.xs,
  },
  link: { flexDirection: 'row', alignItems: 'center', gap: spacing.xs },
  bold: { fontWeight: '700' },
  banner: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: spacing.md,
    backgroundColor: colors.primary,
    borderRadius: radius.lg,
    padding: spacing.sm,
  },
  bannerImage: { width: 64, height: 64, borderRadius: radius.md },
  flex: { flex: 1, paddingHorizontal: spacing.xs },
});
