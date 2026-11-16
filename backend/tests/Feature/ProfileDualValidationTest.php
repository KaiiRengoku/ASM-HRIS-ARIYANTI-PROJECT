<?php

namespace Tests\Feature;

use App\Models\Fakultas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileDualValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_dosen_tetap_bisa_update_struktural(): void
    {
        $employee = \App\Models\Employee::create(['nik' => '901', 'nama_lengkap' => 'Staff', 'email' => 'sf@t.id', 'tanggal_masuk_kerja' => '2020-01-01', 'is_dosen' => false]);
        $user = User::create(['nik' => '901', 'name' => 'SF', 'email' => 'sf2@t.id', 'password' => 'password']);
        $user->employee_id = $employee->id;
        $user->save();

        $this->actingAs($user)->putJson('/api/profile/struktural', [
            'status_kepegawaian' => 'Tetap',
            'golongan_ruang' => 'II/b',
        ])->assertOk();

        $this->assertEquals('II/b', $employee->fresh()->strukturalProfil->golongan_ruang);
    }

    public function test_dosen_bisa_update_kedua_profil(): void
    {
        $fakultas = Fakultas::firstOrCreate(['code' => 'FIA'], ['name' => 'Ilmu Administrasi']);
        $employee = \App\Models\Employee::create(['nik' => '902', 'nama_lengkap' => 'Dosen Dual', 'email' => 'dd@t.id', 'tanggal_masuk_kerja' => '2020-01-01', 'is_dosen' => true]);
        $user = User::create(['nik' => '902', 'name' => 'DD', 'email' => 'dd2@t.id', 'password' => 'password']);
        $user->employee_id = $employee->id;
        $user->save();

        $this->actingAs($user)->putJson('/api/profile/struktural', [
            'status_kepegawaian' => 'Tetap',
            'golongan_ruang' => 'III/c',
        ])->assertOk();

        $this->actingAs($user)->putJson('/api/profile/dosen', [
            'nidn' => '0777888999',
            'fakultas_id' => $fakultas->id,
            'jabatan_fungsional' => 'Lektor Kepala',
        ])->assertOk();

        $employee->refresh();
        $this->assertEquals('III/c', $employee->strukturalProfil->golongan_ruang);
        $this->assertEquals('0777888999', $employee->dosenProfil->nidn);
    }
}
