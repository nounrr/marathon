import Echo from 'laravel-echo';
import { useEffect, useRef } from 'react';

import { api, API_URL } from '@/api/client';
import { useAppConfig, type AppConfig } from '@/api/meta';
import { useAuth } from '@/stores/auth';

import Pusher from './pusher';

type Handlers = Record<string, (payload: never) => void>;

let echo: Echo<'reverb'> | null = null;
let echoToken: string | null = null;

/**
 * Connexion WebSocket à Laravel Reverb. Les canaux privés sont autorisés par
 * le serveur avec le jeton Sanctum (POST /broadcasting/auth).
 */
function connect(config: AppConfig, token: string): Echo<'reverb'> | null {
  if (!config.reverb.key) return null;
  if (echo && echoToken === token) return echo;
  echo?.disconnect();

  const apiHost = /^https?:\/\/([^/:]+)/.exec(API_URL)?.[1] ?? 'localhost';
  const secure =
    (process.env.EXPO_PUBLIC_REVERB_SCHEME ?? config.reverb.scheme ?? 'http') === 'https';
  const port = Number(process.env.EXPO_PUBLIC_REVERB_PORT ?? config.reverb.port ?? 8080);

  echo = new Echo({
    broadcaster: 'reverb',
    Pusher,
    key: config.reverb.key,
    // Sur un téléphone, « localhost » désigne le téléphone : on vise la machine de l'API.
    wsHost: process.env.EXPO_PUBLIC_REVERB_HOST ?? apiHost,
    wsPort: port,
    wssPort: port,
    forceTLS: secure,
    enabledTransports: ['ws', 'wss'],
    authorizer: (channel: { name: string }) => ({
      authorize: (
        socketId: string,
        callback: (error: Error | null, data: { auth: string } | null) => void,
      ) => {
        api<{ auth: string }>('/broadcasting/auth', {
          method: 'POST',
          body: { socket_id: socketId, channel_name: channel.name },
        })
          .then((data) => callback(null, data))
          .catch((error: Error) => callback(error, null));
      },
    }),
  });
  echoToken = token;

  return echo;
}

export function disconnectRealtime(): void {
  echo?.disconnect();
  echo = null;
  echoToken = null;
}

/**
 * Écoute des événements sur un canal privé (chat.{id}, group.{id}, user.{id}).
 * Sans connexion temps réel, l'app continue de fonctionner par rafraîchissement.
 */
export function useRealtime(channel: string | null, handlers: Handlers): void {
  const token = useAuth((state) => state.token);
  const { data: config } = useAppConfig();
  const latest = useRef(handlers);
  useEffect(() => {
    latest.current = handlers;
  });

  useEffect(() => {
    if (!channel || !token || !config) return;

    let subscribed = false;
    try {
      const connection = connect(config, token);
      if (!connection) return;
      const subscription = connection.private(channel);
      for (const event of Object.keys(latest.current)) {
        subscription.listen(`.${event}`, (payload: never) => latest.current[event]?.(payload));
      }
      subscribed = true;
    } catch {
      // Temps réel indisponible : les écrans se rafraîchissent eux-mêmes.
    }

    return () => {
      if (subscribed) echo?.leave(channel);
    };
  }, [channel, token, config]);
}
