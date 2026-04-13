<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Tracking;
use Carbon\Carbon;

class TrackingController extends Controller
{
    // ===============================
    // SIMPAN DATA (DARI API / STATION)
    // ===============================
    public function store(Request $request)
    {
        $request->validate([
            'kode' => 'required',
            'station' => 'required',
            'status' => 'required'
        ]);

        // SIMPAN DATA UTAMA
        $data = Tracking::create([
            'kode_produk' => $request->kode,
            'station' => $request->station,
            'status' => $request->status
        ]);

        // ===============================
        // AUTO FINISH JIKA PACKING
        // ===============================
        if ($request->station == 'packing' && $request->status == 'process') {
            Tracking::create([
                'kode_produk' => $request->kode,
                'station' => 'finish',
                'status' => 'finish'
            ]);
        }

        return response()->json([
            'message' => 'data masuk',
            'data' => $data,
            'auto_finish' => ($request->station == 'packing')
        ]);
    }

    // ===============================
    // AMBIL SEMUA DATA
    // ===============================
    public function index()
    {
        return Tracking::latest()->get();
    }

    // ===============================
    // AMBIL BERDASARKAN KODE PRODUK
    // ===============================
    public function show($kode)
    {
        return Tracking::where('kode_produk', $kode)
            ->orderBy('created_at', 'asc')
            ->get();
    }

    // ===============================
    // TOTAL OUTPUT (FINISH)
    // ===============================
    public function totalOutput()
    {
        return response()->json([
            'total' => Tracking::where('status', 'finish')->count()
        ]);
    }

    // ===============================
    // TOTAL REJECT
    // ===============================
    public function totalReject()
    {
        return response()->json([
            'total' => Tracking::where('status', 'reject')->count()
        ]);
    }

    // ===============================
    // ON PROGRESS
    // ===============================
    public function onProgress()
    {
        return response()->json([
            'total' => Tracking::where('status', 'process')->count()
        ]);
    }

    // ===============================
    // OUTPUT HARI INI
    // ===============================
    public function todayOutput()
    {
        return response()->json([
            'total' => Tracking::whereDate('created_at', Carbon::today('Asia/Jakarta'))
                ->where('status', 'finish')
                ->count()
        ]);
    }

    // ===============================
    // FUNCTION BANTU SHIFT
    // ===============================
    private function getShift($datetime)
    {
        $hour = Carbon::parse($datetime)
            ->setTimezone('Asia/Jakarta')
            ->format('H');

        if ($hour >= 6 && $hour < 15) {
            return 'pagi';
        } elseif ($hour >= 15 && $hour < 23) {
            return 'siang';
        } else {
            return 'malam';
        }
    }

    // ===============================
    // DATA TARGET HARI INI
    // ===============================
    public function targetShift()
    {
        $data = Tracking::whereDate('created_at', Carbon::today('Asia/Jakarta'))
            ->where('status', 'finish')
            ->get();

        $result = [
            'pagi' => 0,
            'siang' => 0,
            'malam' => 0
        ];

        foreach ($data as $d) {
            $shift = $this->getShift($d->created_at);
            $result[$shift]++;
        }

        return response()->json($result);
    }

    // ===============================
    // DATA TARGET BERDASARKAN TANGGAL
    // ===============================
    public function targetByDate($tanggal)
    {
        $data = Tracking::whereDate('created_at', $tanggal)
            ->where('status', 'finish')
            ->get();

        $result = [
            'pagi' => 0,
            'siang' => 0,
            'malam' => 0
        ];

        foreach ($data as $d) {
            $shift = $this->getShift($d->created_at);
            $result[$shift]++;
        }

        return response()->json($result);
    }
}