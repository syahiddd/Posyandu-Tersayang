<?php

namespace App\Console\Commands;

use App\Models\Anak;
use App\Models\Pengukuran;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use RuntimeException;

class ImporAntropometri extends Command
{
    protected $signature = 'anak:impor-antropometri {berkas : CSV UTF-8 privat} {--dry-run} {--hapus-demo=* : ID anak dummy yang telah diperiksa}';

    protected $description = 'Impor biodata dan pengukuran antropometri dari CSV privat';

    public function handle(): int
    {
        $handle = fopen($this->argument('berkas'), 'rb');
        if ($handle === false) {
            $this->error('Berkas tidak dapat dibuka.');

            return self::FAILURE;
        }

        try {
            $header = fgetcsv($handle, escape: '');
            if ($header === false) {
                throw new RuntimeException('CSV kosong.');
            }
            $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
            $required = ['nama', 'tanggal_lahir', 'jenis_kelamin', 'nama_ibu', 'alamat', 'tanggal_ukur', 'bb', 'pb_tb', 'lk', 'lila'];
            if (array_diff($required, $header)) {
                throw new RuntimeException('Kolom CSV wajib tidak lengkap.');
            }

            $rows = [];
            $line = 1;
            while (($values = fgetcsv($handle, escape: '')) !== false) {
                $line++;
                if ($values === [null]) {
                    continue;
                }
                if (count($values) !== count($header)) {
                    throw new RuntimeException("Jumlah kolom tidak sesuai pada baris {$line}.");
                }
                $row = array_map(fn ($value) => trim((string) $value), array_combine($header, $values));
                $validator = Validator::make($row, [
                    'nama' => 'required|string|max:100',
                    'tanggal_lahir' => 'required|date_format:Y-m-d|before_or_equal:today',
                    'jenis_kelamin' => 'required|in:L,P',
                    'nama_ibu' => 'required|string|max:100',
                    'nama_ayah' => 'nullable|string|max:100',
                    'nik' => 'nullable|digits:16',
                    'alamat' => 'required|string|max:255',
                    'rt' => 'nullable|integer|min:0|max:65535',
                    'rw' => 'nullable|string|max:10',
                    'tanggal_ukur' => 'required|date_format:Y-m-d|after_or_equal:tanggal_lahir',
                    'bb' => 'nullable|numeric|gt:0|max:999.99',
                    'pb_tb' => 'nullable|numeric|gt:0|max:999.99',
                    'lk' => 'nullable|numeric|gt:0|max:999.99',
                    'lila' => 'nullable|numeric|gt:0|max:999.99',
                ]);
                if ($validator->fails()) {
                    throw new RuntimeException("Data tidak valid pada baris {$line}.");
                }
                $rows[] = array_map(fn ($value) => $value === '' ? null : $value, $row);
            }
            if ($rows === []) {
                throw new RuntimeException('Tidak ada data untuk diimpor.');
            }

            $ids = array_map('intval', $this->option('hapus-demo'));
            if (count($ids) !== count(array_unique($ids)) || in_array(0, $ids, true)
                || Anak::whereKey($ids)->count() !== count($ids)) {
                throw new RuntimeException('ID dummy tidak valid atau tidak ditemukan.');
            }
            if ($this->option('dry-run')) {
                $this->info('Valid: '.count($rows).' baris. ID dummy terpilih: '.count($ids).'.');

                return self::SUCCESS;
            }

            DB::transaction(function () use ($rows, $ids) {
                $importedIds = [];
                foreach ($rows as $row) {
                    $query = Anak::query();
                    if ($row['nik'] ?? null) {
                        $query->where('nik', $row['nik']);
                    } else {
                        $query->where('nama', $row['nama'])
                            ->whereDate('tanggal_lahir', $row['tanggal_lahir'])
                            ->where('jenis_kelamin', $row['jenis_kelamin']);
                    }
                    $child = $query->first() ?? Anak::create([
                        ...array_intersect_key($row, array_flip(['nama', 'tanggal_lahir', 'jenis_kelamin', 'nik', 'nama_ibu', 'nama_ayah', 'alamat', 'rt', 'rw'])),
                        'kategori' => 'balita',
                    ]);
                    $importedIds[] = $child->id;
                    $measure = array_intersect_key($row, array_flip(['bb', 'pb_tb', 'lk', 'lila']));
                    if (array_filter($measure, fn ($value) => $value !== null)) {
                        $exists = Pengukuran::query()->where('anak_id', $child->id)
                            ->whereNull('kunjungan_id')->where('sumber', 'posyandu')
                            ->whereDate('tanggal_ukur', $row['tanggal_ukur'])->exists();
                        if (! $exists) {
                            Pengukuran::create([
                                'anak_id' => $child->id,
                                'tanggal_ukur' => $row['tanggal_ukur'],
                                'sumber' => 'posyandu',
                                ...$measure,
                            ]);
                        }
                    }
                }
                if (array_intersect($ids, $importedIds)) {
                    throw new RuntimeException('ID dummy bertumpang tindih dengan data impor.');
                }
                Anak::whereKey($ids)->delete();
            });
            $this->info('Impor selesai. Jumlah baris: '.count($rows).'.');

            return self::SUCCESS;
        } finally {
            fclose($handle);
        }
    }
}
