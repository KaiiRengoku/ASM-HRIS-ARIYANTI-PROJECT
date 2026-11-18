<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Arr;

class ProfileController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user()->load([
            'employee.position',
            'employee.dosenProfil.fakultas',
            'employee.dosenProfil.programStudi',
            'employee.strukturalProfil',
            'roles',
        ]);

        // Auto-create struktural profile if doesn't exist (all employees have one)
        if (!$user->employee->strukturalProfil) {
            $user->employee->strukturalProfil()->create([]);
            $user->employee->refresh();
        }

        $data = $user->toArray();
        $data['has_dosen_profil'] = $user->hasDosenProfil();
        $data['has_structural_profil'] = $user->hasStrukturalProfil();
        $data['is_dosen'] = $data['has_dosen_profil'];

        return response()->json(['success' => true, 'data' => $data]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $employee = $user->employee;
        if (!$employee) {
            return response()->json(['success' => false, 'message' => 'Data pegawai tidak ditemukan untuk akun ini.'], 404);
        }

        $validated = $request->validate([
            'nama_lengkap' => 'nullable|string|max:150',
            'jabatan_utama' => 'nullable|string|max:50',
            'nip' => 'nullable|string|size:9|regex:/^[0-9]{9}$/|unique:employees,nip,' . $employee->id,
            'tempat_lahir' => 'nullable|string|max:100',
            'tanggal_lahir' => 'nullable|date',
            'jenis_kelamin' => 'nullable|in:L,P',
            'agama' => 'nullable|string|max:30',
            'status_pernikahan' => 'nullable|in:Kawin,Belum Kawin,Cerai',
            'alamat_ktp' => 'nullable|string',
            'alamat_domisili' => 'nullable|string',
            'nomor_hp' => 'nullable|string|max:25',
            'tanggal_masuk_kerja' => 'nullable|date',
        ]);

        $employee->update(Arr::except($validated, ['riwayat_penelitian_pengabdian']));
        // Ensure struktural profile exists
        if (!$employee->strukturalProfil) {
            $employee->strukturalProfil()->create([]);
        }
        $user->load(['employee.position', 'employee.dosenProfil', 'employee.strukturalProfil', 'roles']);
        $data = $user->toArray();
        $data['has_dosen_profil'] = $user->hasDosenProfil();
        $data['has_structural_profil'] = $user->hasStrukturalProfil();
        $data['is_dosen'] = $data['has_dosen_profil'];

        return response()->json(['success' => true, 'data' => $data]);
    }

    public function updatePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $request->user()->update(['password' => Hash::make($validated['password'])]);

        return response()->json(['success' => true, 'message' => 'Kata sandi berhasil diubah.']);
    }
}
