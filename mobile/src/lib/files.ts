import * as DocumentPicker from 'expo-document-picker';
import { ImageManipulator, SaveFormat } from 'expo-image-manipulator';
import * as ImagePicker from 'expo-image-picker';
import * as Linking from 'expo-linking';
import * as WebBrowser from 'expo-web-browser';
import { Platform } from 'react-native';

import type { LocalFile } from '@/api/types';

/** Compresse une photo avant l'envoi (largeur maximale 1600 px, JPEG). */
async function compress(uri: string): Promise<string> {
  try {
    const context = ImageManipulator.manipulate(uri);
    context.resize({ width: 1600 });
    const image = await context.renderAsync();
    const result = await image.saveAsync({ compress: 0.7, format: SaveFormat.JPEG });
    return result.uri;
  } catch {
    return uri;
  }
}

export async function pickPhoto(source: 'camera' | 'library'): Promise<LocalFile | null> {
  if (source === 'camera') {
    const permission = await ImagePicker.requestCameraPermissionsAsync();
    if (!permission.granted) return null;
  }

  const result =
    source === 'camera'
      ? await ImagePicker.launchCameraAsync({ mediaTypes: ['images'], quality: 0.8 })
      : await ImagePicker.launchImageLibraryAsync({ mediaTypes: ['images'], quality: 0.8 });
  const asset = result.canceled ? null : result.assets[0];
  if (!asset) return null;

  if (Platform.OS === 'web') {
    return {
      uri: asset.uri,
      name: asset.fileName ?? 'photo.jpg',
      type: asset.mimeType ?? 'image/jpeg',
      file: asset.file,
    };
  }
  return { uri: await compress(asset.uri), name: 'photo.jpg', type: 'image/jpeg' };
}

export async function pickPdf(): Promise<LocalFile | null> {
  const result = await DocumentPicker.getDocumentAsync({
    type: 'application/pdf',
    copyToCacheDirectory: true,
  });
  const asset = result.canceled ? null : result.assets[0];
  if (!asset) return null;

  return {
    uri: asset.uri,
    name: asset.name,
    type: asset.mimeType ?? 'application/pdf',
    file: asset.file,
  };
}

/** Ouvre un lien : écran de l'app (deuxmers://…) ou page web. */
export async function openLink(url: string): Promise<void> {
  if (/^https?:\/\//.test(url)) {
    await WebBrowser.openBrowserAsync(url);
  } else {
    await Linking.openURL(url);
  }
}

/** Ouvre l'itinéraire vers un point dans Apple Plans ou Google Maps. */
export async function openDirections(lat: number, lng: number, label: string): Promise<void> {
  const query = encodeURIComponent(label);
  const url = Platform.select({
    ios: `http://maps.apple.com/?daddr=${lat},${lng}&q=${query}`,
    default: `https://www.google.com/maps/dir/?api=1&destination=${lat},${lng}`,
  });
  await Linking.openURL(url);
}
