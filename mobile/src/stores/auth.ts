import { create } from 'zustand';

import { storage, STORAGE_KEYS } from '@/lib/storage';

type AuthState = {
  token: string | null;
  /** Charge le jeton Sanctum enregistré sur l'appareil. */
  restore: () => Promise<void>;
  signIn: (token: string) => Promise<void>;
  signOut: () => Promise<void>;
};

export const useAuth = create<AuthState>((set) => ({
  token: null,

  restore: async () => {
    const token = await storage.get(STORAGE_KEYS.token).catch(() => null);
    set({ token });
  },

  signIn: async (token) => {
    await storage.set(STORAGE_KEYS.token, token);
    set({ token });
  },

  signOut: async () => {
    await storage.remove(STORAGE_KEYS.token);
    set({ token: null });
  },
}));
