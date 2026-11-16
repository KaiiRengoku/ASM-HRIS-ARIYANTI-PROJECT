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
        Schema::table('profils_dosen', function (Blueprint $table) {
            $table->string('nidk', 20)->nullable()->unique()->after('nidn');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('profils_dosen', function (Blueprint $table) {
            $table->dropUnique(['nidk']);
            $table->dropColumn('nidk');
        });
    }
};
