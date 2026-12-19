<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('anak', function (Blueprint $table) {
            $table->string('rw', 10)->nullable()->change();
        });
    }

    public function down(): void
    {
        foreach (DB::table('anak')->whereNotNull('rw')->select('id', 'rw')->cursor() as $anak) {
            if (! ctype_digit((string) $anak->rw) || (int) $anak->rw > 65535) {
                DB::table('anak')->where('id', $anak->id)->update(['rw' => null]);
            }
        }

        Schema::table('anak', function (Blueprint $table) {
            $table->unsignedSmallInteger('rw')->nullable()->change();
        });
    }
};
