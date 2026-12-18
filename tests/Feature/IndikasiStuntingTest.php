<?php

use App\Models\Anak;
use App\Models\Pengukuran;
use App\Models\User;
use App\Rekap\IndikasiStunting;
use App\Support\MejaAktif;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;

/*
| Ringkasan indikasi stunting (indikator SDGs 2.2.1): prevalensi balita
| pendek dan sangat pendek berdasarkan TB/U standar WHO 2005.
*/

beforeEach(function () {
    Carbon::setTestNow(CarbonImmutable::parse('2026-11-11 09:00'));
    test()->actingAs(User::factory()->create())->withSession([MejaAktif::KUNCI_SESI => 1]);
});

afterEach(function () {
    Carbon::setTestNow();
});

/** Nilai PB/TB pada z tertentu untuk jenis kelamin dan umur (hari). */
function tb_pada_z(string $jk, int $umurHari, float $z): string
{
    $kelompok = $jk === 'L' ? 'laki' : 'perempuan';
    $data = json_decode(file_get_contents(resource_path('data/standar-antropometri-who.json')), true);
    $baris = collect($data[$kelompok]['pb_tb_u']['rows'])->firstWhere(0, $umurHari);
    [$l, $m, $s] = [$baris[1], $baris[2], $baris[3]];

    return number_format($m * ((1 + $l * $s * $z) ** (1 / $l)), 2, '.', '');
}

function balita_stunting(array $atribut = []): Anak
{
    return Anak::factory()->create([
        'tanggal_lahir' => '2025-01-01',
        'created_at' => '2026-01-02 08:00',
        ...$atribut,
    ]);
}

function ukur_tb(Anak $anak, string $tanggal, float $z): Pengukuran
{
    $umurHari = (int) CarbonImmutable::parse($anak->tanggal_lahir)->diffInDays(CarbonImmutable::parse($tanggal));

    return Pengukuran::factory()->for($anak)->create([
        'tanggal_ukur' => $tanggal,
        'pb_tb' => tb_pada_z($anak->jenis_kelamin->value, $umurHari, $z),
        'cara_ukur' => $umurHari < 730 ? 'telentang' : 'berdiri',
    ]);
}

test('klasifikasi pendek, sangat pendek, dan stunting sesuai TB/U WHO 2005', function () {
    $sangatPendek = balita_stunting();
    ukur_tb($sangatPendek, '2026-10-05', -3.5);

    $pendek = balita_stunting();
    ukur_tb($pendek, '2026-10-05', -2.5);

    $normal = balita_stunting();
    ukur_tb($normal, '2026-10-05', -1.0);

    $tinggi = balita_stunting();
    ukur_tb($tinggi, '2026-10-05', 1.5);

    $hasil = (new IndikasiStunting(CarbonImmutable::parse('2026-10-01')))->hitung();

    expect($hasil['totalBalita'])->toBe(4)
        ->and($hasil['diukur'])->toBe(4)
        ->and($hasil['belumDiukur'])->toBe(0)
        ->and($hasil['sangatPendek'])->toBe(1)
        ->and($hasil['pendek'])->toBe(1)
        ->and($hasil['stunting'])->toBe(2)
        ->and($hasil['normal'])->toBe(2)
        ->and($hasil['persenStunting'])->toBe('50,0')
        ->and($hasil['persenSangatPendek'])->toBe('25,0')
        ->and($hasil['persenPendek'])->toBe('25,0')
        ->and($hasil['persenCakupan'])->toBe('100,0');
});

test('memakai pengukuran TB/U terakhir sampai akhir bulan', function () {
    $anak = balita_stunting();
    ukur_tb($anak, '2026-08-05', -3.5);
    ukur_tb($anak, '2026-10-05', -1.0);
    // Pengukuran sesudah akhir bulan tidak dipakai.
    ukur_tb($anak, '2026-11-05', -3.5);

    $hasil = (new IndikasiStunting(CarbonImmutable::parse('2026-10-01')))->hitung();

    expect($hasil['diukur'])->toBe(1)
        ->and($hasil['sangatPendek'])->toBe(0)
        ->and($hasil['stunting'])->toBe(0)
        ->and($hasil['normal'])->toBe(1);
});

test('balita belum diukur tidak dianggap normal dan tidak masuk pembagi prevalensi', function () {
    $diukur = balita_stunting();
    ukur_tb($diukur, '2026-10-05', -2.5);
    balita_stunting();

    $hasil = (new IndikasiStunting(CarbonImmutable::parse('2026-10-01')))->hitung();

    expect($hasil['totalBalita'])->toBe(2)
        ->and($hasil['diukur'])->toBe(1)
        ->and($hasil['belumDiukur'])->toBe(1)
        ->and($hasil['stunting'])->toBe(1)
        ->and($hasil['persenStunting'])->toBe('100,0')
        ->and($hasil['persenCakupan'])->toBe('50,0');
});

