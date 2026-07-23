@extends('layouts.app')

@section('title', 'Dashboard Monitoring')

@section('styles')
<style>
.production-line {
  background: white;
  border-radius: var(--border-radius);
  padding: 24px 30px;
  margin-bottom: 25px;
  box-shadow: var(--card-shadow);
  border: 1px solid rgba(255,255,255,0.8);
}
.line {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-top: 25px;
  padding: 0 20px;
}
.station {
  text-align: center;
  flex: 1;
  position: relative;
  z-index: 2;
}
.dot {
  width: 24px; height: 24px;
  background: var(--primary);
  border-radius: 50%;
  margin: auto;
  box-shadow: 0 0 0 8px rgba(0, 181, 156, 0.2);
  margin-bottom: 10px;
  animation: pulse 2s infinite;
}
.dot.stop { background:#ef4444; box-shadow:0 0 0 8px rgba(239,68,68,0.2); animation:none; }
.dot.warn { background:#f59e0b; box-shadow:0 0 0 8px rgba(245,158,11,0.2); }
.station-name { font-weight:600; color:var(--text-main); font-size:13px; }
.station-sub { font-size:11px; color:var(--text-muted); margin-top:2px; }
.line-bar {
  height:4px; background:var(--secondary);
  flex:2; position:relative; top:-15px; z-index:1;
}

.shift-badge {
  display:inline-flex; align-items:center; gap:6px;
  padding:4px 12px; border-radius:20px; font-size:12px; font-weight:700;
  background:#e0f2fe; color:#0284c7;
}
.shift-badge.pagi  { background:#ecfdf5; color:#059669; }
.shift-badge.siang { background:#fffbeb; color:#d97706; }
.shift-badge.malam { background:#1e293b; color:white; }

.kpi-row { display:grid; grid-template-columns:repeat(4,1fr); gap:20px; margin-bottom:25px; }
.kpi-mini { background:white; border-radius:16px; padding:18px 20px; box-shadow:var(--card-shadow); }
.kpi-mini .kpi-label { font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.5px; color:var(--text-muted); margin-bottom:6px; }
.kpi-mini .kpi-val { font-size:28px; font-weight:800; color:var(--text-main); line-height:1; }
.kpi-mini .kpi-sub { font-size:11px; color:var(--text-muted); margin-top:4px; }
.kpi-mini .kpi-progress { height:4px; background:#f1f5f9; border-radius:4px; margin-top:10px; overflow:hidden; }
.kpi-mini .kpi-progress-bar { height:100%; background:var(--primary); border-radius:4px; transition:width .8s; }

.grid { display:grid; grid-template-columns:2fr 1fr; gap:25px; }
.machine {
  display:flex; justify-content:space-between; align-items:center;
  margin-top:12px; padding:10px 14px;
  border-radius:10px; background:rgba(163,174,208,0.05);
}
.machine-name { font-weight:600; font-size:14px; }
.machine-sub  { font-size:11px; color:var(--text-muted); }
.activity {
  margin-top:10px; font-size:13px; color:var(--text-muted);
  display:flex; align-items:center; gap:10px;
  padding:9px 14px; border-radius:10px;
  background:rgba(163,174,208,0.05);
}
.activity i { font-size:18px; }
.last-sync { font-size:11px; color:var(--text-muted); text-align:right; margin-top:8px; }

@media(max-width:768px) {
  .kpi-row { grid-template-columns:repeat(2,1fr); }
  .grid { grid-template-columns:1fr; }
}
</style>
@endsection

@section('content')

<!-- SHIFT BADGE + WAKTU -->
<div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:20px;">
    <div style="display:flex; align-items:center; gap:12px;">
        <span class="shift-badge" id="shiftBadge">—</span>
        <span style="font-size:13px; color:var(--text-muted);" id="jamNow">Memuat...</span>
    </div>
    <span class="last-sync" id="lastSync">Memperbarui...</span>
</div>

<!-- KPI CARDS -->
<div class="kpi-row">
    <div class="kpi-mini">
        <div class="kpi-label">Output Hari Ini</div>
        <div class="kpi-val" id="kpiOutput">—</div>
        <div class="kpi-sub" id="kpiOutputSub">dari target <span id="kpiTarget">—</span></div>
        <div class="kpi-progress"><div class="kpi-progress-bar" id="kpiBar" style="width:0%"></div></div>
    </div>
    <div class="kpi-mini">
        <div class="kpi-label">Reject Hari Ini</div>
        <div class="kpi-val" id="kpiReject" style="color:#ef4444;">—</div>
        <div class="kpi-sub">unit gagal quality</div>
    </div>
    <div class="kpi-mini">
        <div class="kpi-label">Downtime Hari Ini</div>
        <div class="kpi-val" id="kpiDowntime" style="color:#f59e0b;">—</div>
        <div class="kpi-sub">menit hilang</div>
    </div>
    <div class="kpi-mini">
        <div class="kpi-label">On Progress</div>
        <div class="kpi-val" id="kpiProgress" style="color:#0ea5e9;">—</div>
        <div class="kpi-sub">unit sedang diproses</div>
    </div>
<!-- OEE (OVERALL EQUIPMENT EFFECTIVENESS) PANEL -->
<div class="panel" style="margin-bottom: 25px; background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); color: white; border: 1px solid rgba(255,255,255,0.1); border-radius: 16px; padding: 20px 24px;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
        <div style="display: flex; align-items: center; gap: 10px;">
            <i class='bx bx-tachometer' style="font-size: 24px; color: #38bdf8;"></i>
            <h3 style="margin: 0; color: white; font-size: 16px;">Overall Equipment Effectiveness (OEE)</h3>
        </div>
        <span style="font-size: 11px; background: rgba(56, 189, 248, 0.15); color: #38bdf8; padding: 4px 10px; border-radius: 20px; font-weight: 700;">Standar Manufaktur</span>
    </div>

    <div style="display: grid; grid-template-columns: 1.2fr 1fr 1fr 1fr; gap: 20px; align-items: center;">
        <div style="background: rgba(255,255,255,0.05); padding: 14px 18px; border-radius: 12px; border: 1px solid rgba(255,255,255,0.1); text-align: center;">
            <div style="font-size: 11px; color: #94a3b8; text-transform: uppercase; font-weight: 700;">Skor OEE Keseluruhan</div>
            <div id="oeeScore" style="font-size: 32px; font-weight: 900; color: #38bdf8; margin: 4px 0;">—%</div>
            <div id="oeeStatusBadge" style="font-size: 11px; font-weight: 700; color: #4ade80;">Memuat status...</div>
        </div>

        <div style="background: rgba(255,255,255,0.03); padding: 12px 16px; border-radius: 10px;">
            <div style="font-size: 11px; color: #94a3b8;">Availability (Ketersediaan)</div>
            <div id="oeeAvailability" style="font-size: 20px; font-weight: 800; color: #facc15;">—%</div>
            <div style="font-size: 10px; color: #64748b; margin-top: 2px;">Uptime Operasional Mesin</div>
        </div>

        <div style="background: rgba(255,255,255,0.03); padding: 12px 16px; border-radius: 10px;">
            <div style="font-size: 11px; color: #94a3b8;">Performance (Kinerja)</div>
            <div id="oeePerformance" style="font-size: 20px; font-weight: 800; color: #38bdf8;">—%</div>
            <div style="font-size: 10px; color: #64748b; margin-top: 2px;">Kecepatan vs Target</div>
        </div>

        <div style="background: rgba(255,255,255,0.03); padding: 12px 16px; border-radius: 10px;">
            <div style="font-size: 11px; color: #94a3b8;">Quality (Kualitas Produk)</div>
            <div id="oeeQuality" style="font-size: 20px; font-weight: 800; color: #4ade80;">—%</div>
            <div style="font-size: 10px; color: #64748b; margin-top: 2px;">Rasio Pass vs Reject</div>
        </div>
    </div>
</div>

<!-- PRODUCTION FLOW -->
<div class="production-line">
    <div style="display:flex; justify-content:space-between; align-items:center;">
        <h3>Production Line Status</h3>
        <span id="lineStatus" style="font-size:12px; color:var(--text-muted);">Memuat...</span>
    </div>
    <div class="line">
        <div class="station">
            <div class="dot" id="dot-insert"></div>
            <div class="station-name">Insert</div>
            <div class="station-sub" id="sub-insert">—</div>
        </div>
        <div class="line-bar"></div>
        <div class="station">
            <div class="dot" id="dot-timbang"></div>
            <div class="station-name">Timbang</div>
            <div class="station-sub" id="sub-timbang">—</div>
        </div>
        <div class="line-bar"></div>
        <div class="station">
            <div class="dot" id="dot-packing"></div>
            <div class="station-name">Packing</div>
            <div class="station-sub" id="sub-packing">—</div>
        </div>
        <div class="line-bar"></div>
        <div class="station">
            <div class="dot" style="background:#22c55e; box-shadow:0 0 0 8px rgba(34,197,94,0.2); animation:none;"></div>
            <div class="station-name">Finish</div>
            <div class="station-sub" id="sub-finish">—</div>
        </div>
    </div>
</div>

<!-- GRID -->
<div class="grid">
    <div class="panel" style="margin-bottom:0;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
            <h3>Output Produksi per Jam</h3>
            <select id="chartShift" onchange="loadChart()" style="padding:6px 12px; border-radius:8px; border:1px solid #e2e8f0; font-size:13px; font-weight:600; cursor:pointer;">
                <option value="pagi">Shift Pagi (06-14)</option>
                <option value="siang">Shift Siang (15-22)</option>
                <option value="malam">Shift Malam (23-05)</option>
            </select>
        </div>
        <canvas id="chart" height="120"></canvas>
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
let chartDashboard = null;

function initChart() {
    const ctx = document.getElementById('chart').getContext('2d');
    chartDashboard = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: [],
            datasets: [{
                label: 'Output',
                data: [],
                backgroundColor: 'rgba(0,181,156,0.8)',
                borderRadius: 8,
                borderSkipped: false,
            }]
        },
        options: {
            responsive: true,
            animation: { duration: 400 },
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: (item) => `Output: ${item.raw} unit`
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: { color: 'rgba(163,174,208,0.15)' },
                    ticks: { font: { size: 11 } }
                },
                x: {
                    grid: { display: false },
                    ticks: { font: { size: 11 } }
                }
            }
        }
    });
}

// ===================================================
// LOAD SUMMARY — 1 request untuk semua KPI
// ===================================================
function loadSummary() {
    fetch('/api/dashboard/summary')
        .then(r => r.json())
        .then(d => {
            document.getElementById('kpiOutput').textContent    = d.output_today;
            document.getElementById('kpiReject').textContent    = d.reject_today;
            document.getElementById('kpiDowntime').textContent  = d.downtime_today + ' mnt';
            document.getElementById('kpiProgress').textContent  = d.on_progress;
            document.getElementById('kpiTarget').textContent    = d.target;
            document.getElementById('kpiOutputSub').innerHTML   = `dari target <span id="kpiTarget">${d.target}</span>`;
            document.getElementById('kpiBar').style.width       = d.pct + '%';
            document.getElementById('jamNow').textContent       = 'Jam ' + d.jam_now + ' WIB';

            // Update OEE Metrics
            if (d.oee_score !== undefined) {
                document.getElementById('oeeScore').textContent = d.oee_score + '%';
                document.getElementById('oeeAvailability').textContent = d.availability + '%';
                document.getElementById('oeePerformance').textContent = d.performance + '%';
                document.getElementById('oeeQuality').textContent = d.quality + '%';

                const statusEl = document.getElementById('oeeStatusBadge');
                if (d.oee_score >= 85) {
                    statusEl.textContent = '🌟 World Class (Efektif)';
                    statusEl.style.color = '#4ade80';
                } else if (d.oee_score >= 65) {
                    statusEl.textContent = '⚡ Baik / Akseptabel';
                    statusEl.style.color = '#38bdf8';
                } else {
                    statusEl.textContent = '⚠️ Perlu Perbaikan';
                    statusEl.style.color = '#f87171';
                }
            }

            // Update shift badge
            const badge = document.getElementById('shiftBadge');
            const shiftLabel = { pagi: 'Shift Pagi', siang: 'Shift Siang', malam: 'Shift Malam' };
            badge.textContent  = shiftLabel[d.shift] || d.shift;
            badge.className    = 'shift-badge ' + d.shift;

            // Auto-set chart shift ke shift aktif saat pertama load
            if (!window._chartShiftSet) {
                document.getElementById('chartShift').value = d.shift;
                window._chartShiftSet = true;
                loadChart();
            }

            document.getElementById('lastSync').textContent = 'Update: ' + new Date().toLocaleTimeString('id-ID');
        })
        .catch(() => {});
}

// ===================================================
// LOAD CHART (sesuai shift yang dipilih)
// ===================================================
function loadChart() {
    const shift = document.getElementById('chartShift').value;
    fetch('/api/dashboard/chart?shift=' + shift)
        .then(r => r.json())
        .then(d => {
            if (!chartDashboard) return;
            chartDashboard.data.labels = d.labels;
            chartDashboard.data.datasets[0].data = d.data;
            // warnai bar: hijau jika >= 100, merah jika < 100 dan sudah lewat
            chartDashboard.data.datasets[0].backgroundColor = d.data.map((v, i) => {
                if (v === 0) return 'rgba(203,213,225,0.5)';
                return v >= 100 ? 'rgba(16,185,129,0.8)' : 'rgba(239,68,68,0.7)';
            });
            chartDashboard.update('none');
        })
        .catch(() => {});
}

// ===================================================
// LOAD MACHINE STATUS
// ===================================================
function loadMachineStatus() {
    fetch('/api/dashboard/machine-status')
        .then(r => r.json())
        .then(data => {
            let html = '';
            data.forEach(item => {
                let label = 'Running';
                let badgeClass = 'badge-running';
                let dotClass   = '';
                if (item.status === 'error')   { label = 'Error';       badgeClass = 'badge-error';   dotClass = 'stop'; }
                if (item.status === 'warning') { label = 'Downtime';    badgeClass = 'badge-warning'; dotClass = 'warn'; }

                // Update dot warna di production line
                const dotEl = document.getElementById('dot-' + item.station.toLowerCase());
                if (dotEl) {
                    dotEl.className = 'dot ' + dotClass;
                }

                html += `<div class="machine">
                    <div>
                        <div class="machine-name">${item.station}</div>
                        <div class="machine-sub">Last: ${item.last_seen || '-'}</div>
                    </div>
                    <span class="badge ${badgeClass}">${label}</span>
                </div>`;
            });
            document.getElementById('machineStatusContainer').innerHTML = html || '<div style="color:var(--text-muted); padding:20px; font-size:14px;">Belum ada data</div>';
            document.getElementById('sub-finish').textContent = 'Selesai';
        })
        .catch(() => {});
}

// ===================================================
// LOAD RECENT ACTIVITY
// ===================================================
function loadActivity() {
    fetch('/api/dashboard/recent-activity')
        .then(r => r.json())
        .then(data => {
            let html = '';
            const icons  = { process: 'bx-time-five', finish: 'bx-check-circle', reject: 'bx-x-circle' };
            const colors = { process: '#eab308', finish: '#22c55e', reject: '#ef4444' };

            data.forEach(item => {
                const ic = icons[item.status]  || 'bx-right-arrow-alt';
                const co = colors[item.status] || '#a3aed0';
                const t  = item.status === 'finish' ? 'selesai' : (item.status === 'reject' ? 'ditolak' : 'diproses');
                const part = item.kode_part && item.kode_part !== '-' ? ` — Part: <b>${item.kode_part}</b>` : '';
                html += `<div class="activity">
                    <i class='bx ${ic}' style="color:${co};"></i>
                    <span>${item.time} — <b>${item.kode_produk}</b>${part} ${t} di <b>${item.station}</b></span>
                </div>`;

                // Update dot produksi line
                if (item.status === 'process' && document.getElementById('dot-' + item.station)) {
                    document.getElementById('dot-' + item.station).className = 'dot';
                    document.getElementById('sub-' + item.station).textContent = 'Aktif jam ' + item.time;
                }
            });

            if (data.length === 0) {
                html = `<div class="activity"><i class='bx bx-info-circle' style="color:#a3aed0;"></i> Belum ada aktivitas hari ini.</div>`;
            }

            document.getElementById('recentActivityContainer').innerHTML = html;
        })
        .catch(() => {});
}

// ===================================================
// INIT & AUTO REFRESH
// ===================================================
function loadAll() {
    loadSummary();
    loadMachineStatus();
    loadActivity();
}

// Init chart setelah Chart.js siap
function waitForChart() {
    if (typeof Chart !== 'undefined') {
        initChart();
        loadAll();
        setInterval(() => {
            loadSummary();
            loadMachineStatus();
            loadActivity();
        }, 10000); // refresh setiap 10 detik
    } else {
        setTimeout(waitForChart, 50);
    }
}
waitForChart();
</script>
@endsection