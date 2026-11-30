<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\LeaveAttachment;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LeaveAttachmentDownloadTest extends TestCase
{
    use RefreshDatabase;

    private function userRole(string $roleCode, string $nik): User
    {
        $role = Role::firstOrCreate(['code' => $roleCode], ['name' => $roleCode]);
        $employee = Employee::create([
            'nik' => $nik, 'nama_lengkap' => $roleCode, 'email' => $nik . '@t.id',
            'tanggal_masuk_kerja' => '2020-01-01',
        ]);
        $user = User::create(['nik' => $nik, 'name' => $roleCode, 'email' => $nik . 'x@t.id', 'password' => 'password']);
        $user->employee_id = $employee->id;
        $user->save();
        $user->roles()->attach($role->id);
        return $user;
    }

    private function pengajuanDenganLampiran(User $pelapor): LeaveAttachment
    {
        $leaveType = LeaveType::firstOrCreate(['code' => 'SICK'], ['name' => 'Cuti Sakit']);
        $leave = LeaveRequest::create([
            'employee_id' => $pelapor->employee_id,
            'leave_type_id' => $leaveType->id,
            'status' => 'Pending',
            'start_date' => now()->addDays(7)->toDateString(),
            'end_date' => now()->addDays(8)->toDateString(),
            'total_days' => 2,
            'created_by' => $pelapor->id,
        ]);
        Storage::fake('public');
        Storage::disk('public')->put('leave/1/bukti.pdf', 'pdf-content');
        return LeaveAttachment::create([
            'leave_request_id' => $leave->id,
            'file_name' => 'bukti_sakit.pdf',
            'storage_disk' => 'public',
            'storage_path' => 'leave/1/bukti.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 10,
            'uploaded_by' => $pelapor->id,
            'attachment_type' => 'MEDICAL_CERTIFICATE',
        ]);
    }

    public function test_hrd_bisa_unduh_lampiran_pegawai_lain(): void
    {
        $pelapor = $this->userRole('PEGAWAI', '3001');
        $hrd = $this->userRole('HRD', '3002');
        $attachment = $this->pengajuanDenganLampiran($pelapor);

        $this->actingAs($hrd)
            ->getJson('/api/leave-attachments/' . $attachment->id . '/download')
            ->assertOk();
    }

    public function test_pd_bisa_unduh_lampiran_pegawai_lain(): void
    {
        $pelapor = $this->userRole('PEGAWAI', '3003');
        $pd = $this->userRole('PD_II', '3004');
        $attachment = $this->pengajuanDenganLampiran($pelapor);

        $this->actingAs($pd)
            ->getJson('/api/leave-attachments/' . $attachment->id . '/download')
            ->assertOk();
    }

    public function test_pegawai_lain_tidak_bisa_unduh_lampiran_asing(): void
    {
        $pelapor = $this->userRole('PEGAWAI', '3005');
        $asing = $this->userRole('PEGAWAI', '3006');
        $attachment = $this->pengajuanDenganLampiran($pelapor);

        $this->actingAs($asing)
            ->getJson('/api/leave-attachments/' . $attachment->id . '/download')
            ->assertStatus(403);
    }
}
