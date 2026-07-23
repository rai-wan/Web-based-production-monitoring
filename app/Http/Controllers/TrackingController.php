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
            'status' => $request->status,
            'berat' => $request->berat,
            'keterangan' => $request->keterangan,
            'foto' => $request->foto,
            'defect_type' => $request->defect_type,
            'confidence' => $request->confidence,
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
    // AMBIL SEMUA DATA (dengan filter)
    // ===============================
    public function index(Request $request)
    {
        $query = Tracking::query();

        // Filter tanggal
        if ($request->date) {
            $query->whereDate(\Illuminate\Support\Facades\DB::raw("DATE_ADD(created_at, INTERVAL 7 HOUR)"), $request->date);
        } else {
            // Default: hari ini WIB
            $query->whereDate(\Illuminate\Support\Facades\DB::raw("DATE_ADD(created_at, INTERVAL 7 HOUR)"), Carbon::today('Asia/Jakarta')->toDateString());
        }

        // Filter shift
        if ($request->shift) {
            $shiftHours = match($request->shift) {
                'pagi'  => [6, 7, 8, 9, 10, 11, 12, 13, 14],
                'siang' => [15, 16, 17, 18, 19, 20, 21, 22],
                'malam' => [23, 0, 1, 2, 3, 4, 5],
                default => []
            };
            if ($shiftHours) {
                $query->whereIn(\Illuminate\Support\Facades\DB::raw("HOUR(DATE_ADD(created_at, INTERVAL 7 HOUR))"), $shiftHours);
            }
        }

        // Filter kode_part
        if ($request->part) {
            $query->where('kode_part', 'LIKE', '%' . $request->part . '%');
        }

        return $query->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($q) {
                $wib = Carbon::parse($q->created_at)->setTimezone('Asia/Jakarta');
                return [
                    'id'          => $q->id,
                    'kode_produk' => $q->kode_produk,
                    'kode_part'   => $q->kode_part ?? '-',
                    'station'     => $q->station,
                    'status'      => $q->status,
                    'berat'       => $q->berat,
                    'keterangan'  => $q->keterangan,
                    'foto'        => $q->foto,
                    'defect_type' => $q->defect_type,
                    'confidence'  => $q->confidence,
                    'time'        => $wib->format('H:i'),
                    'created_at'  => $wib->format('Y-m-d H:i:s'),
                ];
            });
    }

    // ===============================
    // AMBIL BERDASARKAN KODE PRODUK
    // ===============================
    public function show($kode)
    {
        return Tracking::where('kode_produk', $kode)
            ->orderBy('created_at', 'asc')
            ->get()
            ->map(function ($q) {
                $wib = Carbon::parse($q->created_at)->setTimezone('Asia/Jakarta');
                return [
                    'id'          => $q->id,
                    'kode_produk' => $q->kode_produk,
                    'kode_part'   => $q->kode_part ?? '-',
                    'station'     => $q->station,
                    'status'      => $q->status,
                    'berat'       => $q->berat,
                    'keterangan'  => $q->keterangan,
                    'foto'        => $q->foto,
                    'defect_type' => $q->defect_type,
                    'confidence'  => $q->confidence,
                    'time'        => $wib->format('H:i'),
                    'created_at'  => $wib->format('Y-m-d H:i:s'),
                ];
            });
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
        $tanggal = Carbon::now('Asia/Jakarta')->toDateString();
        return $this->targetByDate($tanggal);
    }

    // ===============================
    // DATA TARGET BERDASARKAN TANGGAL
    // ===============================
    public function targetByDate($tanggal)
    {
        // Shift produksi dimulai jam 06:00 hari ini sampai 05:59:59 besok
        $start = Carbon::parse($tanggal . ' 06:00:00', 'Asia/Jakarta')->timezone('UTC');
        $end = Carbon::parse($tanggal, 'Asia/Jakarta')->addDay()->setTime(5, 59, 59)->timezone('UTC');

        $data = Tracking::whereBetween('created_at', [$start, $end])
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