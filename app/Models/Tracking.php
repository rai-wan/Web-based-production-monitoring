<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tracking extends Model
{
    protected $fillable = [
        'kode_produk',
        'station',
        'status',
        'berat',
        'keterangan',
        'foto',
        'defect_type',
        'confidence'
    ];
}