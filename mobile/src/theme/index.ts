import { Platform } from 'react-native';

/** Charte graphique de la Course des Deux Mers (section 13 du cahier des charges). */
export const palette = {
  atlantic: '#0B2545',
  turquoise: '#13A3A8',
  sand: '#F6EFE2',
  orange: '#F4A259',
  coral: '#E4572E',
  white: '#FFFFFF',
} as const;

/** Couleurs du logo officiel « Course des deux mers — Tanger Marathon & 1/2 ». */
export const brand = {
  black: '#000000',
  blue: '#009AE7',
  yellow: '#FDCA00',
  muted: '#B7C0CC',
} as const;

export const colors = {
  background: palette.sand,
  surface: palette.white,
  primary: palette.atlantic,
  accent: palette.turquoise,
  highlight: palette.orange,
  action: palette.coral,
  onAction: palette.white,
  onPrimary: palette.white,
  text: palette.atlantic,
  textMuted: '#4B5B73',
  border: '#E3D9C6',
  success: '#1B7F5C',
  danger: '#B3261E',
} as const;

/** Dégradés de la charte : de l'Atlantique (bleu) à la Méditerranée (turquoise). */
export const gradients = {
  sea: ['#0B2545', '#0E4A6E', '#13A3A8'],
  atlantic: ['#0B2545', '#163B6B'],
  mediterranean: ['#0E8388', '#13A3A8'],
  sunset: ['#E4572E', '#F4A259'],
  dune: ['#F4A259', '#F7C08A'],
} as const;

export const spacing = { xs: 4, sm: 8, md: 16, lg: 24, xl: 32 } as const;

export const radius = { sm: 8, md: 14, lg: 22, pill: 999 } as const;

export const fontSize = { caption: 13, body: 16, subtitle: 18, title: 24, hero: 30 } as const;

/** Police arabe lisible, chargée dans le layout racine avec expo-font. */
export const arabicFont = {
  regular: 'IBMPlexSansArabic_400Regular',
  bold: 'IBMPlexSansArabic_700Bold',
} as const;

export const shadow = Platform.select({
  web: { boxShadow: '0 2px 10px rgba(11, 37, 69, 0.08)' },
  default: {
    shadowColor: palette.atlantic,
    shadowOpacity: 0.08,
    shadowRadius: 10,
    shadowOffset: { width: 0, height: 2 },
    elevation: 2,
  },
});
