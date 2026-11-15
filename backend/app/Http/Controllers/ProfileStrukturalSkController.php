<?php

namespace App\Http\Controllers;

use App\Models\ProfilStrukturalSk;
use Illuminate\Http\Request;

class ProfileStrukturalSkController extends Controller
{
    private function canManage(Request $request, ProfilStrukturalSk $sk): bool
    {
        return $request->user()->hasRole('HRD')
            || (int) $sk->profilsStruktural->employee_id === (int) $request->user()->employee_id;
    }

    public function index(Request $request)
    {
        $employee = $request->user()->employee ?? abort(404, 'Akun ini tidak terhubung ke data pegawai.');
        $struktural = $employee->strukturalProfil;
        if (!$struktural) {
            return response()->json(['success' => true, 'data' => []]);
        }

        $records = $struktural->skRecords()->with('document')->orderByDesc('tanggal_sk')->get();
        return response()->json(['success' => true, 'data' => $records]);
    }

    private function rules(): array
    {
        return [
            'nomor_sk' => ['nullable', 'string', 'max:100'],
            'tanggal_sk' => ['nullable', 'date'],
            'tmt' => ['nullable', 'date'],
            'jabatan' => ['nullable', 'array'], // json: {"dari":"...","ke":"..."}
            'jabatan.dari' => ['nullable', 'string'],
            'jabatan.ke' => ['nullable', 'string'],
            'pejabat_penetap' => ['nullable', 'string', 'max:150'],
            'keterangan' => ['nullable', 'string'],
            'document_id' => ['nullable', 'exists:employee_documents,id'],
        ];
    }

    public function store(Request $request)
    {
        $employee = $request->user()->employee ?? abort(404);
        $struktural = $employee->strukturalProfil ?? abort(404, 'Pegawai belum memiliki profil struktural.');

        $validated = $request->validate($this->rules());
        $record = $struktural->skRecords()->create($validated);
        return response()->json(['success' => true, 'data' => $record->fresh()->load('document')]);
    }

    public function update(Request $request, ProfilStrukturalSk $sk)
    {
        if (!$this->canManage($request, $sk)) {
            return response()->json(['success' => false, 'message' => 'Forbidden.'], 403);
        }
        $validated = $request->validate($this->rules());
        $sk->update($validated);
        return response()->json(['success' => true, 'data' => $sk->fresh()->load('document')]);
    }

    public function destroy(Request $request, ProfilStrukturalSk $sk)
    {
        if (!$this->canManage($request, $sk)) {
            return response()->json(['success' => false, 'message' => 'Forbidden.'], 403);
        }
        $sk->delete();
        return response()->json(['success' => true]);
    }
}
