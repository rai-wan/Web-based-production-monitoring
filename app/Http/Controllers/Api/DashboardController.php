<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Tracking;
use App\Models\Downtime;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function downtimeTotal()
    {
        $total = Downtime::whereDate('tanggal', Carbon::today()->setTimezone('Asia/Jakarta')->toDateString())->sum('durasi');
        return response()->json(['total' => (int)$total]);
    }

    public function recentActivity()
    {
        $activities = Tracking::orderBy('created_at', 'desc')->take(5)->get()->map(function($q) {
            return [
                'time' => Carbon::parse($q->created_at)->setTimezone('Asia/Jakarta')->format('H:i'),
                'station' => $q->station,
                'status' => $q->status,
                'kode_produk' => $q->kode_produk
            ];
        });
        
        return response()->json($activities);
    }

    public function chartData()
    {
        $labels = [];
        $data = [];
        $today = Carbon::today()->setTimezone('Asia/Jakarta')->toDateString();

        for($i=8; $i<=15; $i++){
            $labels[] = str_pad($i, 2, '0', STR_PAD_LEFT);
            $count = Tracking::where('status', 'finish')
                ->whereDate('created_at', $today)
                ->whereHour('created_at', $i)
                ->count();
            $data[] = $count;
        }

        return response()->json([
            'labels' => $labels,
            'data' => $data
        ]);
    }

    public function machineStatus()
    {
        $today = Carbon::today()->setTimezone('Asia/Jakarta')->toDateString();
        $stations = ['insert', 'timbang', 'packing', 'scanner'];
        $statusArr = [];

        foreach($stations as $st){
            $dt = Downtime::where('station', $st)
                ->whereDate('tanggal', $today)
                ->orderBy('created_at', 'desc')
                ->first();
                
            $status = 'running';
            if($dt) {
                if(Carbon::parse($dt->created_at)->diffInMinutes(now()) < 60) {
                    $status = ($dt->alasan == 'Error' || $dt->alasan == 'Maintenance') ? (($dt->alasan == 'Error') ? 'error' : 'warning') : 'warning';
                }
            }

            $lastTrack = Tracking::where('station', $st)->orderBy('created_at', 'desc')->first();
            if($lastTrack && $lastTrack->status == 'reject' && Carbon::parse($lastTrack->created_at)->diffInMinutes(now()) < 30) {
                $status = 'error';
            }
            
            $statusArr[] = [
                'station' => ucfirst($st),
                'status' => $status
            ];
        }

        return response()->json($statusArr);
    }
}
