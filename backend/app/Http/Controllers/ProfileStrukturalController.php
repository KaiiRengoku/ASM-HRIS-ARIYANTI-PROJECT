<?php

namespace App\Http\Controllers;

use App\Models\ProfilStruktural;
use Illuminate\Http\Request;

class ProfileStrukturalController extends Controller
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

    public function show(Request $request)
    {
        $employee = $this->resolveEmployee($request);
        return response()->json(['success' => true, 'data' => $employee->strukturalProfil]);
    }

    public function update(Request $request)
    {
        $employee = $this->resolveEmployee($request);
        $validated = $request->validate([
            'status_kepegawaian' => 'nullable|in:Tetap,Tidak Tetap',
            'golongan_ruang' => 'nullable|string|max:50',
            'tmt_pangkat' => 'nullable|date',
            'sertifikasi' => 'nullable|string',
            'unit_kerja' => 'nullable|string|max:150',
        ]);

        $data = array_filter($validated, fn ($v) => $v !== null && $v !== '');
        $profil = ProfilStruktural::updateOrCreate(
            ['employee_id' => $employee->id],
            $data
        );

        return response()->json(['success' => true, 'data' => $profil->fresh()]);
    }

    public function destroy(Request $request)
    {
        $employee = $this->resolveEmployee($request);
        $profil = $employee->strukturalProfil;
        if (!$profil) {
            return response()->json(['success' => false, 'message' => 'Profil struktural tidak ditemukan.'], 404);
        }
        $profil->delete();
        return response()->json(['success' => true]);
    }
}
