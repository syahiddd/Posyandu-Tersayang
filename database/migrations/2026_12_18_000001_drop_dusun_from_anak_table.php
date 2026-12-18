<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Isian dusun dihapus dari formulir dan penyaring. */
    public function up(): void
    {
        Schema::table('anak', function (Blueprint $table) {
            $table->dropColumn('dusun');
        });
    }

    public function down(): void
    {
        Schema::table('anak', function (Blueprint $table) {
            $table->string('dusun', 100)->default('')->index();
        });
    }
};
