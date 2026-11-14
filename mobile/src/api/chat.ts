import {
  useInfiniteQuery,
  useMutation,
  useQuery,
  useQueryClient,
  type InfiniteData,
} from '@tanstack/react-query';

import { useAuth } from '@/stores/auth';

import { api, appendFile } from './client';
import type { ChatChannel, ChatMessage, Data, LocalFile } from './types';

type MessagePage = { data: ChatMessage[]; next_cursor: string | null };

export function useChannels() {
  const token = useAuth((state) => state.token);

  return useQuery({
    queryKey: ['chat', 'channels'],
    enabled: token !== null,
    refetchInterval: 30_000,
    queryFn: async ({ signal }) =>
      (await api<Data<ChatChannel[]>>('/chat/channels', { signal })).data,
  });
}

/** Messages d'un salon : 30 par page, du plus récent au plus ancien. */
export function useMessages(channelId: string) {
  return useInfiniteQuery({
    queryKey: ['chat', 'messages', channelId],
    initialPageParam: undefined as string | undefined,
    queryFn: ({ pageParam, signal }) =>
      api<MessagePage>(`/chat/channels/${channelId}/messages`, {
        query: { before: pageParam },
        signal,
      }),
    getNextPageParam: (last) => last.next_cursor ?? undefined,
    // Filet de sécurité si le temps réel n'est pas disponible.
    refetchInterval: 20_000,
  });
}

export type SendInput = {
  type?: ChatMessage['type'];
  body?: string;
  attachment?: LocalFile;
  duration?: number;
  options?: string[];
  reply_to_id?: string;
  is_urgent?: boolean;
};

export function useSendMessage(channelId: string) {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (input: SendInput) => {
      if (input.attachment) {
        const form = new FormData();
        form.append('type', input.type ?? 'image');
        if (input.body) form.append('body', input.body);
        if (input.duration) form.append('duration', String(input.duration));
        if (input.reply_to_id) form.append('reply_to_id', input.reply_to_id);
        appendFile(form, 'attachment', input.attachment);
        return api<Data<ChatMessage>>(`/chat/channels/${channelId}/messages`, {
          method: 'POST',
          body: form,
        });
      }
      return api<Data<ChatMessage>>(`/chat/channels/${channelId}/messages`, {
        method: 'POST',
        body: { ...input },
      });
    },
    onSuccess: ({ data }) => upsertMessage(queryClient, channelId, data),
  });
}

/** Ajoute ou remplace un message dans le cache (envoi, temps réel). */
export function upsertMessage(
  queryClient: ReturnType<typeof useQueryClient>,
  channelId: string,
  message: ChatMessage,
): void {
  queryClient.setQueryData<InfiniteData<MessagePage>>(
    ['chat', 'messages', channelId],
    (current) => {
      if (!current) return current;
      const exists = current.pages.some((page) => page.data.some((item) => item.id === message.id));
      const pages = exists
        ? current.pages.map((page) => ({
            ...page,
            data: page.data.map((item) => (item.id === message.id ? message : item)),
          }))
        : current.pages.map((page, index) =>
            index === 0 ? { ...page, data: [message, ...page.data] } : page,
          );
      return { ...current, pages };
    },
  );
}

export function useMarkRead(channelId: string) {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: () => api<void>(`/chat/channels/${channelId}/read`, { method: 'POST' }),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['chat', 'channels'] }),
  });
}

export function useMuteChannel(channelId: string) {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (hours: number) =>
      api<void>(`/chat/channels/${channelId}/mute`, { method: 'POST', body: { hours } }),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['chat', 'channels'] }),
  });
}

export function useMessageAction(channelId: string) {
  const queryClient = useQueryClient();
  const refresh = () => {
    void queryClient.invalidateQueries({ queryKey: ['chat', 'messages', channelId] });
    void queryClient.invalidateQueries({ queryKey: ['chat', 'channels'] });
  };

  return {
    pin: useMutation({
      mutationFn: (messageId: string) =>
        api<Data<ChatMessage>>(`/chat/messages/${messageId}/pin`, { method: 'POST' }),
      onSuccess: refresh,
    }),
    report: useMutation({
      mutationFn: (messageId: string) =>
        api<void>(`/chat/messages/${messageId}/report`, { method: 'POST', body: {} }),
    }),
    remove: useMutation({
      mutationFn: (messageId: string) =>
        api<void>(`/chat/messages/${messageId}`, { method: 'DELETE' }),
      onSuccess: refresh,
    }),
    vote: useMutation({
      mutationFn: ({ messageId, option }: { messageId: string; option: number }) =>
        api<Data<ChatMessage>>(`/chat/messages/${messageId}/vote`, {
          method: 'POST',
          body: { option_index: option },
        }),
      onSuccess: ({ data }) => upsertMessage(queryClient, channelId, data),
    }),
    block: useMutation({
      mutationFn: ({ userId, minutes }: { userId: string; minutes: number }) =>
        api<void>(`/chat/channels/${channelId}/block`, {
          method: 'POST',
          body: { user_id: userId, minutes },
        }),
    }),
  };
}
