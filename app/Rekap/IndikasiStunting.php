<?php

namespace App\Rekap;

use App\Enums\JenisKelamin;
use App\Gizi\HasilAntropometri;
use App\Models\Pengukuran;
use App\Support\Umur;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Ringkasan indikasi stunting balita untuk Data Posyandu (indikator SDGs
 * 2.2.1): prevalensi balita pendek dan sangat pendek berdasarkan TB/U
 * menurut standar WHO 2005.
 *
 * - Sangat pendek: z-score TB/U < -3,0.
 * - Pendek: -3,0 <= z-score TB/U < -2,0.
 * - Stunting: gabungan pendek dan sangat pendek (z-score < -2,0).
 *
 * Sasaran adalah balita 0–59 bulan pada akhir bulan, sama dengan S pada
 * SKDN. Status diambil dari pengukuran TB/U terakhir sampai akhir bulan.
 * Prevalensi dihitung dari balita yang memiliki ukuran TB/U terukur agar
 * anak yang belum diukur tidak dianggap normal; jumlah belum diukur
 * ditampilkan terpisah sebagai gambaran cakupan.
 *
 * @phpstan-type Kelompok array{kunci: string, label: string, totalBalita: int, diukur: int, belumDiukur: int, pendek: int, sangatPendek: int, stunting: int, normal: int, persenStunting: string|null, persenSangatPendek: string|null}
 * @phpstan-type Total array{totalBalita: int, diukur: int, belumDiukur: int, pendek: int, sangatPendek: int, stunting: int, normal: int}
 * @phpstan-type Ringkasan array{totalBalita: int, diukur: int, belumDiukur: int, pendek: int, sangatPendek: int, stunting: int, normal: int, persenStunting: string|null, persenSangatPendek: string|null, persenPendek: string|null, persenCakupan: string|null, persenStuntingTotal: string|null, persenSangatPendekTotal: string|null, jenisKelamin: list<Kelompok>, kelompokUmur: list<Kelompok>, dusun: list<Kelompok>}
 */
final class IndikasiStunting
{
    public readonly CarbonImmutable $awal;

    public readonly CarbonImmutable $akhir;

    public function __construct(CarbonInterface $bulan)
    {
        $this->awal = $bulan->toImmutable()->startOfMonth();
        $this->akhir = $this->awal->endOfMonth()->startOfDay();
    }

