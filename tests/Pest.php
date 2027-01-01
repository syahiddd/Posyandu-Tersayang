<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use OpenSpout\Reader\XLSX\Reader;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

// Tes Unit hanya butuh aplikasi Laravel (mis. config()), tanpa basis data.
pest()->extend(TestCase::class)->in('Unit');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/** Baca kembali sel Excel untuk memastikan tiap nilai berada di kolom yang tepat. */
function bacaRekap(TestResponse $respons, ?string $nama = null): array
{
    $respons->assertOk()
        ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
        ->assertDownload($nama);

    $path = tempnam(sys_get_temp_dir(), 'rekap-');
    $pembaca = new Reader;
    try {
        file_put_contents($path, $respons->streamedContent());
        // Periksa XML asli karena pembaca menebak rumus dari awalan "="
        // meskipun nilai disimpan sebagai teks biasa.
        $zip = new ZipArchive;
        $zip->open($path);
        $xml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $gaya = $zip->getFromName('xl/styles.xml');
        $zip->close();
        expect($xml)->not->toMatch('/<f[ >]/')
            ->toContain('topLeftCell="B2"', '<autoFilter ');

        foreach (['left', 'right', 'top', 'bottom'] as $sisi) {
            expect($gaya)->toContain('<'.$sisi.' style="thin"');
        }

        $pembaca->open($path);
        $hasil = [];
        foreach ($pembaca->getSheetIterator() as $lembar) {
            foreach ($lembar->getRowIterator() as $baris) {
                $isi = [];
                foreach ($baris->cells as $sel) {
                    $nilai = $sel->getValue();
                    $isi[] = match (true) {
                        $nilai instanceof DateTimeInterface => $nilai->format('d/m/Y'),
                        $nilai === '' => null,
                        default => $nilai,
                    };
                }
                $hasil[] = $isi;
            }
        }

        return $hasil;
    } finally {
        unset($lembar);
        $pembaca->close();
        unlink($path);
    }
}
