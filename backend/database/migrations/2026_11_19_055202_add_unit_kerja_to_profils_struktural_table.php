<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('profils_struktural', function (Blueprint $table) {
            $table->string('unit_kerja', 150)->nullable()->after('sertifikasi');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('profils_struktural', function (Blueprint $table) {
            $table->dropColumn('unit_kerja');
        });
    }
};
