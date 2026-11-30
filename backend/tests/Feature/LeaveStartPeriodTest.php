<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\LeaveType;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeaveStartPeriodTest extends TestCase
{
    use RefreshDatabase;

    private function pegawai(string $nik = '5001'): array
    {
        $role = Role::firstOrCreate(['code' => 'PEGAWAI'], ['name' => 'Pegawai/Staff']);
        $emp = Employee::create([
            'nik' => $nik, 'nama_lengkap' => 'T', 'email' => $nik . '@t.id',
            'tanggal_masuk_kerja' => '2020-01-01',
        ]);
        $user = User::create(['nik' => $nik, 'name' => 'T', 'email' => $nik . 'x@t.id', 'password' => 'password']);
        $user->employee_id = $emp->id;
        $user->save();
        $user->roles()->attach($role->id);
        return [$user, $emp];
    }

    private function ajukan(User $user, string $kode, ?string $startDate, ?string $endDate): \Illuminate\Testing\TestResponse
    {
        $type = LeaveType::firstOrCreate(['code' => $kode], ['name' => $kode]);
        $start = $startDate ?? now()->addDays(10)->toDateString();
        $end = $endDate ?? now()->addDays(10)->toDateString();
        return $this->actingAs($user)->postJson('/api/leaves', [
            'employee_id' => $user->employee_id,
            'leave_type_id' => $type->id,
            'start_date' => $start,
            'end_date' => $end,
            'total_days' => 1,
            'reason' => 'test',
        ]);
    }

    public function test_cuti_sakit_boleh_diajukan_hari_ini(): void
    {
        [$user] = $this->pegawai();
        $hariIni = now()->toDateString();
        $besok = now()->addDay()->toDateString();

        $this->ajukan($user, 'SICK', $hariIni, $besok)->assertOk();
        $this->assertDatabaseHas('leave_requests', [
            'employee_id' => $user->employee_id,
            'start_date' => $hariIni,
        ]);
    }

    public function test_cuti_berkabung_boleh_diajukan_hari_ini(): void
    {
        [$user] = $this->pegawai('5002');
        $hariIni = now()->toDateString();

        $this->ajukan($user, 'MOURNING', $hariIni, $hariIni)->assertOk();
    }

    public function test_cuti_tahunan_hari_ini_masih_ditolak(): void
    {
        [$user] = $this->pegawai('5003');
        $hariIni = now()->toDateString();

        $this->ajukan($user, 'ANNUAL', $hariIni, $hariIni)
            ->assertStatus(400)
            ->assertJsonFragment(['message' => 'Cuti tahunan wajib diajukan minimal 1 minggu sebelumnya kecuali dalam keadaan darurat.']);
    }

    public function test_cuti_melahirkan_hari_ini_masih_ditolak(): void
    {
        [$user] = $this->pegawai('5004');
        $hariIni = now()->toDateString();

        $this->ajukan($user, 'MATERNITY', $hariIni, $hariIni)->assertStatus(400);
    }
}
