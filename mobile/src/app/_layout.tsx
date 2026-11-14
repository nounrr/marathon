import {
  IBMPlexSansArabic_400Regular,
  IBMPlexSansArabic_700Bold,
} from '@expo-google-fonts/ibm-plex-sans-arabic';
import { QueryClientProvider } from '@tanstack/react-query';
import { useFonts } from 'expo-font';
import { Stack } from 'expo-router';
import * as SplashScreen from 'expo-splash-screen';
import { StatusBar } from 'expo-status-bar';
import { useEffect } from 'react';

import { queryClient } from '@/api/query-client';
import { useAuth } from '@/stores/auth';
import { useSettings } from '@/stores/settings';
import { colors } from '@/theme';

void SplashScreen.preventAutoHideAsync();

export default function RootLayout() {
  const ready = useSettings((state) => state.ready);
  const [fontsLoaded, fontError] = useFonts({
    IBMPlexSansArabic_400Regular,
    IBMPlexSansArabic_700Bold,
  });
  const fontsDone = fontsLoaded || fontError !== null;

  useEffect(() => {
    void useAuth.getState().restore();
    void useSettings.getState().bootstrap();
  }, []);

  useEffect(() => {
    if (ready && fontsDone) {
      void SplashScreen.hideAsync();
    }
  }, [ready, fontsDone]);

  if (!ready || !fontsDone) {
    return null;
  }

  return (
    <QueryClientProvider client={queryClient}>
      <StatusBar style="dark" />
      <Stack
        screenOptions={{
          headerShown: false,
          contentStyle: { backgroundColor: colors.background },
        }}
      />
    </QueryClientProvider>
  );
}
