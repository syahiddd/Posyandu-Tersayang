<?php

namespace App\Ekspor;

use DateTimeInterface;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Border;
use OpenSpout\Common\Entity\Style\BorderName;
use OpenSpout\Common\Entity\Style\BorderPart;
use OpenSpout\Common\Entity\Style\BorderWidth;
use OpenSpout\Common\Entity\Style\CellAlignment;
use OpenSpout\Common\Entity\Style\CellVerticalAlignment;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\AutoFilter;
use OpenSpout\Writer\XLSX\Entity\SheetView;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Options\PageOrientation;
use OpenSpout\Writer\XLSX\Options\PageSetup;
use OpenSpout\Writer\XLSX\Options\PaperSize;
use OpenSpout\Writer\XLSX\Properties;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Rekap Excel untuk FR-54, FR-58 dan FR-63. Nomor identitas tetap berupa teks. */
final class BerkasRekap
{
    /**
     * @param  non-empty-list<string>  $kepala
     * @param  iterable<array<int, string|int|float|DateTimeInterface|null>>  $baris
     * @param  list<string|int|null>  $jumlah
     */
    public static function unduh(string $jenis, array $kepala, iterable $baris, array $jumlah = []): StreamedResponse
    {
        $nama = $jenis.'_'.today()->format('d-m-Y').'.xlsx';
        $judul = ucwords(str_replace('-', ' ', $jenis));

        return response()->streamDownload(function () use ($judul, $kepala, $baris, $jumlah) {
            $penulis = new Writer(new Options(
                DEFAULT_ROW_HEIGHT: 22,
                pageSetup: new PageSetup(PageOrientation::LANDSCAPE, PaperSize::A4, fitToHeight: 0, fitToWidth: 1),
                properties: new Properties(title: $judul, creator: 'Posyandu Tersayang'),
            ));
            $penulis->openToFile('php://output');

            try {
                $lembar = $penulis->getCurrentSheet();
                $lembar->setName($judul);
                $lembar->setSheetView(new SheetView(freezeRow: 2, freezeColumn: 'B'));
                $lembar->setPrintTitleRows('$1:$1');

                foreach ($kepala as $i => $label) {
                    $lembar->setColumnWidth(self::lebar($label), $i + 1);
                }

                $dasar = self::gayaDasar();
                $tebal = $dasar->withFontBold(true)->withCellAlignment(CellAlignment::CENTER);
                $judulKolom = $tebal->withFontColor('FFFFFF')->withBackgroundColor('6B3B52');
                $penulis->addRow(Row::fromValuesWithStyle($kepala, $judulKolom, height: 32, detectFormulas: false));

                $warna = [$dasar->withBackgroundColor('FFFFFF'), $dasar->withBackgroundColor('FCF2F6')];
                $terakhir = 1;
                foreach ($baris as $data) {
                    $gaya = $warna[($terakhir - 1) % 2];
                    $penulis->addRow(self::baris($kepala, $data, $gaya));
                    $terakhir++;
                }

                // Baris jumlah tidak ikut disortir atau disembunyikan oleh filter.
                $lembar->setAutoFilter(new AutoFilter(0, 1, count($kepala) - 1, $terakhir));
                if ($jumlah !== []) {
                    $penulis->addRow(Row::fromValuesWithStyle($jumlah, $tebal->withBackgroundColor('F2DCE6'), height: 26, detectFormulas: false));
                }
            } finally {
                $penulis->close();
            }
        }, $nama, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /** Ubah angka tampilan seperti "66,7" ke nilai persentase Excel. */
    public static function persen(?string $nilai): ?float
    {
        return $nilai === null ? null : round((float) str_replace(',', '.', $nilai) / 100, 3);
    }

    private static function gayaDasar(): Style
    {
        return new Style(
            fontColor: '362737',
            cellVerticalAlignment: CellVerticalAlignment::CENTER,
            shouldWrapText: true,
            border: new Border(...array_map(
                fn (BorderName $sisi) => new BorderPart($sisi, 'C9B5C1', BorderWidth::THIN),
                BorderName::cases(),
            )),
        );
    }

    /**
     * @param  list<string>  $kepala
     * @param  array<int, string|int|float|DateTimeInterface|null>  $data
     */
    private static function baris(array $kepala, array $data, Style $gaya): Row
    {
        $tengah = $gaya->withCellAlignment(CellAlignment::CENTER);
        $kolom = [];
        foreach ($data as $i => $nilai) {
            $kolom[$i] = match (true) {
                $nilai instanceof DateTimeInterface => $tengah->withFormat('dd/mm/yyyy'),
                is_float($nilai) && str_ends_with($kepala[$i], '(%)') => $tengah->withFormat('0.0%'),
                is_int($nilai), is_float($nilai) => $tengah,
                default => $gaya,
            };
        }

        // Nama atau alamat yang diawali "=" juga harus tetap berupa teks.
        return Row::fromValuesWithStyles($data, $kolom, detectFormulas: false);
    }

    private static function lebar(string $label): int
    {
        return match ($label) {
            'Nama', 'Nama Ibu', 'Nama Ayah', 'Tempat Lahir' => 26,
            'Alamat' => 40,
            'NIK', 'NIK Ibu', 'NIK Ayah', 'No KK', 'No HP' => 23,
            'Bulan' => 21,
            'S', 'K', 'D', 'N', 'RT', 'RW' => 9,
            default => max(16, mb_strlen($label) + 6),
        };
    }
}
