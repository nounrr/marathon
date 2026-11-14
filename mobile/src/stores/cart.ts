import { create } from 'zustand';

import type { LocalFile } from '@/api/types';

export type CartLine = {
  raceId: string;
  participantId: string;
  tshirt: string | null;
  targetTime: string;
  options: string[];
  consent: boolean;
  consentName: string;
  certificate: LocalFile | null;
  healthConsent: boolean;
};

type CartState = {
  raceIds: string[];
  lines: CartLine[];
  promo: string;
  toggleRace: (raceId: string) => void;
  toggleLine: (raceId: string, participantId: string) => void;
  updateLine: (raceId: string, participantId: string, patch: Partial<CartLine>) => void;
  setPromo: (promo: string) => void;
  reset: () => void;
};

/** Panier en cours de l'inscription (5 étapes), gardé en mémoire jusqu'au paiement. */
export const useCart = create<CartState>((set) => ({
  raceIds: [],
  lines: [],
  promo: '',

  toggleRace: (raceId) =>
    set((state) =>
      state.raceIds.includes(raceId)
        ? {
            raceIds: state.raceIds.filter((id) => id !== raceId),
            lines: state.lines.filter((line) => line.raceId !== raceId),
          }
        : { raceIds: [...state.raceIds, raceId] },
    ),

  toggleLine: (raceId, participantId) =>
    set((state) => {
      const exists = state.lines.some(
        (line) => line.raceId === raceId && line.participantId === participantId,
      );
      return {
        lines: exists
          ? state.lines.filter(
              (line) => !(line.raceId === raceId && line.participantId === participantId),
            )
          : [
              ...state.lines,
              {
                raceId,
                participantId,
                tshirt: null,
                targetTime: '',
                options: [],
                consent: false,
                consentName: '',
                certificate: null,
                healthConsent: false,
              },
            ],
      };
    }),

  updateLine: (raceId, participantId, patch) =>
    set((state) => ({
      lines: state.lines.map((line) =>
        line.raceId === raceId && line.participantId === participantId
          ? { ...line, ...patch }
          : line,
      ),
    })),

  setPromo: (promo) => set({ promo }),

  reset: () => set({ raceIds: [], lines: [], promo: '' }),
}));
