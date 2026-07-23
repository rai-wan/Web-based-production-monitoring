@extends('layouts.app')

@section('title', 'Laporan Kinerja Produksi (Executive Report)')

@section('styles')
<style>
.filter-card {
    background: white;
    border-radius: 16px;
    padding: 20px 24px;
    box-shadow: var(--card-shadow);
    margin-bottom: 25px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
}

.filter-group {
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
}

.filter-group input[type="date"] {
    padding: 8px 14px;
    border-radius: 8px;
    border: 1px solid #cbd5e1;
    font-size: 13px;
    font-weight: 600;
}

.action-buttons {
    display: flex;
    gap: 10px;
}

.report-kpi-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 20px;
    margin-bottom: 25px;
}

.report-kpi-card {
    background: white;
    border-radius: 16px;
    padding: 20px;
    box-shadow: var(--card-shadow);
    border-top: 4px solid var(--primary);
}

.report-kpi-title {
    font-size: 11px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: .5px;
    color: var(--text-muted);
}

.report-kpi-value {
    font-size: 30px;
    font-weight: 900;
    margin: 6px 0 2px 0;
    color: var(--text-main);
}

.report-kpi-sub {
    font-size: 12px;
    color: var(--text-muted);
}

.charts-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 25px;
    margin-bottom: 25px;
}

.chart-panel {
    background: white;
    border-radius: 16px;
    padding: 20px 24px;
    box-shadow: var(--card-shadow);
}

.chart-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
}

.chart-header h4 {
    margin: 0;
    font-size: 15px;
    font-weight: 700;
    color: var(--text-main);
}

@media print {
    .sidebar, .header, .filter-card, .action-buttons {
        display: none !important;
    }
    .main {
        margin-left: 0 !important;
        padding: 0 !important;
    }
    .panel, .chart-panel, .report-kpi-card {
        box-shadow: none !important;
        border: 1px solid #cbd5e1 !important;
        break-inside: avoid;
    }
    body {
        background: white !important;
    }
}
</style>
@endsection

@section('content')

<!-- FILTER & EXPORT BAR -->
<div class="filter-card">
    <div class="filter-group">
        <i class='bx bx-calendar' style="font-size:20px; color:var(--primary);"></i>
        <span style="font-weight:700; font-size:14px; color:var(--text-main);">Periode Laporan:</span>
        <input type="date" id="start_date">
        <span style="color:var(--text-muted); font-weight:600;">s/d</span>
        <input type="date" id="end_date">
        <button class="btn btn-primary" onclick="loadLaporan()"><i class='bx bx-filter-alt'></i> Tampilkan</button>
    </div>

    <div class="action-buttons">
        <button class="btn" style="background:#ef4444; color:white; border:none;" onclick="exportPDF()">
            <i class='bx bxs-file-pdf'></i> Cetak Laporan (PDF)
        </button>
        <button class="btn" style="background:#10b981; color:white; border:none;" onclick="exportExcel()">
            <i class='bx bxs-file-export'></i> Export Excel (CSV)
        </button>
    </div>
</div>

<!-- EXECUTIVE SUMMARY KPI -->
<div class="report-kpi-grid">
    <div class="report-kpi-card" style="border-top-color:#00b59c;">
        <div class="report-kpi-title">Akumulasi Output (Finished)</div>
        <div class="report-kpi-value" id="kpiTotalOutput">0</div>
        <div class="report-kpi-sub">Total unit lolos QC</div>
    </div>
    <div class="report-kpi-card" style="border-top-color:#ef4444;">
        <div class="report-kpi-title">Total Reject</div>
        <div class="report-kpi-value" id="kpiTotalReject" style="color:#ef4444;">0</div>
        <div class="report-kpi-sub">Unit gagal kualitas</div>
    </div>
    <div class="report-kpi-card" style="border-top-color:#10b981;">
        <div class="report-kpi-title">Rata-rata Yield Rate (Pass)</div>
        <div class="report-kpi-value" id="kpiYieldRate" style="color:#10b981;">0%</div>
        <div class="report-kpi-sub">Rasio kualifikasi produk</div>
    </div>
    <div class="report-kpi-card" style="border-top-color:#f59e0b;">
        <div class="report-kpi-title">Akumulasi Downtime</div>
        <div class="report-kpi-value" id="kpiTotalDowntime" style="color:#f59e0b;">0 mnt</div>
        <div class="report-kpi-sub">Total durasi kendala mesin</div>
    </div>
</div>

