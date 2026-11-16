<?php

namespace Tests\Feature;

use App\Models\Fakultas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileNidnUniqueTest extends TestCase
{
    use RefreshDatabase;

    private function dosenDenganNidn(string $nik, string $nidn): User
    {
        $fakultas = Fakultas::firstOrCreate(['code' => 'FIA'], ['name' => 'Ilmu Administrasi']);
        $employee = \App\Models\Employee::create(['nik' => $nik, 'nama_lengkap' => 'D ' . $nik, 'email' => 'd' . $nik . '@t.id', 'tanggal_masuk_kerja' => '2020-01-01', 'is_dosen' => true]);
        $user = User::create(['nik' => $nik, 'name' => 'D ' . $nik, 'email' => 'dd' . $nik . '@t.id', 'password' => 'password']);
        $user->employee_id = $employee->id;
        $user->save();
        \App\Models\ProfilDosen::create(['employee_id' => $employee->id, 'nidn' => $nidn, 'fakultas_id' => $fakultas->id]);
        return $user;
    }

    public function test_nidn_duplikat_ditolak(): void
    {
        $user1 = $this->dosenDenganNidn('601', '0111222333');
        $user2 = $this->dosenDenganNidn('602', '999');

        // Ganti NIDN user2 ke nilai yang sama dengan user1 → harus ditolak
        $this->actingAs($user2)->putJson('/api/profile/dosen', [
            'nidn' => '0111222333',
        ])->assertStatus(422);
    }

    public function test_nidn_sendiri_boleh_diupdate(): void
    {
        $user = $this->dosenDenganNidn('603', '0444555666');

        $this->actingAs($user)->putJson('/api/profile/dosen', [
            'nidn' => '0444555666',
        ])->assertOk();
    }

    public function test_nidk_duplikat_ditolak(): void
    {
        $user1 = $this->dosenDenganNidn('604', '0555666777');
        $user2 = $this->dosenDenganNidn('605', '0666777888');

        $this->actingAs($user1)->putJson('/api/profile/dosen', [
            'nidk' => '30.111.222',
        ])->assertOk();

        $this->actingAs($user2)->putJson('/api/profile/dosen', [
            'nidk' => '30.111.222',
        ])->assertStatus(422);
    }
}
