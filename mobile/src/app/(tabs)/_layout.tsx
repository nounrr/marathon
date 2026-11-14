import { Ionicons } from '@expo/vector-icons';
import { Tabs } from 'expo-router';
import type { ComponentProps } from 'react';
import { useTranslation } from 'react-i18next';
import { useSafeAreaInsets } from 'react-native-safe-area-context';

import { isRtlLocale } from '@/i18n/locales';
import { useSettings } from '@/stores/settings';
import { arabicFont, colors } from '@/theme';

type IconName = ComponentProps<typeof Ionicons>['name'];

const TABS = [
  { name: 'index', label: 'tabs.home', icon: 'home-outline' },
  { name: 'races', label: 'tabs.races', icon: 'flag-outline' },
  { name: 'community', label: 'tabs.community', icon: 'chatbubbles-outline' },
  { name: 'volunteer', label: 'tabs.volunteer', icon: 'hand-left-outline' },
  { name: 'profile', label: 'tabs.profile', icon: 'person-outline' },
] as const satisfies readonly { name: string; label: string; icon: IconName }[];

export default function TabsLayout() {
  const { t } = useTranslation();
  const insets = useSafeAreaInsets();
  const rtl = useSettings((state) => isRtlLocale(state.locale));

  return (
    <Tabs
      screenOptions={{
        headerShown: false,
        tabBarActiveTintColor: colors.action,
        tabBarInactiveTintColor: colors.textMuted,
        tabBarStyle: {
          backgroundColor: colors.surface,
          borderTopColor: colors.border,
          // La police arabe est plus haute : on agrandit la barre pour ne pas couper les libellés.
          height: (rtl ? 66 : 56) + insets.bottom,
        },
        tabBarLabelStyle: rtl
          ? { fontFamily: arabicFont.regular, fontSize: 11, lineHeight: 20 }
          : undefined,
      }}
    >
      {TABS.map((tab) => (
        <Tabs.Screen
          key={tab.name}
          name={tab.name}
          options={{
            title: t(tab.label),
            tabBarIcon: ({ color, size }) => (
              <Ionicons
                name={tab.icon}
                size={size}
                color={typeof color === 'string' ? color : undefined}
              />
            ),
          }}
        />
      ))}
    </Tabs>
  );
}
