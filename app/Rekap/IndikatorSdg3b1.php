<?php

namespace App\Rekap;

use App\Enums\JenisLayanan;
use App\Models\Anak;
use App\Models\Layanan;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;

/**
 * Indikator SDGs 3.b.1*: proporsi target populasi yang telah memperoleh
 * vaksin program nasional. Setiap vaksin dilaporkan terpisah dengan rumus
 * cakupan = jumlah anak kelompok umur yang pernah menerima dosis tersebut
 * ÷ jumlah anak kelompok umur × 100%.
 *
 * Kelompok umur dihitung pada akhir periode (`sampai`). Dosis dihitung bila
 * tercatat sampai tanggal itu, termasuk riwayat Buku KIA; tanggal mulai
 * periode tidak membatasi riwayat dosis karena indikator memakai kata
 * "pernah mendapat".
 *
 * HPV belum tersedia: data anak di aplikasi hanya 0–59 bulan dan vaksin HPV
 * belum ada dalam jadwal imunisasi, sehingga tidak dihitung agar tidak
 * mengarang angka.
 *
 * @phpstan-type Indikator array{kunci: string, nama: string, definisi: string, kelompokUmur: string, dosis: string|null, pembilang: int, penyebut: int, cakupan: string|null, tersedia: bool, keterangan: string|null}
 */
final class IndikatorSdg3b1
{
    public function __construct(public readonly CarbonInterface $sampai) {}

    /** @return list<Indikator> */
    public function hitung(): array
    {
        $sampai = $this->sampai->toImmutable()->startOfDay();

        return [
            $this->satu(
                'dpt3',
                'Cakupan DPT3',
                'Persentase bayi usia 12–23 bulan yang menerima 3 dosis vaksin DPT.',
                '12–23 bulan',
                'DPT-HB-Hib 3',
                12,
                23,
                $sampai,
            ),
            $this->satu(
                'campak2',
                'Cakupan Campak2',
                'Persentase anak usia 24–36 bulan yang menerima dua dosis vaksin campak.',
                '24–36 bulan',
                'MR 2',
                24,
                36,
                $sampai,
            ),
            $this->satu(
                'pcv2',
                'Cakupan PCV2',
                'Persentase bayi usia 12–23 bulan yang menerima vaksin PCV dosis kedua.',
                '12–23 bulan',
                'PCV 2',
                12,
                23,
                $sampai,
            ),
            [
                'kunci' => 'hpv',
                'nama' => 'Cakupan HPV',
                'definisi' => 'Persentase anak perempuan usia 11–12 tahun yang menerima vaksin HPV.',
                'kelompokUmur' => '11–12 tahun',
                'dosis' => null,
                'pembilang' => 0,
                'penyebut' => 0,
                'cakupan' => null,
                'tersedia' => false,
                'keterangan' => 'Belum tersedia: data anak di aplikasi hanya 0–59 bulan dan vaksin HPV belum ada dalam jadwal imunisasi.',
            ],
        ];
    }

    /** @return Indikator */
    private function satu(
        string $kunci,
        string $nama,
        string $definisi,
        string $kelompokUmur,
        string $dosis,
        int $umurMin,
        int $umurMaks,
        CarbonImmutable $sampai,
    ): array {
        $anak = $this->anakUmur($umurMin, $umurMaks, $sampai);
        $penyebut = $anak->count();

        $pembilang = $penyebut === 0 ? 0 : Layanan::query()
            ->where('jenis', JenisLayanan::Imunisasi)
            ->where('detail', $dosis)
            ->whereIn('anak_id', $anak->modelKeys())
            ->whereDate('tanggal', '<=', $sampai->toDateString())
            ->distinct()
            ->count('anak_id');

        return [
            'kunci' => $kunci,
            'nama' => $nama,
            'definisi' => $definisi,
            'kelompokUmur' => $kelompokUmur,
            'dosis' => $dosis,
            'pembilang' => $pembilang,
            'penyebut' => $penyebut,
            'cakupan' => RekapBulanan::persen($pembilang, $penyebut),
            'tersedia' => true,
            'keterangan' => null,
        ];
    }

    /**
     * Anak berumur umurMin sampai umurMaks bulan penuh pada tanggal sampai.
     *
     * @return Collection<int, Anak>
     */
    private function anakUmur(int $umurMin, int $umurMaks, CarbonImmutable $sampai): Collection
    {
        return Anak::query()
            ->where('kategori', 'balita')
            ->whereDate('tanggal_lahir', '<=', $sampai->subMonthsNoOverflow($umurMin)->toDateString())
            ->whereDate('tanggal_lahir', '>', $sampai->subMonthsNoOverflow($umurMaks + 1)->toDateString())
            ->get(['id']);
    }
}
