import { Platform } from 'react-native';

/**
 * Charte de l'application : blanc, bleu et orange (couleurs du logo officiel).
 * Peu de couleurs : le bleu structure, l'orange sert aux actions principales.
 */
export const palette = {
  white: '#FFFFFF',
  navy: '#0B1B33',
  blue: '#0A6CD6',
  blueSoft: '#EAF3FD',
  orange: '#F26B1D',
  orangeSoft: '#FFF1E7',
  gray50: '#F5F7FA',
  gray200: '#E3E8EF',
  gray500: '#5D6B7E',
  red: '#D92D20',
  redSoft: '#FDECEA',
} as const;

/** Couleurs du logo officiel « Course des deux mers — Tanger Marathon & 1/2 ». */
export const brand = {
  black: '#000000',
  blue: '#009AE7',
  yellow: '#FDCA00',
} as const;

export const colors = {
  background: palette.gray50,
  surface: palette.white,
  /** Bleu : liens, éléments actifs, icônes, bulles du chat. */
  primary: palette.blue,
  primarySoft: palette.blueSoft,
  /** Orange : boutons d'action principaux. */
  action: palette.orange,
  actionSoft: palette.orangeSoft,
  onAction: palette.white,
  onPrimary: palette.white,
  text: palette.navy,
  textMuted: palette.gray500,
  border: palette.gray200,
  /** Gardés pour la compatibilité des écrans : tout reste dans le bleu et l'orange. */
  accent: palette.blue,
  highlight: palette.orange,
  success: palette.blue,
  danger: palette.red,
  dangerSoft: palette.redSoft,
} as const;

export const spacing = { xs: 4, sm: 8, md: 16, lg: 24, xl: 32 } as const;

export const radius = { sm: 6, md: 10, lg: 14, pill: 999 } as const;

export const fontSize = { caption: 13, body: 15, subtitle: 17, title: 22, hero: 28 } as const;

/** Police latine (Inter) et police arabe (IBM Plex Sans Arabic), chargées dans le layout racine. */
export const latinFont = {
  regular: 'Inter_400Regular',
  medium: 'Inter_500Medium',
  semibold: 'Inter_600SemiBold',
  bold: 'Inter_700Bold',
} as const;

/** Police de titres condensée, dans l'esprit du logo (titres, distances, numéros). */
export const displayFont = {
  semibold: 'BarlowCondensed_600SemiBold',
  bold: 'BarlowCondensed_700Bold',
  extrabold: 'BarlowCondensed_800ExtraBold',
} as const;

export const arabicFont = {
  regular: 'IBMPlexSansArabic_400Regular',
  bold: 'IBMPlexSansArabic_700Bold',
} as const;

/** Ombre légère des cartes. */
export const shadow = Platform.select({
  web: { boxShadow: '0 1px 2px rgba(11, 27, 51, 0.06), 0 4px 12px rgba(11, 27, 51, 0.04)' },
  default: {
    shadowColor: palette.navy,
    shadowOpacity: 0.06,
    shadowRadius: 8,
    shadowOffset: { width: 0, height: 2 },
    elevation: 1,
  },
});

/** Voile sombre sur les photos, pour que le texte blanc reste lisible. */
export const photoOverlay = [
  'rgba(11, 27, 51, 0)',
  'rgba(11, 27, 51, 0.55)',
  'rgba(11, 27, 51, 0.88)',
] as const;
