<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Tracking;
use App\Models\Downtime;
use Carbon\Carbon;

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
                ->whereDate(\Illuminate\Support\Facades\DB::raw("CONVERT_TZ(created_at, '+00:00', '+07:00')"), $tgl)
                ->count();
            $reject   = Tracking::where('status', 'reject')
                ->whereDate(\Illuminate\Support\Facades\DB::raw("CONVERT_TZ(created_at, '+00:00', '+07:00')"), $tgl)
                ->count();

            $results[] = [
                'tanggal'  => $tgl,
                'output'   => $output,
                'reject'   => $reject,
                'downtime' => (int) $downtime,
            ];
            $d->addDay();
        }

        usort($results, fn($a, $b) => strtotime($b['tanggal']) - strtotime($a['tanggal']));

        return response()->json($results);
    }

    public function produksiTabel(Request $request)
    {
        $date  = $request->date  ?? Carbon::today('Asia/Jakarta')->toDateString();
        $shift = $request->shift ?? null;

        $shiftHours = [
            'pagi'  => [6, 7, 8, 9, 10, 11, 12, 13, 14],
            'siang' => [15, 16, 17, 18, 19, 20, 21, 22],
            'malam' => [23, 0, 1, 2, 3, 4, 5],
        ];

        $outputQuery = Tracking::where('status', 'finish')
            ->whereDate(\Illuminate\Support\Facades\DB::raw("CONVERT_TZ(created_at, '+00:00', '+07:00')"), $date);
        $rejectQuery = Tracking::where('status', 'reject')
            ->whereDate(\Illuminate\Support\Facades\DB::raw("CONVERT_TZ(created_at, '+00:00', '+07:00')"), $date);

        $outputIds = $outputQuery->get();
        $rejectIds = $rejectQuery->get();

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
            ->whereDate(\Illuminate\Support\Facades\DB::raw("CONVERT_TZ(created_at, '+00:00', '+07:00')"), $date)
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
