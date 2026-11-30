<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\EmployeeDocument;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Storage;

class ReportController extends Controller
{
    private function audit(Request $request, string $endpoint, string $type, int $id)
    {
        AuditLog::create([
            'user_id' => $request->user()->id,
            'action' => 'EXPORT_REPORT',
            'auditable_type' => $type,
            'auditable_id' => $id,
            'new_values' => ['endpoint' => $endpoint, 'filter' => $request->query()],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
        ]);
    }

    // Daftar pegawai untuk ekspor. KABAG (bila diberi izin ekspor) tetap dibatasi unitnya.
    // Tanpa filter: ekspor selalu memuat seluruh pegawai (aktif & nonaktif).
    private function employeesQuery(Request $request)
    {
        return Employee::with(['position', 'organizationalUnit'])
            ->when($this->kabagUnitId($request), fn ($q, $unitId) => $q->where('organizational_unit_id', $unitId))
            ->when($request->filled('organizational_unit_id'), fn ($q) => $q->where('organizational_unit_id', $request->integer('organizational_unit_id')))
            ->when($request->filled('status_kepegawaian'), fn ($q) => $q->where('status_kepegawaian', $request->input('status_kepegawaian')));
    }

    // Hitung durasi masa kerja (tahun) dari tanggal_masuk_kerja.
    // Publik agar bisa diuji regresi langsung (EmployeeExportLamaKerjaTest).
    public function durasiMasaKerja(?string $tanggalMasuk): string
    {
        if (!$tanggalMasuk) {
            return '';
        }
        try {
            $masuk = \Carbon\Carbon::parse($tanggalMasuk);
            // Carbon 3: diffInYears(..., false) menghasilkan signed NEGATIF
            // untuk tanggal lampau → guard `$tahun > 0` selalu false.
            // Pakai absolute (true) agar lama kerja benar.
            $tahun = now()->diffInYears($masuk, true);
            // Floor ke tahun penuh yang benar-benar sudah dilalui
            // (2 tahun 6 bulan → 2 tahun; 14 bulan → 1 tahun).
            return $tahun >= 1 ? (int) floor($tahun) . ' tahun' : '< 1 tahun';
        } catch (\Exception) {
            return '';
        }
    }

public function exportEmployees(Request $request)
{
    $employees = $this->employeesQuery($request)->get();

    $fh = fopen('php://temp', 'r+');
    fputcsv($fh, ['Nomor Induk Kepegawaian', 'Nama', 'Email', 'Jabatan', 'Jabatan Utama', 'Unit', 'Status', 'Telepon', 'Tanggal Masuk', 'Lama Kerja']);
    foreach ($employees as $emp) {
        fputcsv($fh, [
            $emp->nik,
            $emp->nama_lengkap,
            $emp->email,
            $emp->position?->name ?? '',
            $emp->jabatan_utama ?? '',
            $emp->organizationalUnit?->name ?? '',
            $emp->status_kepegawaian ?? '',
            $emp->nomor_hp ?? '',
            $emp->tanggal_masuk_kerja ?? '',
            $this->durasiMasaKerja($emp->tanggal_masuk_kerja?->format('Y-m-d')),
        ]);
    }
    rewind($fh);
    $csv = stream_get_contents($fh);
    fclose($fh);

    $this->audit($request, 'reports/employees/export', Employee::class, 0);

    return Response::make($csv, 200, [
        'Content-Type' => 'text/csv',
        'Content-Disposition' => 'attachment; filename="pegawai_' . date('Y-m-d') . '.csv"',
    ]);
}

public function exportLeaves(Request $request)
{
    $leaves = $this->leaveQuery($request)->get();

    $fh = fopen('php://temp', 'r+');
    fputcsv($fh, ['Pegawai', 'Jenis', 'Tanggal Mulai', 'Tanggal Selesai', 'Total Hari', 'Status']);
    foreach ($leaves as $l) {
        fputcsv($fh, [
            $l->employee->nama_lengkap ?? '',
            $l->leaveType->name ?? '',
            $l->start_date,
            $l->end_date,
            $l->total_days,
            $l->status,
        ]);
    }
    rewind($fh);
    $csv = stream_get_contents($fh);
    fclose($fh);

    $this->audit($request, 'reports/leaves/export', LeaveRequest::class, 0);

    return Response::make($csv, 200, [
        'Content-Type' => 'text/csv',
        'Content-Disposition' => 'attachment; filename="cuti_' . date('Y-m-d') . '.csv"',
    ]);
}

private function leaveQuery(Request $request)
{
    $request->validate([
        'status' => 'nullable|string',
        'leave_type_id' => 'nullable|exists:leave_types,id',
        'employee_id' => 'nullable|exists:employees,id',
        'from' => 'nullable|date',
        'to' => 'nullable|date|after_or_equal:from',
    ], [
        'status.string' => 'Status harus berupa teks.',
        'leave_type_id.exists' => 'Jenis cuti tidak valid.',
        'employee_id.exists' => 'Pegawai tidak valid.',
        'from.date' => 'Tanggal mulai tidak valid.',
        'to.date' => 'Tanggal selesai tidak valid.',
        'to.after_or_equal' => 'Tanggal selesai harus setelah atau sama dengan tanggal mulai.',
    ]);

    $query = LeaveRequest::with(['employee', 'leaveType']);

    if ($request->filled('from') || $request->filled('to')) {
        if ($request->filled('from')) {
            $query->where('created_at', '>=', \Carbon\Carbon::parse($request->from)->startOfDay());
        }
        if ($request->filled('to')) {
            $query->where('created_at', '<=', \Carbon\Carbon::parse($request->to)->endOfDay());
        }
    } else {
        $query->whereBetween('created_at', [now()->startOfYear(), now()->endOfYear()]);
    }

    return $query
        ->when($this->kabagUnitId($request), fn ($q, $unitId) => $q->whereHas('employee', fn ($e) => $e->where('organizational_unit_id', $unitId)))
        ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
        ->when($request->filled('leave_type_id'), fn ($q) => $q->where('leave_type_id', $request->leave_type_id))
        ->when($request->filled('employee_id'), fn ($q) => $q->where('employee_id', $request->employee_id));
}

