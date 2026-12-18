import { clsx } from 'clsx';
import { TriangleAlert } from 'lucide-react';
import type { ReactNode } from 'react';

/**
 * Kerangka bersama isian (DESIGN bab 7 dan 10.4): label di atas isian,
 * petunjuk dan pesan error di bawahnya, terhubung lewat aria-describedby.
 */
export type PropsBidang = {
    id: string;
    label: string;
    wajib?: boolean;
    /** Teks kecil di kanan label, misalnya "Dianjurkan" atau tautan Tampilkan. */
    kananLabel?: ReactNode;
    petunjuk?: ReactNode;
    galat?: string;
    peringatan?: string;
    /** Merah untuk nilai tidak wajar, kuning untuk yang perlu dicek. */
    tingkatPeringatan?: 'bahaya' | 'waspada';
    children: ReactNode;
    className?: string;
};

export function idPetunjuk(id: string) {
    return `${id}-petunjuk`;
}

export function idPesan(id: string) {
    return `${id}-pesan`;
}

/** Nilai aria-describedby untuk isian sesuai petunjuk dan pesan yang tampil. */
export function deskripsiIsian(
    id: string,
    {
        petunjuk,
        galat,
        peringatan,
    }: Pick<PropsBidang, 'petunjuk' | 'galat' | 'peringatan'>,
): string | undefined {
    const daftar = [
        petunjuk ? idPetunjuk(id) : null,
        galat || peringatan ? idPesan(id) : null,
    ].filter(Boolean);

    return daftar.length > 0 ? daftar.join(' ') : undefined;
}

export function Bidang({
    id,
    label,
    wajib = false,
    kananLabel,
    petunjuk,
    galat,
    peringatan,
    tingkatPeringatan = 'waspada',
    children,
    className,
}: PropsBidang) {
    // Grid: kananLabel tampil di baris label tetapi berada setelah isian di
    // DOM, sehingga urutan fokus mengikuti DESIGN 10.2 (isian → Tampilkan).
    return (
        <div
            className={clsx(
                'grid grid-cols-[1fr_auto] items-center gap-x-2 gap-y-1',
                className,
            )}
        >
            <div className="col-start-1 row-start-1 min-w-0">
                <label
                    htmlFor={id}
                    className="text-kecil font-bold text-ink-900"
                >
                    {label}
                    {wajib && (
                        <>
                            {' '}
                            <span
                                aria-hidden="true"
                                className="text-status-bahaya-teks"
                            >
                                *
                            </span>
                            <span className="sr-only">(wajib)</span>
                        </>
                    )}
                </label>
            </div>
            <div className="col-span-2 row-start-2">{children}</div>
            {kananLabel && (
                <div className="col-start-2 row-start-1 justify-self-end">
                    {kananLabel}
                </div>
            )}
            {petunjuk && (
                <p
                    id={idPetunjuk(id)}
                    className="col-span-2 text-keterangan text-ink-600"
                >
                    {petunjuk}
                </p>
            )}
            {(galat || peringatan) && (
                <p
                    id={idPesan(id)}
                    className={clsx(
                        'col-span-2 flex items-start gap-1.5 text-keterangan font-bold',
                        galat || (peringatan && tingkatPeringatan === 'bahaya')
                            ? 'text-status-bahaya-teks'
                            : 'text-status-waspada-teks',
                    )}
                >
                    <TriangleAlert
                        aria-hidden="true"
                        className="mt-0.5 size-3.5 shrink-0"
                    />
                    <span>{galat ?? peringatan}</span>
                </p>
            )}
        </div>
    );
}

/** Kelas bingkai isian: tinggi 52 px, kapsul putih, huruf minimal 16 px. */
export function kelasBingkai({
    galat,
    peringatan,
    tingkatPeringatan = 'waspada',
    bacaSaja,
    bulat = true,
}: {
    galat?: string;
    peringatan?: string;
    tingkatPeringatan?: 'bahaya' | 'waspada';
    bacaSaja?: boolean;
    /** Isian satu baris memakai kapsul; area teks memakai sudut besar. */
    bulat?: boolean;
}) {
    return clsx(
        'w-full border bg-white text-ink-900 shadow-1 placeholder:text-ink-500 focus:border-brand-700',
        bulat ? 'rounded-pill' : 'rounded-lg',
        'disabled:cursor-not-allowed disabled:border-ink-300 disabled:bg-ink-100 disabled:text-ink-500 disabled:shadow-none',
        bacaSaja && 'border-dashed border-ink-400 bg-ink-100 shadow-none',
        galat || (peringatan && tingkatPeringatan === 'bahaya')
            ? 'border-2 border-status-bahaya-teks shadow-none'
            : peringatan
              ? 'border-2 border-status-waspada-teks shadow-none'
              : !bacaSaja && 'border-ink-400',
    );
}
