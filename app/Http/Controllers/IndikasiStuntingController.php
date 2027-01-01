<?php

namespace App\Http\Controllers;

use App\Ekspor\BerkasRekap;
use App\Rekap\IndikasiStunting;
use App\Support\Tanggal;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Ringkasan Indikasi Stunting (indikator SDGs 2.2.1): prevalensi balita
 * pendek dan sangat pendek berdasarkan TB/U standar WHO 2005, beserta
 * disagregasi jenis kelamin, kelompok umur, dan wilayah RW.
 *
 * Halaman ini berdiri sendiri, terpisah dari Data Posyandu, agar angka
 * prevalensi stunting mudah ditemukan dan dibaca. Aplikasi hanya melakukan
 * skrining; hasil bukan diagnosis.
 */
class IndikasiStuntingController extends Controller
{
    public function index(Request $request): Response
    {
        $bulan = $this->bulan($request->query('bulan'));
        $bulanIni = CarbonImmutable::today()->startOfMonth();

        return Inertia::render('indikasi-stunting/index', [
            'bulan' => [
                'nilai' => $bulan->format('Y-m'),
                'label' => Tanggal::bulan($bulan),
                'sebelumnya' => $bulan->subMonthNoOverflow()->format('Y-m'),
                'berikutnya' => $bulan->lessThan($bulanIni) ? $bulan->addMonthNoOverflow()->format('Y-m') : null,
            ],
            'indikasiStunting' => (new IndikasiStunting($bulan))->hitung(),
        ]);
    }

    /**
     * Unduh ringkasan indikasi stunting satu tahun (FR-63, PRD 7.3):
     * satu baris per bulan, Januari sampai Desember atau sampai bulan
     * berjalan untuk tahun ini. Tahun yang tidak sah memakai tahun berjalan.
     */
    public function unduh(Request $request): StreamedResponse
    {
        $bulanIni = CarbonImmutable::today()->startOfMonth();
        $tahun = $request->query('tahun');
        $tahun = is_string($tahun) && preg_match('/^\d{4}$/', $tahun) === 1
            && (int) $tahun >= 2000 && (int) $tahun <= $bulanIni->year
            ? (int) $tahun
            : $bulanIni->year;

        $baris = [];

        for ($bulan = CarbonImmutable::create($tahun, 1, 1); $bulan <= $bulanIni && $bulan->year === $tahun; $bulan = $bulan->addMonthNoOverflow()) {
            $stunting = (new IndikasiStunting($bulan))->hitung();
            $baris[] = [
                Tanggal::bulan($bulan),
                $stunting['totalBalita'],
                $stunting['diukur'],
                $stunting['belumDiukur'],
                $stunting['pendek'],
                $stunting['sangatPendek'],
                $stunting['stunting'],
                BerkasRekap::persen($stunting['persenStunting']),
                BerkasRekap::persen($stunting['persenSangatPendek']),
            ];
        }

        return BerkasRekap::unduh('indikasi-stunting', [
            'Bulan', 'Balita sasaran', 'Diukur TB/U', 'Belum diukur',
            'Pendek (anak)', 'Sangat pendek (anak)', 'Stunting (anak)',
            'Stunting (%)', 'Sangat pendek (%)',
        ], $baris);
    }

    /**
     * Bulan rekap dari query "YYYY-MM"; bawaan dan batas atasnya bulan
     * berjalan (DESIGN 6.5: rekap bulan berjalan).
     */
    private function bulan(mixed $nilai): CarbonImmutable
    {
        $bulanIni = CarbonImmutable::today()->startOfMonth();

        if (! is_string($nilai) || preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $nilai, $cocok) !== 1) {
            return $bulanIni;
        }

        $bulan = CarbonImmutable::create((int) $cocok[1], (int) $cocok[2], 1);

        return $bulan === null || $bulan->greaterThan($bulanIni) || $bulan->year < 2000 ? $bulanIni : $bulan;
    }
}
