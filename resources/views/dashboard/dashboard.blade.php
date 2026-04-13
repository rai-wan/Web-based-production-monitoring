@extends('layouts.app')

@section('title', 'Dashboard Monitoring')

@section('styles')
<style>
/* Dashboard specific styles */
.production-line {
  background: white;
  border-radius: var(--border-radius);
  padding: 30px;
  margin-bottom: 25px;
  box-shadow: var(--card-shadow);
  border: 1px solid rgba(255,255,255,0.8);
}
.line {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-top: 30px;
  padding: 0 20px;
}
.station {
  text-align: center;
  flex: 1;
  position: relative;
  z-index: 2;
}
.dot {
  width: 24px;
  height: 24px;
  background: var(--primary);
  border-radius: 50%;
  margin: auto;
  box-shadow: 0 0 0 8px rgba(0, 181, 156, 0.2);
  margin-bottom: 12px;
  animation: pulse 2s infinite;
}
.station-name {
  font-weight: 600;
  color: var(--text-main);
  font-size: 14px;
}
.line-bar {
  height: 4px;
  background: var(--secondary);
  flex: 2;
  position: relative;
  top: -15px;
  z-index: 1;
}
.grid {
  display: grid;
  grid-template-columns: 2fr 1fr;
  gap: 25px;
}
.machine {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-top: 15px;
  padding: 10px 15px;
  border-radius: 12px;
  background: rgba(163, 174, 208, 0.05);
}
.machine-name {
  font-weight: 500;
  font-size: 14px;
}
.activity {
  margin-top: 15px;
  font-size: 14px;
  color: var(--text-muted);
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 10px 15px;
  border-radius: 12px;
  background: rgba(163, 174, 208, 0.05);
}
.activity i {
  color: var(--primary);
  font-size: 20px;
}
</style>
@endsection

@section('content')

<!-- SUMMARY CARDS -->
<div class="cards-grid">
    <div class="stat-card">
        <div class="stat-icon icon-primary"><i class='bx bx-cube-alt'></i></div>
        <div class="stat-content">
            <div class="stat-title">Total Output</div>
            <div class="stat-value" id="totalOutput">0</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon icon-danger"><i class='bx bx-error'></i></div>
        <div class="stat-content">
            <div class="stat-title">Reject</div>
            <div class="stat-value" id="totalReject">0</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon icon-warning"><i class='bx bx-target-lock'></i></div>
        <div class="stat-content">
            <div class="stat-title">Target Hari Ini</div>
            <div class="stat-value">1,500 pcs</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:#F4F7FE; color:#2B3674;"><i class='bx bx-timer'></i></div>
        <div class="stat-content">
            <div class="stat-title">Downtime</div>
            <div class="stat-value" id="downtimeToday">0 menit</div>
        </div>
    </div>
</div>

<!-- PRODUCTION FLOW -->
<div class="production-line">
    <h3>Production Line Status</h3>
    <div class="line">
        <div class="station">
            <div class="dot" id="dot-insert"></div>
            <div class="station-name">Insert</div>
        </div>
        <div class="line-bar"></div>
        <div class="station">
            <div class="dot" id="dot-timbang"></div>
            <div class="station-name">Timbang</div>
        </div>
        <div class="line-bar"></div>
        <div class="station">
            <div class="dot" id="dot-packing"></div>
            <div class="station-name">Packing</div>
        </div>
        <div class="line-bar"></div>
        <div class="station">
            <div class="dot" id="dot-finish" style="background:#22c55e; box-shadow: 0 0 0 8px rgba(34,197,94,0.2)"></div>
            <div class="station-name">Finish</div>
        </div>
    </div>
</div>

<!-- GRID -->
<div class="grid">
    <div class="panel" style="margin-bottom:0;">
        <h3>Output Produksi</h3>
        <canvas id="chart"></canvas>
    </div>

    <div class="panel" style="margin-bottom:0;">
        <h3>Machine Status</h3>
        <div id="machineStatusContainer">
            <div style="color:var(--text-muted); margin-top:20px; font-size:14px;"><i class='bx bx-loader-alt bx-spin'></i> Memuat status...</div>
        </div>
    </div>
