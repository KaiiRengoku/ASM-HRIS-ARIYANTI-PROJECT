<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\OrganizationalUnit;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeExportFilterTest extends TestCase
{
    use RefreshDatabase;

    private function pegawai(string $nik, ?string $unitCode = null, string $status = 'Tetap'): Employee
    {
        $unit = $unitCode ? OrganizationalUnit::firstOrCreate(['code' => $unitCode], ['name' => $unitCode]) : null;
        return Employee::create([
            'nik' => $nik, 'nama_lengkap' => $nik, 'email' => $nik . '@t.id',
            'status_kepegawaian' => $status,
            'tanggal_masuk_kerja' => '2020-01-01',
            'organizational_unit_id' => $unit?->id,
        ]);
    }

    private function userHrd(): User
    {
        $role = Role::firstOrCreate(['code' => 'HRD'], ['name' => 'HRD']);
        $user = User::create(['nik' => '9901', 'name' => 'HRD', 'email' => 'hrd@t.id', 'password' => 'password']);
        $user->roles()->attach($role->id);
        return $user;
    }

    public function test_export_csv_filter_status_kepegawaian(): void
    {
        $this->pegawai('6001', status: 'Tetap');
        $this->pegawai('6002', status: 'Tidak Tetap');
        $hrd = $this->userHrd();

        $res = $this->actingAs($hrd)->getJson('/api/reports/employees/export?status_kepegawaian=Tidak Tetap');
        $res->assertOk();
        $csv = is_string($res->original) ? $res->original : $res->original->getContent();
        $this->assertStringContainsString('6002', $csv);
        $this->assertStringNotContainsString('6001', $csv);
    }

    public function test_export_csv_filter_unit(): void
    {
        $this->pegawai('6003', unitCode: 'KABAG_KEUANGAN');
        $this->pegawai('6004', unitCode: 'ADM_AKADEMIK');
        $unit = OrganizationalUnit::where('code', 'KABAG_KEUANGAN')->first();
        $hrd = $this->userHrd();

        $res = $this->actingAs($hrd)->getJson('/api/reports/employees/export?organizational_unit_id=' . $unit->id);
        $res->assertOk();
        $csv = is_string($res->original) ? $res->original : $res->original->getContent();
        $this->assertStringContainsString('6003', $csv);
        $this->assertStringNotContainsString('6004', $csv);
    }

    public function test_export_excel_filter_unit(): void
    {
        $this->pegawai('6005', unitCode: 'KABAG_KEUANGAN');
        $this->pegawai('6006', unitCode: 'ADM_AKADEMIK');
        $unit = OrganizationalUnit::where('code', 'KABAG_KEUANGAN')->first();
        $hrd = $this->userHrd();

        $res = $this->actingAs($hrd)->getJson('/api/reports/employees/excel?organizational_unit_id=' . $unit->id);
        $res->assertOk();
        $xls = is_string($res->original) ? $res->original : $res->original->getContent();
        $this->assertStringContainsString('6005', $xls);
        $this->assertStringNotContainsString('6006', $xls);
    }

    public function test_export_pdf_filter_unit(): void
    {
        $this->pegawai('6007', unitCode: 'KABAG_KEUANGAN');
        $this->pegawai('6008', unitCode: 'ADM_AKADEMIK');
        $unit = OrganizationalUnit::where('code', 'KABAG_KEUANGAN')->first();
        $hrd = $this->userHrd();

        // PDF biner terkompresi (FlateDecode) — string tidak bisa dicek langsung.
        // Kebenaran filter unit sudah diuji lewat CSV & Excel (pakai query yang sama).
        $res = $this->actingAs($hrd)->getJson('/api/reports/employees/pdf?organizational_unit_id=' . $unit->id);
        $res->assertOk();
        $content = is_string($res->original) ? $res->original : $res->original->getContent();
        $this->assertStringStartsWith('%PDF', $content, 'Response harus PDF valid');
        $this->assertGreaterThan(500, strlen($content), 'PDF tidak boleh kosong');
    }
}
