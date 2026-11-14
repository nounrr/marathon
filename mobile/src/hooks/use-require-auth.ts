import { useRouter } from 'expo-router';
import { useEffect } from 'react';

import { useAuth } from '@/stores/auth';

/** Renvoie vers la connexion si l'écran demande un compte. */
export function useRequireAuth(): boolean {
  const token = useAuth((state) => state.token);
  const restored = useAuth((state) => state.restored);
  const router = useRouter();

  useEffect(() => {
    if (restored && token === null) {
      router.replace('/login');
    }
  }, [restored, token, router]);

  return token !== null;
}
