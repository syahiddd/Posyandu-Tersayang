<?php

namespace App\Http\Requests;

/**
 * Format angka ukur (PRD 7.2, FR-20, FR-22): koma dan titik diterima,
 * disimpan dalam satu format, maksimal dua angka di belakang koma. Nilai di
 * luar batas wajar tidak ditolak, melainkan diperingatkan di layar dan
 * dicatat sebagai peringatan (PeringatanUkur).
 */
trait BatasUkur
{
    /**
     * Mengganti koma dengan titik sebelum validasi.
     *
     * @param  list<string>  $kolom
     */
    protected function normalkanDesimal(array $kolom): void
    {
        $ganti = [];

        foreach ($kolom as $nama) {
            $nilai = $this->input($nama);

            if (is_string($nilai)) {
                $nilai = str_replace(',', '.', trim($nilai));
                $ganti[$nama] = $nilai === '' ? null : $nilai;
            }
        }

        $this->merge($ganti);
    }

    /**
     * Aturan angka desimal dua tempat untuk isian ukur dan timbang ibu.
     *
     * @return list<string>
     */
    protected function aturanDesimal(bool $wajib = false): array
    {
        return [
            $wajib ? 'required' : 'nullable',
            'regex:/^\d+(\.\d{1,2})?$/',
            'numeric',
            'gt:0',
            'max:999.99',
        ];
    }

    /**
     * @return list<string>
     */
    protected function aturanUkur(string $jenis, bool $wajib = false): array
    {
        unset($jenis);

        return $this->aturanDesimal($wajib);
    }

    /**
     * Pesan format angka desimal dengan koma, misalnya "8,5".
     *
     * @return array<string, string>
     */
    protected function pesanUkur(string $kolom, string $jenis): array
    {
        unset($jenis);

        return [
            "{$kolom}.regex" => 'Tulis angka dengan paling banyak dua angka di belakang koma, misalnya 8,5.',
            "{$kolom}.numeric" => 'Tulis angka dengan paling banyak dua angka di belakang koma, misalnya 8,5.',
            "{$kolom}.gt" => 'Tulis angka lebih dari 0.',
            "{$kolom}.max" => 'Angka terlalu besar; periksa kembali isian.',
        ];
    }
}
