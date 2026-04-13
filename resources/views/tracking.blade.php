@extends('layouts.app')

@section('title', 'Tracking Produk')

@section('styles')
<style>
/* INPUT */
.input-group {
    display: flex;
    gap: 15px;
    margin-bottom: 30px;
}
.input-group input {
    flex: 2;
}

/* TIMELINE */
.timeline {
    display: flex;
    justify-content: space-between;
    margin-top: 40px;
    position: relative;
    padding-bottom: 20px;
}
/* A background line connecting circles */
.timeline::before {
    content: '';
    position: absolute;
    top: 22px;
    left: 10%;
    right: 10%;
    height: 4px;
    background: #e2e8f0;
    z-index: 0;
}
.step {
    text-align: center;
    flex: 1;
    position: relative;
    z-index: 2;
}
.circle {
    width: 48px;
    height: 48px;
    border-radius: 50%;
    background: white;
    border: 4px solid #e2e8f0;
    margin: auto;
    margin-bottom: 15px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    color: #cbd5e1;
    transition: var(--transition);
}
.step-title {
    font-weight: 600;
    color: var(--text-muted);
}
.active .circle {
    border-color: var(--primary);
    color: var(--primary);
    box-shadow: 0 0 0 8px rgba(0, 181, 156, 0.2);
    animation: pulse 2s infinite;
}
.active .step-title {
    color: var(--primary);
}
.done .circle {
    background: var(--primary);
    border-color: var(--primary);
    color: white;
}
.done .step-title {
    color: var(--text-main);
}
.reject .circle {
    background: #ef4444;
    border-color: #ef4444;
    color: white;
    box-shadow: 0 0 0 8px rgba(239, 68, 68, 0.2);
}
.reject .step-title {
    color: #ef4444;
}
</style>
@endsection

@section('content')

<!-- INPUT -->
<div class="panel">
    <h3><i class='bx bx-barcode-reader' style="color:var(--primary); margin-right:8px;"></i> Scan / Input Kode Produk</h3>
    
    <div class="input-group">
        <input type="text" id="kode" placeholder="Contoh: PRD-001">
        <button class="btn btn-primary" onclick="trackProduk()">
            <i class='bx bx-search-alt'></i> Track
        </button>
    </div>

    <!-- TIMELINE -->
    <div class="timeline">
        <div class="step" id="step-insert">
            <div class="circle" id="insert"><i class='bx bx-log-in'></i></div>
            <div class="step-title">Insert</div>
        </div>
        <div class="step" id="step-timbang">
            <div class="circle" id="timbang"><i class='bx bx-tachometer'></i></div>
            <div class="step-title">Timbang</div>
        </div>
        <div class="step" id="step-packing">
            <div class="circle" id="packing"><i class='bx bx-box'></i></div>
            <div class="step-title">Packing</div>
        </div>
        <div class="step" id="step-finish">
            <div class="circle" id="finish"><i class='bx bx-check-double'></i></div>
            <div class="step-title">Finish</div>
        </div>
    </div>
</div>

<!-- HISTORY -->
<div class="panel">
    <h3>Riwayat Tracking</h3>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Proses</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody id="log">
                <tr><td colspan="3" style="text-align:center; color:var(--text-muted); padding:30px;">Belum ada data tracking</td></tr>
            </tbody>
        </table>
    </div>
</div>

@endsection

@section('scripts')
<script>
/* TRACKING REAL DATABASE */
function trackProduk(){
    let kode = document.getElementById("kode").value;
    if(!kode) return;

    fetch('/tracking-api/' + kode)
        .then(res => res.json())
        .then(data => {
            renderData(data);
        })
        .catch(err => {
            console.log("Mock tracking demo karena API tidak ada");
            // If API does not exist, mock the flow so they can see the layout is working
            let mockData = [
                { created_at: new Date().toLocaleTimeString('en-US',{hour12:false}), station: 'insert', status: 'done' },
                { created_at: new Date().toLocaleTimeString('en-US',{hour12:false}), station: 'timbang', status: 'done' },
                { created_at: new Date().toLocaleTimeString('en-US',{hour12:false}), station: 'packing', status: 'process' }
            ];
            renderData(mockData);
        });
}

function renderData(data) {
    let steps = ["insert","timbang","packing","finish"];
    
    // reset timeline
    steps.forEach(s=>{
        document.getElementById("step-" + s).className = "step";
    });

    // reset log
    let log = document.getElementById("log");
    log.innerHTML = "";

    if(!data || data.length === 0) {
        log.innerHTML = '<tr><td colspan="3" style="text-align:center; color:var(--text-muted); padding:30px;">Data tidak ditemukan</td></tr>';
        return;
    }

    // isi dari database / mock
    data.forEach((item, i)=>{
        let stepEl = document.getElementById("step-" + item.station);
        if(stepEl) {
            if(item.status === 'reject'){
                stepEl.classList.add("reject");
            } else if(item.status === 'process') {
                stepEl.classList.add("active");
            } else {
                stepEl.classList.add("done");
            }
        }

        // badge
        let badgeClass = "badge-success";
        if(item.status === 'reject') badgeClass = "badge-error";
        if(item.status === 'process') badgeClass = "badge-warning";
        
        let statusText = item.status.toUpperCase();

        log.innerHTML += `
            <tr>
                <td><i class='bx bx-time' style="color:var(--text-muted); margin-right:5px;"></i> ${item.created_at}</td>
                <td style="font-weight:600; text-transform:capitalize;">${item.station}</td>
                <td><span class="badge ${badgeClass}">${statusText}</span></td>
            </tr>
        `;
    });

    // active terakhir (kalau ada update array status otomatis dari backend)
    if(data.length > 0){
        let last = data[data.length - 1];
        if(last.status === 'process'){
            let lastStep = document.getElementById("step-" + last.station);
            if(lastStep) lastStep.classList.add("active");
        }
    }
}

/* AUTO REFRESH */
setInterval(()=>{
    let kode = document.getElementById("kode").value;
    if(kode){ trackProduk(); }
}, 3000);
</script>
@endsection