test('disagregasi jenis kelamin, kelompok umur 0-2 dan 0-4, serta wilayah RW', function () {
    $lakiKecil = balita_stunting(['jenis_kelamin' => 'L', 'tanggal_lahir' => '2026-03-01', 'rw' => '1A']);
    ukur_tb($lakiKecil, '2026-10-05', -3.5);

    $perempuanBesar = balita_stunting(['jenis_kelamin' => 'P', 'tanggal_lahir' => '2024-01-01', 'rw' => '2A']);
    ukur_tb($perempuanBesar, '2026-10-05', -2.5);

    $normal = balita_stunting(['jenis_kelamin' => 'P', 'tanggal_lahir' => '2025-01-01', 'rw' => '1A']);
    ukur_tb($normal, '2026-10-05', 0.0);

    $hasil = (new IndikasiStunting(CarbonImmutable::parse('2026-10-01')))->hitung();

    $laki = collect($hasil['jenisKelamin'])->firstWhere('kunci', 'L');
    $perempuan = collect($hasil['jenisKelamin'])->firstWhere('kunci', 'P');
    expect($laki['sangatPendek'])->toBe(1)
        ->and($laki['stunting'])->toBe(1)
        ->and($perempuan['pendek'])->toBe(1)
        ->and($perempuan['stunting'])->toBe(1)
        ->and($perempuan['totalBalita'])->toBe(2);

    $kecil = collect($hasil['kelompokUmur'])->firstWhere('kunci', '0-23');
    $besar = collect($hasil['kelompokUmur'])->firstWhere('kunci', '24-59');
    expect($kecil['totalBalita'])->toBe(2)
        ->and($kecil['stunting'])->toBe(1)
        ->and($besar['totalBalita'])->toBe(1)
        ->and($besar['stunting'])->toBe(1);

    $rw1a = collect($hasil['dusun'])->firstWhere('kunci', '1A');
    $rw2a = collect($hasil['dusun'])->firstWhere('kunci', '2A');
    expect($rw1a['totalBalita'])->toBe(2)
        ->and($rw1a['sangatPendek'])->toBe(1)
        ->and($rw2a['pendek'])->toBe(1);
});

test('hanya balita 0-59 bulan yang terdaftar sampai akhir bulan yang dihitung', function () {
    $dihitung = balita_stunting(['tanggal_lahir' => '2025-01-01']);
    ukur_tb($dihitung, '2026-10-05', -2.5);

    // Umur 60 bulan pada akhir Oktober 2026 (lahir 31 Oktober 2021).
    $lewat = balita_stunting(['tanggal_lahir' => '2021-10-31']);
    ukur_tb($lewat, '2026-10-05', -3.5);

    // Terdaftar sesudah akhir bulan.
    $baru = balita_stunting(['created_at' => '2026-11-02 08:00']);
    ukur_tb($baru, '2026-10-05', -3.5);

    // Terhapus.
    $terhapus = balita_stunting();
    ukur_tb($terhapus, '2026-10-05', -3.5);
    $terhapus->delete();

    $hasil = (new IndikasiStunting(CarbonImmutable::parse('2026-10-01')))->hitung();

    expect($hasil['totalBalita'])->toBe(1)
        ->and($hasil['diukur'])->toBe(1)
        ->and($hasil['stunting'])->toBe(1);
});

test('data busui tidak dihitung sebagai balita sasaran', function () {
    $balita = balita_stunting();
    ukur_tb($balita, '2026-10-05', -2.5);

    $busui = balita_stunting(['kategori' => 'busui']);
    ukur_tb($busui, '2026-10-05', -3.5);

    $hasil = (new IndikasiStunting(CarbonImmutable::parse('2026-10-01')))->hitung();

    expect($hasil['totalBalita'])->toBe(1)
        ->and($hasil['diukur'])->toBe(1)
        ->and($hasil['stunting'])->toBe(1)
        ->and($hasil['sangatPendek'])->toBe(0);
});

test('tanpa balita terukur persentase kosong', function () {
    $hasil = (new IndikasiStunting(CarbonImmutable::parse('2026-10-01')))->hitung();

    expect($hasil['totalBalita'])->toBe(0)
        ->and($hasil['persenStunting'])->toBeNull()
        ->and($hasil['persenSangatPendek'])->toBeNull()
        ->and($hasil['persenCakupan'])->toBeNull()
        ->and($hasil['dusun'])->toBe([]);
});

