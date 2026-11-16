<?php

namespace Tests\Feature;

use App\Models\EmployeeDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfilePhotoUploadTest extends TestCase
{
    use RefreshDatabase;

    private function userWithDocPermission(string $nik, string $name, string $email): \App\Models\User
    {
        $role = \App\Models\Role::firstOrCreate(['code' => 'PEGAWAI'], ['name' => 'Pegawai/Staff']);
        $perm = \App\Models\Permission::firstOrCreate(['code' => 'document.upload'], ['name' => 'Unggah Dokumen']);
        $role->permissions()->syncWithoutDetaching([$perm->id]);

        $employee = \App\Models\Employee::create(['nik' => $nik, 'nama_lengkap' => $name, 'email' => $email, 'tanggal_masuk_kerja' => '2020-01-01']);
        $user = \App\Models\User::create(['nik' => $nik, 'name' => $name, 'email' => $email, 'password' => 'password']);
        $user->employee_id = $employee->id;
        $user->save();
        $user->roles()->attach($role->id);
        return $user;
    }

    public function test_upload_foto_synchrones_foto_path(): void
    {
        $user = $this->userWithDocPermission('801', 'Foto', 'f@t.id');
        $employee = $user->employee;

        $this->actingAs($user)->postJson('/api/documents', [
            'employee_id' => $employee->id,
            'document_type' => 'Foto',
            'file' => UploadedFile::fake()->image('foto.jpg', 200, 200),
        ])->assertOk();

        $employee->refresh();
        $this->assertNotNull($employee->foto_path, 'foto_path harus terisi setelah upload tipe Foto');

        $doc = $employee->documents()->where('document_type', 'Foto')->first();
        $this->assertSame($doc->storage_path, $employee->foto_path);
    }

    public function test_upload_dokumen_lain_tidak_ubah_foto_path(): void
    {
        $user = $this->userWithDocPermission('802', 'KTP', 'k@t.id');
        $employee = $user->employee;

        $this->actingAs($user)->postJson('/api/documents', [
            'employee_id' => $employee->id,
            'document_type' => 'KTP',
            'file' => UploadedFile::fake()->image('ktp.jpg', 100, 100),
        ])->assertOk();

        $employee->refresh();
        $this->assertNull($employee->foto_path, 'foto_path tidak boleh terisi oleh tipe dokumen selain Foto');
    }
}
