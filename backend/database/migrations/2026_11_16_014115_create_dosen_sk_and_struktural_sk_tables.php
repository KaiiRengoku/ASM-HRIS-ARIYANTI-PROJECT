<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profils_dosen_sk', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profils_dosen_id')->constrained('profils_dosen')->cascadeOnDelete();
            $table->enum('jenis_sk', ['JABATAN_FUNGSIONAL', 'ANGKA_KREDIT_PAK']);
            $table->string('nomor_sk', 100)->nullable();
            $table->date('tanggal_sk')->nullable();
            $table->date('tmt')->nullable();
            $table->string('pejabat_penetap', 150)->nullable();
            $table->text('keterangan')->nullable();
            $table->foreignId('document_id')->nullable()->constrained('employee_documents')->nullOnDelete();
            $table->timestamps();
            $table->index(['profils_dosen_id', 'jenis_sk']);
        });

        Schema::create('profils_struktural_sk', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profils_struktural_id')->constrained('profils_struktural')->cascadeOnDelete();
            $table->string('nomor_sk', 100)->nullable();
            $table->date('tanggal_sk')->nullable();
            $table->date('tmt')->nullable();
            $table->json('jabatan')->nullable(); // {"dari":"...","ke":"..."}
            $table->string('pejabat_penetap', 150)->nullable();
            $table->text('keterangan')->nullable();
            $table->foreignId('document_id')->nullable()->constrained('employee_documents')->nullOnDelete();
            $table->timestamps();
            $table->index('profils_struktural_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profils_struktural_sk');
        Schema::dropIfExists('profils_dosen_sk');
    }
};
