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
        $startDate = $request->start ?? Carbon::now()->subDays(6)->toDateString();
        $endDate = $request->end ?? Carbon::today()->toDateString();

        $d = Carbon::parse($startDate);
        $end = Carbon::parse($endDate);

        $results = [];

        while($d <= $end) {
            $tgl = $d->toDateString();
            $downtime = Downtime::whereDate('tanggal', $tgl)->sum('durasi');
            $output = Tracking::whereDate('created_at', $tgl)->where('status', 'finish')->count();
            $reject = Tracking::whereDate('created_at', $tgl)->where('status', 'reject')->count();

            $results[] = [
                'tanggal' => $tgl,
                'output' => $output,
                'reject' => $reject,
                'downtime' => (int)$downtime
            ];
            $d->addDay();
        }

        usort($results, function($a, $b) {
            return strtotime($b['tanggal']) - strtotime($a['tanggal']);
        });

        return response()->json($results);
    }

    public function produksiTabel(Request $request)
    {
        $date = $request->date ?? Carbon::today()->toDateString();
        
        $outputIds = Tracking::whereDate('created_at', $date)->where('status', 'finish')->get();
        $rejectIds = Tracking::whereDate('created_at', $date)->where('status', 'reject')->get();
        
        $shifts = ['Pagi' => ['out'=>0, 'rej'=>0], 'Siang' => ['out'=>0, 'rej'=>0], 'Malam' => ['out'=>0, 'rej'=>0]];

        foreach($outputIds as $o) { $shifts[$this->getShift($o->created_at)]['out']++; }
        foreach($rejectIds as $r) { $shifts[$this->getShift($r->created_at)]['rej']++; }

        $downtimeSum = Downtime::whereDate('tanggal', $date)->sum('durasi');
        $dtEach = round($downtimeSum / 3);

        $res = [];
        foreach($shifts as $k => $v) {
            $res[] = [
                'tanggal' => $date,
                'shift' => $k,
                'output' => $v['out'],
                'reject' => $v['rej'],
                'downtime' => $dtEach
            ];
        }

        return response()->json($res);
    }

    public function efisiensi(Request $request)
    {
        $date = $request->date ?? Carbon::today()->toDateString();
        $output = Tracking::whereDate('created_at', $date)->where('status', 'finish')->count();
        $downtime = Downtime::whereDate('tanggal', $date)->sum('durasi');
        
        $availableMins = 24 * 60;
        $maxOutput = $availableMins * (1500 / (15 * 60)); // Target ~ 1500 total
        if($maxOutput <= 0) $maxOutput = 1500;

        $efi = round(($output / $maxOutput) * 100) - ($downtime > 0 ? 5 : 0);
        
        // As a friendly system, let's keep it max 100 and min 0
        if($efi < 0) $efi = 0;
        if($efi > 100) $efi = 100;
        
        // If there's some output, ensure it doesn't stay 0 if the max output was huge.
        if($output > 0 && $efi == 0) $efi = 1;

        return response()->json(['efisiensi' => $efi]);
    }
}
