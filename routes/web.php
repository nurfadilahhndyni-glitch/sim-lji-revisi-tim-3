<?php

use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\AuthorizationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FinalReportController;
use App\Http\Controllers\FinanceDebtController;
use App\Http\Controllers\ModuleController;
use App\Http\Controllers\ProfitLossController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SystemDesignController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:5,1');

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::get('/', DashboardController::class)->name('dashboard');

    Route::get('/laporan-laba-rugi', [ProfitLossController::class, 'index'])
        ->middleware('menu.access:profit-loss')
        ->name('profit-loss');

    // Tim 4 — pusat laporan terpadu dan laporan akhir.
    Route::middleware('menu.access:reports')->group(function (): void {
        Route::get('/laporan', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/laporan/ekspor', [ReportController::class, 'export'])->name('reports.export');
    });
    Route::get('/laporan-akhir', [FinalReportController::class, 'index'])
        ->middleware('menu.access:final_report')
        ->name('reports.final');

    // Tim 4 — dokumentasi hidup rancangan sistem.
    Route::get('/rancangan-sistem', [SystemDesignController::class, 'index'])
        ->middleware('menu.access:system_design')
        ->name('system-design.index');

    // Tim 4 — Manajemen Otorisasi per akun. Hanya Super Admin.
    Route::middleware(['role:super_admin', 'menu.access:authorization'])
        ->prefix('manajemen-otorisasi')
        ->name('authorization.')
        ->group(function (): void {
            Route::get('/', [AuthorizationController::class, 'index'])->name('index');
            Route::get('/{user}/atur', [AuthorizationController::class, 'edit'])->name('edit');
            Route::put('/{user}', [AuthorizationController::class, 'update'])->name('update');
            Route::post('/{user}/reset', [AuthorizationController::class, 'reset'])->name('reset');
        });

    Route::middleware('role:super_admin')->prefix('pengguna')->name('users.')->group(function (): void {
        Route::get('/', [UserManagementController::class, 'index'])->name('index');
        Route::get('/buat', [UserManagementController::class, 'create'])->name('create');
        Route::post('/', [UserManagementController::class, 'store'])->name('store');
        Route::get('/{user}/ubah', [UserManagementController::class, 'edit'])->name('edit');
        Route::put('/{user}', [UserManagementController::class, 'update'])->name('update');
    });

    // Modul CRUD. Hak menu diperiksa backend berdasarkan {module}.
    Route::middleware('menu.access')->group(function (): void {
        Route::get('/modul/{module}/{id}/file', [ModuleController::class, 'download'])->name('modules.file');
        Route::get('/modul/{module}', [ModuleController::class, 'index'])->name('modules.index');
        Route::get('/modul/{module}/buat', [ModuleController::class, 'create'])->name('modules.create');
        Route::post('/modul/{module}', [ModuleController::class, 'store'])->name('modules.store');
        Route::get('/modul/{module}/{id}/ubah', [ModuleController::class, 'edit'])->name('modules.edit');
        Route::put('/modul/{module}/{id}', [ModuleController::class, 'update'])->name('modules.update');
        Route::delete('/modul/{module}/{id}', [ModuleController::class, 'destroy'])->name('modules.destroy');
    });
});

Route::middleware(['auth'])->group(function (): void {
    Route::post('/modul/{module}/{id}/ajukan', [ModuleController::class, 'submit'])
        ->whereNumber('id')
        ->middleware('menu.access')
        ->name('modules.submit');
    Route::post('/modul/{module}/{id}/setujui', [ModuleController::class, 'approve'])
        ->whereNumber('id')
        ->middleware('menu.access')
        ->name('modules.approve');
    Route::post('/modul/{module}/{id}/bayar', [ModuleController::class, 'pay'])
        ->whereNumber('id')
        ->middleware('menu.access')
        ->name('modules.pay');
    Route::post('/modul/{module}/{id}/kembalikan', [ModuleController::class, 'returnToDraft'])
        ->whereNumber('id')
        ->middleware('menu.access')
        ->name('modules.return');
    Route::post('/modul/{module}/{id}/batalkan', [ModuleController::class, 'cancel'])
        ->whereNumber('id')
        ->middleware('menu.access')
        ->name('modules.cancel');
    Route::get('/modul/{module}/{id}/bayar-utang', [FinanceDebtController::class, 'createPayment'])
        ->whereNumber('id')
        ->middleware('menu.access')
        ->name('debts.payment.create');
    Route::post('/modul/{module}/{id}/bayar-utang', [FinanceDebtController::class, 'storePayment'])
        ->whereNumber('id')
        ->middleware('menu.access')
        ->name('debts.payment.store');
    Route::get('/modul/activities/{id}/progres', [ModuleController::class, 'editProgress'])
        ->whereNumber('id')
        ->middleware('menu.access:activities')
        ->name('activities.progress.edit');
    Route::put('/modul/activities/{id}/progres', [ModuleController::class, 'updateProgress'])
        ->whereNumber('id')
        ->middleware('menu.access:activities')
        ->name('activities.progress.update');
});

Route::get('/bukti-pembayaran-utang/{payment}', [FinanceDebtController::class, 'downloadProof'])
    ->middleware(['auth'])
    ->whereNumber('payment')
    ->name('debts.payment.file');

Route::middleware(['auth', 'role:staff', 'menu.access:attendances'])->group(function (): void {
    Route::post('/absensi/masuk', [AttendanceController::class, 'clockIn'])
        ->middleware('throttle:10,1')
        ->name('attendance.clock-in');
    Route::post('/absensi/pulang', [AttendanceController::class, 'clockOut'])
        ->middleware('throttle:10,1')
        ->name('attendance.clock-out');
    Route::post('/absensi/pengajuan', [AttendanceController::class, 'submitLeaveRequest'])
        ->name('attendance.leave-request');
});

Route::middleware(['auth', 'role:hr,super_admin', 'menu.access:attendances'])->group(function (): void {
    Route::get('/modul/attendances/{id}/correction', [AttendanceController::class, 'editCorrection'])
        ->whereNumber('id')
        ->name('attendance.correction.edit');
    Route::put('/modul/attendances/{id}/correction', [AttendanceController::class, 'correct'])
        ->whereNumber('id')
        ->name('attendance.correction.update');
    Route::post('/absensi/pengajuan/{id}/setujui', [AttendanceController::class, 'approveLeaveRequest'])
        ->whereNumber('id')
        ->name('attendance.leave-approve');
    Route::post('/absensi/pengajuan/{id}/tolak', [AttendanceController::class, 'rejectLeaveRequest'])
        ->whereNumber('id')
        ->name('attendance.leave-reject');
});

Route::middleware(['auth', 'role:super_admin'])->prefix('pengaturan')->name('settings.')->group(function (): void {
    Route::get('/absensi', [AttendanceController::class, 'editSettings'])->name('attendance');
    Route::put('/absensi', [AttendanceController::class, 'updateSettings'])->name('attendance.update');
});