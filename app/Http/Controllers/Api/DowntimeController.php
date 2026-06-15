<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Downtime;
use App\Models\Tracking;
use Carbon\Carbon;

class DowntimeController extends Controller
{
    // ===============================
    // GET DATA DOWNTIME (dengan filter)
    // ===============================
    public function getData(Request $request)
    {
        $query = Downtime::query();

        // Filter tanggal
        $date = $request->date ?? Carbon::today('Asia/Jakarta')->toDateString();
        $query->whereDate('tanggal', $date);

        // Filter station
        if ($request->station) {
            $query->where('station', $request->station);
        }

        // Filter shift (berdasarkan jam)
        if ($request->shift) {
            $shiftHours = match($request->shift) {
                'pagi'  => [6, 7, 8, 9, 10, 11, 12, 13, 14],
                'siang' => [15, 16, 17, 18, 19, 20, 21, 22],
                'malam' => [23, 0, 1, 2, 3, 4, 5],
                default => []
            };
            if ($shiftHours) {
                $query->whereIn('jam', $shiftHours);
            }
        }

        $data = $query->orderBy('created_at', 'desc')->take(100)->get();
        $data->transform(function ($item) {
            $item->time = Carbon::parse($item->created_at)->setTimezone('Asia/Jakarta')->format('H:i');
            return $item;
        });

        return response()->json($data);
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
                ->whereDate('created_at', $jam['tanggal'])
                ->whereRaw('HOUR(CONVERT_TZ(created_at, "+00:00", "+07:00")) = ?', [$jam['hour']])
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