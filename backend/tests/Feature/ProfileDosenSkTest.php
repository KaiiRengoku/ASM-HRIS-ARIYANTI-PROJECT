<?php

namespace Tests\Feature;

use App\Models\Fakultas;
use App\Models\ProfilDosen;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileDosenSkTest extends TestCase
{
    use RefreshDatabase;

    private function userDosen(): array
    {
        $employee = \App\Models\Employee::create([
            'nik' => '111', 'nama_lengkap' => 'Dosen', 'email' => 'd@t.id',
            'is_dosen' => true, 'tanggal_masuk_kerja' => '2020-01-01',
        ]);
        $user = User::create(['nik' => '111', 'name' => 'D', 'email' => 'd2@t.id', 'password' => 'password']);
        $user->employee_id = $employee->id;
        $user->save();
        return [$user, $employee];
    }

    public function test_dosen_bisa_menambah_sk_dosen(): void
    {
        [$user, $emp] = $this->userDosen();
        $fakultas = Fakultas::firstOrCreate(['code' => 'FIA'], ['name' => 'Ilmu Administrasi']);
        $dosen = ProfilDosen::create(['employee_id' => $emp->id, 'nidn' => '0123456789', 'fakultas_id' => $fakultas->id]);

        $this->actingAs($user)->postJson('/api/profile/dosen/sk', [
            'jenis_sk' => 'JABATAN_FUNGSIONAL',
            'nomor_sk' => '421/001/2026',
            'tanggal_sk' => '2026-01-10',
            'tmt' => '2026-01-01',
        ])->assertOk()->assertJsonPath('data.jenis_sk', 'JABATAN_FUNGSIONAL');

        $this->assertEquals(1, $dosen->skRecords()->count());
    }

    public function test_dosen_bisa_index_sk(): void
    {
        [$user, $emp] = $this->userDosen();
        $fakultas = Fakultas::firstOrCreate(['code' => 'FIA'], ['name' => 'Ilmu Administrasi']);
        $dosen = ProfilDosen::create(['employee_id' => $emp->id, 'nidn' => '0123456789', 'fakultas_id' => $fakultas->id]);
        $dosen->skRecords()->create(['jenis_sk' => 'ANGKA_KREDIT_PAK', 'nomor_sk' => 'X/1/2026']);

        $this->actingAs($user)->getJson('/api/profile/dosen/sk')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_non_dosen_tidak_bisa_akses_profil_dosen(): void
    {
        $employee = \App\Models\Employee::create(['nik' => '222', 'nama_lengkap' => 'Staf', 'email' => 's@t.id', 'is_dosen' => false, 'tanggal_masuk_kerja' => '2020-01-01']);
        $user = User::create(['nik' => '222', 'name' => 'S', 'email' => 's2@t.id', 'password' => 'password']);
        $user->employee_id = $employee->id;
        $user->save();

        $this->actingAs($user)->getJson('/api/profile/dosen')
            ->assertStatus(403);
    }
}
