<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileCertificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_pegawai_bisa_menambah_sertifikat(): void
    {
        $employee = \App\Models\Employee::create(['nik' => '444', 'nama_lengkap' => 'C', 'email' => 'c@t.id', 'tanggal_masuk_kerja' => '2020-01-01']);
        $user = User::create(['nik' => '444', 'name' => 'C', 'email' => 'c2@t.id', 'password' => 'password']);
        $user->employee_id = $employee->id;
        $user->save();

        $this->actingAs($user)->postJson('/api/profile/certifications', [
            'category' => 'SERTIFIKAT',
            'name' => 'Sertifikat Dosen',
            'organizer' => 'Lembaga Serdos',
            'issued_at' => '2026-05-15',
        ])->assertOk()->assertJsonPath('data.name', 'Sertifikat Dosen');

        $this->assertEquals(1, $employee->certifications()->count());
    }

    public function test_pegawai_bisa_index_sertifikat(): void
    {
        $employee = \App\Models\Employee::create(['nik' => '445', 'nama_lengkap' => 'C2', 'email' => 'c3@t.id', 'tanggal_masuk_kerja' => '2020-01-01']);
        $user = User::create(['nik' => '445', 'name' => 'C2', 'email' => 'c3b@t.id', 'password' => 'password']);
        $user->employee_id = $employee->id;
        $user->save();

        $employee->certifications()->create(['category' => 'PELATIHAN', 'name' => 'Pelatihan A']);
        $employee->certifications()->create(['category' => 'SEMINAR', 'name' => 'Seminar B']);

        $this->actingAs($user)->getJson('/api/profile/certifications')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }
}
