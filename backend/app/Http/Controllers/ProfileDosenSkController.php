<?php

namespace App\Http\Controllers;

use App\Models\ProfilDosenSk;
use Illuminate\Http\Request;

class ProfileDosenSkController extends Controller
{
    private function canManage(Request $request, ProfilDosenSk $sk): bool
    {
        return $request->user()->hasRole('HRD')
            || (int) $sk->profilsDosen->employee_id === (int) $request->user()->employee_id;
    }

    public function index(Request $request)
    {
        $employee = $request->user()->employee ?? abort(404, 'Akun ini tidak terhubung ke data pegawai.');
        $dosen = $employee->dosenProfil;
        if (!$dosen) {
            return response()->json(['success' => true, 'data' => []]);
        }

        $records = $dosen->skRecords()->with('document')->orderByDesc('tanggal_sk')->get();
        return response()->json(['success' => true, 'data' => $records]);
    }

    private function rules(): array
    {
        return [
            'jenis_sk' => ['required', 'in:' . implode(',', ProfilDosenSk::JENIS)],
            'nomor_sk' => ['nullable', 'string', 'max:100'],
            'tanggal_sk' => ['nullable', 'date'],
            'tmt' => ['nullable', 'date'],
            'pejabat_penetap' => ['nullable', 'string', 'max:150'],
            'keterangan' => ['nullable', 'string'],
            'document_id' => ['nullable', 'exists:employee_documents,id'],
        ];
    }

    public function store(Request $request)
    {
        $employee = $request->user()->employee ?? abort(404);
        $dosen = $employee->dosenProfil ?? abort(404, 'Pegawai belum memiliki profil dosen.');

        $validated = $request->validate($this->rules());
        $this->ensureDocumentBelongsTo($employee, $validated['document_id'] ?? null);
        $record = $dosen->skRecords()->create($validated);
        return response()->json(['success' => true, 'data' => $record->fresh()->load('document')]);
    }

    public function update(Request $request, ProfilDosenSk $sk)
    {
        if (!$this->canManage($request, $sk)) {
            return response()->json(['success' => false, 'message' => 'Forbidden.'], 403);
        }
        $validated = $request->validate($this->rules());
        $this->ensureDocumentBelongsTo($sk->profilsDosen->employee, $validated['document_id'] ?? null);
        $sk->update($validated);
        return response()->json(['success' => true, 'data' => $sk->fresh()->load('document')]);
    }

    private function ensureDocumentBelongsTo(\App\Models\Employee $employee, ?int $documentId): void
    {
        if ($documentId === null) {
            return;
        }
        abort_if(!$employee->documents()->find($documentId), 422, 'Dokumen harus milik pegawai yang sama.');
    }

    public function destroy(Request $request, ProfilDosenSk $sk)
    {
        if (!$this->canManage($request, $sk)) {
            return response()->json(['success' => false, 'message' => 'Forbidden.'], 403);
        }
        $sk->delete();
        return response()->json(['success' => true]);
    }
}
