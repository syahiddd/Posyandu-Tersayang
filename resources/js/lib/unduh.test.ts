import { afterEach, describe, expect, it, vi } from 'vite-plus/test';
import { namaBerkasDari, unduhBerkas } from './unduh';

describe('namaBerkasDari (PRD 7.3)', () => {
    it('membaca nama berkas dari attachment Laravel', () => {
        expect(
            namaBerkasDari(
                'attachment; filename=data-anak_03-11-2026.xlsx',
                'x.xlsx',
            ),
        ).toBe('data-anak_03-11-2026.xlsx');
        expect(
            namaBerkasDari(
                'attachment; filename="data-anak_03-11-2026.xlsx"',
                'x.xlsx',
            ),
        ).toBe('data-anak_03-11-2026.xlsx');
    });

    it('mengutamakan filename* UTF-8', () => {
        expect(
            namaBerkasDari(
                "attachment; filename=a.xlsx; filename*=UTF-8''rekap%20imunisasi.xlsx",
                'x.xlsx',
            ),
        ).toBe('rekap imunisasi.xlsx');
    });

    it('memakai cadangan bila header tidak ada', () => {
        expect(namaBerkasDari(null, 'rekap.xlsx')).toBe('rekap.xlsx');
    });
});

describe('unduhBerkas', () => {
    afterEach(() => {
        vi.unstubAllGlobals();
        vi.useRealTimers();
    });

    it('mengunduh Excel dengan nama dari server dan penyaring aktif', async () => {
        const tipe =
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
        const namaBerkas = 'data-anak_03-11-2026.xlsx';
        const url = '/data-anak/unduh?jk=P';
        const fetchRekap = vi.fn().mockResolvedValue(
            new Response('rekap', {
                headers: {
                    'Content-Type': tipe,
                    'Content-Disposition': `attachment; filename=${namaBerkas}`,
                },
            }),
        );
        const tautan = { click: vi.fn(), remove: vi.fn(), download: '' };
        vi.useFakeTimers();
        vi.stubGlobal('fetch', fetchRekap);
        vi.stubGlobal('document', {
            createElement: () => tautan,
            body: { append: vi.fn() },
        });

        expect(await unduhBerkas(url)).toEqual({
            jenis: 'berhasil',
            namaBerkas,
        });
        expect(fetchRekap).toHaveBeenCalledWith(url, {
            credentials: 'same-origin',
            headers: { Accept: `${tipe}, application/json` },
        });
        expect(tautan.download).toBe(namaBerkas);
        expect(tautan.click).toHaveBeenCalledOnce();
        vi.runAllTimers();
    });

    it('menolak halaman login yang dikembalikan saat sesi habis', async () => {
        vi.stubGlobal(
            'fetch',
            async () =>
                new Response('<html></html>', {
                    headers: { 'Content-Type': 'text/html' },
                }),
        );
        expect(await unduhBerkas('/data-anak/unduh')).toEqual({
            jenis: 'gagal',
        });
    });

    it('tetap menampilkan pesan jika data kosong', async () => {
        const pesan = 'Tidak ada data untuk penyaring ini.';
        vi.stubGlobal('fetch', async () =>
            Response.json({ pesan }, { status: 422 }),
        );
        expect(await unduhBerkas('/rekap-imunisasi/unduh')).toEqual({
            jenis: 'kosong',
            pesan,
        });
    });
});
