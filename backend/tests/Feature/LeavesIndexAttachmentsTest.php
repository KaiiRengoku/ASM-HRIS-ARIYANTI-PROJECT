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

class LeavesIndexAttachmentsTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_leave_termasuk_lampiran(): void
    {
        $role = Role::firstOrCreate(['code' => 'HRD'], ['name' => 'HRD']);
        $emp = Employee::create(['nik' => '4001', 'nama_lengkap' => 'P', 'email' => 'p@t.id', 'tanggal_masuk_kerja' => '2020-01-01']);
        $user = User::create(['nik' => '4001', 'name' => 'P', 'email' => 'p2@t.id', 'password' => 'password']);
        $user->employee_id = $emp->id;
        $user->save();
        $user->roles()->attach($role->id);

        $leave = LeaveRequest::create([
            'employee_id' => $emp->id,
            'leave_type_id' => LeaveType::firstOrCreate(['code' => 'SICK'], ['name' => 'Cuti Sakit'])->id,
            'status' => 'Pending',
            'start_date' => now()->addDays(7)->toDateString(),
            'end_date' => now()->addDays(8)->toDateString(),
            'total_days' => 2,
            'created_by' => $user->id,
        ]);
        Storage::fake('public');
        Storage::disk('public')->put('x.pdf', 'x');
        LeaveAttachment::create([
            'leave_request_id' => $leave->id,
            'attachment_type' => 'MEDICAL_CERTIFICATE',
            'file_name' => 'bukti.pdf',
            'storage_disk' => 'public',
            'storage_path' => 'x.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 1,
            'uploaded_by' => $user->id,
        ]);

        $res = $this->actingAs($user)->getJson('/api/leaves');
        $res->assertOk();
        $item = collect($res->json('data'))->firstWhere('id', $leave->id);
        $this->assertNotNull($item, 'Pengajuan harus ada di daftar');
        $this->assertCount(1, $item['attachments'] ?? [], 'Index harus menyertakan lampiran');
        $this->assertSame('bukti.pdf', $item['attachments'][0]['file_name']);
    }
}