<!-- CHARTS SECTION -->
<div class="charts-grid">
    <!-- CHART 1: YIELD RATE PIE CHART -->
    <div class="chart-panel">
        <div class="chart-header">
            <h4><i class='bx bx-pie-chart-alt-2' style="color:#00b59c;"></i> Rasio Quality (Pass vs Reject)</h4>
            <span style="font-size:12px; color:var(--text-muted);">Standar QC</span>
        </div>
        <div style="height: 240px; position:relative;">
            <canvas id="yieldChart"></canvas>
        </div>
    </div>

    <!-- CHART 2: THROUGHPUT PER STASIUN -->
    <div class="chart-panel">
        <div class="chart-header">
            <h4><i class='bx bx-bar-chart-square' style="color:#0284c7;"></i> Throughput per Stasiun Kerja</h4>
            <span style="font-size:12px; color:var(--text-muted);">Total Aktivitas</span>
        </div>
        <div style="height: 240px; position:relative;">
            <canvas id="stationChart"></canvas>
        </div>
    </div>
</div>

<!-- CHART 3: DAILY PRODUCTION & DOWNTIME TREND -->
<div class="panel" style="margin-bottom:25px;">
    <div class="chart-header">
        <h4><i class='bx bx-line-chart' style="color:#6366f1;"></i> Grafik Tren Produksi Harian</h4>
        <span style="font-size:12px; color:var(--text-muted);">Volume per Hari</span>
    </div>
    <div style="height: 260px;">
        <canvas id="trendChart"></canvas>
    </div>
</div>

<!-- DATA TABLE -->
<div class="panel">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">
        <h3 style="margin:0;">Tabel Rekapitulasi Laporan Produksi</h3>
        <span style="font-size:12px; color:var(--text-muted);" id="tableCount">0 baris data</span>
    </div>

    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Output (Unit)</th>
                    <th>Reject (Unit)</th>
                    <th>Yield Rate (%)</th>
                    <th>Downtime (Menit)</th>
                    <th>Stasiun Insert</th>
                    <th>Stasiun Timbang</th>
                    <th>Stasiun Packing</th>
                    <th>Status Kinerja</th>
                </tr>
            </thead>
            <tbody id="tableBody">
                <tr><td colspan="9" style="text-align:center; padding:30px;"><i class='bx bx-loader-alt bx-spin'></i> Memuat data laporan...</td></tr>
            </tbody>
        </table>
    </div>
</div>

@endsection

@section('scripts')
<script>
let yieldChart = null;
let stationChart = null;
let trendChart = null;
let rawLaporanData = [];