    /** @return Ringkasan */
    public function hitung(): array
    {
        $sasaran = Balita::pada($this->akhir)
            ->where('created_at', '<=', $this->akhir->endOfDay())
            ->get(['id', 'tanggal_lahir', 'jenis_kelamin', 'rw']);

        // Pengukuran TB/U terakhir setiap balita sampai akhir bulan.
        /** @var array<int, Pengukuran> $terakhir */
        $terakhir = [];

        Pengukuran::query()
            ->whereIn('anak_id', $sasaran->modelKeys())
            ->whereNotNull('pb_tb')
            ->whereDate('tanggal_ukur', '<=', $this->akhir->toDateString())
            ->orderBy('tanggal_ukur')
            ->orderBy('id')
            ->get()
            ->each(function (Pengukuran $ukur) use (&$terakhir): void {
                $terakhir[$ukur->anak_id] = $ukur;
            });

        $perJenisKelamin = $this->kerangka(array_map(
            fn (JenisKelamin $jk): array => ['kunci' => $jk->value, 'label' => $jk->label()],
            JenisKelamin::cases(),
        ));

        $perKelompokUmur = $this->kerangka([
            ['kunci' => '0-23', 'label' => '0–23 bulan (0–2 tahun)'],
            ['kunci' => '24-59', 'label' => '24–59 bulan (2–4 tahun)'],
        ]);

        $kunciDusun = $sasaran
            ->map(fn ($anak) => $anak->rw === null || $anak->rw === '' ? '—' : (string) $anak->rw)
            ->unique()
            ->sort()
            ->values();

        $perDusun = $this->kerangka($kunciDusun
            ->map(fn (string $rw): array => [
                'kunci' => $rw,
                'label' => $rw === '—' ? 'Belum diisi' : "RW {$rw}",
            ])
            ->all());

        /** @var Total $total */
        $total = [
            'totalBalita' => 0,
            'diukur' => 0,
            'belumDiukur' => 0,
            'pendek' => 0,
            'sangatPendek' => 0,
            'stunting' => 0,
            'normal' => 0,
        ];

        foreach ($sasaran as $anak) {
            $umurBulan = Umur::bulanPenuh($anak->tanggal_lahir, $this->akhir);
            $kunciUmur = $umurBulan < 24 ? '0-23' : '24-59';
            $kunciKelamin = $anak->jenis_kelamin->value;
            $kunciRw = $anak->rw === null || $anak->rw === '' ? '—' : (string) $anak->rw;

            $barisJenisKelamin = $perJenisKelamin[$kunciKelamin];
            $barisKelompokUmur = $perKelompokUmur[$kunciUmur];
            $barisDusun = $perDusun[$kunciRw];

            $total['totalBalita']++;
            $barisJenisKelamin['totalBalita']++;
            $barisKelompokUmur['totalBalita']++;
            $barisDusun['totalBalita']++;

            $ukur = $terakhir[$anak->id] ?? null;
            $z = $ukur === null
                ? null
                : HasilAntropometri::riwayat($anak, $ukur)['zscore']['pb_tb_u'];

            if ($z === null) {
                $total['belumDiukur']++;
                $barisJenisKelamin['belumDiukur']++;
                $barisKelompokUmur['belumDiukur']++;
                $barisDusun['belumDiukur']++;
            } else {
                $kategori = match (true) {
                    $z < -3 => 'sangatPendek',
                    $z < -2 => 'pendek',
                    default => 'normal',
                };

                $total = self::tambahTotal($total, $kategori);
                $barisJenisKelamin = self::tambahKelompok($barisJenisKelamin, $kategori);
                $barisKelompokUmur = self::tambahKelompok($barisKelompokUmur, $kategori);
                $barisDusun = self::tambahKelompok($barisDusun, $kategori);
            }

            $perJenisKelamin[$kunciKelamin] = $barisJenisKelamin;
            $perKelompokUmur[$kunciUmur] = $barisKelompokUmur;
            $perDusun[$kunciRw] = $barisDusun;
        }

        return [
            'totalBalita' => $total['totalBalita'],
            'diukur' => $total['diukur'],
            'belumDiukur' => $total['belumDiukur'],
            'pendek' => $total['pendek'],
            'sangatPendek' => $total['sangatPendek'],
            'stunting' => $total['stunting'],
            'normal' => $total['normal'],
            'persenStunting' => RekapBulanan::persen($total['stunting'], $total['diukur']),
            'persenSangatPendek' => RekapBulanan::persen($total['sangatPendek'], $total['diukur']),
            'persenPendek' => RekapBulanan::persen($total['pendek'], $total['diukur']),
            'persenCakupan' => RekapBulanan::persen($total['diukur'], $total['totalBalita']),
            // Pembagi seluruh balita sasaran, sesuai rumus SDGs 2.2.1
            // (JAB(5) pada waktu yang sama), ditampilkan sebagai pembanding.
            'persenStuntingTotal' => RekapBulanan::persen($total['stunting'], $total['totalBalita']),
            'persenSangatPendekTotal' => RekapBulanan::persen($total['sangatPendek'], $total['totalBalita']),
            'jenisKelamin' => $this->finalisasi($perJenisKelamin),
            'kelompokUmur' => $this->finalisasi($perKelompokUmur),
            'dusun' => $this->finalisasi($perDusun),
        ];
    }

    /**
     * @param  array<int, array{kunci: string, label: string}>  $daftar
     * @return array<string, Kelompok>
     */
    private function kerangka(array $daftar): array
    {
        $hasil = [];

        foreach ($daftar as $satu) {
            $hasil[$satu['kunci']] = [
                'kunci' => $satu['kunci'],
                'label' => $satu['label'],
                'totalBalita' => 0,
                'diukur' => 0,
                'belumDiukur' => 0,
                'pendek' => 0,
                'sangatPendek' => 0,
                'stunting' => 0,
                'normal' => 0,
                'persenStunting' => null,
                'persenSangatPendek' => null,
            ];
        }

        return $hasil;
    }

    /**
     * @param  Total  $baris
     * @return Total
     */
    private static function tambahTotal(array $baris, string $kategori): array
    {
        $baris['diukur']++;

        if ($kategori === 'sangatPendek') {
            $baris['sangatPendek']++;
            $baris['stunting']++;
        } elseif ($kategori === 'pendek') {
            $baris['pendek']++;
            $baris['stunting']++;
        } else {
            $baris['normal']++;
        }

        return $baris;
    }

    /**
     * @param  Kelompok  $baris
     * @return Kelompok
     */
    private static function tambahKelompok(array $baris, string $kategori): array
    {
        $baris['diukur']++;

        if ($kategori === 'sangatPendek') {
            $baris['sangatPendek']++;
            $baris['stunting']++;
        } elseif ($kategori === 'pendek') {
            $baris['pendek']++;
            $baris['stunting']++;
        } else {
            $baris['normal']++;
        }

        return $baris;
    }

    /**
     * @param  array<string, Kelompok>  $kelompok
     * @return list<Kelompok>
     */
    private function finalisasi(array $kelompok): array
    {
        $hasil = [];

        foreach ($kelompok as $baris) {
            $baris['persenStunting'] = RekapBulanan::persen($baris['stunting'], $baris['diukur']);
            $baris['persenSangatPendek'] = RekapBulanan::persen($baris['sangatPendek'], $baris['diukur']);
            $hasil[] = $baris;
        }

        return $hasil;
    }
}