    public function leaveRecap(Request $request)
    {
        $request->validate([
            'scope' => 'nullable|in:akademik,unit',
            'organizational_unit_id' => 'nullable|exists:organizational_units,id',
        ]);
        $year = (int) $request->query('year', date('Y'));
        // §1.4/§1.5: rekap lingkup akademik (dosen) untuk perencanaan penggantian pengajar.
        $employees = Employee::with('position')
            ->when($request->query('scope') === 'akademik', fn ($q) => $q->where('is_dosen', true))
            ->when($request->filled('organizational_unit_id'), fn ($q) => $q->where('organizational_unit_id', $request->organizational_unit_id))
            ->orderBy('nama_lengkap')->get();

        $annualId = \App\Models\LeaveType::where('code', 'ANNUAL')->value('id');
        $balances = LeaveBalance::where('period_year', $year)
            ->where('leave_type_id', $annualId)
            ->get()
            ->keyBy('employee_id');

        $riwayat = LeaveRequest::with('leaveType')
            ->whereYear('start_date', $year)
            ->whereIn('employee_id', $employees->pluck('id'))
            ->orderBy('start_date')
            ->get()
            ->groupBy('employee_id');

        $data = $employees->map(function ($emp) use ($balances, $riwayat, $year) {
            $b = $balances->get($emp->id);

            return [
                'employee_id' => $emp->id,
                'nik' => $emp->nik,
                'nama_lengkap' => $emp->nama_lengkap,
                'jabatan' => $emp->position?->name,
                'is_dosen' => (bool) $emp->is_dosen,
                'period_year' => $year,
                'entitled_days' => (float) ($b->entitled_days ?? 0),
                'adjustment_days' => (float) ($b->adjustment_days ?? 0),
                'used_days' => (float) ($b->used_days ?? 0),
                'remaining_days' => (float) ($b->remaining_days ?? 0),
                'riwayat_cuti' => $riwayat->get($emp->id, collect())->map(fn ($l) => [
                    'id' => $l->id,
                    'jenis' => $l->leaveType->name ?? 'Cuti',
                    'start_date' => $l->start_date->format('Y-m-d'),
                    'end_date' => $l->end_date->format('Y-m-d'),
                    'total_days' => (float) $l->total_days,
                    'status' => $l->status,
                ])->values(),
            ];
        })->values();

        return response()->json(['success' => true, 'data' => $data, 'meta' => ['year' => $year]]);
    }

