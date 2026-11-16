<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileStrukturalSkTest extends TestCase
{
    use RefreshDatabase;

    public function test_pegawai_bisa_menambah_sk_jabatan(): void
    {
        $employee = \App\Models\Employee::create(['nik' => '333', 'nama_lengkap' => 'Pegawai', 'email' => 'p@t.id', 'tanggal_masuk_kerja' => '2020-01-01']);
        $user = User::create(['nik' => '333', 'name' => 'P', 'email' => 'p2@t.id', 'password' => 'password']);
        $user->employee_id = $employee->id;
        $user->save();

        // Auto-create struktural profile
        $this->actingAs($user)->getJson('/api/profile')->assertOk();
        $employee->refresh();

        $this->actingAs($user)->postJson('/api/profile/struktural/sk', [
            'nomor_sk' => '421/500/2026',
            'tanggal_sk' => '2026-03-01',
            'tmt' => '2026-03-15',
            'jabatan' => ['dari' => 'Kasubag', 'ke' => 'Kabag'],
        ])->assertOk()->assertJsonPath('data.jabatan.ke', 'Kabag');

        $this->assertEquals(1, $employee->strukturalProfil->skRecords()->count());
    }

    public function test_pegawai_bisa_index_sk_jabatan(): void
    {
        $employee = \App\Models\Employee::create(['nik' => '334', 'nama_lengkap' => 'Pegawai2', 'email' => 'p3@t.id', 'tanggal_masuk_kerja' => '2020-01-01']);
        $user = User::create(['nik' => '334', 'name' => 'P2', 'email' => 'p3b@t.id', 'password' => 'password']);
        $user->employee_id = $employee->id;
        $user->save();

        $this->actingAs($user)->getJson('/api/profile')->assertOk();
        $employee->refresh();
        $employee->strukturalProfil->skRecords()->create([
            'nomor_sk' => '421/600/2026',
            'tanggal_sk' => '2026-06-01',
        ]);

        $this->actingAs($user)->getJson('/api/profile/struktural/sk')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }
}
