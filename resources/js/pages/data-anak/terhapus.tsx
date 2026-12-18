import { Head, router, useForm } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { Dialog } from '@/components/dasar/dialog';
import { IsianTeks } from '@/components/dasar/isian-teks';
import { KartuHasilAnak } from '@/components/dasar/kartu-hasil-anak';
import { Tombol, TombolTautan } from '@/components/dasar/tombol';
import { dataAnak } from '@/routes';
import { hapusPermanen, pulihkan } from '@/routes/data-anak';
import {
    hapusPermanen as hapusPermanenMassal,
    pulihkan as pulihkanMassal,
} from '@/routes/data-anak/terhapus';
import type { RingkasanAnak } from '@/types';

type AnakTerhapus = RingkasanAnak & {
    dihapusPada: string;
    dihapusOleh: string | null;
    sisaHari: number;
};

/**
 * Data anak terhapus (FR-53; keputusan pemilik produk: dibuka dari Data
 * Anak, khusus Ketua Kader). Dapat dipulihkan sebelum 30 hari, atau dihapus
 * permanen lebih awal setelah mengetik nama anak. Beberapa data dapat dipilih
 * lewat kotak centang untuk dipulihkan atau dihapus permanen sekaligus.
 */
export default function DataAnakTerhapus({ anak }: { anak: AnakTerhapus[] }) {
    const [memulihkan, setMemulihkan] = useState<number | null>(null);
    const [memprosesMassal, setMemprosesMassal] = useState(false);
    const [terpilih, setTerpilih] = useState<Set<number>>(() => new Set());
    const [targetHapus, setTargetHapus] = useState<AnakTerhapus | null>(null);
    const [dialogHapusMassal, setDialogHapusMassal] = useState(false);
    const hapus = useForm({ konfirmasi: '' });
    const hapusMassal = useForm({ konfirmasi: '' });
    const refPilihSemua = useRef<HTMLInputElement>(null);

    const namaCocok =
        targetHapus !== null &&
        hapus.data.konfirmasi.trim().toLocaleLowerCase('id') ===
            targetHapus.nama.trim().toLocaleLowerCase('id');
    const konfirmasiMassalCocok =
        hapusMassal.data.konfirmasi.trim().toLocaleUpperCase('id') ===
        'HAPUS PERMANEN';
    const semuaTerpilih =
        anak.length > 0 && terpilih.size === anak.length;
    const sebagianTerpilih =
        terpilih.size > 0 && terpilih.size < anak.length;

    useEffect(() => {
        if (refPilihSemua.current) {
            refPilihSemua.current.indeterminate = sebagianTerpilih;
        }
    }, [sebagianTerpilih]);

    function alihPilih(id: number) {
        setTerpilih((sebelumnya) => {
            const baru = new Set(sebelumnya);

            if (baru.has(id)) {
                baru.delete(id);
            } else {
                baru.add(id);
            }

            return baru;
        });
    }

    function alihPilihSemua() {
        setTerpilih(
            semuaTerpilih ? new Set() : new Set(anak.map((satu) => satu.id)),
        );
    }

    function pulihkanAnak(id: number) {
        setMemulihkan(id);
        router.post(
            pulihkan.url(id),
            {},
            { onFinish: () => setMemulihkan(null) },
        );
    }

    function pulihkanTerpilih() {
        setMemprosesMassal(true);
        router.post(
            pulihkanMassal.url(),
            { ids: [...terpilih] },
            {
                preserveScroll: true,
                onFinish: () => setMemprosesMassal(false),
                onSuccess: () => setTerpilih(new Set()),
            },
        );
    }

    function bukaDialogHapus(satu: AnakTerhapus) {
        setTargetHapus(satu);
        hapus.reset();
        hapus.clearErrors();
    }

    function tutupDialogHapus() {
        setTargetHapus(null);
        hapus.reset();
        hapus.clearErrors();
    }

    function bukaDialogHapusMassal() {
        setDialogHapusMassal(true);
        hapusMassal.reset();
        hapusMassal.clearErrors();
    }

    function tutupDialogHapusMassal() {
        setDialogHapusMassal(false);
        hapusMassal.reset();
        hapusMassal.clearErrors();
    }

    return (
        <>
            <Head title="Data anak terhapus" />
            <div className="flex flex-col gap-4 desktop:max-w-3xl">
                <header>
                    <TombolTautan
                        href={dataAnak()}
                        varian="tersier"
                        className="-ml-2"
                    >
                        ‹ Kembali
                    </TombolTautan>
                    <h1 className="text-judul-2 text-ink-900 desktop:text-judul-1">
                        Data anak terhapus
                    </h1>
                    <p className="text-teks text-ink-700">
                        Dapat dipulihkan sebelum 30 hari. Setelah itu data
                        terhapus permanen beserta riwayatnya. Anda juga dapat
                        menghapus permanen lebih awal.
                    </p>
                </header>

                {anak.length === 0 ? (
                    <p className="text-teks text-ink-700">
                        Tidak ada data anak yang terhapus.
                    </p>
                ) : (
                    <>
                        <div className="flex flex-wrap items-center justify-between gap-3 rounded-md border border-brand-100 bg-white px-3 py-2.5 shadow-1">
                            <label className="inline-flex min-h-target-min cursor-pointer items-center gap-2 text-teks font-bold text-ink-900">
                                <input
                                    ref={refPilihSemua}
                                    type="checkbox"
                                    checked={semuaTerpilih}
                                    onChange={alihPilihSemua}
                                    className="size-5 shrink-0 cursor-pointer accent-brand-700"
                                />
                                Pilih semua ({anak.length})
                            </label>

                            {terpilih.size > 0 && (
                                <div className="flex flex-wrap items-center gap-2">
                                    <span className="text-keterangan font-bold text-ink-600">
                                        {terpilih.size} dipilih
                                    </span>
                                    <Tombol
                                        varian="sekunder"
                                        className="h-10 min-h-10 px-3 text-kecil"
                                        memuat={memprosesMassal}
                                        teksMemuat="Memulihkan..."
                                        disabled={memulihkan !== null}
                                        onClick={pulihkanTerpilih}
                                    >
                                        Pulihkan terpilih
                                    </Tombol>
                                    <Tombol
                                        varian="bahaya"
                                        className="h-10 min-h-10 px-3 text-kecil"
                                        disabled={
                                            memulihkan !== null ||
                                            memprosesMassal
                                        }
                                        onClick={bukaDialogHapusMassal}
                                    >
                                        Hapus permanen terpilih
                                    </Tombol>
                                </div>
                            )}
                        </div>

                        <ul className="flex flex-col gap-3">
                            {anak.map((satu) => (
                                <li key={satu.id}>
                                    <div className="flex items-start gap-2">
                                        <label className="flex min-h-target-min min-w-target-min cursor-pointer items-start justify-center pt-3">
                                            <input
                                                type="checkbox"
                                                checked={terpilih.has(satu.id)}
                                                onChange={() =>
                                                    alihPilih(satu.id)
                                                }
                                                aria-label={`Pilih ${satu.nama}`}
                                                className="size-5 shrink-0 cursor-pointer accent-brand-700"
                                            />
                                        </label>
                                        <div className="min-w-0 flex-1">
                                            <KartuHasilAnak
                                                anak={satu}
                                                redupDiAntrean={false}
                                                catatan={
                                                    <>
                                                        Dihapus{' '}
                                                        {satu.dihapusPada}
                                                        {satu.dihapusOleh &&
                                                            ` oleh ${satu.dihapusOleh}`}
                                                        {' · '}
                                                        <span className="font-bold text-ink-900">
                                                            {satu.sisaHari === 0
                                                                ? 'Terhapus permanen malam ini'
                                                                : `Sisa ${satu.sisaHari} hari`}
                                                        </span>
                                                    </>
                                                }
                                                aksi={
                                                    <div className="flex w-full flex-wrap items-center gap-2">
                                                        <Tombol
                                                            varian="sekunder"
                                                            memuat={
                                                                memulihkan ===
                                                                satu.id
                                                            }
                                                            teksMemuat="Memulihkan..."
                                                            disabled={
                                                                memprosesMassal
                                                            }
                                                            onClick={() =>
                                                                pulihkanAnak(
                                                                    satu.id,
                                                                )
                                                            }
                                                        >
                                                            Pulihkan {satu.nama}
                                                        </Tombol>
                                                        <Tombol
                                                            varian="bahaya"
                                                            disabled={
                                                                memulihkan !==
                                                                    null ||
                                                                memprosesMassal
                                                            }
                                                            onClick={() =>
                                                                bukaDialogHapus(
                                                                    satu,
                                                                )
                                                            }
                                                        >
                                                            Hapus permanen
                                                        </Tombol>
                                                    </div>
                                                }
                                            />
                                        </div>
                                    </div>
                                </li>
                            ))}
                        </ul>
                    </>
                )}

                <Dialog
                    terbuka={targetHapus !== null}
                    onTutup={tutupDialogHapus}
                    judul={`Hapus permanen ${targetHapus?.nama ?? ''}?`}
                    labelBahaya="Hapus permanen"
                    bolehKonfirmasi={namaCocok}
                    memuat={hapus.processing}
                    onKonfirmasi={() => {
                        if (targetHapus === null) {
                            return;
                        }

                        hapus.delete(hapusPermanen.url(targetHapus.id), {
                            preserveScroll: true,
                            onSuccess: () => tutupDialogHapus(),
                        });
                    }}
                >
                    <p>
                        Data anak beserta seluruh riwayat kunjungan,
                        pengukuran, dan layanannya akan dihapus permanen dan
                        tidak dapat dipulihkan lagi.
                    </p>
                    {targetHapus !== null && (
                        <IsianTeks
                            id="isian-konfirmasi-permanen"
                            label={`Ketik nama anak untuk memastikan: ${targetHapus.nama}`}
                            autoComplete="off"
                            value={hapus.data.konfirmasi}
                            onChange={(event) =>
                                hapus.setData('konfirmasi', event.target.value)
                            }
                            galat={hapus.errors.konfirmasi}
                        />
                    )}
                </Dialog>

                <Dialog
                    terbuka={dialogHapusMassal}
                    onTutup={tutupDialogHapusMassal}
                    judul={`Hapus permanen ${terpilih.size} data anak?`}
                    labelBahaya="Hapus permanen"
                    bolehKonfirmasi={konfirmasiMassalCocok}
                    memuat={hapusMassal.processing}
                    onKonfirmasi={() => {
                        hapusMassal.transform(() => ({
                            ids: [...terpilih],
                            konfirmasi: hapusMassal.data.konfirmasi,
                        }));
                        hapusMassal.delete(hapusPermanenMassal.url(), {
                            preserveScroll: true,
                            onSuccess: () => {
                                setTerpilih(new Set());
                                tutupDialogHapusMassal();
                            },
                        });
                    }}
                >
                    <p>
                        Semua data anak yang dipilih beserta riwayat
                        kunjungan, pengukuran, dan layanannya akan dihapus
                        permanen dan tidak dapat dipulihkan lagi.
                    </p>
                    <IsianTeks
                        id="isian-konfirmasi-permanen-massal"
                        label='Ketik "HAPUS PERMANEN" untuk memastikan'
                        autoComplete="off"
                        value={hapusMassal.data.konfirmasi}
                        onChange={(event) =>
                            hapusMassal.setData(
                                'konfirmasi',
                                event.target.value,
                            )
                        }
                        galat={hapusMassal.errors.konfirmasi}
                    />
                </Dialog>
            </div>
        </>
    );
}
