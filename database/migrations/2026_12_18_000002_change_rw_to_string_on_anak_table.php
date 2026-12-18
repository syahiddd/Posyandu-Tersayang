<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * RW memakai kode wilayah desa (mis. 1A, 1B, 2A), bukan angka saja,
     * sehingga kolom diubah menjadi teks pendek.
     */
    public function up(): void
    {
        DB::statement('ALTER TABLE anak MODIFY rw VARCHAR(10) NULL');
    }

    public function down(): void
    {
        DB::table('anak')->whereRaw("rw NOT REGEXP '^[0-9]+$'")->update(['rw' => null]);
        DB::statement('ALTER TABLE anak MODIFY rw SMALLINT UNSIGNED NULL');
    }
};
