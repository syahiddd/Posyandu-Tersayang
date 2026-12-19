<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('anak', function (Blueprint $table) {
            $table->dropIndex('anak_dusun_index');
        });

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
