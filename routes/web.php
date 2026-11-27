<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\BarangController;
use App\Http\Controllers\UnitKerjaController;
use App\Http\Controllers\LembagaKalibrasiController;
use App\Http\Controllers\MonitoringController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\StokController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\PeminjamanController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\MaintenanceController;
use App\Http\Controllers\AuditLogController;
use App\Models\ActivityLog;
use Illuminate\Support\Facades\Schema;

Route::get('/login', function () {
    return view('auth.login');
})->name('login')->middleware('guest');

Route::post('/login', function (Request $request) {
    $credentials = $request->only('username', 'password');
    if (Auth::attempt($credentials)) {
        $request->session()->regenerate();
        try {
            if (Schema::hasTable('activity_logs')) {
                ActivityLog::create([
                    'user_id' => Auth::id(), 'action' => 'LOGIN', 'entity_type' => 'User',
                    'entity_id' => (string) Auth::id(), 'url' => 'login', 'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(), 'created_at' => now(),
                ]);
            }
        } catch (\Throwable $e) { report($e); }
        return redirect()->intended('dashboard');
    }
    return back()->withErrors(['username' => 'Username atau password salah.']);
})->name('login.attempt');

Route::post('/logout', function (Request $request) {
    try {
        if (Auth::check() && Schema::hasTable('activity_logs')) {
            ActivityLog::create([
                'user_id' => Auth::id(), 'action' => 'LOGOUT', 'entity_type' => 'User',
                'entity_id' => (string) Auth::id(), 'url' => 'logout', 'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(), 'created_at' => now(),
            ]);
        }
    } catch (\Throwable $e) { report($e); }
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();
    return redirect()->route('login');
})->name('logout');

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::resource('barang', BarangController::class);
    Route::get('barang/{barang}/label', [BarangController::class, 'label'])->name('barang.label');

    Route::resource('unit', UnitKerjaController::class);
    Route::patch('unit/{unit}/toggle-status', [UnitKerjaController::class, 'toggleStatus'])->name('unit.toggleStatus');

    Route::resource('lembaga', LembagaKalibrasiController::class);
    Route::patch('lembaga/{lembaga}/toggle-status', [LembagaKalibrasiController::class, 'toggleStatus'])->name('lembaga.toggleStatus');

    Route::prefix('monitoring')->name('monitoring.')->group(function () {
        Route::get('/', [MonitoringController::class, 'index'])->name('index');
        Route::post('/', [MonitoringController::class, 'store'])->name('store');
        Route::put('/{id_mon}', [MonitoringController::class, 'update'])->name('update');
        Route::delete('/{id_mon}', [MonitoringController::class, 'destroy'])->name('destroy');
        Route::get('/cari-barang', [MonitoringController::class, 'cariBarang'])->name('cari-barang');
        Route::get('/export-excel', [MonitoringController::class, 'exportExcel'])->name('export.excel');
    });

    Route::get('/stok', [StokController::class, 'index'])->name('stok.index');
    Route::post('/stok/masuk', [StokController::class, 'masuk'])->name('stok.masuk');
    Route::post('/stok/keluar', [StokController::class, 'keluar'])->name('stok.keluar');

    Route::get('/budget', [BudgetController::class, 'index'])->name('budget.index');
    Route::post('/budget', [BudgetController::class, 'store'])->name('budget.store');

    Route::get('/peminjaman', [PeminjamanController::class, 'index'])->name('peminjaman.index');
    Route::post('/peminjaman', [PeminjamanController::class, 'store'])->name('peminjaman.store');
    Route::patch('/peminjaman/{peminjaman}/kembali', [PeminjamanController::class, 'kembali'])->name('peminjaman.kembali');

    Route::get('/maintenance', [MaintenanceController::class, 'index'])->name('maintenance.index');
    Route::patch('/maintenance/{monitoring}', [MaintenanceController::class, 'update'])->name('maintenance.update');

    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifikasi/periksa', [NotificationController::class, 'refresh'])->name('notifications.refresh');
    Route::patch('/notifikasi/baca-semua', [NotificationController::class, 'readAll'])->name('notifications.readAll');
    Route::patch('/notifikasi/{notification}/baca', [NotificationController::class, 'read'])->name('notifications.read');

    Route::get('/audit-trail', [AuditLogController::class, 'index'])->name('audit.index');

    Route::resource('users', UserController::class);
    Route::patch('users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('users.toggleStatus');
});

Route::get('/', fn () => redirect()->route('login'));
