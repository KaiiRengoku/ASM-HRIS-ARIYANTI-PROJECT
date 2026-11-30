<?php

namespace App\Http\Controllers;

use App\Models\ProfilDosen;
use Illuminate\Http\Request;

class ProfileDosenController extends Controller
{
    private function resolveEmployee(Request $request): \App\Models\Employee
    {
        $user = $request->user();
        if ($request->filled('employee_id')) {
            if (!$user->hasRole('HRD')) {
                abort(403, 'Hanya HRD yang dapat mengelola profil pegawai lain.');
            }
            return \App\Models\Employee::findOrFail((int) $request->input('employee_id'));
        }
        return $user->employee ?? abort(404, 'Akun ini tidak terhubung ke data pegawai.');
    }

    private function canManage(Request $request, ProfilDosen $profil): bool
    {
        return $request->user()->hasRole('HRD')
            || (int) $profil->employee_id === (int) $request->user()->employee_id;
    }

    public function show(Request $request)
    {
        $employee = $this->resolveEmployee($request);

        // Guard: non-dosen non-HRD tidak boleh melihat profil dosen
        if (!$request->user()->hasRole('HRD') && !$employee->is_dosen) {
            return response()->json(['success' => false, 'message' => 'Pegawai ini bukan dosen.'], 403);
        }

        $profil = $employee->dosenProfil;

        return response()->json(['success' => true, 'data' => $profil?->load(['fakultas', 'programStudi'])]);
    }

    public function update(Request $request)
    {
        $employee = $this->resolveEmployee($request);

        // Guard: non-dosen non-HRD tidak boleh membuat profil dosen
        if (!$request->user()->hasRole('HRD') && !$employee->is_dosen) {
            return response()->json(['success' => false, 'message' => 'Hanya pegawai berstatus dosen atau HRD yang dapat mengelola profil dosen.'], 403);
        }

        $validated = $request->validate([
            'nidn' => 'nullable|string|max:20|unique:profils_dosen,nidn,' . ($employee->dosenProfil?->id ?? 0) . ',id',
            'nidk' => 'nullable|string|max:20|unique:profils_dosen,nidk,' . ($employee->dosenProfil?->id ?? 0) . ',id',
            'fakultas_id' => 'nullable|exists:fakultas,id',
            'program_studi_id' => 'nullable|exists:program_studi,id',
            'jabatan_fungsional' => 'nullable|in:Asisten Ahli,Lektor,Lektor Kepala,Guru Besar',
            'tmt_jabatan_fungsional' => 'nullable|date',
            'bidang_keahlian' => 'nullable|string|max:150',
            'unit_kerja' => 'nullable|string|max:150',
        ]);

        $profil = ProfilDosen::updateOrCreate(
            ['employee_id' => $employee->id],
            array_filter($validated, fn ($v) => $v !== null && $v !== '')
        );

        return response()->json(['success' => true, 'data' => $profil->fresh()->load(['fakultas', 'programStudi'])]);
    }

    public function destroy(Request $request)
    {
        $employee = $this->resolveEmployee($request);

        // Guard: non-dosen non-HRD tidak boleh hapus profil dosen
        if (!$request->user()->hasRole('HRD') && !$employee->is_dosen) {
            return response()->json(['success' => false, 'message' => 'Pegawai ini bukan dosen.'], 403);
        }

        $profil = $employee->dosenProfil;
        if (!$profil) {
            return response()->json(['success' => false, 'message' => 'Profil dosen tidak ditemukan.'], 404);
        }
        $profil->delete();
        return response()->json(['success' => true]);
    }
}
