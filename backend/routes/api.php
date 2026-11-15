<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\LeaveController;
use App\Http\Controllers\LeaveTypeController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\CalendarViewController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\LeaveBalanceController;
use App\Http\Controllers\WorkScheduleController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProfileEducationController;
use App\Http\Controllers\ProfileFunctionalController;
use App\Http\Controllers\ProfileTeachingAssignmentController;
use App\Http\Controllers\ProfileSkRecordController;
use App\Http\Controllers\ProfileCertificationController;
use App\Http\Controllers\ProfilePositionHistoryController;
use App\Http\Controllers\ProfileDosenController;
use App\Http\Controllers\ProfileStrukturalController;
use App\Http\Controllers\ProfileDosenSkController;
use App\Http\Controllers\ProfileStrukturalSkController;
use App\Http\Controllers\RolePermissionController;
use Illuminate\Support\Facades\Route;


// Otorisasi channel websocket. Route bawaan (/api/broadcasting/auth dari
// withBroadcasting) tidak memakai auth:sanctum sama sekali, sehingga klien
// yang mengirim Bearer token pun tetap ditolak 500. Kita daftarkan ulang
// di dalam grup auth:sanctum; route pertama yang cocok akan dipakai.
Route::post('/broadcasting/auth', [\Illuminate\Broadcasting\BroadcastController::class, 'authenticate'])
    ->middleware('auth:sanctum');

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:3,1');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:5,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', [AuthController::class, 'user']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/dashboard/hrd/stats', [DashboardController::class, 'hrdStats'])->middleware('role:HRD');
    Route::get('dashboard/stats', [DashboardController::class, 'stats']);

    Route::get('employees', [EmployeeController::class, 'index'])->middleware('permission:employee.view');
    Route::get('employees/{employee}', [EmployeeController::class, 'show'])->middleware('permission:employee.view');

    Route::middleware('permission:employee.create')->group(function () {
        Route::post('employees', [EmployeeController::class, 'store']);
    });
    Route::middleware('permission:employee.update')->group(function () {
        Route::put('employees/{employee}', [EmployeeController::class, 'update']);
    });
    Route::middleware('permission:employee.delete')->group(function () {
        Route::delete('employees/{employee}', [EmployeeController::class, 'destroy']);
    });
    // Hapus akun login saja (data pegawai tetap) — setara dengan kelola akun,
    // jadi gerbangnya sama: HRD + auth.user.update, bukan employee.delete.
    Route::middleware(['role:HRD', 'permission:auth.user.update'])->group(function () {
        Route::put('employees/{employee}/account', [EmployeeController::class, 'updateAccount']);
        Route::delete('employees/{employee}/account', [EmployeeController::class, 'destroyAccount']);
    });
    Route::get('roles', function () {
        return response()->json(['success' => true, 'data' => \App\Models\Role::all()]);
    })->middleware('permission:employee.view');

    Route::middleware('permission:auth.role.manage')->group(function () {
        Route::get('role-permissions', [RolePermissionController::class, 'index']);
        Route::put('role-permissions', [RolePermissionController::class, 'updateAll']);
    });

    Route::middleware('permission:calendar.manage')->group(function () {
        Route::post('holidays', [CalendarController::class, 'store']);
        Route::put('holidays/{holiday}', [CalendarController::class, 'update']);
        Route::delete('holidays/{holiday}', [CalendarController::class, 'destroy']);
        Route::patch('holidays/{holiday}/toggle', [CalendarController::class, 'toggle']);
        Route::post('work-schedules', [WorkScheduleController::class, 'store']);
        Route::post('work-schedules/bulk', [WorkScheduleController::class, 'storeBulk']);
        Route::put('work-schedules/{workSchedule}', [WorkScheduleController::class, 'update']);
        Route::patch('work-schedules/{workSchedule}/toggle', [WorkScheduleController::class, 'toggle']);
        Route::delete('work-schedules/{workSchedule}', [WorkScheduleController::class, 'destroy']);
    });

    Route::middleware('permission:leave.adjust_balance')->group(function () {
        Route::post('leave-balances/adjust', [LeaveBalanceController::class, 'adjust']);
        Route::post('leave-balances/accrue', [LeaveBalanceController::class, 'accrue']);
    });

    Route::get('audit-logs', [AuditLogController::class, 'index'])
        ->middleware('permission:audit.view');

    Route::middleware('permission:leave.approve')->group(function () {
        Route::post('leave-attachments/{attachment}/verify', [LeaveController::class, 'verifyAttachment']);
    });
    Route::delete('leaves/{leave}', [LeaveController::class, 'destroy'])
        ->middleware('permission:leave.delete');

    Route::middleware('permission:employee.export')->group(function () {
        Route::get('reports/employees/export', [ReportController::class, 'exportEmployees']);
        Route::get('reports/employees/excel', [ReportController::class, 'exportEmployeesExcel']);
        Route::get('reports/employees/pdf', [ReportController::class, 'exportEmployeesPdf']);
    });
    Route::middleware('permission:leave.export')->group(function () {
        Route::get('reports/leaves/export', [ReportController::class, 'exportLeaves']);
        Route::get('reports/leaves/excel', [ReportController::class, 'exportLeavesExcel']);
        Route::get('reports/leaves/pdf', [ReportController::class, 'exportLeavesPdf']);
    });
    Route::get('reports/leaves/recap', [ReportController::class, 'leaveRecap'])
        ->middleware(['role:HRD,DIREKTUR,PD_I,PD_II,PD_III', 'permission:leave.view']);

    Route::get('documents', [DocumentController::class, 'index'])->middleware('permission:document.view');
    Route::post('documents', [DocumentController::class, 'store'])->middleware('permission:document.upload');
    Route::get('documents/{document}', [DocumentController::class, 'show'])->middleware('permission:document.view');
    Route::get('documents/{document}/download', [DocumentController::class, 'download'])->middleware('permission:document.view');
    Route::get('documents/{document}/preview', [DocumentController::class, 'preview'])->middleware('permission:document.view');
    Route::delete('documents/{document}', [DocumentController::class, 'destroy'])->middleware('permission:document.delete');

    Route::get('leaves', [LeaveController::class, 'index'])->middleware('permission:leave.view');
    Route::post('leaves', [LeaveController::class, 'store'])->middleware('permission:leave.create');
    Route::get('leaves/{leave}', [LeaveController::class, 'show'])->middleware('permission:leave.view');
    Route::post('leaves/{leave}/cancel', [LeaveController::class, 'cancel'])->middleware('permission:leave.cancel');
    Route::middleware(['role:KABAG,DIREKTUR,HRD,PD_I,PD_II,PD_III', 'permission:leave.approve'])->group(function () {
        Route::post('leaves/{leave}/approve', [LeaveController::class, 'approve']);
    });
    Route::middleware(['role:KABAG,DIREKTUR,HRD,PD_I,PD_II,PD_III', 'permission:leave.reject'])->group(function () {
        Route::post('leaves/{leave}/reject', [LeaveController::class, 'reject']);
    });
    Route::get('leave-types', [LeaveTypeController::class, 'index']);
    Route::get('holidays', [CalendarController::class, 'index']);
    Route::get('calendar-view', [CalendarViewController::class, 'index']);
    Route::get('work-schedules', [WorkScheduleController::class, 'index']);
    Route::get('leave-balances/employee/{employeeId}', [LeaveBalanceController::class, 'byEmployee'])->middleware('permission:leave.view');
    // Ringkasan saldo cuti seluruh pegawai — hanya HRD & pimpinan (KABAG/DOSEN/PEGAWAI 403).
    Route::get('leave-balances', [LeaveBalanceController::class, 'index'])
        ->middleware(['role:HRD,DIREKTUR,PD_I,PD_II,PD_III', 'permission:leave.view']);
    Route::get('positions', function () {
        return response()->json(['success' => true, 'data' => \App\Models\Position::where('is_active', true)->get()]);
    });
    Route::get('organizational-units', function () {
        return response()->json(['success' => true, 'data' => \App\Models\OrganizationalUnit::where('is_active', true)->get()]);
    });
    Route::get('leave-attachments/{attachment}/download', [LeaveController::class, 'downloadAttachment']);

    Route::get('notifications', [NotificationController::class, 'index']);
    Route::post('notifications/{notification}/read', [NotificationController::class, 'markAsRead']);
    Route::post('notifications/read-all', [NotificationController::class, 'markAllAsRead']);

    Route::get('reports/biodata-pdf/{id}', [ReportController::class, 'exportBiodataPdf'])->middleware('permission:report.view');
    Route::get('reports/biodata-word/{id}', [ReportController::class, 'exportBiodataWord'])->middleware('permission:report.view');

    Route::get('/profile', [ProfileController::class, 'show']);
    Route::put('/profile', [ProfileController::class, 'update']);
    Route::post('/profile/password', [ProfileController::class, 'updatePassword']);
    Route::get('/profile/education', [ProfileEducationController::class, 'show']);
    Route::put('/profile/education', [ProfileEducationController::class, 'update']);
    Route::get('/profile/functional', [ProfileFunctionalController::class, 'show']);
    Route::put('/profile/functional', [ProfileFunctionalController::class, 'update']);
    Route::get('/profile/teaching-assignments', [ProfileTeachingAssignmentController::class, 'index']);
    Route::post('/profile/teaching-assignments', [ProfileTeachingAssignmentController::class, 'store']);
    Route::put('/profile/teaching-assignments/{teachingAssignment}', [ProfileTeachingAssignmentController::class, 'update']);
    Route::delete('/profile/teaching-assignments/{teachingAssignment}', [ProfileTeachingAssignmentController::class, 'destroy']);
    Route::get('/profile/position-histories', [ProfilePositionHistoryController::class, 'index']);
    Route::post('/profile/position-histories', [ProfilePositionHistoryController::class, 'store']);
    Route::put('/profile/position-histories/{positionHistory}', [ProfilePositionHistoryController::class, 'update']);
    Route::delete('/profile/position-histories/{positionHistory}', [ProfilePositionHistoryController::class, 'destroy']);
    Route::get('/profile/certifications', [ProfileCertificationController::class, 'index']);
    Route::post('/profile/certifications', [ProfileCertificationController::class, 'store']);
    Route::put('/profile/certifications/{certification}', [ProfileCertificationController::class, 'update']);
    Route::delete('/profile/certifications/{certification}', [ProfileCertificationController::class, 'destroy']);
    Route::get('/profile/sk-records', [ProfileSkRecordController::class, 'index']);
    Route::post('/profile/sk-records', [ProfileSkRecordController::class, 'store']);
    Route::put('/profile/sk-records/{skRecord}', [ProfileSkRecordController::class, 'update']);
    Route::delete('/profile/sk-records/{skRecord}', [ProfileSkRecordController::class, 'destroy']);

    // Two-profile system (Dosen & Struktural)
    Route::prefix('profile/dosen')->group(function () {
        Route::get('', [ProfileDosenController::class, 'show']);
        Route::put('', [ProfileDosenController::class, 'update']);
        Route::delete('', [ProfileDosenController::class, 'destroy']);
        Route::get('sk', [ProfileDosenSkController::class, 'index']);
        Route::post('sk', [ProfileDosenSkController::class, 'store']);
        Route::put('sk/{sk}', [ProfileDosenSkController::class, 'update']);
        Route::delete('sk/{sk}', [ProfileDosenSkController::class, 'destroy']);
    });

    Route::prefix('profile/struktural')->group(function () {
        Route::get('', [ProfileStrukturalController::class, 'show']);
        Route::put('', [ProfileStrukturalController::class, 'update']);
        Route::delete('', [ProfileStrukturalController::class, 'destroy']);
        Route::get('sk', [ProfileStrukturalSkController::class, 'index']);
        Route::post('sk', [ProfileStrukturalSkController::class, 'store']);
        Route::put('sk/{sk}', [ProfileStrukturalSkController::class, 'update']);
        Route::delete('sk/{sk}', [ProfileStrukturalSkController::class, 'destroy']);
    });
});