@extends('layouts.app')

@section('title', 'Downtime Mesin')

@section('styles')
<style>
.form {
    display: flex;
    gap: 15px;
    align-items: center;
}
.form input, .form select {
    flex: 1;
}
</style>
@endsection

@section('content')

<!-- INPUT -->
<div class="panel">
    <h3>Input Downtime</h3>
    <div class="form">
        <input type="text" id="mesin" placeholder="Nama Mesin">
        <select id="jenis">
            <option value="Maintenance">Maintenance</option>
            <option value="Error">Error</option>
            <option value="Setup">Setup</option>
        </select>
        <input type="number" id="durasi" placeholder="Durasi (menit)">
        <button class="btn btn-primary" onclick="tambah()" id="btnSubmit">
            <i class='bx bx-plus-circle'></i> Tambah
        </button>
    </div>
</div>

<!-- TABLE -->
<div class="panel">
    <h3>Data Downtime Terkini</h3>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Waktu (Jam)</th>
                    <th>Mesin</th>
                    <th>Jenis</th>
                    <th>Durasi</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody id="dataBody">
                <tr><td colspan="5" style="text-align:center;"><i class='bx bx-loader-alt bx-spin'></i> Memuat data...</td></tr>
            </tbody>
        </table>
    </div>
</div>

@endsection

@section('scripts')
<script>
function loadDowntime() {
    fetch('/api/downtime/data')
        .then(res => res.json())
        .then(data => {
            let html = '';
            if(data.length === 0) {
                html = `<tr><td colspan="5" style="text-align:center;">Belum ada history downtime</td></tr>`;
            }
            data.forEach(item => {
                let badgeClass = "badge-error";
                if(item.alasan === "Maintenance") badgeClass = "badge-warning";
                else if(item.alasan === "Setup") badgeClass = "badge-running";

                let jamFormatted = item.time || item.jam || '-';
                
                html += `
                    <tr>
                        <td><i class='bx bx-time-five' style="color:var(--text-muted); margin-right:5px;"></i> ${jamFormatted}</td>
                        <td style="font-weight:600; text-transform:capitalize; color:var(--text-main);">${item.station}</td>
                        <td><span class="badge ${badgeClass}">${item.alasan}</span></td>
                        <td><span style="font-weight:700;">${item.durasi}</span> menit</td>
                        <td><span class="badge badge-stop"><i class='bx bx-stop-circle'></i> STOP</span></td>
                    </tr>
                `;
            });
            document.getElementById('dataBody').innerHTML = html;
        });
}

function tambah(){
    let mesin = document.getElementById("mesin").value;
    let jenis = document.getElementById("jenis").value;
    let durasi = document.getElementById("durasi").value;

    if(!mesin || !durasi) {
        alert("Mohon isi semua data!");
        return;
    }

    let btn = document.getElementById('btnSubmit');
    btn.disabled = true;
    btn.innerHTML = "<i class='bx bx-loader-alt bx-spin'></i> Menyimpan";

    fetch('/api/downtime', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json'
        },
        body: JSON.stringify({
            station: mesin.toLowerCase(),
            jam: new Date().getHours(),
            alasan: jenis,
            durasi: durasi,
            komentar: '-'
        })
    })
    .then(r=>r.json())
    .then(data=>{
        document.getElementById("mesin").value = "";
        document.getElementById("durasi").value = "";
        loadDowntime();
        btn.disabled = false;
        btn.innerHTML = "<i class='bx bx-plus-circle'></i> Tambah";
    })
    .catch(err => {
        alert("Terjadi kesalahan simpan");
        btn.disabled = false;
        btn.innerHTML = "<i class='bx bx-plus-circle'></i> Tambah";
    });
}

loadDowntime();
setInterval(loadDowntime, 3000);
</script>
@endsection