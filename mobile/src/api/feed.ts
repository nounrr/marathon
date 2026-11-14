import { useQuery } from '@tanstack/react-query';

import { useAuth } from '@/stores/auth';
import { useSettings } from '@/stores/settings';

import { api } from './client';
import type { Data, Feed } from './types';

/** Fil d'accueil : annonce urgente active, actualités, pubs sponsors. */
export function useFeed() {
  const token = useAuth((state) => state.token);
  const locale = useSettings((state) => state.locale);

  return useQuery({
    queryKey: ['feed', locale, token !== null],
    queryFn: async ({ signal }) => (await api<Data<Feed>>('/feed', { signal })).data,
  });
}

const seen = new Set<string>();

/** Enregistre une vue (une fois par ouverture de l'app) ou un clic. */
export function trackPost(postId: string, event: 'viewed' | 'clicked'): void {
  if (useAuth.getState().token === null) return;
  if (event === 'viewed') {
    if (seen.has(postId)) return;
    seen.add(postId);
  }
  void api<void>(`/posts/${postId}/events`, { method: 'POST', body: { event } }).catch(
    () => undefined,
  );
}
