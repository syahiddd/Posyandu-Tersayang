<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Nilai ukur disimpan dua desimal agar data lapangan seperti BB 8,41 kg
     * tidak terpotong. Data timbang ibu (opsional) untuk busui ikut disimpan
     * pada pengukuran, dan kategori anak membedakan data balita dan busui.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE pengukuran MODIFY bb DECIMAL(5,2) NULL');
            DB::statement('ALTER TABLE pengukuran MODIFY pb_tb DECIMAL(5,2) NULL');
            DB::statement('ALTER TABLE pengukuran MODIFY lila DECIMAL(5,2) NULL');
            DB::statement('ALTER TABLE pengukuran MODIFY lk DECIMAL(5,2) NULL');
            DB::statement('ALTER TABLE pengukuran MODIFY imt DECIMAL(5,2) NULL');
        }

        Schema::table('pengukuran', function (Blueprint $table) {
            $table->decimal('bb_ibu', 5, 2)->nullable()->after('lk');
            $table->decimal('tb_ibu', 5, 2)->nullable()->after('bb_ibu');
        });

        Schema::table('anak', function (Blueprint $table) {
            $table->string('kategori', 10)->default('balita')->after('jenis_kelamin')->index();
        });
    }

    public function down(): void
    {
        Schema::table('anak', function (Blueprint $table) {
            $table->dropIndex(['kategori']);
            $table->dropColumn('kategori');
        });

        Schema::table('pengukuran', function (Blueprint $table) {
            $table->dropColumn(['bb_ibu', 'tb_ibu']);
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE pengukuran MODIFY bb DECIMAL(4,1) NULL');
            DB::statement('ALTER TABLE pengukuran MODIFY pb_tb DECIMAL(4,1) NULL');
            DB::statement('ALTER TABLE pengukuran MODIFY lila DECIMAL(4,1) NULL');
            DB::statement('ALTER TABLE pengukuran MODIFY lk DECIMAL(4,1) NULL');
            DB::statement('ALTER TABLE pengukuran MODIFY imt DECIMAL(4,1) NULL');
        }
    }
};
