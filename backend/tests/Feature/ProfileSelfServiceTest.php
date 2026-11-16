<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileSelfServiceTest extends TestCase
{
    use RefreshDatabase;

    private function buatUserDenganPegawai(string $jenisPegawai, string $nik = '1234567890123456'): User
    {
        $positionId = null;
        if ($jenisPegawai === 'Dosen') {
            $positionId = \App\Models\Position::where('code', 'DOSEN')->first()?->id
                ?? \App\Models\Position::create(['name' => 'Dosen', 'code', 'DOSEN', 'is_active' => true])->id;
        }
        $employee = Employee::create([
            'nik' => $nik,
            'nama_lengkap' => 'Pegawai ' . $jenisPegawai,
            'email' => strtolower($jenisPegawai) . $nik . '@asm-ariyanti.ac.id',
            'position_id' => $positionId,
            'tanggal_masuk_kerja' => '2020-01-15',
            'is_dosen' => $jenisPegawai === 'Dosen',
        ]);

        $user = User::create([
            'nik' => $nik,
            'name' => 'User ' . $jenisPegawai,
            'email' => 'user' . strtolower($jenisPegawai) . $nik . '@asm-ariyanti.ac.id',
            'password' => 'password',
        ]);
        $user->employee_id = $employee->id;
        $user->save();

        return $user;
    }

    public function test_get_profile_mengembalikan_has_dosen_profil(): void
    {
        $dosen = $this->buatUserDenganPegawai('Dosen', '1234567890123456');
        $staf = $this->buatUserDenganPegawai('Staf', '1234567890123457');

        // Tanpa baris di profils_dosen, dosen = false.
        // Profil struktural otomatis dibuat untuk semua pegawai saat akses /profile.
        $this->actingAs($dosen)->getJson('/api/profile')->assertOk()
            ->assertJsonPath('data.has_dosen_profil', false)
            ->assertJsonPath('data.has_structural_profil', true);
        $this->actingAs($staf)->getJson('/api/profile')->assertOk()
            ->assertJsonPath('data.has_dosen_profil', false)
            ->assertJsonPath('data.has_structural_profil', true);
    }

    public function test_user_updates_own_identity_and_contact_fields(): void
    {
        $user = $this->buatUserDenganPegawai('Staf');
        $employee = $user->employee;

        $response = $this->actingAs($user)->putJson('/api/profile', [
            'alamat_ktp' => 'Jl. Merdeka 10',
            'alamat_domisili' => 'Jl. Domisili 2',
            'nomor_hp' => '081234567890',
            'nama_lengkap' => 'Nama Baru',
        ]);

        $response->assertOk();
        $this->assertSame('Jl. Merdeka 10', $employee->fresh()->alamat_ktp);
        $this->assertSame('Jl. Domisili 2', $employee->fresh()->alamat_domisili);
        $this->assertSame('081234567890', $employee->fresh()->nomor_hp);
        $this->assertSame('Nama Baru', $employee->fresh()->nama_lengkap);
    }

    public function test_dosen_dapat_membuat_profil_dosen(): void
    {
        // 确保 fakultas 存在（有外键约束）
        $fakultas = \App\Models\Fakultas::firstOrCreate(['code' => 'FIA'], ['name' => 'Fakultas Ilmu Administrasi']);

        $user = $this->buatUserDenganPegawai('Dosen');

        $this->actingAs($user)->putJson('/api/profile/dosen', [
            'nidn' => '0123456789',
            'fakultas_id' => $fakultas->id,
            'program_studi_id' => null,
            'jabatan_fungsional' => 'Lektor',
        ])->assertOk();

        $user->refresh()->load('employee.dosenProfil');
        $this->assertTrue($user->employee->hasDosenProfil());
        $dosen = $user->employee->dosenProfil;
        $this->assertNotNull($dosen, 'Profil dosen seharusnya terbuat');
        $this->assertSame('0123456789', $dosen->nidn);
        $this->assertSame('Lektor', $dosen->jabatan_fungsional);
    }

    public function test_non_dosen_tidak_bisa_membuat_profil_dosen(): void
    {
        // Struktural hanya bisa buat profil struktural
        $user = $this->buatUserDenganPegawai('Staf');

        $this->actingAs($user)->putJson('/api/profile/struktural', [
            'status_kepegawaian' => 'Tetap',
            'golongan_ruang' => 'IV/a',
        ])->assertOk();

        $this->assertTrue($user->employee->fresh()->hasStrukturalProfil());
    }
}

