<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Tracking;
use App\Models\Downtime;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    // Helper: tentukan shift berdasarkan jam WIB
    private function getShift($hour)
    {
        if ($hour >= 6 && $hour < 15) return 'pagi';
        if ($hour >= 15 && $hour < 23) return 'siang';
        return 'malam';
    }

    // =============================================
    // TOTAL OUTPUT HARI INI (BUKAN ALL-TIME)
    // =============================================
    public function totalOutputToday()
    {
        $today = Carbon::today('Asia/Jakarta')->toDateString();
        $total = Tracking::where('status', 'finish')
            ->whereDate(DB::raw("DATE_ADD(created_at, INTERVAL 7 HOUR)"), $today)
            ->count();
        return response()->json(['total' => $total]);
    }

    // =============================================
    // TOTAL OUTPUT ALL TIME (untuk kartu besar)
    // =============================================
    public function totalOutputAllTime()
    {
        $total = Tracking::where('status', 'finish')->count();
        return response()->json(['total' => $total]);
    }

    // =============================================
    // TOTAL REJECT HARI INI
    // =============================================
    public function totalRejectToday()
    {
        $today = Carbon::today('Asia/Jakarta')->toDateString();
        $total = Tracking::where('status', 'reject')
            ->whereDate(DB::raw("DATE_ADD(created_at, INTERVAL 7 HOUR)"), $today)
            ->count();
        return response()->json(['total' => $total]);
    }

    // =============================================
    // DOWNTIME TOTAL HARI INI
    // =============================================
    public function downtimeTotal()
    {
        $today = Carbon::today('Asia/Jakarta')->toDateString();
        $total = Downtime::whereDate('tanggal', $today)->sum('durasi');
        return response()->json(['total' => (int) $total]);
    }

    // =============================================
    // RECENT ACTIVITY (5 TERBARU)
    // =============================================
    public function recentActivity()
    {
        $activities = Tracking::orderBy('created_at', 'desc')
            ->take(8)
            ->get()
            ->map(function ($q) {
                return [
                    'time'       => Carbon::parse($q->created_at)->setTimezone('Asia/Jakarta')->format('H:i'),
                    'station'    => $q->station,
                    'status'     => $q->status,
                    'kode_produk'=> $q->kode_produk,
                    'kode_part'  => $q->kode_part ?? '-',
                ];
            });

        return response()->json($activities);
    }

    // =============================================
    // CHART DATA — pakai GROUP BY, timezone WIB
    // Sesuai shift aktif: pagi 06-14, siang 15-22, malam 23-05
    // =============================================
    public function chartData(Request $request)
    {
        $today  = Carbon::today('Asia/Jakarta')->toDateString();
        $jamNow = (int) Carbon::now('Asia/Jakarta')->format('H');
        $shift  = $request->get('shift', $this->getShift($jamNow));

        // Tentukan range jam berdasarkan shift
        if ($shift === 'pagi') {
            $jamRange = range(6, 14);
        } elseif ($shift === 'siang') {
            $jamRange = range(15, 22);
        } else {
            $jamRange = [23, 0, 1, 2, 3, 4, 5];
        }

        // 1 query GROUP BY — jauh lebih cepat
        $rows = DB::table('trackings')
            ->where('status', 'finish')
            ->whereDate(DB::raw("DATE_ADD(created_at, INTERVAL 7 HOUR)"), $today)
            ->selectRaw("HOUR(DATE_ADD(created_at, INTERVAL 7 HOUR)) as jam, COUNT(*) as total")
            ->groupByRaw("jam")
            ->pluck('total', 'jam');

        $labels = [];
        $data   = [];
        foreach ($jamRange as $j) {
            $labels[] = str_pad($j, 2, '0', STR_PAD_LEFT) . ':00';
            $data[]   = (int) ($rows[$j] ?? 0);
        }

        return response()->json([
            'labels'      => $labels,
            'data'        => $data,
            'shift_aktif' => $shift,
            'jam_now'     => $jamNow,
        ]);
    }

    // =============================================
    // MACHINE STATUS
    // =============================================
    public function machineStatus()
    {
        $today    = Carbon::today('Asia/Jakarta')->toDateString();
        $stations = ['insert', 'timbang', 'packing'];
        $result   = [];

        foreach ($stations as $st) {
            $dt = Downtime::where('station', $st)
                ->whereDate('tanggal', $today)
                ->orderBy('created_at', 'desc')
                ->first();

            $status = 'running';
            if ($dt && Carbon::parse($dt->created_at)->diffInMinutes(now()) < 60) {
                $status = 'warning';
                if (in_array($dt->alasan, ['Mesin Rusak', 'Listrik Mati', 'Error'])) {
                    $status = 'error';
                }
            }

            // Cek reject terbaru di station ini
            $lastReject = Tracking::where('station', $st)
                ->where('status', 'reject')
                ->orderBy('created_at', 'desc')
                ->first();
            if ($lastReject && Carbon::parse($lastReject->created_at)->diffInMinutes(now()) < 30) {
                $status = 'error';
            }

            // Cek apakah ada aktivitas dalam 10 menit terakhir
            $lastTrack = Tracking::where('station', $st)
                ->orderBy('created_at', 'desc')
                ->first();
            $lastSeen = $lastTrack
                ? Carbon::parse($lastTrack->created_at)->setTimezone('Asia/Jakarta')->format('H:i')
                : '-';

            $result[] = [
                'station'   => ucfirst($st),
                'status'    => $status,
                'last_seen' => $lastSeen,
            ];
        }

        return response()->json($result);
    }

    // =============================================
    // SUMMARY LENGKAP (1 endpoint = semua data)
    // =============================================
    public function summary(Request $request)
    {
        $today  = Carbon::today('Asia/Jakarta')->toDateString();
        $jamNow = (int) Carbon::now('Asia/Jakarta')->format('H');
        $shift  = $this->getShift($jamNow);

        // Semua stats dalam 1 roundtrip
        $outputToday  = Tracking::where('status', 'finish')
            ->whereDate(DB::raw("DATE_ADD(created_at, INTERVAL 7 HOUR)"), $today)
            ->count();
        $rejectToday  = Tracking::where('status', 'reject')
            ->whereDate(DB::raw("DATE_ADD(created_at, INTERVAL 7 HOUR)"), $today)
            ->count();
        $downtimeToday = Downtime::whereDate('tanggal', $today)->sum('durasi');
        $onProgress   = Tracking::where('status', 'process')->count();

        // Target shift
        $targetMap = ['pagi' => 500, 'siang' => 600, 'malam' => 400];
        $target    = $targetMap[$shift] ?? 500;
        $pct       = $target > 0 ? min(100, round(($outputToday / $target) * 100)) : 0;

        // OEE (Overall Equipment Effectiveness) Metrics
        // 1. Availability = (Operating Time / Planned Production Time) * 100% (480 mins per 8-hour shift)
        $plannedTime = 480;
        $operatingTime = max(0, $plannedTime - (int)$downtimeToday);
        $availability = round(($operatingTime / $plannedTime) * 100, 1);

        // 2. Performance = (Actual Output / Target Output) * 100%
        $performance = $target > 0 ? min(100.0, round(($outputToday / $target) * 100, 1)) : 0.0;

        // 3. Quality = (Good Units / Total Units Produced) * 100%
        $totalUnits = $outputToday + $rejectToday;
        $quality = $totalUnits > 0 ? round(($outputToday / $totalUnits) * 100, 1) : 100.0;

        // 4. OEE Score = (A * P * Q) / 10000
        $oeeScore = round(($availability * $performance * $quality) / 10000, 1);

        return response()->json([
            'output_today'   => $outputToday,
            'reject_today'   => $rejectToday,
            'downtime_today' => (int) $downtimeToday,
            'on_progress'    => $onProgress,
            'shift'          => $shift,
            'target'         => $target,
            'pct'            => $pct,
            'oee_score'      => $oeeScore,
            'availability'   => $availability,
            'performance'    => $performance,
            'quality'        => $quality,
            'jam_now'        => str_pad($jamNow, 2, '0', STR_PAD_LEFT) . ':' . Carbon::now('Asia/Jakarta')->format('i'),
        ]);
    }
}
