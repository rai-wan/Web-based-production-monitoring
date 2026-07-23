<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Tracking;
use App\Models\Downtime;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class LaporanController extends Controller
{
    private function getShift($datetime)
    {
        $hour = Carbon::parse($datetime)->setTimezone('Asia/Jakarta')->format('H');
        if ($hour >= 6 && $hour < 15) return 'Pagi';
        elseif ($hour >= 15 && $hour < 23) return 'Siang';
        return 'Malam';
    }

    public function index(Request $request)
    {
        $startDate = $request->start ?? Carbon::now('Asia/Jakarta')->subDays(6)->toDateString();
        $endDate   = $request->end   ?? Carbon::today('Asia/Jakarta')->toDateString();

        $d   = Carbon::parse($startDate);
        $end = Carbon::parse($endDate);

        $results = [];

        while ($d <= $end) {
            $tgl = $d->toDateString();

            $downtime = Downtime::whereDate('tanggal', $tgl)->sum('durasi');
            $output   = Tracking::where('status', 'finish')
                ->whereDate(\Illuminate\Support\Facades\DB::raw("DATE_ADD(created_at, INTERVAL 7 HOUR)"), $tgl)
                ->count();
            $reject   = Tracking::where('status', 'reject')
                ->whereDate(\Illuminate\Support\Facades\DB::raw("DATE_ADD(created_at, INTERVAL 7 HOUR)"), $tgl)
                ->count();

            $insertCount  = Tracking::where('station', 'insert')->where('status', 'process')->whereDate(DB::raw("DATE_ADD(created_at, INTERVAL 7 HOUR)"), $tgl)->count();
            $timbangCount = Tracking::where('station', 'timbang')->where('status', 'process')->whereDate(DB::raw("DATE_ADD(created_at, INTERVAL 7 HOUR)"), $tgl)->count();
            $packingCount = Tracking::where('station', 'packing')->where('status', 'process')->whereDate(DB::raw("DATE_ADD(created_at, INTERVAL 7 HOUR)"), $tgl)->count();

            $totalInspected = $output + $reject;
            $yieldRate = $totalInspected > 0 ? round(($output / $totalInspected) * 100, 1) : 100.0;

            $results[] = [
                'tanggal'        => $tgl,
                'output'         => $output,
                'reject'         => $reject,
                'downtime'       => (int) $downtime,
                'insert_count'   => $insertCount,
                'timbang_count'  => $timbangCount,
                'packing_count'  => $packingCount,
                'yield_rate'     => $yieldRate,
            ];
            $d->addDay();
        }

        usort($results, fn($a, $b) => strtotime($b['tanggal']) - strtotime($a['tanggal']));

        return response()->json($results);
    }

    public function produksiTabel(Request $request)
    {
        $date  = $request->filled('date') ? $request->date : Carbon::today('Asia/Jakarta')->toDateString();
        $shift = $request->shift ?? null;

        $outputQuery = Tracking::where('status', 'finish')
            ->whereDate(\Illuminate\Support\Facades\DB::raw("DATE_ADD(created_at, INTERVAL 7 HOUR)"), $date);
        $rejectQuery = Tracking::where('status', 'reject')
            ->whereDate(\Illuminate\Support\Facades\DB::raw("DATE_ADD(created_at, INTERVAL 7 HOUR)"), $date);

        $outputIds = $outputQuery->get();
        $rejectIds = $rejectQuery->get();

        // FALLBACK PINTAR: Jika tanggal yang diminta kosong (misal beda timezone client-server),
        // otomatis ambil tanggal terbaru yang memiliki data transaksi di database!
        if ($outputIds->isEmpty() && $rejectIds->isEmpty()) {
            $latestTracking = Tracking::orderBy('created_at', 'desc')->first();
            if ($latestTracking && !empty($latestTracking->created_at)) {
                $date = Carbon::parse($latestTracking->created_at)->setTimezone('Asia/Jakarta')->toDateString();
                $outputIds = Tracking::where('status', 'finish')
                    ->whereDate(\Illuminate\Support\Facades\DB::raw("DATE_ADD(created_at, INTERVAL 7 HOUR)"), $date)->get();
                $rejectIds = Tracking::where('status', 'reject')
                    ->whereDate(\Illuminate\Support\Facades\DB::raw("DATE_ADD(created_at, INTERVAL 7 HOUR)"), $date)->get();
            }
        }

        $shifts = ['Pagi' => ['out' => 0, 'rej' => 0], 'Siang' => ['out' => 0, 'rej' => 0], 'Malam' => ['out' => 0, 'rej' => 0]];

        foreach ($outputIds as $o) { $shifts[$this->getShift($o->created_at)]['out']++; }
        foreach ($rejectIds  as $r) { $shifts[$this->getShift($r->created_at)]['rej']++; }

        $downtimeSum = Downtime::whereDate('tanggal', $date)->sum('durasi');
        $dtEach      = round($downtimeSum / 3);

        $res = [];
        foreach ($shifts as $k => $v) {
            // Filter jika shift dipilih
            if ($shift && strtolower($k) !== $shift) continue;
            $res[] = [
                'tanggal'  => $date,
                'shift'    => $k,
                'output'   => $v['out'],
                'reject'   => $v['rej'],
                'downtime' => $dtEach,
            ];
        }

        return response()->json($res);
    }

    public function efisiensi(Request $request)
    {
        $date     = $request->date ?? Carbon::today('Asia/Jakarta')->toDateString();
        $output   = Tracking::where('status', 'finish')
            ->whereDate(\Illuminate\Support\Facades\DB::raw("DATE_ADD(created_at, INTERVAL 7 HOUR)"), $date)
            ->count();
        $downtime = Downtime::whereDate('tanggal', $date)->sum('durasi');

        // Total target sehari (3 shift: 500 + 600 + 400 = 1500)
        $targetHarian = 1500;
        if ($targetHarian <= 0) $targetHarian = 1500;

        $outputPct   = min(100, round(($output / $targetHarian) * 100));
        $availMins   = 24 * 60;
        $downtimePct = $availMins > 0 ? min(100, round(($downtime / $availMins) * 100)) : 0;
        $efi         = max(0, min(100, $outputPct - ($downtimePct / 2)));

        if ($output > 0 && $efi == 0) $efi = 1;

        return response()->json(['efisiensi' => $efi, 'output' => $output, 'target' => $targetHarian]);
    }
}
