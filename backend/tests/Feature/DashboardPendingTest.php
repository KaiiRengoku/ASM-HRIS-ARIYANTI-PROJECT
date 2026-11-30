<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardPendingTest extends TestCase
{
    use RefreshDatabase;

    private function userDenganRole(string $roleCode, string $nik = '1001'): User
    {
        $role = Role::firstOrCreate(['code' => $roleCode], ['name' => $roleCode]);
        $employee = Employee::create([
            'nik' => $nik, 'nama_lengkap' => 'X', 'email' => 'x@t.id',
            'tanggal_masuk_kerja' => '2020-01-01',
        ]);
        $user = User::create(['nik' => $nik, 'name' => 'X', 'email' => 'x' . $nik . '@t.id', 'password' => 'password']);
        $user->employee_id = $employee->id;
        $user->save();
        $user->roles()->attach($role->id);
        return $user;
    }

    public function test_pd_stats_menghitung_semua_pending(): void
    {
        $pd = $this->userDenganRole('PD_II', '1002');
        $pdEmployeeId = $pd->employee_id;

        // Buat 3 pengajuan cuti Pending (mix: dosen + non-dosen)
        for ($i = 0; $i < 3; $i++) {
            $emp = Employee::create([
                'nik' => '2000' . $i, 'nama_lengkap' => 'Pegawai ' . $i,
                'email' => 'p' . $i . '@t.id', 'tanggal_masuk_kerja' => '2020-01-01',
                'is_dosen' => $i === 0,
            ]);
            LeaveRequest::create([
                'employee_id' => $emp->id,
                'leave_type_id' => \App\Models\LeaveType::firstOrCreate(['code' => 'ANNUAL'], ['name' => 'Cuti Tahunan'])->id,
                'status' => 'Pending',
                'start_date' => now()->addDays(10 + $i)->toDateString(),
                'end_date' => now()->addDays(11 + $i)->toDateString(),
                'total_days' => 1,
                'created_by' => $pdEmployeeId,
            ]);
        }

        $res = $this->actingAs($pd)->getJson('/api/dashboard/stats');

        $res->assertOk();
        $this->assertNotNull($res->json('data.pending_approval'), 'pdStats harus mengembalikan pending_approval');
        $this->assertGreaterThanOrEqual(3, (int) $res->json('data.pending_approval'));
    }
}
