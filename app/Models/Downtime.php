<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Downtime extends Model
{
    protected $table = 'downtime';

    protected $fillable = [
        'station',
        'jam',
        'alasan',
        'durasi',
        'komentar',
        'tanggal'
    ];

    protected $casts = [
        'tanggal' => 'date',
        'durasi' => 'integer'
    ];

    // ===============================
    // SCOPE FILTER
    // ===============================

    // filter berdasarkan station
    public function scopeStation($query, $station)
    {
        return $query->where('station', $station);
    }

    // filter berdasarkan tanggal
    public function scopeTanggal($query, $tanggal)
    {
        return $query->whereDate('tanggal', $tanggal);
    }

    // ===============================
    // HELPER FUNCTION
    // ===============================

    // total downtime (menit)
    public static function totalDurasi($station, $tanggal)
    {
        return self::where('station', $station)
            ->whereDate('tanggal', $tanggal)
            ->sum('durasi');
    }

    // downtime per jam
    public static function perJam($station, $tanggal)
    {
        return self::select('jam')
            ->selectRaw('SUM(durasi) as total_durasi')
            ->where('station', $station)
            ->whereDate('tanggal', $tanggal)
            ->groupBy('jam')
            ->pluck('total_durasi', 'jam');
    }
}