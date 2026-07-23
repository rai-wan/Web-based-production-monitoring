<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Tracking;

class OperatorController extends Controller
{
    // ===============================
    // VALIDASI ID KARYAWAN
    // ===============================
    public function cekId(Request $request)
    {
        $id = $request->id_karyawan;
        
        $karyawan = \App\Models\Karyawan::where('id_karyawan', $id)->first();
        
        if($karyawan && $karyawan->status == 'aktif') {
            return response()->json([
                'success' => true,
                'message' => 'ID Valid',
                'data' => $karyawan
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'ID Tidak Valid atau Akun Terkunci'
        ], 401);
    }

    // ===============================
    // STATION INSERT (PRODUK + PART)
    // ===============================
    public function insert(Request $request)
    {
        $kodeProduk = $request->kode_produk;
        $kodePart   = $request->kode_part;
        $status     = $request->status ?? 'process'; // 'process' (pass) / 'reject'
        $defectType = $request->defect_type ?? 'ok';
        $confidence = $request->confidence;
        $foto       = $request->foto;

        // VALIDASI
        if(!$kodeProduk || !$kodePart){
            return response()->json([
                'message' => 'Kode produk dan part wajib diisi'
            ], 400);
        }

        $keterangan = $status === 'reject' 
            ? 'Reject / Defect: ' . strtoupper($defectType) . ' (Conf: ' . ($confidence ?? 0) . '%)'
            : 'Pass / OK (Conf: ' . ($confidence ?? 100) . '%)';

        $data = Tracking::create([
            'kode_produk' => $kodeProduk,
            'kode_part'   => $kodePart,
            'station'     => 'insert',
            'status'      => $status,
            'keterangan'  => $keterangan,
            'foto'        => $foto,
            'defect_type' => $defectType,
            'confidence'  => $confidence
        ]);

        return response()->json([
            'message' => $status === 'reject' ? 'Pencatatan reject berhasil' : 'Insert pasangan berhasil',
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
                'success' => false,
                'message' => 'Kode produk wajib diisi'
            ], 400);
        }

        $data = Tracking::create([
            'kode_produk' => $kodeProduk,
            'station'     => 'timbang',
            'status'      => 'process',
            'berat'       => $request->berat,
            'keterangan'  => $request->keterangan
        ]);

        if ($request->keterangan === 'NG') {
            return response()->json([
                'success' => true, // Still returning true for the API so the operator station knows the payload was received
                'message' => 'Timbang NG (Toleransi 0.5 - 1.5 kg)',
                'data' => $data
            ]);
        }

        return response()->json([
            'success' => true,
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
                'success' => false,
                'message' => 'Kode produk wajib diisi'
            ], 400);
        }

        // Cek data timbang sebelumnya
        $timbang = Tracking::where('kode_produk', $kodeProduk)->where('station', 'timbang')->latest()->first();
        if(!$timbang) {
            return response()->json([
                'success' => false,
                'message' => 'Produk belum ditimbang!'
            ], 400);
        }

        if($timbang->keterangan === 'NG') {
            // Catat ke trackings bahwa produk di-reject saat packing
            Tracking::create([
                'kode_produk' => $kodeProduk,
                'station'     => 'packing',
                'status'      => 'reject',
                'keterangan'  => 'Missing / Berat Tidak OK (' . $timbang->berat . ' kg)'
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Produk NG (Berat tidak sesuai), tidak dapat dipacking!'
            ], 400);
        }

        // SIMPAN PACKING
        $data = Tracking::create([
            'kode_produk' => $kodeProduk,
            'station'     => 'packing',
            'status'      => 'process',
            'keterangan'  => 'Pass / Berat OK'
        ]);

        // AUTO FINISH
        Tracking::create([
            'kode_produk' => $kodeProduk,
            'station'     => 'finish',
            'status'      => 'finish',
            'keterangan'  => 'Pass / Berat OK'
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Packing & finish berhasil',
            'data' => $data
        ]);
    }
}