import { Link, usePage } from '@inertiajs/react';
import {
    ArrowLeftRight,
    BookOpen,
    Building2,
    ClipboardList,
    House,
    LayoutGrid,
    LogOut,
    Ruler,
    Syringe,
    UserCog,
    Users,
} from 'lucide-react';
import type { ReactNode } from 'react';
import { KepalaAplikasi } from '@/components/dasar/kepala-aplikasi';
import {
    NavigasiBawah,
    NavigasiRel,
    Sidebar,
} from '@/components/dasar/navigasi';
import type { ItemNavigasi } from '@/components/dasar/navigasi';
import {
    beranda,
    dataAnak,
    dataPosyandu,
    gantiSandi,
    indikasiStunting,
    lainnya,
    logout,
    meja,
    panduanKia,
    pengaturanAkun,
    pilihMeja,
    rekapImunisasi,
} from '@/routes';

/**
 * Tata letak setelah masuk (DESIGN bab 9, PRD 8.2): navigasi bawah di
 * ponsel, rel samping di tablet, sidebar 232 px di desktop. Margin tepi
 * 16/24/32 px. Tautan "Lewati ke konten" pertama kali difokus (bab 10.3).
 *
 * Layar meja (antrean dan layar anak) mengatur margin sendiri lewat
 * TataLetakMeja; layar anak di ponsel penuh tanpa navigasi bawah.
 */
export default function TataLetakAplikasi({
    children,
}: {
    children: ReactNode;
}) {
    const { url, props, component } = usePage();
    const layarMeja =
        component === 'meja/antrean' || component.startsWith('kunjungan/');
    const layarAnak = component.startsWith('kunjungan/');
    const { mejaAktif, namaPosyandu, bolehKelolaAkun, name } = props;
    const path = url.split('?')[0];
    const aktif = (href: string) => path === href;
    // Layar turunan (detail, ubah) tetap menandai menu induknya.
    const diBawah = (href: string) =>
        aktif(href) || path.startsWith(`${href}/`);

    const urlMeja = mejaAktif ? meja(mejaAktif.nomor).url : pilihMeja().url;
    const diMeja = path.startsWith('/meja/') || layarAnak;
    const diLainnya = [
        lainnya(),
        rekapImunisasi(),
        dataPosyandu(),
        panduanKia(),
        pengaturanAkun(),
        gantiSandi(),
    ]
        .map((rute) => rute.url)
        .some(diBawah);

    const itemUtama: ItemNavigasi[] = [
        {
            label: 'Beranda',
            href: beranda().url,
            ikon: House,
            aktif: aktif(beranda().url),
        },
        { label: 'Meja', href: urlMeja, ikon: ClipboardList, aktif: diMeja },
        {
            label: 'Data Anak',
            href: dataAnak().url,
            ikon: Users,
            aktif: diBawah(dataAnak().url),
        },
        {
            label: 'Indikasi Stunting',
            labelPendek: 'Stunting',
            href: indikasiStunting().url,
            ikon: Ruler,
            aktif: diBawah(indikasiStunting().url),
        },
        {
            label: 'Lainnya',
            href: lainnya().url,
            ikon: LayoutGrid,
            aktif: diLainnya,
        },
    ];

    const itemSidebar: ItemNavigasi[] = [
        {
            label: 'Beranda',
            href: beranda().url,
            ikon: House,
            aktif: aktif(beranda().url),
        },
        {
            label: mejaAktif
                ? `Meja ${mejaAktif.nomor} · ${mejaAktif.tahap}`
                : 'Meja',
            href: urlMeja,
            ikon: ClipboardList,
            aktif: diMeja,
        },
        {
            label: 'Data Anak',
            href: dataAnak().url,
            ikon: Users,
            aktif: diBawah(dataAnak().url),
        },
        {
            label: 'Rekap Imunisasi',
            href: rekapImunisasi().url,
            ikon: Syringe,
            aktif: aktif(rekapImunisasi().url),
        },
        {
            label: 'Indikasi Stunting',
            href: indikasiStunting().url,
            ikon: Ruler,
            aktif: diBawah(indikasiStunting().url),
        },
        {
            label: 'Data Posyandu',
            href: dataPosyandu().url,
            ikon: Building2,
            aktif: diBawah(dataPosyandu().url),
        },
        {
            label: 'Panduan KIA',
            href: panduanKia().url,
            ikon: BookOpen,
            aktif: aktif(panduanKia().url),
        },
        ...(bolehKelolaAkun
            ? [
                  {
                      label: 'Pengaturan Akun',
                      href: pengaturanAkun().url,
                      ikon: UserCog,
                      aktif: diBawah(pengaturanAkun().url),
                  },
              ]
            : []),
    ];

    const kelasAksiSidebar =
        'flex min-h-target-min w-full cursor-pointer items-center gap-3 rounded-md px-3 text-left text-teks text-ink-700 transition-colors hover:bg-ink-100 hover:text-ink-900 active:bg-ink-200';

    return (
        <div className="toast-di-atas-navigasi min-h-dvh bg-paper">
            <a
                href="#konten"
                className="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:rounded-md focus:bg-white focus:px-4 focus:py-3 focus:text-teks focus:font-bold"
            >
                Lewati ke konten
            </a>

            <Sidebar
                judul={namaPosyandu ?? name}
                item={itemSidebar}
                kaki={
                    <>
                        <Link href={pilihMeja()} className={kelasAksiSidebar}>
                            <ArrowLeftRight
                                aria-hidden="true"
                                className="size-5 shrink-0"
                            />
                            Ganti meja
                        </Link>
                        <Link
                            href={logout()}
                            as="button"
                            className={kelasAksiSidebar}
                        >
                            <LogOut
                                aria-hidden="true"
                                className="size-5 shrink-0"
                            />
                            Keluar
                        </Link>
                    </>
                }
            />
            <NavigasiRel item={itemUtama} />
            {!layarAnak && <NavigasiBawah item={itemUtama} />}

            <div className="flex min-h-dvh flex-col tablet:pl-24 desktop:pl-sidebar">
                <KepalaAplikasi
                    judul={namaPosyandu ?? name}
                    mejaNomor={mejaAktif?.nomor}
                />

                <main
                    id="konten"
                    className={
                        layarMeja
                            ? 'flex flex-1 flex-col'
                            : 'flex flex-1 flex-col px-4 pt-5 pb-19 tablet:px-5 tablet:pb-0 desktop:px-6 desktop:pt-6 desktop:pb-6'
                    }
                >
                    {children}
                </main>
            </div>
        </div>
    );
}
