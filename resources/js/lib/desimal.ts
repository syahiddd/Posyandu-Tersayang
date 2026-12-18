/**
 * Angka desimal isian ukur (FR-20, PRD 7.2): koma maupun titik diterima,
 * disimpan dalam satu format, maksimal dua angka di belakang koma.
 */
const POLA_DESIMAL = /^\d+(?:[.,]\d{1,2})?$/;

/** Mengubah "8,5" atau "8.5" menjadi 8.5; null bila format tidak sah. */
export function parseDesimal(masukan: string): number | null {
    const teks = masukan.trim();

    if (!POLA_DESIMAL.test(teks)) {
        return null;
    }

    return Number(teks.replace(',', '.'));
}

/**
 * Menampilkan angka dengan satu atau dua desimal dan koma, misalnya
 * 8.5 -> "8,5" dan 8.41 -> "8,41".
 */
export function formatDesimal(angka: number): string {
    let teks = angka.toFixed(2);

    if (teks.endsWith('0')) {
        teks = teks.slice(0, -1);
    }

    return teks.replace('.', ',');
}

/**
 * Menyaring ketikan agar hanya berisi angka dan satu pemisah desimal
 * (koma atau titik), paling banyak dua angka di belakang pemisah. Dipakai
 * saat kader mengetik, sebelum divalidasi.
 */
export function saringKetikanDesimal(masukan: string): string {
    let sudahAdaPemisah = false;
    let digitSetelahPemisah = 0;
    let hasil = '';

    for (const karakter of masukan) {
        if (karakter >= '0' && karakter <= '9') {
            if (sudahAdaPemisah) {
                if (digitSetelahPemisah >= 2) {
                    continue;
                }
                digitSetelahPemisah++;
            }
            hasil += karakter;
        } else if ((karakter === ',' || karakter === '.') && !sudahAdaPemisah) {
            sudahAdaPemisah = true;
            hasil += karakter;
        }
    }

    return hasil;
}
