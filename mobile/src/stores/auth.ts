import { create } from 'zustand';

import type { User } from '@/api/types';
import { storage, STORAGE_KEYS } from '@/lib/storage';

type AuthState = {
  token: string | null;
  user: User | null;
  restored: boolean;
  /** Charge le jeton Sanctum enregistré sur l'appareil. */
  restore: () => Promise<void>;
  signIn: (token: string, user?: User) => Promise<void>;
  setUser: (user: User | null) => void;
  signOut: () => Promise<void>;
};

export const useAuth = create<AuthState>((set) => ({
  token: null,
  user: null,
  restored: false,

  restore: async () => {
    const token = await storage.get(STORAGE_KEYS.token).catch(() => null);
    set({ token, restored: true });
  },

  signIn: async (token, user) => {
    await storage.set(STORAGE_KEYS.token, token);
    set({ token, user: user ?? null });
  },

  setUser: (user) => set({ user }),

  signOut: async () => {
    await storage.remove(STORAGE_KEYS.token);
    set({ token: null, user: null });
  },
}));
