<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Fakultas;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileIdorTest extends TestCase
{
    use RefreshDatabase;

    private function userRole(string $roleCode, string $nik, bool $isDosen = false): array
    {
        $role = Role::firstOrCreate(['code' => $roleCode], ['name' => $roleCode]);
        $emp = Employee::create([
            'nik' => $nik, 'nama_lengkap' => $roleCode . ' ' . $nik, 'email' => $nik . '@t.id',
            'tanggal_masuk_kerja' => '2020-01-01', 'is_dosen' => $isDosen,
        ]);
        $user = User::create(['nik' => $nik, 'name' => $roleCode, 'email' => $nik . 'x@t.id', 'password' => 'password']);
        $user->employee_id = $emp->id;
        $user->save();
        $user->roles()->attach($role->id);
        return [$user, $emp];
    }

    public function test_hrd_dapat_menulis_profil_dosen_pegawai_lain(): void
    {
        [$hrd] = $this->userRole('HRD', '7001');
        [$dosen] = $this->userRole('DOSEN', '7002', true);
        $fakultas = Fakultas::firstOrCreate(['code' => 'FIA'], ['name' => 'Ilmu Administrasi']);

        // Dosen membuat profilnya
        $this->actingAs($dosen)->putJson('/api/profile/dosen', [
            'nidn' => '0700200001', 'fakultas_id' => $fakultas->id,
        ])->assertOk();

        // HRD menulis ulang profil dosen orang lain
        $this->actingAs($hrd)->putJson('/api/profile/dosen', [
            'employee_id' => $dosen->employee_id,
            'nidn' => '0700299999',
        ])->assertOk();

        $this->assertSame('0700299999', $dosen->employee->fresh()->dosenProfil->nidn);
    }

    public function test_hrd_dapat_menghapus_profil_dosen_pegawai_lain(): void
    {
        [$hrd] = $this->userRole('HRD', '7003');
        [$dosen] = $this->userRole('DOSEN', '7004', true);
        $fakultas = Fakultas::firstOrCreate(['code' => 'FIA'], ['name' => 'Ilmu Administrasi']);

        $this->actingAs($dosen)->putJson('/api/profile/dosen', [
            'nidn' => '0700400001', 'fakultas_id' => $fakultas->id,
        ])->assertOk();
        $this->assertTrue($dosen->employee->fresh()->hasDosenProfil());

        // HRD hapus profil dosen orang lain
        $this->actingAs($hrd)->deleteJson('/api/profile/dosen', [
            'employee_id' => $dosen->employee_id,
        ])->assertOk();

        $this->assertFalse($dosen->employee->fresh()->hasDosenProfil());
    }

    public function test_pegawai_biasa_tidak_bisa_ambil_alih_profil_orang_lain(): void
    {
        [$staf1] = $this->userRole('PEGAWAI', '7005');
        $staf2 = $this->userRole('PEGAWAI', '7006')[0];

        // Staf 1 coba update profil struktural staf 2
        $this->actingAs($staf1)->putJson('/api/profile/struktural', [
            'employee_id' => $staf2->employee_id,
            'status_kepegawaian' => 'Tetap',
        ])->assertStatus(403);
    }
}
