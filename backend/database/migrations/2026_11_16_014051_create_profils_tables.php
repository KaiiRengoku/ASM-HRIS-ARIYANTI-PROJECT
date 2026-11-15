<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profils_dosen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->unique()->constrained('employees')->cascadeOnDelete();
            $table->string('nidn', 20)->unique();
            $table->foreignId('fakultas_id')->nullable()->constrained('fakultas')->nullOnDelete();
            $table->foreignId('program_studi_id')->nullable()->constrained('program_studi')->nullOnDelete();
            $table->enum('jabatan_fungsional', ['Asisten Ahli', 'Lektor', 'Lektor Kepala', 'Guru Besar'])->nullable();
            $table->date('tmt_jabatan_fungsional')->nullable();
            $table->string('bidang_keahlian', 150)->nullable();
            $table->string('unit_kerja', 150)->nullable();
            $table->timestamps();
        });

        Schema::create('profils_struktural', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->unique()->constrained('employees')->cascadeOnDelete();
            $table->enum('status_kepegawaian', ['Tetap', 'Tidak Tetap'])->nullable();
            $table->string('pangkat', 100)->nullable();
            $table->string('golongan_ruang', 50)->nullable();
            $table->date('tmt_pangkat')->nullable();
            $table->text('sertifikasi')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profils_struktural');
        Schema::dropIfExists('profils_dosen');
    }
};
