<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// CONTROLLER
use App\Http\Controllers\TrackingController;
use App\Http\Controllers\Api\OperatorController;
use App\Http\Controllers\Api\DowntimeController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\LaporanController;

// ===============================
// TRACKING DATA
// ===============================
Route::get('/tracking', [TrackingController::class, 'index']);
Route::get('/tracking/{kode}', [TrackingController::class, 'show']);
Route::post('/tracking', [TrackingController::class, 'store']);

// ===============================
// DASHBOARD DATA
// ===============================
Route::get('/total-output', [TrackingController::class, 'totalOutput']);
Route::get('/total-reject', [TrackingController::class, 'totalReject']);
Route::get('/on-progress', [TrackingController::class, 'onProgress']);
Route::get('/today-output', [TrackingController::class, 'todayOutput']); 

Route::get('/target-shift', [TrackingController::class, 'targetShift']);
Route::get('/target-shift/{tanggal}', [TrackingController::class, 'targetByDate']);

// NEW DASHBOARD ENDPOINTS
Route::get('/dashboard/downtime', [DashboardController::class, 'downtimeTotal']);
Route::get('/dashboard/chart', [DashboardController::class, 'chartData']);
Route::get('/dashboard/machine-status', [DashboardController::class, 'machineStatus']);
Route::get('/dashboard/recent-activity', [DashboardController::class, 'recentActivity']);
Route::get('/dashboard/summary', [DashboardController::class, 'summary']); // ← endpoint baru: 1 roundtrip
Route::get('/dashboard/today-output', [DashboardController::class, 'totalOutputToday']);
Route::get('/dashboard/today-reject', [DashboardController::class, 'totalRejectToday']);

// ===============================
// OPERATOR ENDPOINT (STATION)
// ===============================
Route::post('/operator/cek-id', [OperatorController::class, 'cekId']);
Route::post('/operator/insert', [OperatorController::class, 'insert']);
Route::post('/operator/timbang', [OperatorController::class, 'timbang']);
Route::post('/operator/packing', [OperatorController::class, 'packing']);

// ===============================
// DOWNTIME API
// ===============================
Route::post('/downtime', [DowntimeController::class, 'store']);
Route::get('/downtime/data', [DowntimeController::class, 'getData']);
Route::get('/downtime/chart', [DowntimeController::class, 'chart']);

// ===============================
// LAPORAN & PRODUKSI API
// ===============================
Route::get('/laporan/data', [LaporanController::class, 'index']);
Route::get('/produksi/tabel', [LaporanController::class, 'produksiTabel']);
Route::get('/produksi/efisiensi', [LaporanController::class, 'efisiensi']);