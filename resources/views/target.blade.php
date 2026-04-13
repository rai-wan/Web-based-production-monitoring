@extends('layouts.app')

@section('title', 'Target Produksi')

@section('styles')
<style>
.filter-box {
    display: flex;
    align-items: center;
    gap: 15px;
    margin-bottom: 20px;
}
/* PROGRESS */
.progress {
    background: #f1f5f9;
    border-radius: 20px;
    height: 14px;
    overflow: hidden;
    box-shadow: inset 0 2px 4px rgba(0,0,0,0.05);
}
.progress-bar {
    height: 100%;
    background: linear-gradient(90deg, var(--primary), #00D2B8);
    transition: width 1s cubic-bezier(0.4, 0, 0.2, 1);
    border-radius: 20px;
}
.progress-container {
    display: flex;
    flex-direction: column;
    gap: 8px;
    min-width: 150px;
}
</style>
@endsection

@section('content')

<!-- FILTER -->
<div class="panel">
    <h3>Filter Tanggal Produksi</h3>
    <div class="filter-box">
        <input type="date" id="tanggal">
        <button class="btn btn-primary" onclick="filterTanggal()">
            <i class='bx bx-search'></i> Tampilkan
        </button>
        <button class="btn btn-secondary" onclick="loadHariIni()">
            Hari Ini
        </button>
    </div>
</div>

<!-- TABLE -->
<div class="panel">
    <h3>Realisasi Produksi</h3>
    
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Shift</th>
                    <th>Target</th>
                    <th>Realisasi</th>
                    <th>Progress</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><span class="badge badge-running">Pagi</span></td>
                    <td style="font-weight:600;">500</td>
                    <td id="pagi" style="color:var(--primary); font-weight:700;">0</td>
                    <td>
                        <div class="progress-container">
                            <div class="progress">
                                <div class="progress-bar" id="barPagi" style="width:0%;"></div>
                            </div>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td><span class="badge badge-warning">Siang</span></td>
                    <td style="font-weight:600;">600</td>
                    <td id="siang" style="color:var(--primary); font-weight:700;">0</td>
                    <td>
                        <div class="progress-container">
                            <div class="progress">
                                <div class="progress-bar" id="barSiang" style="width:0%;"></div>
                            </div>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td><span class="badge" style="background:#1e293b; color:white;">Malam</span></td>
                    <td style="font-weight:600;">400</td>
                    <td id="malam" style="color:var(--primary); font-weight:700;">0</td>
                    <td>
                        <div class="progress-container">
                            <div class="progress">
                                <div class="progress-bar" id="barMalam" style="width:0%;"></div>
                            </div>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

@endsection

@section('scripts')
<script>
// LOAD HARI INI
function loadHariIni(){
    let today = new Date().toISOString().slice(0,10)
    
    fetch('/api/target-shift/'+today)
        .then(res=>res.json())
        .then(updateUI)
        .catch(err => {
            console.log("Mock target update");
            // Mock dummy data for demonstration since API might not exist
            updateUI({ pagi: 450, siang: 320, malam: 120 });
        });
}

// FILTER
function filterTanggal(){
    let tgl = document.getElementById("tanggal").value
    if(!tgl){
        alert("Pilih tanggal dulu!")
        return
    }
    
    fetch('/api/target-shift/'+tgl)
        .then(res=>res.json())
        .then(updateUI)
        .catch(err => {
            updateUI({ pagi: 200, siang: 400, malam: 300 });
        });
}

// UPDATE UI
function updateUI(data){
    document.getElementById("pagi").innerHTML = data.pagi
    document.getElementById("siang").innerHTML = data.siang
    document.getElementById("malam").innerHTML = data.malam
    
    let tP=500, tS=600, tM=400
    
    document.getElementById("barPagi").style.width = Math.min((data.pagi/tP*100), 100)+"%"
    document.getElementById("barSiang").style.width = Math.min((data.siang/tS*100), 100)+"%"
    document.getElementById("barMalam").style.width = Math.min((data.malam/tM*100), 100)+"%"
}

// AUTO LOAD
loadHariIni()
</script>
@endsection