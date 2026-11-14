import { useAuth } from '@/stores/auth';
import { useSettings } from '@/stores/settings';

export const API_URL = (process.env.EXPO_PUBLIC_API_URL ?? 'http://localhost/api/v1').replace(
  /\/+$/,
  '',
);

/** Erreur renvoyée par l'API, au format standard de Laravel. */
export class ApiError extends Error {
  constructor(
    readonly status: number,
    message: string,
    /** Erreurs de validation (422) : champ → messages. */
    readonly errors: Record<string, string[]> = {},
  ) {
    super(message);
    this.name = 'ApiError';
  }

  get isValidation(): boolean {
    return this.status === 422;
  }

  get isUnauthorized(): boolean {
    return this.status === 401;
  }
}

/** Le serveur n'a pas répondu (pas de réseau, délai dépassé). */
export class NetworkError extends Error {
  constructor() {
    super('network');
    this.name = 'NetworkError';
  }
}

type Options = {
  method?: 'GET' | 'POST' | 'PATCH' | 'PUT' | 'DELETE';
  body?: Record<string, unknown> | FormData;
  query?: Record<string, string | number | boolean | undefined>;
  signal?: AbortSignal;
};

function buildUrl(path: string, query?: Options['query']): string {
  const url = `${API_URL}/${path.replace(/^\/+/, '')}`;
  const params = Object.entries(query ?? {})
    .filter(([, value]) => value !== undefined)
    .map(([key, value]) => `${encodeURIComponent(key)}=${encodeURIComponent(String(value))}`);
  return params.length > 0 ? `${url}?${params.join('&')}` : url;
}

export async function api<T>(path: string, options: Options = {}): Promise<T> {
  const { method = 'GET', body, query, signal } = options;
  const token = useAuth.getState().token;
  const isForm = typeof FormData !== 'undefined' && body instanceof FormData;

  const headers: Record<string, string> = {
    Accept: 'application/json',
    'Accept-Language': useSettings.getState().locale,
  };
  if (token) headers.Authorization = `Bearer ${token}`;
  if (body && !isForm) headers['Content-Type'] = 'application/json';

  let response: Response;
  try {
    response = await fetch(buildUrl(path, query), {
      method,
      headers,
      body: body ? (isForm ? body : JSON.stringify(body)) : undefined,
      signal,
    });
  } catch {
    throw new NetworkError();
  }

  if (response.status === 204) {
    return undefined as T;
  }

  const payload = (await response.json().catch(() => null)) as {
    message?: string;
    errors?: Record<string, string[]>;
  } | null;

  if (!response.ok) {
    if (response.status === 401 && token) {
      // Jeton refusé par le serveur : on déconnecte l'appareil.
      await useAuth.getState().signOut();
    }
    throw new ApiError(response.status, payload?.message ?? '', payload?.errors ?? {});
  }

  return payload as T;
}

/** Ajoute un fichier local à un FormData (React Native et web). */
export function appendFile(
  form: FormData,
  field: string,
  file: { uri: string; name: string; type: string; file?: File },
): void {
  if (file.file) {
    form.append(field, file.file, file.name);
  } else {
    form.append(field, { uri: file.uri, name: file.name, type: file.type } as unknown as Blob);
  }
}

/** Message à afficher pour une erreur d'appel API. */
export function errorMessage(
  error: unknown,
  t: (key: 'errors.network' | 'errors.server') => string,
): string {
  if (error instanceof NetworkError) return t('errors.network');
  if (error instanceof ApiError) {
    const first = Object.values(error.errors)[0]?.[0];
    return first ?? (error.message || t('errors.server'));
  }
  return t('errors.server');
}

/** Erreurs de validation par champ (premier message de chaque champ). */
export function fieldErrors(error: unknown): Record<string, string> {
  if (!(error instanceof ApiError)) return {};
  return Object.fromEntries(
    Object.entries(error.errors).map(([field, messages]) => [field, messages[0] ?? '']),
  );
}
