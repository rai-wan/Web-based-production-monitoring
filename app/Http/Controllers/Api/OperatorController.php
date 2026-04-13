<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Tracking;

class OperatorController extends Controller
{
    // ===============================
    // STATION INSERT (PRODUK + PART)
    // ===============================
    public function insert(Request $request)
    {
        $kodeProduk = $request->kode_produk;
        $kodePart   = $request->kode_part;

        // VALIDASI
        if(!$kodeProduk || !$kodePart){
            return response()->json([
                'message' => 'Kode produk dan part wajib diisi'
            ], 400);
        }

        $data = Tracking::create([
            'kode_produk' => $kodeProduk,
            'kode_part'   => $kodePart,
            'station'     => 'insert',
            'status'      => 'process'
        ]);

        return response()->json([
            'message' => 'Insert pasangan berhasil',
            'data' => $data
        ]);
    }

    // ===============================
    // STATION TIMBANG
    // ===============================
    public function timbang(Request $request)
    {
        $kodeProduk = $request->kode_produk;

        if(!$kodeProduk){
            return response()->json([
                'message' => 'Kode produk wajib diisi'
            ], 400);
        }

        $data = Tracking::create([
            'kode_produk' => $kodeProduk,
            'station'     => 'timbang',
            'status'      => 'process'
        ]);

        return response()->json([
            'message' => 'Timbang berhasil',
            'data' => $data
        ]);
    }

    // ===============================
    // STATION PACKING
    // ===============================
    public function packing(Request $request)
    {
        $kodeProduk = $request->kode_produk;

        if(!$kodeProduk){
            return response()->json([
                'message' => 'Kode produk wajib diisi'
            ], 400);
        }

        // SIMPAN PACKING
        $data = Tracking::create([
            'kode_produk' => $kodeProduk,
            'station'     => 'packing',
            'status'      => 'process'
        ]);

        // AUTO FINISH
        Tracking::create([
            'kode_produk' => $kodeProduk,
            'station'     => 'finish',
            'status'      => 'finish'
        ]);

        return response()->json([
            'message' => 'Packing & finish berhasil',
            'data' => $data
        ]);
    }
}