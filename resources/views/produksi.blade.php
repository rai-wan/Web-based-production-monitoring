@extends('layouts.app')

@section('title', 'Data Produksi')

@section('styles')
<style>
.filter-bar {
    display: flex;
    gap: 12px;
    align-items: center;
    flex-wrap: wrap;
    margin-bottom: 20px;
}
.filter-bar input, .filter-bar select { flex: 1; min-width: 130px; }
</style>
@endsection

@section('content')

<!-- SUMMARY CARDS -->
<div class="cards-grid">
    <div class="stat-card">
        <div class="stat-icon icon-primary"><i class='bx bx-data'></i></div>
        <div class="stat-content">
            <div class="stat-title">Total Output</div>
            <div class="stat-value" id="totalOutput">0</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon icon-danger"><i class='bx bx-x-circle'></i></div>
        <div class="stat-content">
            <div class="stat-title">Reject</div>
            <div class="stat-value" id="totalReject">0</div>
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
            <div class="stat-title">Downtime</div>
            <div class="stat-value" id="downtime">0 mnt</div>
        </div>
    </div>
</div>

<!-- CHART -->
<div class="panel">
    <h3>Grafik Produksi (7 Hari Terakhir)</h3>
    <div style="height: 280px;">
        <canvas id="chart"></canvas>
    </div>
</div>

<!-- TABLE + FILTER -->
<div class="panel">
    <h3>Data Produksi per Shift</h3>
    <div class="filter-bar">
        <input type="date" id="filterDate">
        <select id="filterShift">
            <option value="">Semua Shift</option>
            <option value="pagi">Shift Pagi (06-14)</option>
            <option value="siang">Shift Siang (15-22)</option>
            <option value="malam">Shift Malam (23-05)</option>
        </select>
        <button class="btn btn-primary" onclick="loadTabel()"><i class='bx bx-filter'></i> Tampilkan</button>
        <button class="btn btn-secondary" onclick="resetFilter()">Hari Ini</button>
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
                    <th>Achievement</th>
                </tr>
            </thead>
            <tbody id="tableBody">
                <tr><td colspan="6" style="text-align:center;"><i class='bx bx-loader-alt bx-spin'></i> Memuat data...</td></tr>
            </tbody>
        </table>
    </div>
</div>

@endsection

@section('scripts')
<script>
let chartProduksi = null;

function initChart() {
    chartProduksi = new Chart(document.getElementById('chart').getContext('2d'), {
        type: 'bar',
        data: {
            labels: [],
            datasets: [{
                label: 'Output',
                data: [],
                backgroundColor: 'rgba(0,181,156,0.8)',
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: { duration: 400 },
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, grid: { color: 'rgba(163,174,208,0.15)' } },
                x: { grid: { display: false } }
            }
        }
    });
}

// Target per shift
const TARGET = { Pagi: 500, Siang: 600, Malam: 400 };

function loadStatistik() {
    const date = document.getElementById('filterDate').value || getTodayLocalString();

    fetch(`/api/laporan/data?start=${date}&end=${date}`)
        .then(r => r.json())
        .then(data => {
            if (data.length > 0) {
                document.getElementById('totalOutput').textContent = data[0].output;
                document.getElementById('totalReject').textContent = data[0].reject;
                document.getElementById('downtime').textContent    = data[0].downtime + ' mnt';
            } else {
                document.getElementById('totalOutput').textContent = '0';
                document.getElementById('totalReject').textContent = '0';
                document.getElementById('downtime').textContent    = '0 mnt';
            }
        }).catch(() => {});

    fetch(`/api/produksi/efisiensi?date=${date}`)
        .then(r => r.json())
        .then(d => {
            document.getElementById('efisiensi').textContent = (d.efisiensi || 0) + '%';
        }).catch(() => {});

    // Chart 7 hari
    const end = getTodayLocalString();
    const d7  = new Date(); d7.setDate(d7.getDate() - 6);
    const start = `${d7.getFullYear()}-${String(d7.getMonth() + 1).padStart(2, '0')}-${String(d7.getDate()).padStart(2, '0')}`;
    fetch(`/api/laporan/data?start=${start}&end=${end}`)
        .then(r => r.json())
        .then(data => {
            if (!chartProduksi) return;
            chartProduksi.data.labels             = data.map(d => d.tanggal.slice(5)).reverse();
            chartProduksi.data.datasets[0].data   = data.map(d => d.output).reverse();
            chartProduksi.data.datasets[0].backgroundColor = data.map(d => d.output).reverse()
                .map(v => v > 0 ? 'rgba(0,181,156,0.8)' : 'rgba(203,213,225,0.4)');
            chartProduksi.update('none');
        }).catch(() => {});
}

function loadTabel() {
    const date  = document.getElementById('filterDate').value;
    const shift = document.getElementById('filterShift').value;
    loadStatistik();

    let url = '/api/produksi/tabel?date=' + (date || getTodayLocalString());
    if (shift) url += '&shift=' + shift;

    fetch(url)
        .then(r => r.json())
        .then(data => {
            let html = '';
            const filtered = shift ? data.filter(d => d.shift.toLowerCase() === shift) : data;

            filtered.forEach(item => {
                const t = TARGET[item.shift] || 500;
                const pct = t > 0 ? Math.min(100, Math.round((item.output / t) * 100)) : 0;
                const pctColor = pct >= 90 ? '#22c55e' : (pct >= 60 ? '#f59e0b' : '#ef4444');

                let shiftBadge = 'badge-running';
                if (item.shift === 'Siang') shiftBadge = 'badge-warning';
                if (item.shift === 'Malam') shiftBadge = 'badge-stop';

                html += `<tr>
                    <td>${item.tanggal}</td>
                    <td><span class="badge ${shiftBadge}">${item.shift}</span></td>
                    <td><span style="font-weight:800; color:var(--primary);">${item.output}</span></td>
                    <td><span class="badge ${item.reject > 0 ? 'badge-error' : 'badge-running'}">${item.reject}</span></td>
                    <td>${item.downtime} mnt</td>
                    <td>
                        <div style="display:flex; align-items:center; gap:8px;">
                            <div style="flex:1; height:8px; background:#f1f5f9; border-radius:4px; overflow:hidden;">
                                <div style="width:${pct}%; height:100%; background:${pctColor}; border-radius:4px;"></div>
                            </div>
                            <span style="font-size:12px; font-weight:700; color:${pctColor}; min-width:35px;">${pct}%</span>
                        </div>
                    </td>
                </tr>`;
            });

            if (filtered.length === 0) {
                html = `<tr><td colspan="6" style="text-align:center; padding:30px; color:var(--text-muted);">Tidak ada data untuk filter ini</td></tr>`;
            }

            document.getElementById('tableBody').innerHTML = html;
        }).catch(() => {});
}

function getTodayLocalString() {
    const d = new Date();
    const year = d.getFullYear();
    const month = String(d.getMonth() + 1).padStart(2, '0');
    const day = String(d.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
}

function resetFilter() {
    document.getElementById('filterDate').value = getTodayLocalString();
    document.getElementById('filterShift').value = '';
    loadTabel();
}

// INIT
function waitChartReady() {
    if (typeof Chart !== 'undefined') {
        initChart();
        document.getElementById('filterDate').value = getTodayLocalString();
        loadTabel();
        setInterval(() => {
            if (document.getElementById('filterDate').value === getTodayLocalString()) {
                loadStatistik();
            }
        }, 10000);
    } else {
        setTimeout(waitChartReady, 50);
    }
}
waitChartReady();
</script>
@endsection