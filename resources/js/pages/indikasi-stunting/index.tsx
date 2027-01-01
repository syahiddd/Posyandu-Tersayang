import { Head } from '@inertiajs/react';
import { clsx } from 'clsx';
import {
    Baby,
    CalendarDays,
    ChevronLeft,
    ChevronRight,
    Ruler,
    Scale,
    TriangleAlert,
    Users,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { Banner } from '@/components/dasar/banner';
import { Seksi } from '@/components/dasar/seksi';
import { TombolTautan } from '@/components/dasar/tombol';
import { TombolUnduhRekap } from '@/components/tombol-unduh-rekap';
import { indikasiStunting } from '@/routes';
import { unduh } from '@/routes/indikasi-stunting';

/** Satu kelompok disagregasi: jenis kelamin, kelompok umur, atau wilayah RW. */
type Kelompok = {
    kunci: string;
    label: string;
    totalBalita: number;
    diukur: number;
    belumDiukur: number;
    pendek: number;
    sangatPendek: number;
    stunting: number;
    normal: number;
    persenStunting: string | null;
    persenSangatPendek: string | null;
};

/** Ringkasan indikasi stunting (indikator SDGs 2.2.1, TB/U WHO 2005). */
type Ringkasan = {
    totalBalita: number;
    diukur: number;
    belumDiukur: number;
    pendek: number;
    sangatPendek: number;
    stunting: number;
    normal: number;
    persenStunting: string | null;
    persenSangatPendek: string | null;
    persenPendek: string | null;
    persenCakupan: string | null;
    persenStuntingTotal: string | null;
    persenSangatPendekTotal: string | null;
    jenisKelamin: Kelompok[];
    kelompokUmur: Kelompok[];
    dusun: Kelompok[];
};

type Props = {
    bulan: {
        nilai: string;
        label: string;
        sebelumnya: string;
        berikutnya: string | null;
    };
    indikasiStunting: Ringkasan;
};

/** Persen dari server sudah berkoma; null berarti pembagi kosong. */
function persen(nilai: string | null): string {
    return nilai === null ? '—' : `${nilai}%`;
}

/** Angka persen berkoma dari server menjadi angka untuk menentukan warna. */
function angkaPersen(nilai: string | null): number | null {
    return nilai === null ? null : Number(nilai.replace(',', '.'));
}

function tingkatPrevalensi(
    nilai: string | null,
): 'bahaya' | 'waspada' | 'normal' | 'netral' {
    const angka = angkaPersen(nilai);

    if (angka === null) {
        return 'netral';
    }

    if (angka >= 20) {
        return 'bahaya';
    }

    return angka > 0 ? 'waspada' : 'normal';
}

/** Kartu angka utama: label, nilai besar, jumlah anak, dan keterangan. */
function KartuPrevalensi({
    label,
    nilai,
    jumlah,
    keterangan,
    tingkat,
    ikon: Ikon,
}: {
    label: string;
    nilai: string;
    jumlah: string;
    keterangan: string;
    tingkat: 'bahaya' | 'waspada' | 'normal' | 'netral';
    ikon: LucideIcon;
}) {
    return (
        <div
            className={clsx(
                'flex min-w-0 flex-col gap-1.5 rounded-md border px-3 py-2.5 shadow-1',
                tingkat === 'bahaya' &&
                    'border-status-bahaya-teks/30 bg-status-bahaya-latar text-status-bahaya-teks',
                tingkat === 'waspada' &&
                    'border-status-waspada-teks/30 bg-status-waspada-latar text-status-waspada-teks',
                tingkat === 'normal' &&
                    'border-status-normal-teks/30 bg-status-normal-latar text-status-normal-teks',
                tingkat === 'netral' &&
                    'border-brand-200 bg-gradient-to-br from-brand-50 via-white to-brand-100 text-brand-900',
            )}
        >
            <p className="flex items-center gap-1.5 text-label-seksi tracking-[0.06em] uppercase">
                <Ikon aria-hidden="true" className="size-3.5 shrink-0" />
                <span className="line-clamp-2 leading-tight">{label}</span>
            </p>
            <p className="text-angka leading-none tabular-nums">{nilai}</p>
            <p className="text-keterangan font-bold">{jumlah}</p>
            <p className="text-keterangan opacity-90">{keterangan}</p>
        </div>
    );
}

/** Tabel satu kelompok disagregasi, dengan baris total di bawah. */
function TabelKelompok({
    judul,
    keterangan,
    baris,
}: {
    judul: string;
    keterangan: string;
    baris: Kelompok[];
}) {
    return (
        <div className="flex flex-col gap-1.5">
            <div>
                <h3 className="text-kecil font-bold text-ink-900">{judul}</h3>
                <p className="text-keterangan text-ink-600">{keterangan}</p>
            </div>

            <div className="overflow-x-auto rounded-md border border-brand-100">
                <table className="w-full min-w-[560px] border-separate border-spacing-0 text-left">
                    <caption className="sr-only">{judul}</caption>
                    <thead>
                        <tr className="bg-brand-50 text-label-seksi tracking-[0.06em] text-ink-600 uppercase">
                            <th scope="col" className="px-3 py-2 font-bold">
                                {judul}
                            </th>
                            <th
                                scope="col"
                                className="px-3 py-2 text-right font-bold"
                            >
                                Balita
                            </th>
                            <th
                                scope="col"
                                className="px-3 py-2 text-right font-bold"
                            >
                                Diukur
                            </th>
                            <th
                                scope="col"
                                className="px-3 py-2 text-right font-bold"
                            >
                                Pendek
                            </th>
                            <th
                                scope="col"
                                className="px-3 py-2 text-right font-bold"
                            >
                                Sangat pendek
                            </th>
                            <th
                                scope="col"
                                className="px-3 py-2 text-right font-bold"
                            >
                                Stunting
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        {baris.map((satu) => (
                            <tr key={satu.kunci}>
                                <th
                                    scope="row"
                                    className="border-t border-brand-100 px-3 py-2 text-kecil font-bold text-ink-900"
                                >
                                    {satu.label}
                                </th>
                                <td className="border-t border-brand-100 px-3 py-2 text-right text-kecil text-ink-900 tabular-nums">
                                    {satu.totalBalita}
                                </td>
                                <td className="border-t border-brand-100 px-3 py-2 text-right text-kecil text-ink-900 tabular-nums">
                                    {satu.diukur}
                                </td>
                                <td className="border-t border-brand-100 px-3 py-2 text-right text-kecil text-ink-900 tabular-nums">
                                    {satu.pendek}
                                </td>
                                <td className="border-t border-brand-100 px-3 py-2 text-right text-kecil text-ink-900 tabular-nums">
                                    {satu.sangatPendek}
                                </td>
                                <td className="border-t border-brand-100 px-3 py-2 text-right text-kecil font-bold text-ink-900 tabular-nums">
                                    {satu.stunting}
                                    <span className="ml-1 text-keterangan font-normal text-ink-600">
                                        ({persen(satu.persenStunting)})
                                    </span>
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
        </div>
    );
}

/**
 * Ringkasan Indikasi Stunting (indikator SDGs 2.2.1): prevalensi balita
 * pendek dan sangat pendek berdasarkan TB/U standar WHO 2005, dengan
 * disagregasi jenis kelamin, kelompok umur, dan wilayah RW. Aplikasi hanya
 * melakukan skrining; hasil bukan diagnosis.
 */
export default function IndikasiStunting({
    bulan,
    indikasiStunting: ringkasan,
}: Props) {
    const adaDisagregasi =
        ringkasan.jenisKelamin.length > 0 ||
        ringkasan.kelompokUmur.length > 0 ||
        ringkasan.dusun.length > 0;

    return (
        <>
            <Head title="Indikasi Stunting" />
            <div className="flex flex-col gap-4 desktop:max-w-3xl">
                <header className="relative isolate overflow-hidden rounded-lg bg-gradient-to-br from-brand-900 via-brand-800 to-brand-600 px-4 pt-4 pb-4 text-white shadow-2 tablet:px-5">
                    <span
                        aria-hidden="true"
                        className="pointer-events-none absolute -top-14 -right-10 size-40 rounded-pill bg-brand-300/20 blur-3xl"
                    />
                    <span
                        aria-hidden="true"
                        className="pointer-events-none absolute -bottom-16 -left-12 size-36 rounded-pill bg-brand-600/30 blur-3xl"
                    />

                    <div className="relative flex flex-wrap items-start justify-between gap-3">
                        <div className="min-w-0">
                            <p className="flex items-center gap-1.5 text-label-seksi tracking-[0.18em] text-brand-200 uppercase">
                                <Ruler
                                    aria-hidden="true"
                                    className="size-3.5"
                                />
                                SDGs 2.2.1 · TB/U WHO 2005
                            </p>
                            <h1 className="mt-1.5 text-judul-1 text-white desktop:text-display">
                                Indikasi Stunting
                            </h1>
                            <p className="mt-1 text-kecil text-brand-100">
                                Prevalensi balita pendek dan sangat pendek
                                berdasarkan tinggi badan menurut umur.
                            </p>
                        </div>
                        <TombolUnduhRekap
                            url={unduh.url({
                                query: { tahun: bulan.nilai.slice(0, 4) },
                            })}
                            tampilan="header"
                        />
                    </div>

                    <div className="relative mt-3 flex flex-wrap items-center gap-2">
                        <span className="inline-flex min-h-7 items-center gap-1.5 rounded-pill border border-white/15 bg-white/10 px-2.5 text-keterangan font-bold text-white backdrop-blur-sm">
                            <CalendarDays
                                aria-hidden="true"
                                className="size-3.5"
                            />
                            {bulan.label}
                        </span>
                        <span className="inline-flex min-h-7 items-center gap-1.5 rounded-pill border border-white/15 bg-white/10 px-2.5 text-keterangan font-bold text-brand-100 backdrop-blur-sm">
                            <Baby aria-hidden="true" className="size-3.5" />
                            {ringkasan.totalBalita} balita sasaran
                        </span>
                    </div>
                </header>

                <nav
                    aria-label="Pilih bulan ringkasan"
                    className="flex flex-wrap items-center justify-between gap-2"
                >
                    <TombolTautan
                        href={indikasiStunting({
                            query: { bulan: bulan.sebelumnya },
                        })}
                        varian="sekunder"
                        preserveScroll
                        className="gap-1 px-3 text-keterangan"
                    >
                        <ChevronLeft aria-hidden="true" className="size-4" />
                        Sebelumnya
                    </TombolTautan>
                    <p className="text-kecil font-bold text-ink-900">
                        {bulan.label}
                    </p>
                    {bulan.berikutnya !== null ? (
                        <TombolTautan
                            href={indikasiStunting({
                                query: { bulan: bulan.berikutnya },
                            })}
                            varian="sekunder"
                            preserveScroll
                            className="gap-1 px-3 text-keterangan"
                        >
                            Berikutnya
                            <ChevronRight
                                aria-hidden="true"
                                className="size-4"
                            />
                        </TombolTautan>
                    ) : (
                        <span className="text-keterangan text-ink-500">
                            Bulan berjalan
                        </span>
                    )}
                </nav>

                <Seksi
                    judul="Prevalensi stunting"
                    ikon={TriangleAlert}
                    aksi={
                        <span className="rounded-pill border border-brand-200 bg-brand-50 px-2 py-0.5 text-keterangan font-bold text-brand-700">
                            TB/U · WHO 2005
                        </span>
                    }
                >
                    <div className="flex flex-col gap-3 py-2.5">
                        <p className="text-kecil text-ink-700">
                            Klasifikasi TB/U: sangat pendek bila z-score &lt;
                            −3,0; pendek bila z-score −3,0 sampai &lt; −2,0.
                            Stunting adalah gabungan keduanya (z-score &lt;
                            −2,0).
                        </p>

                        <div className="grid grid-cols-2 gap-2 tablet:grid-cols-4">
                            <KartuPrevalensi
                                label="Prevalensi stunting"
                                nilai={persen(ringkasan.persenStunting)}
                                jumlah={`${ringkasan.stunting} dari ${ringkasan.diukur} balita diukur`}
                                keterangan="Pendek + sangat pendek."
                                tingkat={tingkatPrevalensi(
                                    ringkasan.persenStunting,
                                )}
                                ikon={TriangleAlert}
                            />
                            <KartuPrevalensi
                                label="Sangat pendek"
                                nilai={persen(ringkasan.persenSangatPendek)}
                                jumlah={`${ringkasan.sangatPendek} balita`}
                                keterangan="TB/U z-score < −3,0."
                                tingkat="bahaya"
                                ikon={Ruler}
                            />
                            <KartuPrevalensi
                                label="Pendek"
                                nilai={persen(ringkasan.persenPendek)}
                                jumlah={`${ringkasan.pendek} balita`}
                                keterangan="TB/U z-score −3,0 s/d < −2,0."
                                tingkat="waspada"
                                ikon={Scale}
                            />
                            <KartuPrevalensi
                                label="Cakupan ukur TB/U"
                                nilai={persen(ringkasan.persenCakupan)}
                                jumlah={`${ringkasan.diukur} dari ${ringkasan.totalBalita} balita sasaran`}
                                keterangan={`${ringkasan.belumDiukur} balita belum diukur.`}
                                tingkat="netral"
                                ikon={Users}
                            />
                        </div>

                        <Banner varian="info" judul="Cara membaca">
                            <p>
                                Prevalensi dihitung dari balita sasaran 0–59
                                bulan yang sudah memiliki ukuran TB/U sampai
                                akhir bulan, memakai pengukuran terakhir. Balita
                                yang belum diukur tidak dianggap normal dan
                                ditampilkan pada cakupan ukur.
                            </p>
                            <p className="mt-1">
                                Bila memakai seluruh balita sasaran sebagai
                                pembagi (rumus SDGs 2.2.1, JAB(5) pada waktu
                                yang sama): stunting{' '}
                                <strong>
                                    {persen(ringkasan.persenStuntingTotal)}
                                </strong>{' '}
                                dan sangat pendek{' '}
                                <strong>
                                    {persen(ringkasan.persenSangatPendekTotal)}
                                </strong>
                                .
                            </p>
                        </Banner>
                    </div>
                </Seksi>

                {adaDisagregasi && (
                    <Seksi judul="Disagregasi" ikon={Users}>
                        <div className="flex flex-col gap-5 py-3">
                            <TabelKelompok
                                judul="Jenis kelamin"
                                keterangan="Perbandingan balita laki-laki dan perempuan."
                                baris={ringkasan.jenisKelamin}
                            />
                            <TabelKelompok
                                judul="Kelompok umur"
                                keterangan="Kelompok 0–2 tahun (0–23 bulan) dan 2–4 tahun (24–59 bulan)."
                                baris={ringkasan.kelompokUmur}
                            />
                            {ringkasan.dusun.length > 0 && (
                                <TabelKelompok
                                    judul="Wilayah (RW)"
                                    keterangan="Sebaran stunting menurut RW tempat tinggal."
                                    baris={ringkasan.dusun}
                                />
                            )}
                        </div>
                    </Seksi>
                )}

                <p className="text-keterangan text-ink-600">
                    Aplikasi hanya melakukan skrining. Hasil ini bukan
                    diagnosis; balita pendek atau sangat pendek perlu dirujuk ke
                    puskesmas untuk konfirmasi tenaga kesehatan.
                </p>
            </div>
        </>
    );
}
