import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';

import { useAuth } from '@/stores/auth';

import { api } from './client';
import type { Data, Participant, User } from './types';

type AuthResponse = { token: string; data: User };

export type RegisterInput = {
  first_name: string;
  last_name: string;
  email: string;
  phone?: string | null;
  password: string;
  locale: string;
  accept_terms: boolean;
  marketing: boolean;
};

export function useRegister() {
  return useMutation({
    mutationFn: (body: RegisterInput) =>
      api<AuthResponse>('/auth/register', { method: 'POST', body }),
    onSuccess: ({ token, data }) => useAuth.getState().signIn(token, data),
  });
}

export function useLogin() {
  return useMutation({
    mutationFn: (body: { email: string; password: string }) =>
      api<AuthResponse>('/auth/login', { method: 'POST', body }),
    onSuccess: ({ token, data }) => useAuth.getState().signIn(token, data),
  });
}

export function useLogout() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: () => api<void>('/auth/logout', { method: 'POST' }).catch(() => undefined),
    onSettled: async () => {
      await useAuth.getState().signOut();
      queryClient.clear();
    },
  });
}

/** Profil du compte connecté ; garde le store d'authentification à jour. */
export function useMe() {
  const token = useAuth((state) => state.token);

  return useQuery({
    queryKey: ['me'],
    enabled: token !== null,
    queryFn: async ({ signal }) => {
      const { data } = await api<Data<User>>('/me', { signal });
      useAuth.getState().setUser(data);
      return data;
    },
  });
}

export function useUpdateMe() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (
      body: Partial<Pick<User, 'name' | 'phone' | 'locale' | 'country'>> & {
        notification_prefs?: Partial<User['notification_prefs']>;
      },
    ) => api<Data<User>>('/me', { method: 'PATCH', body }),
    onSuccess: ({ data }) => {
      useAuth.getState().setUser(data);
      queryClient.setQueryData(['me'], data);
    },
  });
}

export function useDeleteAccount() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (password: string) => api<void>('/me', { method: 'DELETE', body: { password } }),
    onSuccess: async () => {
      await useAuth.getState().signOut();
      queryClient.clear();
    },
  });
}

export function useSendOtp() {
  return useMutation({
    mutationFn: (channel: 'email' | 'phone') =>
      api<{ message: string }>('/auth/otp/send', { method: 'POST', body: { channel } }),
  });
}

export function useVerifyOtp() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (body: { channel: 'email' | 'phone'; code: string }) =>
      api<Data<User>>('/auth/otp/verify', { method: 'POST', body }),
    onSuccess: ({ data }) => {
      useAuth.getState().setUser(data);
      queryClient.setQueryData(['me'], data);
    },
  });
}

export function useForgotPassword() {
  return useMutation({
    mutationFn: (email: string) =>
      api<{ message: string }>('/auth/password/forgot', { method: 'POST', body: { email } }),
  });
}

export function useResetPassword() {
  return useMutation({
    mutationFn: (body: { email: string; code: string; password: string }) =>
      api<{ message: string }>('/auth/password/reset', { method: 'POST', body }),
  });
}

export function useParticipants() {
  const token = useAuth((state) => state.token);

  return useQuery({
    queryKey: ['participants'],
    enabled: token !== null,
    queryFn: async ({ signal }) =>
      (await api<Data<Participant[]>>('/me/participants', { signal })).data,
  });
}

export type ParticipantInput = Partial<Omit<Participant, 'id' | 'is_self'>>;

export function useSaveParticipant() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: ({ id, ...body }: ParticipantInput & { id?: string }) =>
      api<Data<Participant>>(id ? `/me/participants/${id}` : '/me/participants', {
        method: id ? 'PATCH' : 'POST',
        body,
      }),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['participants'] }),
  });
}
