import Constants from 'expo-constants';
import * as Device from 'expo-device';
import * as Notifications from 'expo-notifications';
import { AndroidImportance } from 'expo-notifications';
import type { Href } from 'expo-router';
import { Platform } from 'react-native';

import { api } from '@/api/client';

Notifications.setNotificationHandler({
  handleNotification: async () => ({
    shouldShowBanner: true,
    shouldShowList: true,
    shouldPlaySound: true,
    shouldSetBadge: false,
  }),
});

/**
 * Demande l'autorisation, récupère le jeton Expo Push et l'enregistre sur le serveur.
 * Ne fait rien sur le web, sur simulateur ou si l'utilisateur refuse.
 */
export async function registerForPush(): Promise<void> {
  if (Platform.OS === 'web' || !Device.isDevice) return;

  try {
    if (Platform.OS === 'android') {
      await Notifications.setNotificationChannelAsync('default', {
        name: 'Notifications',
        importance: AndroidImportance.DEFAULT,
      });
      // Canal prioritaire pour les annonces et messages urgents.
      await Notifications.setNotificationChannelAsync('urgent', {
        name: 'Urgent',
        importance: AndroidImportance.MAX,
        vibrationPattern: [0, 250, 250, 250],
      });
    }

    const current = await Notifications.getPermissionsAsync();
    const status = current.granted ? current : await Notifications.requestPermissionsAsync();
    if (!status.granted) return;

    const projectId = (Constants.expoConfig?.extra as { eas?: { projectId?: string } } | undefined)
      ?.eas?.projectId;
    const { data: token } = await Notifications.getExpoPushTokenAsync(
      projectId ? { projectId } : undefined,
    );

    await api<void>('/devices', { method: 'POST', body: { token, platform: Platform.OS } });
  } catch {
    // Les notifications sont facultatives : l'app fonctionne sans elles.
  }
}

/** Écran à ouvrir quand l'utilisateur touche une notification. */
export function routeForNotification(data: Record<string, unknown> | undefined): Href | null {
  if (!data) return null;
  if (typeof data.channel_id === 'string')
    return { pathname: '/chat/[id]', params: { id: data.channel_id } };
  if (typeof data.registration_id === 'string') {
    return { pathname: '/registrations/[id]', params: { id: data.registration_id } };
  }
  if (typeof data.transfer_id === 'string') return '/transfers';
  if (typeof data.group_id === 'string')
    return { pathname: '/volunteer/group/[id]', params: { id: data.group_id } };
  if (typeof data.order_id === 'string') return '/registrations';
  if (data.type === 'post') return '/';
  return null;
}
