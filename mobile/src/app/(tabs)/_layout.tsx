import { Ionicons } from '@expo/vector-icons';
import { Tabs } from 'expo-router';
import type { ComponentProps } from 'react';
import { StyleSheet, View } from 'react-native';
import { useTranslation } from 'react-i18next';
import { useSafeAreaInsets } from 'react-native-safe-area-context';

import { isRtlLocale } from '@/i18n/locales';
import { useSettings } from '@/stores/settings';
import { arabicFont, colors, latinFont } from '@/theme';

type IconName = ComponentProps<typeof Ionicons>['name'];

const TABS = [
  { name: 'index', label: 'tabs.home', icon: 'home-outline', iconFocused: 'home' },
  { name: 'races', label: 'tabs.races', icon: 'flag-outline', iconFocused: 'flag' },
  {
    name: 'community',
    label: 'tabs.community',
    icon: 'chatbubbles-outline',
    iconFocused: 'chatbubbles',
  },
  {
    name: 'volunteer',
    label: 'tabs.volunteer',
    icon: 'hand-left-outline',
    iconFocused: 'hand-left',
  },
  { name: 'profile', label: 'tabs.profile', icon: 'person-outline', iconFocused: 'person' },
] as const satisfies readonly {
  name: string;
  label: string;
  icon: IconName;
  iconFocused: IconName;
}[];

export default function TabsLayout() {
  const { t } = useTranslation();
  const insets = useSafeAreaInsets();
  const rtl = useSettings((state) => isRtlLocale(state.locale));

  return (
    <Tabs
      screenOptions={{
        headerShown: false,
        tabBarActiveTintColor: colors.primary,
        tabBarInactiveTintColor: colors.textMuted,
        tabBarStyle: {
          backgroundColor: colors.surface,
          borderTopColor: colors.border,
          paddingTop: 6,
          // La police arabe est plus haute : on agrandit la barre pour ne pas couper les libellés.
          height: (rtl ? 72 : 64) + insets.bottom,
        },
        tabBarLabelStyle: rtl
          ? { fontFamily: arabicFont.regular, fontSize: 11, lineHeight: 20 }
          : { fontFamily: latinFont.medium, fontSize: 10, letterSpacing: -0.2 },
      }}
    >
      {TABS.map((tab) => (
        <Tabs.Screen
          key={tab.name}
          name={tab.name}
          options={{
            title: t(tab.label),
            tabBarIcon: ({ focused }) => (
              <View style={[styles.icon, focused && styles.iconFocused]}>
                <Ionicons
                  name={focused ? tab.iconFocused : tab.icon}
                  size={22}
                  color={focused ? colors.primary : colors.textMuted}
                />
              </View>
            ),
          }}
        />
      ))}
    </Tabs>
  );
}

const styles = StyleSheet.create({
  icon: {
    width: 52,
    height: 30,
    borderRadius: 15,
    alignItems: 'center',
    justifyContent: 'center',
  },
  iconFocused: {},
});
