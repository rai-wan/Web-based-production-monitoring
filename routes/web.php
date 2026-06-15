<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TrackingController;
use App\Models\Tracking;

// ===============================
// VIEW ROUTES (FRONTEND)
// ===============================
Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return view('dashboard.dashboard');
});

Route::get('/tracking', function () {
    return view('tracking');
});

Route::get('/produksi', function () {
    return view('produksi');
});

Route::get('/target', function () {
    return view('target');
});

Route::get('/downtime', function () {
    return view('downtime');
});

Route::get('/laporan', function () {
    return view('laporan');
});

Route::get('/test', function () {
    return view('test');
});

Route::get('/migrate-db', function () {
    \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
    return "Migrasi berhasil: " . \Illuminate\Support\Facades\Artisan::output();
});


use App\Http\Controllers\KaryawanController;

Route::get('/karyawan', [KaryawanController::class, 'index']);
Route::post('/karyawan', [KaryawanController::class, 'store']);
Route::delete('/karyawan/{id}', [KaryawanController::class, 'destroy']);

// ===============================
// API LOCAL (UNTUK FRONTEND)
// ===============================
Route::get('/tracking-api', [TrackingController::class, 'index']);
Route::get('/tracking-api/{kode}', [TrackingController::class, 'show']);
Route::post('/tracking-api', [TrackingController::class, 'store']);


// ===============================
// DUMMY LAMA (BIARKAN UNTUK TEST)
// ===============================
Route::get('/dummy/{kode}/{station}', function ($kode, $station) {
    Tracking::create([
        'kode_produk' => $kode,
        'station' => $station,
        'status' => 'process'
    ]);
    return "ok";
});


// ===============================
// INPUT UTAMA (UNTUK IOT / RASPBERRY)
// ===============================
Route::get('/input/{kode}/{station}/{status}', function ($kode, $station, $status) {

    // SIMPAN DATA UTAMA
    Tracking::create([
        'kode_produk' => $kode,
        'station' => $station,
        'status' => $status
    ]);

    // ===============================
    // AUTO FINISH JIKA PACKING
    // ===============================
    if ($station == 'packing' && $status == 'process') {
        Tracking::create([
            'kode_produk' => $kode,
            'station' => 'finish',
            'status' => 'finish'
        ]);
    }

    return response()->json([
        'message' => 'data masuk',
        'kode' => $kode,
        'station' => $station,
        'status' => $status,
        'auto_finish' => ($station == 'packing' && $status == 'process') ? true : false
    ]);
});