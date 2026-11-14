import { Ionicons } from '@expo/vector-icons';
import { useQueryClient } from '@tanstack/react-query';
import {
  RecordingPresets,
  requestRecordingPermissionsAsync,
  setAudioModeAsync,
  useAudioRecorder,
  useAudioRecorderState,
} from 'expo-audio';
import { useLocalSearchParams } from 'expo-router';
import { useEffect, useMemo, useState } from 'react';
import {
  FlatList,
  KeyboardAvoidingView,
  Platform,
  Pressable,
  StyleSheet,
  TextInput,
  View,
} from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { useTranslation } from 'react-i18next';

import { errorMessage } from '@/api/client';
import {
  upsertMessage,
  useChannels,
  useMarkRead,
  useMessageAction,
  useMessages,
  useMuteChannel,
  useSendMessage,
} from '@/api/chat';
import type { ChatMessage } from '@/api/types';
import { ChatMessageBubble } from '@/components/chat-message';
import { AppText } from '@/components/ui/app-text';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Banner, ErrorState, Loading } from '@/components/ui/feedback';
import { PageHeader } from '@/components/ui/page-header';
import { TextField } from '@/components/ui/text-field';
import { useRequireAuth } from '@/hooks/use-require-auth';
import { isRtlLocale } from '@/i18n/locales';
import { pickPhoto } from '@/lib/files';
import { useRealtime } from '@/lib/realtime';
import { useAuth } from '@/stores/auth';
import { useSettings } from '@/stores/settings';
import { arabicFont, colors, fontSize, radius, shadow, spacing } from '@/theme';

const MAX_VOICE_SECONDS = 60;

