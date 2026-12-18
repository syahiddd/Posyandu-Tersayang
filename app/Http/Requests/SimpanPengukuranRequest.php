<?php

namespace App\Http\Requests;

use App\Enums\CaraUkur;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Isian Meja 2 Pengukuran (FR-19 sampai FR-22, PRD 7.2): BB dan PB/TB
 * wajib, LiLA dan LK dianjurkan; koma dan titik diterima. Data timbang ibu
 * opsional. Nilai di luar batas wajar tetap boleh disimpan dengan peringatan.
 */
class SimpanPengukuranRequest extends FormRequest
{
    use BatasUkur;

    private const UKUR = ['bb' => 'bb', 'pb_tb' => 'pb_tb', 'lila' => 'lila', 'lk' => 'lk'];

    private const UKUR_IBU = ['bb_ibu' => 'bb', 'tb_ibu' => 'pb_tb'];

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->normalkanDesimal([...array_keys(self::UKUR), ...array_keys(self::UKUR_IBU)]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $aturan = [
            'bb' => $this->aturanUkur('bb', wajib: true),
            'pb_tb' => $this->aturanUkur('pb_tb', wajib: true),
            'cara_ukur' => ['required', Rule::enum(CaraUkur::class)],
            'lila' => $this->aturanUkur('lila'),
            'lk' => $this->aturanUkur('lk'),
        ];

        foreach (array_keys(self::UKUR_IBU) as $kolom) {
            $aturan[$kolom] = $this->aturanDesimal();
        }

        return $aturan;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $pesan = [];

        foreach ([...self::UKUR, ...self::UKUR_IBU] as $kolom => $jenis) {
            $pesan = [...$pesan, ...$this->pesanUkur($kolom, $jenis)];
        }

        return $pesan;
    }
}
