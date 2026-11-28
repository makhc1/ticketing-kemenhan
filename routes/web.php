<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MasterDataController;
use App\Http\Controllers\OperationsController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\TechnicianWorkspaceController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\WarehouseDisbursementController;
use App\Services\SlaMetricsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check() ? redirect('/dashboard') : redirect('/login'));

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/login/demo', [AuthController::class, 'demoLogin']);
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/dashboard', [DashboardController::class, 'index']);

    // Master Data (Khusus Admin; Master Lokasi dihapus sesuai spesifikasi)
    Route::middleware('role:admin')->prefix('master')->group(function (): void {
        Route::get('/unit', [MasterDataController::class, 'units']);
        Route::post('/unit', [MasterDataController::class, 'storeUnit']);
        Route::put('/unit/{unit}', [MasterDataController::class, 'updateUnit']);
        Route::post('/unit/{unit}/akun-satker', [MasterDataController::class, 'upsertSatkerAccount']);
        Route::delete('/unit/{unit}', [MasterDataController::class, 'destroyUnit']);

        Route::get('/pengguna', [MasterDataController::class, 'users']);
        Route::post('/pengguna', [MasterDataController::class, 'storeUser']);
        Route::put('/pengguna/{user}', [MasterDataController::class, 'updateUser']);
        Route::delete('/pengguna/{user}', [MasterDataController::class, 'destroyUser']);

        Route::get('/teknisi', [MasterDataController::class, 'technicians']);
        Route::post('/teknisi', [MasterDataController::class, 'storeTechnician']);
        Route::put('/teknisi/{technician}', [MasterDataController::class, 'updateTechnician']);
        Route::delete('/teknisi/{technician}', [MasterDataController::class, 'destroyTechnician']);

        Route::get('/jenis-kerusakan', [MasterDataController::class, 'damageTypes']);
        Route::post('/jenis-kerusakan', [MasterDataController::class, 'storeDamageType']);
        Route::put('/jenis-kerusakan/{damageType}', [MasterDataController::class, 'updateDamageType']);
        Route::delete('/jenis-kerusakan/{damageType}', [MasterDataController::class, 'destroyDamageType']);

        Route::get('/jenis-service', [MasterDataController::class, 'serviceTypes']);
        Route::post('/jenis-service', [MasterDataController::class, 'storeServiceType']);
        Route::put('/jenis-service/{serviceType}', [MasterDataController::class, 'updateServiceType']);
        Route::delete('/jenis-service/{serviceType}', [MasterDataController::class, 'destroyServiceType']);
    });

    // Operasional Tiket
    Route::get('/tiket', [TicketController::class, 'index']);
    Route::get('/tiket/buat', [TicketController::class, 'create'])->middleware('role:admin,satker');
    Route::post('/tiket', [TicketController::class, 'store'])->middleware('role:admin,satker');
    Route::get('/tiket/{ticket}', [TicketController::class, 'show']);
    Route::post('/tiket/{ticket}/transition', [TicketController::class, 'transition']);
    Route::post('/tiket/{ticket}/prioritas', [TicketController::class, 'overridePriority'])->middleware('role:admin');

    // Penugasan
    Route::get('/penugasan', [OperationsController::class, 'assignments'])->middleware('role:admin,teknisi');

    // Workspace Teknisi (Setor Foto Bukti Selesai & Pengajuan Barang Keluar)
    Route::middleware('role:admin,teknisi')->prefix('teknisi')->group(function (): void {
        Route::get('/', [TechnicianWorkspaceController::class, 'index'])->name('technician.workspace');
        Route::post('/tiket/{ticket}/mulai', [TechnicianWorkspaceController::class, 'startWork'])->name('technician.start');
        Route::get('/tiket/{ticket}/selesai', [TechnicianWorkspaceController::class, 'showCompleteForm'])->name('technician.complete.form');
        Route::post('/tiket/{ticket}/selesai', [TechnicianWorkspaceController::class, 'submitCompletion'])->name('technician.complete.submit');
    });

    // Log Pengeluaran Barang Gudang (Tiket & Non-Tiket + Verifikasi Admin)
    Route::middleware('role:admin,teknisi')->prefix('gudang')->group(function (): void {
        Route::get('/pengeluaran', [WarehouseDisbursementController::class, 'index'])->name('warehouse.index');
        Route::post('/pengeluaran', [WarehouseDisbursementController::class, 'store'])->name('warehouse.store');
        Route::post('/pengeluaran/{disbursement}/verifikasi', [WarehouseDisbursementController::class, 'verify'])
            ->middleware('role:admin')
            ->name('warehouse.verify');
        Route::patch('/pengeluaran/{disbursement}/barang-bekas', [WarehouseDisbursementController::class, 'updateOldPartStatus'])
            ->middleware('role:admin')
            ->name('warehouse.old-part-status');
    });

    // Monitoring
    Route::get('/monitoring/status', [OperationsController::class, 'monitoringStatus']);
    Route::get('/monitoring/sla', [OperationsController::class, 'monitoringSla'])->middleware('role:admin');

    // Laporan & Ekspor (Khusus Admin; Laporan Biaya dihapus)
    Route::middleware('role:admin')->prefix('laporan')->group(function (): void {
        Route::get('/gudang', fn (Request $r, SlaMetricsService $s) => app(ReportController::class)->index($r, 'gudang', $s));
        Route::get('/gudang/export/{format}', fn (Request $r, string $format, SlaMetricsService $s) => app(ReportController::class)->export($r, 'gudang', $format, $s));

        Route::get('/service', fn (Request $r, SlaMetricsService $s) => app(ReportController::class)->index($r, 'service', $s));
        Route::get('/service/export/{format}', fn (Request $r, string $format, SlaMetricsService $s) => app(ReportController::class)->export($r, 'service', $format, $s));

        Route::get('/kerusakan', fn (Request $r, SlaMetricsService $s) => app(ReportController::class)->index($r, 'kerusakan', $s));
        Route::get('/kerusakan/export/{format}', fn (Request $r, string $format, SlaMetricsService $s) => app(ReportController::class)->export($r, 'kerusakan', $format, $s));

        Route::get('/kinerja-teknisi', fn (Request $r, SlaMetricsService $s) => app(ReportController::class)->index($r, 'kinerja-teknisi', $s));
        Route::get('/kinerja-teknisi/export/{format}', fn (Request $r, string $format, SlaMetricsService $s) => app(ReportController::class)->export($r, 'kinerja-teknisi', $format, $s));

        Route::get('/sla', fn (Request $r, SlaMetricsService $s) => app(ReportController::class)->index($r, 'sla', $s));
        Route::get('/sla/export/{format}', fn (Request $r, string $format, SlaMetricsService $s) => app(ReportController::class)->export($r, 'sla', $format, $s));
    });

    // Administrasi Audit Log
    Route::get('/admin/audit', [ReportController::class, 'auditIndex'])->middleware('role:admin');
    Route::get('/admin/audit/export/csv', [ReportController::class, 'auditExportCsv'])->middleware('role:admin');

    // Akun & Notifikasi
    Route::get('/notifikasi', [OperationsController::class, 'notifications']);
    Route::post('/notifikasi/baca-semua', [OperationsController::class, 'markAllNotificationsRead']);
    Route::get('/notifikasi/pengaturan', [OperationsController::class, 'notificationSettings']);
    Route::put('/notifikasi/pengaturan', [OperationsController::class, 'updateNotificationSettings']);
    Route::get('/two-factor', [OperationsController::class, 'twoFactor']);
});
