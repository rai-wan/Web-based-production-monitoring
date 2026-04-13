@extends('layouts.app')

@section('title', 'Laporan Produksi')

@section('styles')
<style>
.filter {
    display: flex;
    gap: 15px;
    margin-bottom: 20px;
    align-items: center;
}
.export {
    display: flex;
    gap: 10px;
    margin-bottom: 25px;
}
.export button {
    background: #fff;
    color: var(--text-main);
    border: 1px solid rgba(163, 174, 208, 0.4);
}
.export button i {
    font-size: 18px;
    color: var(--primary);
}
.export button:hover {
    background: rgba(0, 181, 156, 0.05);
    border-color: var(--primary);
}
</style>
@endsection

@section('content')

<div class="panel">
    <h3>Filter Laporan</h3>
    <div class="filter">
        <input type="date" id="start_date">
        <span style="color:var(--text-muted); font-weight: 500;">sampai</span>
        <input type="date" id="end_date">
        <button class="btn btn-primary" onclick="loadLaporan()"><i class='bx bx-filter-alt'></i> Tampilkan</button>
    </div>
    
    <div class="export">
        <button class="btn"><i class='bx bxs-file-pdf' style="color:#ef4444;"></i> Export PDF</button>
        <button class="btn"><i class='bx bxs-file-export' style="color:#22c55e;"></i> Export Excel</button>
    </div>
</div>

<div class="panel">
    <h3>Grafik Produksi</h3>
    <div style="height: 300px;">
        <canvas id="chart"></canvas>
    </div>
</div>

<div class="panel">
    <h3>Data Laporan</h3>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Total Produksi</th>
                    <th>Reject</th>
                    <th>Downtime</th>
                </tr>
            </thead>
            <tbody id="tableBody">
                <tr><td colspan="4" style="text-align:center;"><i class='bx bx-loader-alt bx-spin'></i> Memuat data...</td></tr>
            </tbody>
        </table>
    </div>
</div>

@endsection

@section('scripts')
<script>
let chartLaporan = new Chart(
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

function loadLaporan(){
    let start = document.getElementById('start_date').value;
    let end = document.getElementById('end_date').value;
    
    let url = '/api/laporan/data';
    if(start && end) url += `?start=${start}&end=${end}`;

    fetch(url)
        .then(res=>res.json())
        .then(data=>{
            let html = '';
            let cLabels = [];
            let cData = [];

            data.forEach(item => {
                cLabels.push(item.tanggal);
                cData.push(item.output);

                html += `<tr>
                    <td>${item.tanggal}</td>
                    <td><span style="font-weight: 700; color:var(--text-main);">${item.output}</span> pcs</td>
                    <td><span class="badge ${item.reject > 0 ? 'badge-error' : 'badge-running'}">${item.reject}</span></td>
                    <td>${item.downtime} menit</td>
                </tr>`;
            });

            if(data.length === 0){
                html = `<tr><td colspan="4" style="text-align:center;">Data tidak ditemukan</td></tr>`;
            }

            document.getElementById('tableBody').innerHTML = html;

            chartLaporan.data.labels = cLabels.reverse();
            chartLaporan.data.datasets[0].data = cData.reverse();
            chartLaporan.update();
        });
}

// set default dates today and 7 days ago
document.getElementById('end_date').valueAsDate = new Date();
let d = new Date(); d.setDate(d.getDate()-6);
document.getElementById('start_date').valueAsDate = d;

loadLaporan();
</script>
@endsection