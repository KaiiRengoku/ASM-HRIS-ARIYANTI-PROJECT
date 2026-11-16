<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileAutoCreateTest extends TestCase
{
    use RefreshDatabase;

    public function test_struktural_profil_dibuat_otomatis_saat_pertama_aksess(): void
    {
        $employee = \App\Models\Employee::create(['nik' => '701', 'nama_lengkap' => 'Test', 'email' => 't@t.id', 'tanggal_masuk_kerja' => '2020-01-01']);
        $user = User::create(['nik' => '701', 'name' => 'T', 'email' => 't2@t.id', 'password' => 'password']);
        $user->employee_id = $employee->id;
        $user->save();

        $this->assertFalse($employee->fresh()->hasStrukturalProfil());

        $this->actingAs($user)->getJson('/api/profile')->assertOk();

        $this->assertTrue($employee->fresh()->hasStrukturalProfil());
        $this->assertNull($employee->fresh()->strukturalProfil->golongan_ruang);
    }
}
