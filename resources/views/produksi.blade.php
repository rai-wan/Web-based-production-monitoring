@extends('layouts.app')

@section('title', 'Data Produksi')

@section('styles')
<style>
.filter {
    display: flex;
    gap: 15px;
    margin-bottom: 20px;
    align-items: center;
}
</style>
@endsection

@section('content')

<!-- SUMMARY -->
<div class="cards-grid">
    <div class="stat-card">
        <div class="stat-icon icon-primary"><i class='bx bx-data'></i></div>
        <div class="stat-content">
            <div class="stat-title">Total Produksi</div>
            <div class="stat-value" id="totalOutput">0 pcs</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon icon-danger"><i class='bx bx-x-circle'></i></div>
        <div class="stat-content">
            <div class="stat-title">Reject</div>
            <div class="stat-value" id="totalReject">0 pcs</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:#dcfce7; color:#22c55e;"><i class='bx bx-line-chart'></i></div>
        <div class="stat-content">
            <div class="stat-title">Efisiensi (OEE)</div>
            <div class="stat-value" id="efisiensi">0%</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon icon-warning"><i class='bx bx-timer'></i></div>
        <div class="stat-content">
            <div class="stat-title">Downtime Hari Ini</div>
            <div class="stat-value" id="downtime">0 menit</div>
        </div>
    </div>
</div>

<!-- CHART -->
<div class="panel">
    <h3>Grafik Produksi Mingguan</h3>
    <div style="height: 300px;">
        <canvas id="chart"></canvas>
    </div>
</div>

<!-- TABLE -->
<div class="panel">
    <h3>Data Produksi Shift</h3>
    <div class="filter">
        <input type="date" id="filterDate">
        <button class="btn btn-primary" onclick="loadTabel()"><i class='bx bx-filter'></i> Filter</button>
    </div>
    
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Shift</th>
                    <th>Output</th>
                    <th>Reject</th>
                    <th>Downtime</th>
                </tr>
            </thead>
            <tbody id="tableBody">
                <tr><td colspan="5" style="text-align:center;"><i class='bx bx-loader-alt bx-spin'></i> Memuat data...</td></tr>
            </tbody>
        </table>
    </div>
</div>

@endsection

@section('scripts')
<script>
let chartProduksi = new Chart(
    document.getElementById('chart'),
    {
        type:'bar',
        data:{
            labels:[],
            datasets:[{
                label:'Produksi',
                data:[],
                backgroundColor:'#00B59C',
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, grid: { borderDash: [2,4], color: 'rgba(163,174,208,0.2)' } },
                x: { grid: { display: false } }
            }
        }
    }
);

function loadStatistik() {
    let today = document.getElementById('filterDate').value || new Date().toISOString().slice(0,10);
    
    fetch(`/api/laporan/data?start=${today}&end=${today}`).then(r=>r.json()).then(data=>{
        if(data.length > 0) {
            document.getElementById('totalOutput').innerHTML = data[0].output + " pcs";
            document.getElementById('totalReject').innerHTML = data[0].reject + " pcs";
            document.getElementById('downtime').innerHTML = data[0].downtime + " menit";
        }
    });

    fetch(`/api/produksi/efisiensi?date=${today}`).then(r=>r.json()).then(d=> document.getElementById('efisiensi').innerHTML = d.efisiensi + "%");

    // Chart Data (7 hari)
    let end = new Date().toISOString().slice(0,10);
    let d7 = new Date(); d7.setDate(d7.getDate()-6);
    let start = d7.toISOString().slice(0,10);
    fetch(`/api/laporan/data?start=${start}&end=${end}`).then(r=>r.json()).then(data=>{
        let cLabels = [];
        let cData = [];
        data.forEach(item => {
            cLabels.push(item.tanggal.slice(-5)); // MM-DD
            cData.push(item.output);
        });
        chartProduksi.data.labels = cLabels.reverse();
        chartProduksi.data.datasets[0].data = cData.reverse();
        chartProduksi.update();
    });
}

function loadTabel() {
    let date = document.getElementById('filterDate').value;
    loadStatistik();
    
    fetch(`/api/produksi/tabel?date=${date}`).then(r=>r.json()).then(data=>{
        let html = '';
        data.forEach(item => {
            let bclass = "badge-running";
            if(item.shift === 'Siang') bclass = "badge-warning";
            else if(item.shift === 'Malam') bclass = "badge-stop";

            let bgMalam = item.shift === 'Malam' ? `style="background:#1e293b; color:white;"` : '';
            let bgClassText = item.shift !== 'Malam' ? `class="badge ${bclass}"` : `class="badge" ${bgMalam}`;

            html += `<tr>
                <td>${item.tanggal}</td>
                <td><span ${bgClassText}>${item.shift}</span></td>
                <td><span style="font-weight: 700; color:var(--text-main);">${item.output}</span></td>
                <td><span class="badge ${item.reject > 0 ? 'badge-error' : 'badge-running'}">${item.reject}</span></td>
                <td>${item.downtime} menit</td>
            </tr>`;
        });
        document.getElementById('tableBody').innerHTML = html;
    });
}

document.getElementById('filterDate').valueAsDate = new Date();
loadTabel();

// auto refresh
setInterval(() => {
    if(document.getElementById('filterDate').value === new Date().toISOString().slice(0,10)){
        loadTabel();
    }
}, 5000);
</script>
@endsection