test('halaman Indikasi Stunting mengirim ringkasan (SDGs 2.2.1)', function () {
    $anak = balita_stunting(['jenis_kelamin' => 'L', 'tanggal_lahir' => '2025-01-01', 'rw' => '1A']);
    ukur_tb($anak, '2026-10-05', -2.5);

    $this->get(route('indikasi-stunting', ['bulan' => '2026-10']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('indikasi-stunting/index')
            ->where('bulan.nilai', '2026-10')
            ->where('bulan.label', 'Oktober 2026')
            ->where('bulan.sebelumnya', '2026-09')
            ->where('bulan.berikutnya', '2026-11')
            ->where('indikasiStunting.totalBalita', 1)
            ->where('indikasiStunting.diukur', 1)
            ->where('indikasiStunting.stunting', 1)
            ->where('indikasiStunting.persenStunting', '100,0')
            ->where('indikasiStunting.persenSangatPendek', '0,0')
            ->has('indikasiStunting.jenisKelamin', 2)
            ->has('indikasiStunting.kelompokUmur', 2)
            ->where('indikasiStunting.dusun.0.kunci', '1A'));
});

test('halaman Indikasi Stunting berdiri sendiri, tidak lagi dikirim ke Data Posyandu', function () {
    $anak = balita_stunting(['jenis_kelamin' => 'L', 'tanggal_lahir' => '2025-01-01', 'rw' => '1A']);
    ukur_tb($anak, '2026-10-05', -2.5);

    $this->get(route('data-posyandu', ['bulan' => '2026-10']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('data-posyandu/profil')
            ->missing('indikasiStunting'));
});

test('bulan tidak sah atau mendatang memakai bulan berjalan', function (?string $bulan) {
    $this->get(route('indikasi-stunting', ['bulan' => $bulan]))
        ->assertInertia(fn ($page) => $page
            ->where('bulan.nilai', '2026-11')
            ->where('bulan.berikutnya', null)
            ->where('indikasiStunting.totalBalita', 0));
})->with([null, '2026-12', '2026-13', 'November', '1999-12']);

test('unduh CSV ringkasan indikasi stunting per bulan', function () {
    $sangatPendek = balita_stunting(['jenis_kelamin' => 'L', 'tanggal_lahir' => '2025-01-01']);
    ukur_tb($sangatPendek, '2026-10-05', -3.5);

    $pendek = balita_stunting(['jenis_kelamin' => 'P', 'tanggal_lahir' => '2025-02-01']);
    ukur_tb($pendek, '2026-10-05', -2.5);

    $normal = balita_stunting(['jenis_kelamin' => 'P', 'tanggal_lahir' => '2025-03-01']);
    ukur_tb($normal, '2026-10-05', -1.0);

    $respons = $this->get(route('indikasi-stunting.unduh', ['tahun' => '2026']));
    $respons->assertOk()
        ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
        ->assertDownload('indikasi-stunting_11-11-2026.csv');

    $isi = $respons->streamedContent();

    expect($isi)->toStartWith("\xEF\xBB\xBF")
        ->and(explode("\r\n", substr($isi, 3)))->toBe([
            'Bulan;"Balita sasaran";"Diukur TB/U";"Belum diukur";"Pendek (anak)";"Sangat pendek (anak)";"Stunting (anak)";"Stunting (%)";"Sangat pendek (%)"',
            '"Januari 2026";3;0;3;0;0;0;;',
            '"Februari 2026";3;0;3;0;0;0;;',
            '"Maret 2026";3;0;3;0;0;0;;',
            '"April 2026";3;0;3;0;0;0;;',
            '"Mei 2026";3;0;3;0;0;0;;',
            '"Juni 2026";3;0;3;0;0;0;;',
            '"Juli 2026";3;0;3;0;0;0;;',
            '"Agustus 2026";3;0;3;0;0;0;;',
            '"September 2026";3;0;3;0;0;0;;',
            '"Oktober 2026";3;3;0;1;1;2;66,7;33,3',
            '"November 2026";3;3;0;1;1;2;66,7;33,3',
            '',
        ]);

    $baris = fn (array $query) => count(explode("\r\n", trim($this->get(route('indikasi-stunting.unduh', $query))->streamedContent()))) - 1;
    expect($baris(['tahun' => '2025']))->toBe(12)
        ->and($baris(['tahun' => '2027']))->toBe(11)
        ->and($baris(['tahun' => 'abc']))->toBe(11);
});