    public function exportEmployeesExcel(Request $request)
{
    $employees = $this->employeesQuery($request)->get();
    $rows = '';
    foreach ($employees as $emp) {
        $rows .= '<tr><td>' . e($emp->nik) . '</td><td>' . e($emp->nama_lengkap) . '</td><td>' . e($emp->email) . '</td><td>' . e($emp->position?->name ?? '') . '</td><td>' . e($emp->jabatan_utama ?? '') . '</td><td>' . e($emp->organizationalUnit?->name ?? '') . '</td><td>' . e($emp->status_kepegawaian ?? '') . '</td><td>' . e($emp->nomor_hp ?? '') . '</td><td>' . e($emp->tanggal_masuk_kerja ?? '') . '</td><td>' . e($this->durasiMasaKerja($emp->tanggal_masuk_kerja?->format('Y-m-d'))) . '</td></tr>';
    }
    $html = '<table border="1"><tr><th>Nomor Induk Kepegawaian</th><th>Nama</th><th>Email</th><th>Jabatan</th><th>Jabatan Utama</th><th>Unit</th><th>Status</th><th>Telepon</th><th>Tanggal Masuk</th><th>Lama Kerja</th></tr>' . $rows . '</table>';
    $this->audit($request, 'reports/employees/excel', Employee::class, 0);
    return Response::make($html, 200, [
        'Content-Type' => 'application/vnd.ms-excel',
        'Content-Disposition' => 'attachment; filename="pegawai_' . date('Y-m-d') . '.xls"',
    ]);
}

public function exportLeavesExcel(Request $request)
{
    $leaves = $this->leaveQuery($request)->get();
    $rows = '';
    foreach ($leaves as $l) {
        $rows .= '<tr><td>' . e($l->employee->nama_lengkap ?? '') . '</td><td>' . e($l->leaveType->name ?? '') . '</td><td>' . e($l->start_date) . '</td><td>' . e($l->end_date) . '</td><td>' . e($l->total_days) . '</td><td>' . e($l->status) . '</td></tr>';
    }
    $html = '<table border="1"><tr><th>Pegawai</th><th>Jenis</th><th>Mulai</th><th>Selesai</th><th>Total</th><th>Status</th></tr>' . $rows . '</table>';
    $this->audit($request, 'reports/leaves/excel', LeaveRequest::class, 0);
    return Response::make($html, 200, [
        'Content-Type' => 'application/vnd.ms-excel',
        'Content-Disposition' => 'attachment; filename="cuti_' . date('Y-m-d') . '.xls"',
    ]);
}

private function canViewBiodata(Request $request, int $employeeId): bool
{
    if ($request->user()->roles()->whereIn('code', ['HRD', 'DIREKTUR', 'PD_I', 'PD_II', 'PD_III'])->exists()) {
        return true;
    }
    return $employeeId === (int) $request->user()->employee_id;
}

public function exportBiodataPdf(Request $request, $id)
{
    if (!$this->canViewBiodata($request, (int) $id)) {
        return response()->json(['success' => false, 'message' => 'Forbidden.'], 403);
    }
    $detail = $request->query('detail', 'full') === 'lite' ? 'lite' : 'full';
    $employee = Employee::with([
        'position', 'organizationalUnit', 'educations', 'functional',
        'teachingAssignments', 'positionHistories', 'user.roles',
        'certifications',
        'dosenProfil.skRecords',
        'strukturalProfil.skRecords',
    ])->findOrFail($id);
    $isDosen = (bool) $employee->is_dosen;
    $isPegawai = $isDosen || collect($employee->user?->roles)->contains(fn ($r) => in_array(($r['code'] ?? $r), ['PEGAWAI', 'DOSEN'], true));
    $fotoUrl = $this->biodataFotoUrl($employee);
    $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.biodata', compact('employee', 'isDosen', 'isPegawai', 'fotoUrl', 'detail'));
    $suffix = $detail === 'lite' ? '_lite' : '_full';
    $this->audit($request, 'reports/biodata-pdf/' . $id . '?detail=' . $detail, Employee::class, (int) $id);
    return $pdf->download('biodata' . $suffix . '_' . $employee->nik . '.pdf');
}

public function exportBiodataWord(Request $request, $id)
{
    if (!$this->canViewBiodata($request, (int) $id)) {
        return response()->json(['success' => false, 'message' => 'Forbidden.'], 403);
    }
    $detail = 'full';
    $employee = Employee::with([
        'position', 'organizationalUnit', 'educations', 'functional',
        'teachingAssignments', 'positionHistories', 'user.roles',
        'certifications',
        'dosenProfil.skRecords',
        'strukturalProfil.skRecords',
    ])->findOrFail($id);
    $isDosen = (bool) $employee->is_dosen;
    $isPegawai = $isDosen || collect($employee->user?->roles)->contains(fn ($r) => in_array(($r['code'] ?? $r), ['PEGAWAI', 'DOSEN'], true));
    $fotoUrl = $this->biodataFotoUrl($employee);
    $html = view('pdf.biodata', compact('employee', 'isDosen', 'isPegawai', 'fotoUrl', 'detail'))->render();
    $filename = 'biodata_' . $employee->nik . '.doc';
    $this->audit($request, 'reports/biodata-word/' . $id, Employee::class, (int) $id);
    return Response::make($html, 200, [
        'Content-Type' => 'application/msword',
        'Content-Disposition' => 'attachment; filename="' . $filename . '"',
    ]);
}

// Ambil URL base64 foto terbaru (dokumen tipe "Foto") milik pegawai.
private function biodataFotoUrl(Employee $employee): ?string
{
    $foto = $employee->documents()
        ->where('document_type', 'Foto')
        ->orderByDesc('id')
        ->first();
    if (!$foto) {
        return null;
    }
    return self::fotoToBase64($foto->storage_disk, $foto->storage_path);
}

public function exportEmployeesPdf(Request $request)
{
    $employees = $this->employeesQuery($request)->get();

    // Ambil data foto + dokumen untuk tiap pegawai.
    $photos = [];
    $employeeDocs = EmployeeDocument::whereIn('employee_id', $employees->pluck('id'))
        ->where('document_type', 'Foto')
        ->orderBy('id')
        ->get()
        ->groupBy('employee_id');
    foreach ($employees as $emp) {
        $docs = $employeeDocs->get($emp->id, collect());
        $photos[$emp->id] = $docs->isNotEmpty() ? [
            'storage_disk' => $docs->first()->storage_disk,
            'storage_path' => $docs->first()->storage_path,
        ] : null;
    }

    $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.employees', [
        'employees' => $employees,
        'photos' => $photos,
    ]);
    $this->audit($request, 'reports/employees/pdf', Employee::class, 0);
    return $pdf->download('pegawai_' . date('Y-m-d') . '.pdf');
}

// Baca gambar foto dari storage, kembalikan sebagai data-URI base64 agar bisa
// di-embed ke PDF (DomPDF tak bisa akses file lokal relatif). Dipanggil dari view Blade.
public function fotoToBase64(?string $disk, ?string $path): ?string
{
    if (!$disk || !$path) {
        return null;
    }
    try {
        $contents = Storage::disk($disk)->get($path);
        if (!$contents) {
            return null;
        }
        $mime = str_contains($path, '.png') ? 'image/png' : 'image/jpeg';
        return 'data:' . $mime . ';base64,' . base64_encode($contents);
    } catch (\Exception) {
        return null;
    }
}

public function exportLeavesPdf(Request $request)
{
    $leaves = $this->leaveQuery($request)->get();
    $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.leaves', compact('leaves'));
    $this->audit($request, 'reports/leaves/pdf', LeaveRequest::class, 0);
    return $pdf->download('cuti_' . date('Y-m-d') . '.pdf');
}
}
