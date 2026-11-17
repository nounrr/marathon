import type { ImageProps } from 'expo-image';

export type Photo = ImageProps['source'];

/**
 * Photos libres de droits (Wikimedia Commons) en attendant les visuels officiels
 * de la Fondation. Auteurs et licences : docs/credits-photos.md et écran Profil.
 */
export const photos = {
  hero: require('../../assets/images/photos/hero.jpg'),
  coast: require('../../assets/images/photos/coast.jpg'),
  half: require('../../assets/images/photos/half.jpg'),
  tenk: require('../../assets/images/photos/tenk.jpg'),
  kids: require('../../assets/images/photos/kids.jpg'),
  volunteers: require('../../assets/images/photos/volunteers.jpg'),
  community: require('../../assets/images/photos/community.jpg'),
} satisfies Record<string, Photo>;

/** Photo d'une course : enfants, semi-marathon ou 10 km. */
export function racePhoto(race: {
  is_kids: boolean;
  distance_m: number;
  image_url?: string | null;
}): Photo {
  if (race.image_url) return { uri: race.image_url };
  if (race.is_kids) return photos.kids;
  return race.distance_m > 15000 ? photos.half : photos.tenk;
}