/** Conversation d'un salon : temps réel, pièces jointes, réponses, épinglé, urgent, sondage, modération. */
export default function ChatScreen() {
  const { t } = useTranslation();
  useRequireAuth();
  const insets = useSafeAreaInsets();
  const queryClient = useQueryClient();
  const { id } = useLocalSearchParams<{ id: string }>();
  const me = useAuth((state) => state.user);
  const rtl = useSettings((state) => isRtlLocale(state.locale));
  const channels = useChannels();
  const channel = channels.data?.find((item) => item.id === id);
  const messages = useMessages(id);
  const send = useSendMessage(id);
  const markRead = useMarkRead(id);
  const mute = useMuteChannel(id);
  const actions = useMessageAction(id);
  const recorder = useAudioRecorder(RecordingPresets.HIGH_QUALITY);
  const recording = useAudioRecorderState(recorder, 250);

  const [text, setText] = useState('');
  const [replyTo, setReplyTo] = useState<ChatMessage | null>(null);
  const [selected, setSelected] = useState<ChatMessage | null>(null);
  const [urgent, setUrgent] = useState(false);
  const [pollOpen, setPollOpen] = useState(false);
  const [pollQuestion, setPollQuestion] = useState('');
  const [pollOptions, setPollOptions] = useState(['', '']);
  const [notice, setNotice] = useState<string>();

  const list = useMemo(
    () => messages.data?.pages.flatMap((page) => page.data) ?? [],
    [messages.data],
  );
  const pinned =
    list.find((message) => message.is_pinned && !message.deleted) ??
    channel?.pinned_message ??
    null;

  // Nouveaux messages en direct (canal privé chat.{id}).
  useRealtime(id ? `chat.${id}` : null, {
    MessageSent: (message: ChatMessage) => {
      upsertMessage(queryClient, id, message);
      markRead.mutate();
    },
    MessageDeleted: () =>
      void queryClient.invalidateQueries({ queryKey: ['chat', 'messages', id] }),
    MessagePinned: () => void queryClient.invalidateQueries({ queryKey: ['chat', 'messages', id] }),
  });

  const latestId = list[0]?.id;
  useEffect(() => {
    if (latestId) markRead.mutate();
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [latestId]);

  // Le message vocal s'arrête et part tout seul à 60 secondes.
  useEffect(() => {
    if (recording.isRecording && recording.durationMillis >= MAX_VOICE_SECONDS * 1000) {
      void stopVoice();
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [recording.durationMillis]);

  const sendText = () => {
    if (!text.trim()) return;
    send.mutate(
      { body: text.trim(), reply_to_id: replyTo?.id, is_urgent: urgent || undefined },
      {
        onSuccess: () => {
          setText('');
          setReplyTo(null);
          setUrgent(false);
        },
      },
    );
  };

  const sendPhoto = async () => {
    const photo = await pickPhoto('library');
    if (photo) send.mutate({ type: 'image', attachment: photo, reply_to_id: replyTo?.id });
  };

  const startVoice = async () => {
    const permission = await requestRecordingPermissionsAsync();
    if (!permission.granted) return;
    await setAudioModeAsync({ allowsRecording: true, playsInSilentMode: true });
    await recorder.prepareToRecordAsync();
    recorder.record();
  };

  async function stopVoice() {
    const seconds = Math.max(
      1,
      Math.min(MAX_VOICE_SECONDS, Math.round(recording.durationMillis / 1000)),
    );
    await recorder.stop();
    await setAudioModeAsync({ allowsRecording: false });
    if (recorder.uri) {
      send.mutate({
        type: 'audio',
        attachment: { uri: recorder.uri, name: 'vocal.m4a', type: 'audio/mp4' },
        duration: seconds,
      });
    }
  }

  const createPoll = () => {
    const options = pollOptions.map((option) => option.trim()).filter(Boolean);
    if (!pollQuestion.trim() || options.length < 2) return;
    send.mutate(
      { type: 'poll', body: pollQuestion.trim(), options },
      {
        onSuccess: () => {
          setPollOpen(false);
          setPollQuestion('');
          setPollOptions(['', '']);
        },
      },
    );
  };

  const header = (
    <PageHeader
      back
      icon={channel?.type === 'group' ? 'people' : 'chatbubbles'}
      title={channel?.name ?? t('chat.title')}
    >
      {channel ? (
        <Pressable
          accessibilityRole="button"
          onPress={() => mute.mutate(channel.muted ? 0 : 24 * 7)}
          style={styles.muteButton}
        >
          <Ionicons
            name={channel.muted ? 'notifications-off' : 'notifications'}
            size={16}
            color={colors.onPrimary}
          />
          <AppText variant="caption" color={colors.onPrimary}>
            {channel.muted ? t('chat.unmute') : t('chat.mute')}
          </AppText>
        </Pressable>
      ) : null}
    </PageHeader>
  );

  return (
    <KeyboardAvoidingView
      style={styles.root}
      behavior={Platform.OS === 'ios' ? 'padding' : undefined}
    >
      {header}
      {pinned ? (
        <View style={[styles.pinned, shadow]}>
          <Ionicons name="pin" size={16} color={colors.action} />
          <View style={styles.flex}>
            <AppText variant="caption" color={colors.action} style={styles.bold}>
              {t('chat.pinned')}
            </AppText>
            <AppText numberOfLines={2}>{pinned.body}</AppText>
          </View>
        </View>
      ) : null}

      {messages.isPending ? <Loading /> : null}
      {messages.isError ? (
        <ErrorState error={messages.error} onRetry={() => void messages.refetch()} />
      ) : null}
      <FlatList
        style={styles.flex}
        contentContainerStyle={styles.list}
        data={list}
        inverted
        keyExtractor={(message) => message.id}
        renderItem={({ item }) => (
          <ChatMessageBubble
            message={item}
            mine={item.user.id === me?.id}
            onLongPress={() => setSelected(item)}
            onVote={(option) => actions.vote.mutate({ messageId: item.id, option })}
          />
        )}
        onEndReached={() =>
          messages.hasNextPage && !messages.isFetchingNextPage && void messages.fetchNextPage()
        }
        onEndReachedThreshold={0.3}
        ListEmptyComponent={
          messages.isSuccess ? (
            <AppText muted style={styles.empty}>
              {t('chat.noMessages')}
            </AppText>
          ) : undefined
        }
        ListFooterComponent={messages.isFetchingNextPage ? <Loading /> : undefined}
      />

      {selected ? (
        <Card style={styles.sheet}>
          <AppText variant="caption" muted numberOfLines={1}>
            {`${selected.user.name} : ${selected.body ?? ''}`}
          </AppText>
          {channel?.can_write ? (
            <Button
              variant="outline"
              label={t('chat.reply')}
              onPress={() => {
                setReplyTo(selected);
                setSelected(null);
              }}
            />
          ) : null}
          {channel?.can_moderate ? (
            <Button
              variant="outline"
              label={selected.is_pinned ? t('chat.unpin') : t('chat.pin')}
              onPress={() =>
                actions.pin.mutate(selected.id, { onSettled: () => setSelected(null) })
              }
            />
          ) : null}
          {selected.user.id !== me?.id ? (
            <Button
              variant="outline"
              label={t('chat.report')}
              onPress={() =>
                actions.report.mutate(selected.id, {
                  onSuccess: () => setNotice(t('chat.reported')),
                  onSettled: () => setSelected(null),
                })
              }
            />
          ) : null}
          {selected.user.id === me?.id || channel?.can_moderate ? (
            <Button
              variant="danger"
              label={t('common.delete')}
              onPress={() =>
                actions.remove.mutate(selected.id, { onSettled: () => setSelected(null) })
              }
            />
          ) : null}
          {channel?.can_moderate && selected.user.id !== me?.id ? (
            <Button
              variant="outline"
              label={`${t('chat.mute')} — ${selected.user.name} (24 h)`}
              onPress={() =>
                actions.block.mutate(
                  { userId: selected.user.id, minutes: 24 * 60 },
                  { onSettled: () => setSelected(null) },
                )
              }
            />
          ) : null}
          <Button variant="outline" label={t('common.cancel')} onPress={() => setSelected(null)} />
        </Card>
      ) : null}

      {pollOpen ? (
        <Card style={styles.sheet}>
          <TextField
            label={t('chat.pollQuestion')}
            value={pollQuestion}
            onChangeText={setPollQuestion}
          />
          {pollOptions.map((option, index) => (
            <TextField
              key={index}
              label={t('chat.pollOption', { index: index + 1 })}
              value={option}
              onChangeText={(value) =>
                setPollOptions(pollOptions.map((item, i) => (i === index ? value : item)))
              }
            />
          ))}
          {pollOptions.length < 4 ? (
            <Button
              variant="outline"
              label={t('common.add')}
              onPress={() => setPollOptions([...pollOptions, ''])}
            />
          ) : null}
          <Button label={t('chat.createPoll')} loading={send.isPending} onPress={createPoll} />
          <Button variant="outline" label={t('common.cancel')} onPress={() => setPollOpen(false)} />
        </Card>
      ) : null}

      <View style={[styles.composer, { paddingBottom: Math.max(insets.bottom, spacing.sm) }]}>
        {notice ? <Banner tone="success">{notice}</Banner> : null}
        {send.isError ? <Banner tone="danger">{errorMessage(send.error, t)}</Banner> : null}
        {channel && !channel.can_write ? (
          <Banner tone="info">{t('chat.readOnly')}</Banner>
        ) : (
          <>
            {replyTo ? (
              <View style={styles.replyBar}>
                <AppText variant="caption" style={styles.flex} numberOfLines={1}>
                  {t('chat.replyingTo', { name: replyTo.user.name })}
                </AppText>
                <Pressable
                  accessibilityRole="button"
                  accessibilityLabel={t('common.cancel')}
                  onPress={() => setReplyTo(null)}
                  hitSlop={8}
                >
                  <Ionicons name="close" size={20} color={colors.textMuted} />
                </Pressable>
              </View>
            ) : null}
            {channel?.can_moderate && channel.type === 'group' ? (
              <Checkbox label={t('chat.urgentToggle')} checked={urgent} onChange={setUrgent} />
            ) : null}
            {recording.isRecording ? (
              <View style={styles.inputRow}>
                <Ionicons name="radio-button-on" size={20} color={colors.danger} />
                <AppText style={styles.flex}>
                  {t('chat.recording', { seconds: Math.round(recording.durationMillis / 1000) })}
                </AppText>
                <Pressable
                  accessibilityRole="button"
                  accessibilityLabel={t('chat.stopVoice')}
                  onPress={() => void stopVoice()}
                  style={styles.send}
                >
                  <Ionicons name="stop" size={22} color={colors.onAction} />
                </Pressable>
              </View>
            ) : (
              <View style={styles.inputRow}>
                <Pressable
                  accessibilityRole="button"
                  accessibilityLabel={t('chat.photo')}
                  onPress={() => void sendPhoto()}
                  hitSlop={6}
                >
                  <Ionicons name="image" size={26} color={colors.accent} />
                </Pressable>
                {Platform.OS !== 'web' ? (
                  <Pressable
                    accessibilityRole="button"
                    accessibilityLabel={t('chat.voice')}
                    onPress={() => void startVoice()}
                    hitSlop={6}
                  >
                    <Ionicons name="mic" size={26} color={colors.accent} />
                  </Pressable>
                ) : null}
                {channel?.can_moderate ? (
                  <Pressable
                    accessibilityRole="button"
                    accessibilityLabel={t('chat.poll')}
                    onPress={() => setPollOpen(true)}
                    hitSlop={6}
                  >
                    <Ionicons name="stats-chart" size={24} color={colors.accent} />
                  </Pressable>
                ) : null}
                <TextInput
                  accessibilityLabel={t('chat.placeholder')}
                  placeholder={t('chat.placeholder')}
                  placeholderTextColor={colors.textMuted}
                  value={text}
                  onChangeText={setText}
                  multiline
                  maxLength={2000}
                  style={[styles.input, rtl && { fontFamily: arabicFont.regular }]}
                />
                <Pressable
                  accessibilityRole="button"
                  accessibilityLabel={t('common.send')}
                  disabled={!text.trim() || send.isPending}
                  onPress={sendText}
                  style={[styles.send, (!text.trim() || send.isPending) && styles.disabled]}
                >
                  <Ionicons
                    name="send"
                    size={20}
                    color={colors.onAction}
                    style={rtl ? { transform: [{ scaleX: -1 }] } : undefined}
                  />
                </Pressable>
              </View>
            )}
          </>
        )}
      </View>
    </KeyboardAvoidingView>
  );
}

const styles = StyleSheet.create({
  root: { flex: 1, backgroundColor: colors.background },
  flex: { flex: 1 },
  bold: { fontWeight: '700' },
  muteButton: {
    flexDirection: 'row',
    alignItems: 'center',
    alignSelf: 'flex-start',
    gap: spacing.xs,
    marginTop: spacing.sm,
    paddingHorizontal: spacing.sm + 4,
    paddingVertical: spacing.xs,
    borderRadius: radius.pill,
    backgroundColor: 'rgba(255,255,255,0.18)',
  },
  pinned: {
    flexDirection: 'row',
    gap: spacing.sm,
    marginHorizontal: spacing.md,
    marginTop: -spacing.lg,
    padding: spacing.md,
    borderRadius: radius.md,
    backgroundColor: colors.surface,
  },
  list: { padding: spacing.md, gap: spacing.sm },
  empty: { textAlign: 'center', padding: spacing.xl, transform: [{ scaleY: -1 }] },
  sheet: {
    marginHorizontal: spacing.md,
    marginBottom: spacing.sm,
    padding: spacing.md,
    gap: spacing.sm,
  },
  composer: {
    backgroundColor: colors.surface,
    borderTopWidth: 1,
    borderTopColor: colors.border,
    padding: spacing.sm,
    gap: spacing.sm,
  },
  replyBar: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: spacing.sm,
    padding: spacing.sm,
    borderRadius: radius.sm,
    backgroundColor: colors.background,
    borderStartWidth: 3,
    borderStartColor: colors.accent,
  },
  inputRow: { flexDirection: 'row', alignItems: 'flex-end', gap: spacing.sm },
  input: {
    flex: 1,
    minHeight: 44,
    maxHeight: 120,
    borderRadius: radius.lg,
    backgroundColor: colors.background,
    paddingHorizontal: spacing.md,
    paddingVertical: spacing.sm + 2,
    fontSize: fontSize.body,
    color: colors.text,
    textAlign: 'auto',
  },
  send: {
    width: 44,
    height: 44,
    borderRadius: radius.pill,
    backgroundColor: colors.action,
    alignItems: 'center',
    justifyContent: 'center',
  },
  disabled: { opacity: 0.5 },
});
