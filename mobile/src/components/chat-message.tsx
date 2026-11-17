import { Ionicons } from '@expo/vector-icons';
import { useAudioPlayer, useAudioPlayerStatus } from 'expo-audio';
import { Image } from 'expo-image';
import { Pressable, StyleSheet, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import type { ChatMessage } from '@/api/types';
import { AppText } from '@/components/ui/app-text';
import { formatNumber } from '@/i18n/locales';
import { formatTime } from '@/lib/format';
import { useSettings } from '@/stores/settings';
import { colors, palette, radius, spacing } from '@/theme';

type Props = {
  message: ChatMessage;
  mine: boolean;
  onLongPress: () => void;
  onVote: (option: number) => void;
};

function VoicePlayer({ url, seconds, mine }: { url: string; seconds: number; mine: boolean }) {
  const { t } = useTranslation();
  const player = useAudioPlayer(url);
  const status = useAudioPlayerStatus(player);
  const color = mine ? palette.white : colors.primary;

  return (
    <Pressable
      accessibilityRole="button"
      accessibilityLabel={t('chat.voiceMessage', { seconds })}
      onPress={() => {
        if (status.playing) {
          player.pause();
        } else {
          if (status.didJustFinish || status.currentTime >= status.duration) void player.seekTo(0);
          player.play();
        }
      }}
      style={styles.voice}
    >
      <Ionicons name={status.playing ? 'pause-circle' : 'play-circle'} size={34} color={color} />
      <View
        style={[styles.wave, { backgroundColor: mine ? 'rgba(255,255,255,0.4)' : colors.border }]}
      >
        <View
          style={[
            styles.waveFill,
            {
              backgroundColor: color,
              width: `${status.duration ? Math.min(100, (status.currentTime / status.duration) * 100) : 0}%`,
            },
          ]}
        />
      </View>
      <AppText variant="caption" color={color}>{`${seconds}s`}</AppText>
    </Pressable>
  );
}

/** Bulle d'un message : texte, photo, vocal ou sondage ; réponse, épinglé, urgent. */
export function ChatMessageBubble({ message, mine, onLongPress, onVote }: Props) {
  const { t } = useTranslation();
  const locale = useSettings((state) => state.locale);
  const textColor = mine ? palette.white : colors.text;

  if (message.deleted) {
    return (
      <View style={[styles.row, mine && styles.rowMine]}>
        <View style={[styles.bubble, styles.deleted]}>
          <AppText variant="caption" muted style={styles.italic}>
            {t('chat.deleted')}
          </AppText>
        </View>
      </View>
    );
  }

  return (
    <View style={[styles.row, mine && styles.rowMine]}>
      <Pressable
        onLongPress={onLongPress}
        delayLongPress={300}
        accessibilityHint={t('chat.actions')}
        accessibilityActions={[{ name: 'longpress', label: t('chat.actions') }]}
        onAccessibilityAction={onLongPress}
        style={[
          styles.bubble,
          mine ? styles.mine : styles.theirs,
          message.is_urgent && styles.urgent,
        ]}
      >
        {!mine ? (
          <AppText variant="caption" color={colors.accent} style={styles.bold}>
            {message.user.name}
          </AppText>
        ) : null}
        {message.is_urgent ? (
          <View style={styles.flag}>
            <Ionicons name="warning" size={14} color={mine ? palette.white : colors.danger} />
            <AppText
              variant="caption"
              color={mine ? palette.white : colors.danger}
              style={styles.bold}
            >
              {t('chat.urgent')}
            </AppText>
          </View>
        ) : null}
        {message.reply_to ? (
          <View style={[styles.reply, mine && styles.replyMine]}>
            <AppText
              variant="caption"
              color={mine ? palette.white : colors.accent}
              style={styles.bold}
            >
              {message.reply_to.user_name}
            </AppText>
            <AppText
              variant="caption"
              color={mine ? palette.white : colors.textMuted}
              numberOfLines={2}
            >
              {message.reply_to.body ?? t('chat.deleted')}
            </AppText>
          </View>
        ) : null}
        {message.type === 'image' && message.attachment_url ? (
          <Image
            source={message.attachment_url}
            style={styles.image}
            contentFit="cover"
            accessibilityLabel={t('chat.image', { name: message.user.name })}
          />
        ) : null}
        {message.type === 'audio' && message.attachment_url ? (
          <VoicePlayer url={message.attachment_url} seconds={message.duration ?? 0} mine={mine} />
        ) : null}
        {message.type === 'poll' && message.poll ? (
          <View style={styles.poll}>
            <AppText variant="subtitle" color={textColor}>
              {`📊 ${message.body ?? ''}`}
            </AppText>
            {message.poll.options.map((option, index) => {
              const share =
                message.poll && message.poll.total > 0 ? option.votes / message.poll.total : 0;
              const chosen = message.poll?.my_vote === index;
              return (
                <Pressable
                  key={option.text + index}
                  accessibilityRole="radio"
                  accessibilityState={{ selected: chosen }}
                  accessibilityLabel={`${option.text}, ${t('chat.votes', { count: option.votes })}`}
                  onPress={() => onVote(index)}
                  style={[styles.option, chosen && styles.optionChosen]}
                >
                  <View style={[styles.optionFill, { width: `${Math.round(share * 100)}%` }]} />
                  <AppText style={styles.flex} color={colors.text}>
                    {option.text}
                  </AppText>
                  <AppText variant="caption" color={colors.text}>
                    {formatNumber(option.votes, locale)}
                  </AppText>
                </Pressable>
              );
            })}
            <AppText variant="caption" color={mine ? palette.white : colors.textMuted}>
              {t('chat.votes', { count: message.poll.total })}
            </AppText>
          </View>
        ) : null}
        {message.type !== 'poll' && message.body ? (
          <AppText color={textColor}>{message.body}</AppText>
        ) : null}
        <View style={styles.footer}>
          {message.is_pinned ? (
            <Ionicons name="pin" size={12} color={mine ? palette.white : colors.textMuted} />
          ) : null}
          <AppText variant="caption" color={mine ? 'rgba(255,255,255,0.8)' : colors.textMuted}>
            {formatTime(message.created_at, locale)}
          </AppText>
        </View>
      </Pressable>
    </View>
  );
}

const styles = StyleSheet.create({
  row: { flexDirection: 'row', justifyContent: 'flex-start' },
  rowMine: { justifyContent: 'flex-end' },
  bubble: {
    maxWidth: '82%',
    borderRadius: radius.lg,
    paddingHorizontal: spacing.md,
    paddingVertical: spacing.sm,
    gap: spacing.xs,
  },
  mine: { backgroundColor: colors.primary, borderBottomEndRadius: radius.sm },
  theirs: {
    backgroundColor: colors.surface,
    borderBottomStartRadius: radius.sm,
    borderWidth: 1,
    borderColor: colors.border,
  },
  urgent: { borderWidth: 2, borderColor: colors.danger },
  deleted: { backgroundColor: 'transparent', borderWidth: 1, borderColor: colors.border },
  italic: { fontStyle: 'italic' },
  bold: { fontWeight: '700' },
  flag: { flexDirection: 'row', alignItems: 'center', gap: 4 },
  reply: {
    borderStartWidth: 3,
    borderStartColor: colors.accent,
    paddingStart: spacing.sm,
    opacity: 0.9,
  },
  replyMine: { borderStartColor: palette.white },
  image: { width: 220, height: 220, borderRadius: radius.md },
  voice: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: spacing.sm,
    minWidth: 200,
    minHeight: 44,
  },
  wave: { flex: 1, height: 4, borderRadius: 2, overflow: 'hidden' },
  waveFill: { height: 4 },
  poll: { gap: spacing.sm, minWidth: 220 },
  option: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: spacing.sm,
    minHeight: 40,
    paddingHorizontal: spacing.sm,
    borderRadius: radius.sm,
    backgroundColor: colors.background,
    overflow: 'hidden',
  },
  optionChosen: { borderWidth: 2, borderColor: colors.accent },
  optionFill: {
    position: 'absolute',
    top: 0,
    bottom: 0,
    start: 0,
    backgroundColor: colors.primarySoft,
  },
  flex: { flex: 1 },
  footer: { flexDirection: 'row', alignItems: 'center', justifyContent: 'flex-end', gap: 4 },
});
