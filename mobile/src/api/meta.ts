import { useQuery } from '@tanstack/react-query';

import { api } from './client';

export type Ping = {
  status: 'ok';
  message: string;
  locale: string;
  time: string;
};

export function usePing() {
  return useQuery({
    queryKey: ['ping'],
    queryFn: ({ signal }) => api<Ping>('/ping', { signal }),
    retry: false,
  });
}

export type AppConfig = {
  locales: string[];
  reverb: { key: string | null; host: string | null; port: number; scheme: string | null };
};

export function useAppConfig() {
  return useQuery({
    queryKey: ['config'],
    staleTime: Infinity,
    queryFn: async ({ signal }) => (await api<{ data: AppConfig }>('/config', { signal })).data,
  });
}
