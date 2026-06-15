@extends('layouts.app')

@section('title', 'Kelola Karyawan')

@section('styles')
<style>
.grid-2 {
    display: grid;
    grid-template-columns: 1fr 2fr;
    gap: 24px;
}
.form-group {
    margin-bottom: 15px;
}
.form-group label {
    display: block;
    margin-bottom: 5px;
    font-weight: 500;
    color: var(--text-main);
    font-size: 14px;
}
.form-control {
    width: 100%;
    padding: 10px 15px;
    border: 1px solid rgba(163, 174, 208, 0.4);
    border-radius: 8px;
    outline: none;
    font-family: inherit;
    transition: all 0.3s ease;
}
.form-control:focus {
    border-color: var(--primary);
    box-shadow: 0 0 0 3px rgba(0, 181, 156, 0.1);
}
.alert {
    padding: 15px;
    margin-bottom: 20px;
    border-radius: 8px;
    font-size: 14px;
}
.alert-success {
    background: #dcfce7;
    color: #166534;
    border: 1px solid #bbf7d0;
}
</style>
@endsection

@section('content')
<div class="grid-2">
    <!-- Form Tambah -->
    <div class="panel" style="margin-bottom:0; height: fit-content;">
        <h3>Tambah Karyawan Baru</h3>
        <p style="color:var(--text-muted); font-size:14px; margin-bottom:20px;">
            Tambahkan ID Akun yang diizinkan untuk masuk ke layar Panel Sistem Operator IoT.
        </p>

        @if(session('success'))
        <div class="alert alert-success">
            <i class='bx bx-check-circle'></i> {{ session('success') }}
        </div>
        @endif

        @if($errors->any())
        <div class="alert" style="background:#fee2e2; color:#991b1b; border:1px solid #fecaca;">
            @foreach($errors->all() as $error)
                <i class='bx bx-error'></i> {{ $error }}<br>
            @endforeach
        </div>
        @endif

        <form action="/karyawan" method="POST">
            @csrf
            
            <div class="form-group">
                <label>Nomor ID Karyawan</label>
                <input type="text" name="id_karyawan" class="form-control" placeholder="Contoh: OP-001" required>
            </div>
            
            <div class="form-group">
                <label>Nama Lengkap</label>
                <input type="text" name="nama" class="form-control" placeholder="Nama Karyawan" required>
            </div>

            <div class="form-group">
                <label>Akses Login</label>
                <select name="status" class="form-control" required>
                    <option value="aktif">Aktif (Diizinkan Login)</option>
                    <option value="non-aktif">Non-Aktif (Terkunci)</option>
                </select>
            </div>

            <button type="submit" class="btn btn-primary" style="width:100%; margin-top:10px;">
                <i class='bx bx-save'></i> Simpan Akses
            </button>
        </form>
    </div>

    <!-- Tabel Data -->
    <div class="panel" style="margin-bottom:0;">
        <h3>Daftar Akses Karyawan</h3>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>ID Karyawan</th>
                        <th>Karyawan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($karyawans as $karyawan)
                    <tr>
                        <td style="font-weight: 700; color:var(--text-main);">
                            <i class='bx bxs-id-card' style="color:var(--text-muted); margin-right:5px;"></i>
                            {{ $karyawan->id_karyawan }}
                        </td>
                        <td>
                            <div style="font-weight:600;">{{ $karyawan->nama }}</div>
                        </td>
                        <td>
                            @if($karyawan->status == 'aktif')
                                <span class="badge badge-running">Aktif</span>
                            @else
                                <span class="badge badge-stop" style="background:#1e293b; color:white;">Terkunci</span>
                            @endif
                        </td>
                        <td>
                            <form action="/karyawan/{{ $karyawan->id }}" method="POST" style="display:inline;">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn" style="padding: 5px 10px; background: rgba(239, 68, 68, 0.1); color: #ef4444;" onclick="return confirm('Hapus/Cabut akses ID {{ $karyawan->id_karyawan }} untuk login di sistem operator?')">
                                    <i class='bx bx-trash'></i> Cabut
                                </button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" style="text-align:center; color:var(--text-muted); padding:30px;">
                            <i class='bx bx-info-circle' style="font-size:24px; margin-bottom:10px;"></i><br>
                            Belum ada karyawan yang diberikan akses / ditambahkan.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
