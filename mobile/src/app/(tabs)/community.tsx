import { useRouter } from 'expo-router';
import { useTranslation } from 'react-i18next';

import { useChannels } from '@/api/chat';
import { useFeed } from '@/api/feed';
import type { ChatChannel } from '@/api/types';
import { AuthGate } from '@/components/auth-gate';
import { PostCard, SponsorBanners } from '@/components/post-card';
import { AppText } from '@/components/ui/app-text';
import { Badge, EmptyState, ErrorState, Loading } from '@/components/ui/feedback';
import { ListRow } from '@/components/ui/list-row';
import { PageHeader } from '@/components/ui/page-header';
import { PhotoBanner } from '@/components/ui/photo-banner';
import { Screen } from '@/components/ui/screen';
import { useAuth } from '@/stores/auth';
import { colors, palette } from '@/theme';
import { photos } from '@/theme/photos';

const ICONS = {
  public: 'chatbubbles',
  announcement: 'megaphone',
  race: 'flag',
  parents: 'happy',
  volunteers: 'hand-left',
  group: 'people',
} as const;

/** Onglet Communauté : salons de chat accessibles (avec les non-lus) et actualités. */
export default function CommunityScreen() {
  const { t } = useTranslation();
  const router = useRouter();
  const token = useAuth((state) => state.token);
  const channels = useChannels();
  const feed = useFeed();

  const tint = (channel: ChatChannel) =>
    channel.color ??
    (channel.type === 'announcement'
      ? colors.action
      : channel.type === 'race'
        ? colors.primary
        : colors.accent);

  return (
    <Screen header={<PageHeader title={t('community.title')} subtitle={t('community.subtitle')} />}>
      <PhotoBanner source={photos.community} height={150}>
        <AppText variant="title" color={palette.white}>
          {t('community.title')}
        </AppText>
        <AppText color={palette.white}>{t('community.subtitle')}</AppText>
      </PhotoBanner>
      <SponsorBanners screen="community" banners={feed.data?.banners} />

      <AppText variant="subtitle" accessibilityRole="header">
        {t('chat.title')}
      </AppText>
      {token === null ? <AuthGate icon="chatbubbles-outline" body={t('chat.loginBody')} /> : null}
      {token !== null && channels.isPending ? <Loading /> : null}
      {channels.isError ? (
        <ErrorState error={channels.error} onRetry={() => void channels.refetch()} />
      ) : null}
      {channels.data?.length === 0 ? (
        <EmptyState icon="chatbubbles-outline" title={t('chat.empty')} />
      ) : null}
      {channels.data?.map((channel) => (
        <ListRow
          key={channel.id}
          icon={ICONS[channel.type]}
          tint={tint(channel)}
          title={channel.name}
          subtitle={`${t(`chat.types.${channel.type}`)}${channel.muted ? ' · 🔕' : ''}`}
          trailing={
            channel.unread_count > 0 ? (
              <Badge tone="warning" label={t('chat.unread', { count: channel.unread_count })} />
            ) : undefined
          }
          onPress={() => router.push({ pathname: '/chat/[id]', params: { id: channel.id } })}
        />
      ))}

      <AppText variant="subtitle" accessibilityRole="header">
        {t('feed.newsTitle')}
      </AppText>
      {feed.data?.items.length === 0 ? <AppText muted>{t('feed.noNews')}</AppText> : null}
      {feed.data?.items.map((post) => (
        <PostCard key={post.id} post={post} />
      ))}
    </Screen>
  );
}
