<?php

namespace Tests\Feature;

use App\Models\Fakultas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileDualModeTest extends TestCase
{
    use RefreshDatabase;

    public function test_pegawai_dual_profil_bisa_simpan_keduaanya(): void
    {
        $fakultas = Fakultas::firstOrCreate(['code' => 'FIA'], ['name' => 'Ilmu Administrasi']);
        $employee = \App\Models\Employee::create([
            'nik' => '555', 'nama_lengkap' => 'Dosen Staff', 'email' => 'ds@t.id',
            'is_dosen' => true, 'tanggal_masuk_kerja' => '2020-01-01',
        ]);
        $user = User::create(['nik' => '555', 'name' => 'DS', 'email' => 'ds2@t.id', 'password' => 'password']);
        $user->employee_id = $employee->id;
        $user->save();

        // Simpan profil struktural
        $this->actingAs($user)->putJson('/api/profile/struktural', [
            'status_kepegawaian' => 'Tetap',
            'golongan_ruang' => 'III/a',
        ])->assertOk();

        // Simpan profil dosen (diizinkan karena is_dosen=true)
        $this->actingAs($user)->putJson('/api/profile/dosen', [
            'nidn' => '0987654321',
            'fakultas_id' => $fakultas->id,
            'jabatan_fungsional' => 'Lektor',
        ])->assertOk();

        $employee->refresh();
        $this->assertTrue($employee->hasStrukturalProfil());
        $this->assertTrue($employee->hasDosenProfil());
        $this->assertEquals('0987654321', $employee->dosenProfil->nidn);
        $this->assertEquals('III/a', $employee->strukturalProfil->golongan_ruang);
    }

    public function test_non_dosen_tidak_bisa_membuat_profil_dosen(): void
    {
        $employee = \App\Models\Employee::create([
            'nik' => '556', 'nama_lengkap' => 'Staff Murni', 'email' => 'm@t.id',
            'is_dosen' => false, 'tanggal_masuk_kerja' => '2020-01-01',
        ]);
        $user = User::create(['nik' => '556', 'name' => 'M', 'email' => 'm2@t.id', 'password' => 'password']);
        $user->employee_id = $employee->id;
        $user->save();

        $this->actingAs($user)->putJson('/api/profile/dosen', [
            'nidn' => '0123450000',
        ])->assertStatus(403);

        $this->assertFalse($employee->fresh()->hasDosenProfil());
    }
}
