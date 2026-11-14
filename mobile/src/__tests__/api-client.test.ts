import { api, ApiError, API_URL, NetworkError } from '@/api/client';
import { useAuth } from '@/stores/auth';
import { useSettings } from '@/stores/settings';

const fetchMock = jest.fn();
globalThis.fetch = fetchMock as unknown as typeof fetch;

function respond(status: number, body: unknown) {
  fetchMock.mockResolvedValueOnce({
    ok: status >= 200 && status < 300,
    status,
    json: async () => body,
  });
}

beforeEach(() => {
  fetchMock.mockReset();
  useAuth.setState({ token: null });
  useSettings.setState({ locale: 'fr' });
});

describe('client API', () => {
  it('envoie la langue et le format JSON', async () => {
    useSettings.setState({ locale: 'ar' });
    respond(200, { status: 'ok' });

    await expect(api('/ping')).resolves.toEqual({ status: 'ok' });

    const [url, init] = fetchMock.mock.calls[0];
    expect(url).toBe(`${API_URL}/ping`);
    expect(init.headers).toMatchObject({ Accept: 'application/json', 'Accept-Language': 'ar' });
    expect(init.headers.Authorization).toBeUndefined();
  });

  it('ajoute le jeton Bearer quand le compte est connecté', async () => {
    useAuth.setState({ token: 'abc' });
    respond(200, {});

    await api('/me', { query: { include: 'participants', empty: undefined } });

    const [url, init] = fetchMock.mock.calls[0];
    expect(url).toBe(`${API_URL}/me?include=participants`);
    expect(init.headers.Authorization).toBe('Bearer abc');
  });

  it('transforme une erreur 422 en ApiError avec les champs', async () => {
    respond(422, { message: 'Invalide', errors: { email: ['Email requis'] } });

    const error: unknown = await api('/auth/login', { method: 'POST', body: {} }).catch(
      (e: unknown) => e,
    );

    if (!(error instanceof ApiError)) throw new Error('ApiError attendue');

    expect(error.isValidation).toBe(true);
    expect(error.errors.email).toEqual(['Email requis']);
  });

  it("déconnecte l'appareil quand le serveur refuse le jeton", async () => {
    useAuth.setState({ token: 'expired' });
    respond(401, { message: 'Unauthenticated.' });

    await expect(api('/me')).rejects.toMatchObject({ status: 401 });
    expect(useAuth.getState().token).toBeNull();
  });

  it('signale une panne de réseau', async () => {
    fetchMock.mockRejectedValueOnce(new TypeError('Network request failed'));

    await expect(api('/ping')).rejects.toBeInstanceOf(NetworkError);
  });
});
