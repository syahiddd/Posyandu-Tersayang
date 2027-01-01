/**
 * Unduh rekap Excel (FR-54, FR-58, FR-63). Berkas diambil
 * dengan fetch agar layar dapat menampilkan state memuat, kosong, error,
 * dan nama berkas saat berhasil.
 */
export type HasilUnduh =
    | { jenis: 'berhasil'; namaBerkas: string }
    | { jenis: 'kosong'; pesan: string }
    | { jenis: 'gagal' };

const tipeExcel =
    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

/** Nama berkas dari header Content-Disposition, misalnya data-anak_03-11-2026.xlsx. */
export function namaBerkasDari(
    header: string | null,
    cadangan: string,
): string {
    if (!header) {
        return cadangan;
    }

    const utf8 = /filename\*=UTF-8''([^;]+)/i.exec(header);

    if (utf8) {
        return decodeURIComponent(utf8[1].trim());
    }

    const biasa = /filename="?([^";]+)"?/i.exec(header);

    return biasa ? biasa[1].trim() : cadangan;
}

export async function unduhBerkas(url: string): Promise<HasilUnduh> {
    try {
        const respons = await fetch(url, {
            credentials: 'same-origin',
            headers: { Accept: `${tipeExcel}, application/json` },
        });

        if (respons.status === 422) {
            const isi = (await respons.json().catch(() => null)) as {
                pesan?: string;
            } | null;

            return {
                jenis: 'kosong',
                pesan: isi?.pesan ?? 'Tidak ada data untuk penyaring ini.',
            };
        }

        // Jangan menyimpan halaman login sebagai rekap bila sesi sudah habis.
        const tipe = respons.headers.get('Content-Type')?.split(';')[0];
        if (!respons.ok || tipe !== tipeExcel) {
            return { jenis: 'gagal' };
        }

        const namaBerkas = namaBerkasDari(
            respons.headers.get('Content-Disposition'),
            'rekap.xlsx',
        );
        const berkas = await respons.blob();
        if (!berkas.size) {
            return { jenis: 'gagal' };
        }

        const tautan = document.createElement('a');
        tautan.href = URL.createObjectURL(berkas);
        tautan.download = namaBerkas;
        document.body.append(tautan);
        tautan.click();
        tautan.remove();
        setTimeout(() => URL.revokeObjectURL(tautan.href), 30000);

        return { jenis: 'berhasil', namaBerkas };
    } catch {
        return { jenis: 'gagal' };
    }
}
