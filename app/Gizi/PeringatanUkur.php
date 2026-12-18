<?php

namespace App\Gizi;

use App\Models\Pengukuran;
use App\Support\Tanggal;

/**
 * Peringatan lunak nilai ukur: nilai di luar batas wajar (merah) dan
 * perubahan antar kunjungan yang mencolok (kuning). Peringatan tidak
 * menghalangi penyimpanan, tetapi ditampilkan di Meja 2 dan Data Anak.
 */
final class PeringatanUkur
{
    /** @var array<string, array{0: float, 1: float, 2: string, 3: string}> */
    public const BATAS = [
        'bb' => [1.0, 35.0, 'kg', 'Berat badan'],
        'pb_tb' => [40.0, 130.0, 'cm', 'Panjang/tinggi badan'],
        'lila' => [7.0, 25.0, 'cm', 'Lingkar lengan atas'],
        'lk' => [28.0, 60.0, 'cm', 'Lingkar kepala'],
    ];

    /**
     * @return list<array{tingkat: 'bahaya'|'waspada', kolom: string, pesan: string}>
     */
    public static function untuk(
        ?float $bb,
        ?float $pbTb,
        ?float $lila,
        ?float $lk,
        ?float $bbLalu = null,
        ?float $pbTbLalu = null,
        ?string $tanggalLalu = null,
    ): array {
        $nilai = compact('bb', 'pbTb', 'lila', 'lk');
        $kolom = ['bb' => 'bb', 'pbTb' => 'pb_tb', 'lila' => 'lila', 'lk' => 'lk'];
        $peringatan = [];

        foreach ($kolom as $kunci => $namaKolom) {
            $angka = $nilai[$kunci];

            if ($angka === null) {
                continue;
            }

            [$min, $maks, $satuan, $label] = self::BATAS[$namaKolom];

            if ($angka < $min || $angka > $maks) {
                $peringatan[] = [
                    'tingkat' => 'bahaya',
                    'kolom' => $namaKolom,
                    'pesan' => sprintf(
                        '%s %s %s di luar batas wajar %s–%s %s.',
                        $label,
                        self::angka($angka),
                        $satuan,
                        self::angka($min),
                        self::angka($maks),
                        $satuan,
                    ),
                ];
            }
        }

        if ($bb !== null && $bbLalu !== null && $bbLalu > 0) {
            $selisih = $bb - $bbLalu;
            $persen = abs($selisih) / $bbLalu;

            if ($persen > 0.2) {
                $peringatan[] = [
                    'tingkat' => 'waspada',
                    'kolom' => 'bb',
                    'pesan' => sprintf(
                        'BB %s %s kg (%d%%) sejak %s.',
                        $selisih > 0 ? 'naik' : 'turun',
                        self::angka(abs($selisih)),
                        (int) round($persen * 100),
                        $tanggalLalu ?? 'kunjungan sebelumnya',
                    ),
                ];
            }
        }

        if ($pbTb !== null && $pbTbLalu !== null && $pbTbLalu - $pbTb > 1) {
            $peringatan[] = [
                'tingkat' => 'waspada',
                'kolom' => 'pb_tb',
                'pesan' => sprintf(
                    'Panjang/tinggi badan turun %s cm sejak %s.',
                    self::angka($pbTbLalu - $pbTb),
                    $tanggalLalu ?? 'kunjungan sebelumnya',
                ),
            ];
        }

        return $peringatan;
    }

    /**
     * @return list<array{tingkat: 'bahaya'|'waspada', kolom: string, pesan: string}>
     */
    public static function untukPengukuran(Pengukuran $ukur, ?Pengukuran $sebelumnya = null): array
    {
        $angka = fn (?string $nilai): ?float => $nilai === null || $nilai === '' ? null : (float) $nilai;

        return self::untuk(
            $angka($ukur->bb),
            $angka($ukur->pb_tb),
            $angka($ukur->lila),
            $angka($ukur->lk),
            $sebelumnya === null ? null : $angka($sebelumnya->bb),
            $sebelumnya === null ? null : $angka($sebelumnya->pb_tb),
            $sebelumnya === null ? null : Tanggal::singkat($sebelumnya->tanggal_ukur),
        );
    }

    /**
     * Ringkasan untuk dikirim ke tampilan Data Anak.
     *
     * @param  list<array{tingkat: string, kolom: string, pesan: string}>  $peringatan
     * @return array{tingkat: 'bahaya'|'waspada', jumlah: int, pesan: list<string>}|null
     */
    public static function ringkas(array $peringatan): ?array
    {
        if ($peringatan === []) {
            return null;
        }

        $tingkat = collect($peringatan)->contains(fn (array $satu) => $satu['tingkat'] === 'bahaya')
            ? 'bahaya'
            : 'waspada';

        return [
            'tingkat' => $tingkat,
            'jumlah' => count($peringatan),
            'pesan' => array_map(fn (array $satu) => $satu['pesan'], $peringatan),
        ];
    }

    /**
     * Nilai pengukuran di luar batas wajar tanpa membandingkan kunjungan.
     */
    public static function diLuarBatas(?float $bb, ?float $pbTb, ?float $lila, ?float $lk): bool
    {
        foreach (self::untuk($bb, $pbTb, $lila, $lk) as $satu) {
            if ($satu['tingkat'] === 'bahaya') {
                return true;
            }
        }

        return false;
    }

    private static function angka(float $angka): string
    {
        return rtrim(rtrim(number_format($angka, 2, ',', ''), '0'), ',');
    }
}
