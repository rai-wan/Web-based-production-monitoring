<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Downtime;
use App\Models\Tracking;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DowntimeController extends Controller
{
    // ===============================
    // GET DATA DOWNTIME (dengan filter)
    // ===============================
    public function getData(Request $request)
    {
        try {
            $query = Downtime::query();

            // Filter tanggal
            if ($request->filled('date') && $request->date !== 'all') {
                $query->whereDate('tanggal', $request->date);
            }

            // Filter station
            if ($request->filled('station')) {
                $query->where('station', $request->station);
            }

            // Filter shift (berdasarkan jam)
            if ($request->filled('shift')) {
                $shiftHours = match($request->shift) {
                    'pagi'  => [6, 7, 8, 9, 10, 11, 12, 13, 14],
                    'siang' => [15, 16, 17, 18, 19, 20, 21, 22],
                    'malam' => [23, 0, 1, 2, 3, 4, 5],
                    default => []
                };
                if (!empty($shiftHours)) {
                    $query->whereIn('jam', $shiftHours);
                }
            }

            $data = $query->orderBy('created_at', 'desc')->take(100)->get();

            // SINKRONISASI PINTAR: Jika query kosong tetapi ada data downtime di DB, ambil 50 record terbaru agar data operator langsung muncul!
            if ($data->isEmpty() && !$request->filled('station') && !$request->filled('shift')) {
                $data = Downtime::orderBy('created_at', 'desc')->take(50)->get();
            }

            $result = [];

            foreach ($data as $item) {
                $timeStr = '—';
                if (!empty($item->created_at)) {
                    try {
                        $timeStr = Carbon::parse($item->created_at)->setTimezone('Asia/Jakarta')->format('H:i');
                    } catch (\Throwable $ex) {
                        $timeStr = !empty($item->jam) ? str_pad($item->jam, 2, '0', STR_PAD_LEFT) . ':00' : '—';
                    }
                } else if (!empty($item->jam)) {
                    $timeStr = str_pad($item->jam, 2, '0', STR_PAD_LEFT) . ':00';
                }

                $result[] = [
                    'id'       => $item->id ?? 0,
                    'station'  => $item->station ?? '—',
                    'jam'      => $item->jam ?? '',
                    'alasan'   => $item->alasan ?? '—',
                    'durasi'   => (int) ($item->durasi ?? 0),
                    'komentar' => $item->komentar ?? '—',
                    'tanggal'  => !empty($item->tanggal) ? Carbon::parse($item->tanggal)->format('Y-m-d') : '',
                    'time'     => $timeStr
                ];
            }

            return response()->json($result);
        } catch (\Throwable $e) {
            return response()->json([]);
        }
    }

    // ===============================
    // SIMPAN DOWNTIME
    // ===============================
    public function store(Request $request)
    {
        $tanggal = $request->tanggal ?? Carbon::today('Asia/Jakarta')->toDateString();

        $data = Downtime::create([
            'station'  => $request->station,
            'jam'      => $request->jam ?? Carbon::now('Asia/Jakarta')->format('H'),
            'tanggal'  => $tanggal,
            'alasan'   => $request->alasan,
            'durasi'   => $request->durasi,
            'komentar' => $request->komentar ?? '-',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Downtime tersimpan',
            'data'    => $data
        ]);
    }

    // ===============================
    // DATA CHART (SUPPORT SHIFT)
    // ===============================
    public function chart(Request $request)
    {
        $station = $request->station ?? 'insert';
        $shift   = $request->shift ?? 'pagi';
        $now     = Carbon::now('Asia/Jakarta');
        $tanggal = $now->toDateString();
        $jamSkrg = (int) $now->format('H');

        // ===============================
        // BANGUN DAFTAR JAM BERDASARKAN SHIFT
        // ===============================
        $jamList = [];

        if ($shift === 'pagi') {
            // 06:00 - 14:59 (label 06..14)
            for ($i = 6; $i <= 14; $i++) {
                $jamList[] = ['hour' => $i, 'tanggal' => $tanggal];
            }
        } elseif ($shift === 'siang') {
            // 15:00 - 22:59 (label 15..22)
            for ($i = 15; $i <= 22; $i++) {
                $jamList[] = ['hour' => $i, 'tanggal' => $tanggal];
            }
        } else {
            // Shift malam: 23:00 hari ini → 05:59 hari berikutnya
            $tanggalBesok = Carbon::now('Asia/Jakarta')->addDay()->toDateString();
            $jamList[] = ['hour' => 23, 'tanggal' => $tanggal];
            for ($i = 0; $i <= 5; $i++) {
                $jamList[] = ['hour' => $i, 'tanggal' => $tanggalBesok];
            }
        }

        $labels = [];
        $data   = [];

        foreach ($jamList as $jam) {
            $jamLabel = str_pad($jam['hour'], 2, '0', STR_PAD_LEFT);

            $count = Tracking::where('station', $station)
                ->whereRaw('DATE(DATE_ADD(created_at, INTERVAL 7 HOUR)) = ?', [$jam['tanggal']])
                ->whereRaw('HOUR(DATE_ADD(created_at, INTERVAL 7 HOUR)) = ?', [$jam['hour']])
                ->count();

            $labels[] = $jamLabel;
            $data[]   = $count;
        }

        // ===============================
        // HITUNG JAM YANG SUDAH BERLALU
        // ===============================
        $elapsedCount = 0;
        foreach ($jamList as $idx => $jam) {
            if ($jam['tanggal'] < $tanggal) {
                // jam di hari sebelumnya → sudah berlalu
                $elapsedCount = $idx + 1;
            } elseif ($jam['tanggal'] == $tanggal && $jam['hour'] <= $jamSkrg) {
                $elapsedCount = $idx + 1;
            }
        }
        if ($elapsedCount === 0) $elapsedCount = 1; // minimal 1

        // ===============================
        // TOTAL DOWNTIME (hari ini)
        // ===============================
        $downtime = Downtime::where('station', $station)
            ->whereDate('tanggal', $tanggal)
            ->sum('durasi');

        // ===============================
        // KPI: hitung HANYA dari jam yang sudah berlalu
        // ===============================
        $targetPerJam  = 100;
        $actualOutput  = array_sum(array_slice($data, 0, $elapsedCount));
        $expectedOutput = $elapsedCount * $targetPerJam;

        $outputPercent = $expectedOutput > 0
            ? min(100, round(($actualOutput / $expectedOutput) * 100))
            : 0;

        $totalWaktuMenit = $elapsedCount * 60;
        $efficiency = $totalWaktuMenit > 0
            ? max(0, round((($totalWaktuMenit - (int)$downtime) / $totalWaktuMenit) * 100))
            : 100;

        return response()->json([
            'labels'         => $labels,
            'data'           => $data,
            'downtime'       => (int) $downtime,
            'output_percent' => $outputPercent,
            'efficiency'     => $efficiency,
            'elapsed_hours'  => $elapsedCount,
            'actual_output'  => $actualOutput,
            'target_output'  => $expectedOutput,
            'current_hour'   => str_pad($jamSkrg, 2, '0', STR_PAD_LEFT),
        ]);
    }
}