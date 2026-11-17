import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';

import { readJson, STORAGE_KEYS, writeJson } from '@/lib/storage';
import { useAuth } from '@/stores/auth';

import { api, appendFile, NetworkError } from './client';
import type {
  Data,
  IncomingTransfer,
  LocalFile,
  Order,
  OrderItemInput,
  Race,
  Registration,
} from './types';

export function useRaces() {
  return useQuery({
    queryKey: ['races'],
    queryFn: async ({ signal }) => (await api<Data<Race[]>>('/races', { signal })).data,
  });
}

export type Edition = {
  id: string;
  name: string;
  year: number;
  starts_on: string;
  venue: string | null;
  image_url: string | null;
};

/** Édition en cours (photo d'accueil choisie par l'admin). */
export function useEdition() {
  return useQuery({
    queryKey: ['edition'],
    queryFn: async ({ signal }) => (await api<Data<Edition>>('/editions/current', { signal })).data,
  });
}

export function useRace(id: string | undefined) {
  return useQuery({
    queryKey: ['races', id],
    enabled: !!id,
    queryFn: async ({ signal }) => (await api<Data<Race>>(`/races/${id}`, { signal })).data,
  });
}

export function useCheckPromo() {
  return useMutation({
    mutationFn: (body: { code: string; race_ids: string[] }) =>
      api<Data<{ code: string; type: 'percent' | 'fixed'; value: number; race_ids: string[] }>>(
        '/promo-codes/check',
        { method: 'POST', body },
      ),
  });
}

export function useJoinWaitlist() {
  return useMutation({
    mutationFn: ({ raceId, participantId }: { raceId: string; participantId: string }) =>
      api<Data<{ id: string; status: string; position: number }>>(`/races/${raceId}/waitlist`, {
        method: 'POST',
        body: { participant_id: participantId },
      }),
  });
}

export function useCreateOrder() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (body: {
      items: OrderItemInput[];
      promo_code?: string | null;
      accept_terms: boolean;
    }) => api<Data<Order>>('/orders', { method: 'POST', body }),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['races'] }),
  });
}

export function useCheckout() {
  return useMutation({
    mutationFn: (orderId: string) =>
      api<Data<{ url: string | null; paid: boolean; return_url: string }>>(
        `/orders/${orderId}/checkout`,
        {
          method: 'POST',
        },
      ),
  });
}

export function useOrder(id: string | undefined, poll: boolean) {
  return useQuery({
    queryKey: ['orders', id],
    enabled: !!id,
    queryFn: async ({ signal }) => (await api<Data<Order>>(`/orders/${id}`, { signal })).data,
    // Après le retour du paiement, on attend le callback de la banque.
    refetchInterval: (query) =>
      poll && query.state.data?.status === 'pending_payment' ? 2500 : false,
  });
}

export async function fetchReceiptUrl(orderId: string): Promise<string> {
  return (await api<Data<{ url: string }>>(`/orders/${orderId}/receipt`)).data.url;
}

/**
 * Mes inscriptions. La dernière liste reçue est gardée sur l'appareil :
 * le dossard et son QR code restent disponibles hors ligne.
 */
export function useRegistrations() {
  const token = useAuth((state) => state.token);

  return useQuery({
    queryKey: ['registrations'],
    enabled: token !== null,
    queryFn: async ({ signal }) => {
      try {
        const { data } = await api<Data<Registration[]>>('/me/registrations', { signal });
        void writeJson(STORAGE_KEYS.registrations, data);
        return data;
      } catch (error) {
        const cached =
          error instanceof NetworkError
            ? await readJson<Registration[]>(STORAGE_KEYS.registrations)
            : null;
        if (cached) return cached;
        throw error;
      }
    },
  });
}

export function useRegistration(id: string | undefined) {
  const list = useRegistrations();

  return { ...list, data: list.data?.find((registration) => registration.id === id) };
}

export function useUploadCertificate() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: ({ registrationId, file }: { registrationId: string; file: LocalFile }) => {
      const form = new FormData();
      appendFile(form, 'file', file);
      form.append('health_data_consent', '1');
      return api<Data<Registration>>(`/registrations/${registrationId}/certificate`, {
        method: 'POST',
        body: form,
      });
    },
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['registrations'] }),
  });
}

export function useRequestTransfer() {
  return useMutation({
    mutationFn: ({ registrationId, email }: { registrationId: string; email: string }) =>
      api<Data<IncomingTransfer>>(`/registrations/${registrationId}/transfer`, {
        method: 'POST',
        body: { to_email: email },
      }),
  });
}

export function useIncomingTransfers() {
  const token = useAuth((state) => state.token);

  return useQuery({
    queryKey: ['transfers'],
    enabled: token !== null,
    queryFn: async ({ signal }) =>
      (await api<Data<IncomingTransfer[]>>('/me/transfers', { signal })).data,
  });
}

export function useAcceptTransfer() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: ({
      transferId,
      ...body
    }: {
      transferId: string;
      participant_id: string;
      tshirt_size?: string | null;
      parental_consent?: boolean;
      parental_consent_name?: string | null;
    }) => api<Data<Order>>(`/transfers/${transferId}/accept`, { method: 'POST', body }),
    onSuccess: () => {
      void queryClient.invalidateQueries({ queryKey: ['transfers'] });
      void queryClient.invalidateQueries({ queryKey: ['registrations'] });
    },
  });
}

export function useScanBib() {
  return useMutation({
    mutationFn: (token: string) =>
      api<Data<Registration>>('/staff/bibs/scan', { method: 'POST', body: { token } }),
  });
}
