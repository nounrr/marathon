import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';

import { useAuth } from '@/stores/auth';

import { api } from './client';
import type {
  Attendance,
  Data,
  EmergencyContact,
  Shift,
  Task,
  TaskStatus,
  VolunteerGroup,
  VolunteerProfile,
} from './types';

export function useShifts() {
  const token = useAuth((state) => state.token);

  return useQuery({
    queryKey: ['volunteer', 'shifts'],
    enabled: token !== null,
    queryFn: async ({ signal }) => (await api<Data<Shift[]>>('/volunteer/shifts', { signal })).data,
  });
}

export function useVolunteerProfile() {
  const token = useAuth((state) => state.token);

  return useQuery({
    queryKey: ['volunteer', 'profile'],
    enabled: token !== null,
    queryFn: async ({ signal }) =>
      (await api<Data<VolunteerProfile | null>>('/volunteer/profile', { signal })).data,
  });
}

export type VolunteerApplication = {
  birth_date: string;
  languages: string[];
  skills: string[];
  tshirt_size: string;
  diet?: string | null;
  emergency_contact: EmergencyContact;
  shift_ids: string[];
};

export function useApplyVolunteer() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (body: VolunteerApplication) =>
      api<Data<VolunteerProfile>>('/volunteer/profile', { method: 'POST', body }),
    onSuccess: ({ data }) => queryClient.setQueryData(['volunteer', 'profile'], data),
  });
}

export function useVolunteerGroups(enabled: boolean) {
  return useQuery({
    queryKey: ['volunteer', 'groups'],
    enabled,
    queryFn: async ({ signal }) =>
      (await api<Data<VolunteerGroup[]>>('/volunteer/group', { signal })).data,
  });
}

export function useMyTasks(enabled: boolean) {
  return useQuery({
    queryKey: ['volunteer', 'tasks'],
    enabled,
    queryFn: async ({ signal }) => (await api<Data<Task[]>>('/volunteer/tasks', { signal })).data,
  });
}

export function useSetTaskStatus() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: ({ taskId, status }: { taskId: string; status: TaskStatus }) =>
      api<Data<Task>>(`/volunteer/tasks/${taskId}`, { method: 'PATCH', body: { status } }),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['volunteer'] }),
  });
}

export function useVolunteerQr(enabled: boolean) {
  return useQuery({
    queryKey: ['volunteer', 'qr'],
    enabled,
    staleTime: 24 * 60 * 60 * 1000,
    queryFn: async ({ signal }) =>
      (await api<Data<{ token: string }>>('/volunteer/qr', { signal })).data.token,
  });
}

export function useRequestHelp() {
  return useMutation({
    mutationFn: (body: { group_id?: string; message?: string; lat?: number; lng?: number }) =>
      api<Data<{ id: string }>>('/volunteer/help', { method: 'POST', body }),
  });
}

export function useVolunteerPoints(enabled: boolean) {
  return useQuery({
    queryKey: ['volunteer', 'points'],
    enabled,
    queryFn: async ({ signal }) =>
      (
        await api<
          Data<{
            points: number;
            completed_shifts: number;
            shifts_per_free_bib: number;
            free_bibs_earned: number;
          }>
        >('/volunteer/points', { signal })
      ).data,
  });
}

export async function fetchVolunteerCertificateUrl(): Promise<string> {
  return (await api<Data<{ url: string }>>('/volunteer/certificate')).data.url;
}

// --- Responsable de groupe

export function useGroupTasks(groupId: string, enabled: boolean) {
  return useQuery({
    queryKey: ['volunteer', 'group-tasks', groupId],
    enabled,
    queryFn: async ({ signal }) =>
      (await api<Data<Task[]>>(`/lead/groups/${groupId}/tasks`, { signal })).data,
  });
}

export type TaskInput = {
  title: string;
  description?: string | null;
  priority: Task['priority'];
  assignee_ids: string[];
};

export function useSaveTask(groupId: string) {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: ({ id, ...body }: TaskInput & { id?: string }) =>
      api<Data<Task>>(
        id ? `/lead/groups/${groupId}/tasks/${id}` : `/lead/groups/${groupId}/tasks`,
        {
          method: id ? 'PATCH' : 'POST',
          body,
        },
      ),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['volunteer'] }),
  });
}

export function useDeleteTask(groupId: string) {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (taskId: string) =>
      api<void>(`/lead/groups/${groupId}/tasks/${taskId}`, { method: 'DELETE' }),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['volunteer'] }),
  });
}

export function useAttendance(groupId: string) {
  return useQuery({
    queryKey: ['volunteer', 'attendance', groupId],
    refetchInterval: 20_000,
    queryFn: async ({ signal }) =>
      (await api<Data<Attendance>>(`/lead/groups/${groupId}/attendance`, { signal })).data,
  });
}

export type ScanInput = {
  token: string;
  type: 'in' | 'out';
  scanned_at: string;
  client_uuid: string;
};

export type ScanResult = {
  client_uuid: string | null;
  status: 'ok' | 'invalid' | 'not_member' | 'duplicate';
  name?: string;
};

export async function sendCheckins(groupId: string, scans: ScanInput[]): Promise<ScanResult[]> {
  return (
    await api<Data<ScanResult[]>>(`/lead/groups/${groupId}/checkins`, {
      method: 'POST',
      body: { scans },
    })
  ).data;
}
