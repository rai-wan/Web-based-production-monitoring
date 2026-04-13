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
    // GET DATA DOWNTIME
    // ===============================
    public function getData()
    {
        $data = Downtime::orderBy('created_at', 'desc')->take(50)->get();
        // format date easily for frontend
        $data->transform(function($item) {
            $item->time = \Carbon\Carbon::parse($item->created_at)->setTimezone('Asia/Jakarta')->format('H:i:s');
            return $item;
        });
        return response()->json($data);
    }

    // ===============================
    // SIMPAN DOWNTIME
    // ===============================
    public function store(Request $request)
    {
        $data = Downtime::create([
            'station' => $request->station,
            'jam' => $request->jam,
            'tanggal' => now()->toDateString(),
            'alasan' => $request->alasan,
            'durasi' => $request->durasi,
            'komentar' => $request->komentar
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Downtime tersimpan',
            'data' => $data
        ]);
    }

    // ===============================
    // DATA CHART (SUPPORT SHIFT)
    // ===============================
    public function chart(Request $request)
    {
        $station = $request->station ?? 'insert';
        $shift   = $request->shift ?? 'pagi';
        $tanggal = now()->toDateString();

        // ===============================
        // SHIFT TIME
        // ===============================
        if($shift == 'pagi'){
            $start = 6;
            $end   = 15;
        }elseif($shift == 'siang'){
            $start = 15;
            $end   = 23;
        }else{ // malam
            $start = 23;
            $end   = 6;
        }

        $labels = [];
        $data   = [];

        // ===============================
        // LOOP JAM
        // ===============================
        if($shift != 'malam'){

            for ($i = $start; $i <= $end; $i++) {

                $jamLabel = str_pad($i, 2, '0', STR_PAD_LEFT);

                $count = Tracking::where('station', $station)
                    ->whereDate('created_at', $tanggal)
                    ->whereHour('created_at', $i)
                    ->count();

                $labels[] = $jamLabel;
                $data[]   = $count;
            }

        } else {
            // shift malam (lintas hari)
            for ($i = 23; $i <= 23; $i++) {

                $jamLabel = str_pad($i, 2, '0', STR_PAD_LEFT);

                $count = Tracking::where('station', $station)
                    ->whereDate('created_at', $tanggal)
                    ->whereHour('created_at', $i)
                    ->count();

                $labels[] = $jamLabel;
                $data[]   = $count;
            }

            for ($i = 0; $i <= 6; $i++) {

                $jamLabel = str_pad($i, 2, '0', STR_PAD_LEFT);

                $count = Tracking::where('station', $station)
                    ->whereDate('created_at', $tanggal)
                    ->whereHour('created_at', $i)
                    ->count();

                $labels[] = $jamLabel;
                $data[]   = $count;
            }
        }

        // ===============================
        // TOTAL DOWNTIME
        // ===============================
        $downtime = Downtime::where('station', $station)
            ->whereDate('tanggal', $tanggal)
            ->sum('durasi');

        // ===============================
        // KPI HITUNGAN
        // ===============================
        $targetPerJam = 100;
        $totalOutput  = array_sum($data);
        $maxOutput    = count($data) * $targetPerJam;

        $outputPercent = $maxOutput > 0 
            ? round(($totalOutput / $maxOutput) * 100)
            : 0;

        $totalWaktu = count($data) * 60; // menit
        $efficiency = $totalWaktu > 0
            ? round((($totalWaktu - $downtime) / $totalWaktu) * 100)
            : 0;

        return response()->json([
            'labels' => $labels,
            'data' => $data,
            'downtime' => $downtime,
            'output_percent' => $outputPercent,
            'efficiency' => $efficiency
        ]);
    }
}