</div>

<div class="panel" style="margin-top:24px;">
    <h3>Recent Activity</h3>
    <div id="recentActivityContainer">
        <div style="color:var(--text-muted); margin-top:20px; font-size:14px;"><i class='bx bx-loader-alt bx-spin'></i> Memuat data...</div>
    </div>
</div>

@endsection

@section('scripts')
<script>
let chartDashboard = new Chart(
    document.getElementById('chart'),
    {
        type:'bar',
        data:{
            labels:[],
            datasets:[{
                label:'Output',
                data:[],
                backgroundColor:'#00B59C',
                borderRadius: 8
            }]
        },
        options: {
            plugins: {
                legend: { display: false }
            },
            scales: {
                y: { beginAtZero: true, grid: { borderDash: [2,4], color: 'rgba(163,174,208,0.2)' } },
                x: { grid: { display: false } }
            }
        }
    }
);

// PENGAMBILAN DATA DINAMIS
function loadDashboard(){
    // 1. Total Output & Reject
    fetch('/api/total-output').then(r=>r.json()).then(d=> { document.getElementById("totalOutput").innerHTML = d.total || 0; });
    fetch('/api/total-reject').then(r=>r.json()).then(d=> { document.getElementById("totalReject").innerHTML = d.total || 0; });
    
    // 2. Downtime
    fetch('/api/dashboard/downtime').then(r=>r.json()).then(d=> { document.getElementById("downtimeToday").innerHTML = d.total + " menit"; });

    // 3. Machine Status
    fetch('/api/dashboard/machine-status').then(r=>r.json()).then(data=>{
        let html = '';
        data.forEach(item => {
            let label = "Running"; let cls = "badge-running";
            if(item.status == 'error') { label = "Error"; cls = "badge-error"; }
            else if(item.status == 'warning') { label = "Maintenance"; cls = "badge-warning"; }
            
            html += `<div class="machine">
                <span class="machine-name">Station ${item.station}</span>
                <span class="badge ${cls}">${label}</span>
            </div>`;
        });
        document.getElementById("machineStatusContainer").innerHTML = html;
    });

    // 4. Recent Activity
    fetch('/api/dashboard/recent-activity').then(r=>r.json()).then(data=>{
        let html = '';
        const icons = { process: 'bx-time-five', finish: 'bx-check-circle', reject: 'bx-x-circle' };
        const colors = { process: '#eab308', finish: '#22c55e', reject: '#ef4444' };
        data.forEach(item => {
            let ic = icons[item.status] || 'bx-right-arrow-alt';
            let co = colors[item.status] || '#a3aed0';
            let t = item.status === 'finish' ? 'selesai' : (item.status === 'reject' ? 'gagal' : 'diproses');
            html += `<div class="activity"><i class='bx ${ic}' style="color:${co};"></i> ${item.time} - Part ${item.kode_produk} ${t} di ${item.station}</div>`;
            
            // UI visual pulse effect helper if process
            if(item.status == 'process' && document.getElementById(`dot-${item.station}`)){
                document.getElementById(`dot-${item.station}`).style.animation = "pulse 1s infinite";
            }
        });
        if(data.length === 0) {
            html = `<div style="color:var(--text-muted); margin-top:20px; font-size:14px;"><i class='bx bx-info-circle'></i> Belum ada aktivitas hari ini.</div>`;
        }
        document.getElementById("recentActivityContainer").innerHTML = html;
    });

    // 5. Chart Data
    fetch('/api/dashboard/chart').then(r=>r.json()).then(data=>{
        chartDashboard.data.labels = data.labels;
        chartDashboard.data.datasets[0].data = data.data;
        chartDashboard.update();
    });
}

loadDashboard();
setInterval(loadDashboard, 3000);
</script>
@endsection