<?php

use App\Models\Anak;
use App\Models\Pengukuran;
use App\Models\User;
use App\Support\MejaAktif;
use Illuminate\Http\UploadedFile;

test('ketua dapat mengimpor CSV antropometri', function () {
    $this->actingAs(User::factory()->ketua()->create())
        ->withSession([MejaAktif::KUNCI_SESI => 2]);

    $csv = "nama,tanggal_lahir,jenis_kelamin,nik,nama_ibu,nama_ayah,alamat,rt,rw,tanggal_ukur,bb,pb_tb,lk,lila\n"
        ."Anak Uji,2024-01-01,L,,Ibu Uji,,Alamat Uji,1,1A,2026-07-19,10.2,80,45,14\n";

    for ($i = 0; $i < 2; $i++) {
        $this->post(route('data-anak.impor-antropometri'), [
            'berkas' => UploadedFile::fake()->createWithContent('data.csv', $csv),
        ])->assertRedirect()->assertSessionHasNoErrors();
    }

    expect(Anak::count())->toBe(1)
        ->and(Pengukuran::count())->toBe(1);
});

test('kader biasa tidak dapat mengimpor antropometri', function () {
    $this->actingAs(User::factory()->create())
        ->withSession([MejaAktif::KUNCI_SESI => 2])
        ->post(route('data-anak.impor-antropometri'))
        ->assertForbidden();
});
