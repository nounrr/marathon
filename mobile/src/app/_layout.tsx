import {
  Inter_400Regular,
  Inter_500Medium,
  Inter_600SemiBold,
  Inter_700Bold,
  Inter_800ExtraBold,
} from '@expo-google-fonts/inter';
import {
  BarlowCondensed_600SemiBold,
  BarlowCondensed_700Bold,
  BarlowCondensed_800ExtraBold,
} from '@expo-google-fonts/barlow-condensed';
import {
  IBMPlexSansArabic_400Regular,
  IBMPlexSansArabic_700Bold,
} from '@expo-google-fonts/ibm-plex-sans-arabic';
import NetInfo from '@react-native-community/netinfo';
import { QueryClientProvider } from '@tanstack/react-query';
import { useFonts } from 'expo-font';
import * as Notifications from 'expo-notifications';
import { Stack, useRouter } from 'expo-router';
import * as SplashScreen from 'expo-splash-screen';
import { StatusBar } from 'expo-status-bar';
import { useEffect } from 'react';
import { Platform, StyleSheet, View } from 'react-native';

import { useMe } from '@/api/auth';
import { queryClient } from '@/api/query-client';
import { registerForPush, routeForNotification } from '@/lib/push';
import { disconnectRealtime } from '@/lib/realtime';
import { useAuth } from '@/stores/auth';
import { isRtlLocale } from '@/i18n/locales';
import { useScanQueue } from '@/stores/scan-queue';
import { useSettings } from '@/stores/settings';
import { colors } from '@/theme';

void SplashScreen.preventAutoHideAsync();

/** Tâches liées au compte connecté : profil, notifications push, envoi des scans en attente. */
function Session() {
  const token = useAuth((state) => state.token);
  const router = useRouter();
  useMe();

  useEffect(() => {
    if (token) {
      void registerForPush();
    } else {
      disconnectRealtime();
    }
  }, [token]);

  useEffect(() => {
    // Les pointages scannés hors ligne partent dès que la connexion revient.
    const unsubscribe = NetInfo.addEventListener((state) => {
      if (state.isConnected) void useScanQueue.getState().flush();
    });
    return unsubscribe;
  }, []);

  useEffect(() => {
    if (Platform.OS === 'web') return;
    const subscription = Notifications.addNotificationResponseReceivedListener((response) => {
      const route = routeForNotification(response.notification.request.content.data);
      if (route) router.push(route);
    });
    return () => subscription.remove();
  }, [router]);

  return null;
}

export default function RootLayout() {
  const ready = useSettings((state) => state.ready);
  const locale = useSettings((state) => state.locale);
  const restored = useAuth((state) => state.restored);
  const [fontsLoaded, fontError] = useFonts({
    Inter_400Regular,
    Inter_500Medium,
    Inter_600SemiBold,
    Inter_700Bold,
    Inter_800ExtraBold,
    BarlowCondensed_600SemiBold,
    BarlowCondensed_700Bold,
    BarlowCondensed_800ExtraBold,
    IBMPlexSansArabic_400Regular,
    IBMPlexSansArabic_700Bold,
  });
  const fontsDone = fontsLoaded || fontError !== null;
  const allReady = ready && restored && fontsDone;

  useEffect(() => {
    void useAuth.getState().restore();
    void useSettings.getState().bootstrap();
    void useScanQueue.getState().restore();
  }, []);

  useEffect(() => {
    if (allReady) {
      void SplashScreen.hideAsync();
    }
  }, [allReady]);

  if (!allReady) {
    return null;
  }

  return (
    <QueryClientProvider client={queryClient}>
      <StatusBar style="dark" />
      <Session />
      {/* Sur le web, « dir » et « lang » donnent le sens de lecture à react-native-web
          (sur iOS et Android, c'est I18nManager.forceRTL qui s'en charge). */}
      <View
        style={styles.root}
        {...(Platform.OS === 'web'
          ? { dir: isRtlLocale(locale) ? 'rtl' : 'ltr', lang: locale === 'ary' ? 'ar-MA' : locale }
          : {})}
      >
        <Stack
          screenOptions={{
            headerShown: false,
            contentStyle: { backgroundColor: colors.background },
          }}
        />
      </View>
    </QueryClientProvider>
  );
}

const styles = StyleSheet.create({
  root: { flex: 1 },
});
