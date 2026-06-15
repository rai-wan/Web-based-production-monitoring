<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Karyawan;

class KaryawanController extends Controller
{
    public function index()
    {
        $karyawans = Karyawan::latest()->get();
        return view('karyawan', compact('karyawans'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'id_karyawan' => 'required|unique:karyawans|string|max:50',
            'nama' => 'required|string|max:100',
            'status' => 'required|in:aktif,non-aktif'
        ]);

        Karyawan::create($request->all());

        return redirect('/karyawan')->with('success', 'Akun Karyawan berhasil ditambahkan & diizinkan Login.');
    }

    public function destroy($id)
    {
        Karyawan::findOrFail($id)->delete();
        return redirect('/karyawan')->with('success', 'Akun Karyawan telah dicabut.');
    }
}
