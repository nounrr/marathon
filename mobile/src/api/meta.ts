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
