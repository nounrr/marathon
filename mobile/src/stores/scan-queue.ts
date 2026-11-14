import { create } from 'zustand';

import { NetworkError } from '@/api/client';
import { sendCheckins, type ScanInput, type ScanResult } from '@/api/volunteer';
import { readJson, STORAGE_KEYS, writeJson } from '@/lib/storage';

export type QueuedScan = ScanInput & { group_id: string };

type ScanQueueState = {
  pending: QueuedScan[];
  /** Derniers résultats renvoyés par le serveur, du plus récent au plus ancien. */
  results: (ScanResult & { at: string })[];
  restore: () => Promise<void>;
  /** Garde le scan sur l'appareil puis tente l'envoi tout de suite. */
  enqueue: (scan: QueuedScan) => Promise<void>;
  /** Envoie les scans en attente. Sans réseau, ils restent dans la file. */
  flush: () => Promise<void>;
};

let flushing = false;

export const useScanQueue = create<ScanQueueState>((set, get) => ({
  pending: [],
  results: [],

  restore: async () => {
    set({ pending: (await readJson<QueuedScan[]>(STORAGE_KEYS.scanQueue)) ?? [] });
  },

  enqueue: async (scan) => {
    const pending = [...get().pending, scan];
    set({ pending });
    await writeJson(STORAGE_KEYS.scanQueue, pending);
    await get().flush();
  },

  flush: async () => {
    if (flushing || get().pending.length === 0) return;
    flushing = true;

    try {
      const groups = [...new Set(get().pending.map((scan) => scan.group_id))];

      for (const groupId of groups) {
        const batch = get().pending.filter((scan) => scan.group_id === groupId);
        let results: ScanResult[];
        try {
          results = await sendCheckins(
            groupId,
            batch.map(({ group_id: _groupId, ...scan }) => scan),
          );
        } catch (error) {
          if (error instanceof NetworkError) return;
          // Le serveur refuse ce lot (droit retiré, groupe supprimé) : on ne le renverra pas.
          results = batch.map((scan) => ({
            client_uuid: scan.client_uuid,
            status: 'invalid' as const,
          }));
        }

        const sent = new Set(batch.map((scan) => scan.client_uuid));
        const pending = get().pending.filter((scan) => !sent.has(scan.client_uuid));
        const at = new Date().toISOString();
        set({
          pending,
          results: [
            ...results.map((result) => ({ ...result, at })).reverse(),
            ...get().results,
          ].slice(0, 30),
        });
        await writeJson(STORAGE_KEYS.scanQueue, pending);
      }
    } finally {
      flushing = false;
    }
  },
}));
