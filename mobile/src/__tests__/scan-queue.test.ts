import { NetworkError } from '@/api/client';
import * as volunteer from '@/api/volunteer';
import { useScanQueue } from '@/stores/scan-queue';

jest.mock('@/api/volunteer', () => ({ sendCheckins: jest.fn() }));

const send = volunteer.sendCheckins as jest.MockedFunction<typeof volunteer.sendCheckins>;

const scan = (uuid: string) => ({
  group_id: 'G1',
  token: 'token',
  type: 'in' as const,
  scanned_at: '2026-11-15T08:00:00Z',
  client_uuid: uuid,
});

beforeEach(() => {
  send.mockReset();
  useScanQueue.setState({ pending: [], results: [] });
});

describe('pointage hors ligne', () => {
  it('garde les scans sans réseau puis les envoie au retour de la connexion', async () => {
    send.mockRejectedValue(new NetworkError());
    await useScanQueue.getState().enqueue(scan('a'));
    await useScanQueue.getState().enqueue(scan('b'));

    expect(useScanQueue.getState().pending).toHaveLength(2);

    send.mockResolvedValue([
      { client_uuid: 'a', status: 'ok', name: 'Amine' },
      { client_uuid: 'b', status: 'duplicate', name: 'Sara' },
    ]);
    await useScanQueue.getState().flush();

    expect(send).toHaveBeenLastCalledWith('G1', [
      { token: 'token', type: 'in', scanned_at: '2026-11-15T08:00:00Z', client_uuid: 'a' },
      { token: 'token', type: 'in', scanned_at: '2026-11-15T08:00:00Z', client_uuid: 'b' },
    ]);
    expect(useScanQueue.getState().pending).toHaveLength(0);
    expect(useScanQueue.getState().results.map((result) => result.status)).toEqual([
      'duplicate',
      'ok',
    ]);
  });

  it('abandonne un lot refusé par le serveur au lieu de le renvoyer sans fin', async () => {
    send.mockRejectedValue(new Error('403'));
    await useScanQueue.getState().enqueue(scan('c'));

    expect(useScanQueue.getState().pending).toHaveLength(0);
    expect(useScanQueue.getState().results[0]?.status).toBe('invalid');
  });
});