function initCharts() {
    // 1. Yield Rate Chart (Doughnut)
    const ctx1 = document.getElementById('yieldChart').getContext('2d');
    yieldChart = new Chart(ctx1, {
        type: 'doughnut',
        data: {
            labels: ['Pass (Lolos QC)', 'Reject (Gagal QC)'],
            datasets: [{
                data: [0, 0],
                backgroundColor: ['#10b981', '#ef4444'],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom' }
            }
        }
    });

    // 2. Station Throughput Chart (Bar)
    const ctx2 = document.getElementById('stationChart').getContext('2d');
    stationChart = new Chart(ctx2, {
        type: 'bar',
        data: {
            labels: ['Stasiun Insert', 'Stasiun Timbang', 'Stasiun Packing'],
            datasets: [{
                label: 'Aktivitas (Unit)',
                data: [0, 0, 0],
                backgroundColor: ['#0284c7', '#f59e0b', '#10b981'],
                borderRadius: 8
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, grid: { color: 'rgba(163,174,208,0.15)' } },
                x: { grid: { display: false } }
            }
        }
    });

    // 3. Trend Line Chart
    const ctx3 = document.getElementById('trendChart').getContext('2d');
    trendChart = new Chart(ctx3, {
        type: 'line',
        data: {
            labels: [],
            datasets: [
                {
                    label: 'Output Finished',
                    data: [],
                    borderColor: '#00b59c',
                    backgroundColor: 'rgba(0,181,156,0.1)',
                    fill: true,
                    tension: 0.3
                },
                {
                    label: 'Reject',
                    data: [],
                    borderColor: '#ef4444',
                    backgroundColor: 'rgba(239,68,68,0.05)',
                    fill: true,
                    tension: 0.3
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'top' } },
            scales: {
                y: { beginAtZero: true, grid: { color: 'rgba(163,174,208,0.15)' } },
                x: { grid: { display: false } }
            }
        }
    });
}

function loadLaporan() {
    const start = document.getElementById('start_date').value;
    const end = document.getElementById('end_date').value;

    let url = '/api/laporan/data';
    if (start && end) url += `?start=${start}&end=${end}`;

    fetch(url)
        .then(r => r.json())
        .then(data => {
            rawLaporanData = data;
            document.getElementById('tableCount').textContent = data.length + ' baris data';

            let totOut = 0, totRej = 0, totDown = 0;
            let totIns = 0, totTimb = 0, totPack = 0;
            let html = '';

            let chartLabels = [];
            let chartOut = [];
            let chartRej = [];

            data.forEach(item => {
                totOut  += item.output;
                totRej  += item.reject;
                totDown += item.downtime;
                totIns  += item.insert_count || 0;
                totTimb += item.timbang_count || 0;
                totPack += item.packing_count || 0;

                chartLabels.push(item.tanggal);
                chartOut.push(item.output);
                chartRej.push(item.reject);

                const yieldVal = item.yield_rate !== undefined ? item.yield_rate : 100;
                const statusBadge = yieldVal >= 95 
                    ? '<span class="badge badge-running">🌟 Excellent</span>' 
                    : (yieldVal >= 85 ? '<span class="badge badge-warning">⚡ Good</span>' : '<span class="badge badge-error">⚠️ Warning</span>');

                html += `<tr>
                    <td><b>${item.tanggal}</b></td>
                    <td><span style="font-weight:800; color:var(--primary);">${item.output}</span></td>
                    <td><span class="badge ${item.reject > 0 ? 'badge-error' : 'badge-running'}">${item.reject}</span></td>
                    <td><span style="font-weight:700; color:${yieldVal>=90?'#10b981':'#ef4444'};">${yieldVal}%</span></td>
                    <td>${item.downtime} mnt</td>
                    <td>${item.insert_count || 0}</td>
                    <td>${item.timbang_count || 0}</td>
                    <td>${item.packing_count || 0}</td>
                    <td>${statusBadge}</td>
                </tr>`;
            });

            if (data.length === 0) {
                html = `<tr><td colspan="9" style="text-align:center; padding:30px; color:var(--text-muted);">Tidak ada data laporan untuk rentang tanggal ini.</td></tr>`;
            }

            document.getElementById('tableBody').innerHTML = html;

            // Update Executive KPI Cards
            document.getElementById('kpiTotalOutput').textContent = totOut;
            document.getElementById('kpiTotalReject').textContent = totRej;
            document.getElementById('kpiTotalDowntime').textContent = totDown + ' mnt';

            const totInspected = totOut + totRej;
            const avgYield = totInspected > 0 ? Math.round((totOut / totInspected) * 1000) / 10 : 100;
            document.getElementById('kpiYieldRate').textContent = avgYield + '%';

            // Update Charts
            if (yieldChart) {
                yieldChart.data.datasets[0].data = [totOut, totRej];
                yieldChart.update('none');
            }

            if (stationChart) {
                stationChart.data.datasets[0].data = [totIns, totTimb, totPack];
                stationChart.update('none');
            }

            if (trendChart) {
                trendChart.data.labels = chartLabels.reverse();
                trendChart.data.datasets[0].data = chartOut.reverse();
                trendChart.data.datasets[1].data = chartRej.reverse();
                trendChart.update('none');
            }
        })
        .catch(() => {});
}

function exportPDF() {
    window.print();
}

function exportExcel() {
    if (!rawLaporanData || rawLaporanData.length === 0) {
        alert('Tidak ada data untuk diexport');
        return;
    }
    let csv = 'Tanggal,Output,Reject,YieldRate(%),Downtime(Menit),Insert,Timbang,Packing\n';
    rawLaporanData.forEach(r => {
        csv += `${r.tanggal},${r.output},${r.reject},${r.yield_rate || 100},${r.downtime},${r.insert_count || 0},${r.timbang_count || 0},${r.packing_count || 0}\n`;
    });

    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = `Laporan_Produksi_ProTrack_${new Date().toISOString().slice(0, 10)}.csv`;
    link.click();
}

// INIT
function waitChart() {
    if (typeof Chart !== 'undefined') {
        initCharts();
        document.getElementById('end_date').valueAsDate = new Date();
        let d = new Date(); d.setDate(d.getDate() - 6);
        document.getElementById('start_date').valueAsDate = d;
        loadLaporan();
    } else {
        setTimeout(waitChart, 50);
    }
}
waitChart();
</script>
@endsection