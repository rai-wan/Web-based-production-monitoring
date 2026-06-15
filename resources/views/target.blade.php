@extends('layouts.app')

@section('title', 'Target Produksi')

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

/* PROGRESS */
.progress {
    background: #f1f5f9;
    border-radius: 20px;
    height: 16px;
    overflow: hidden;
    box-shadow: inset 0 2px 4px rgba(0,0,0,0.06);
}
.progress-bar {
    height: 100%;
    background: linear-gradient(90deg, var(--primary), #00D2B8);
    transition: width 1.2s cubic-bezier(0.4, 0, 0.2, 1);
    border-radius: 20px;
}
.progress-bar.danger  { background: linear-gradient(90deg, #ef4444, #f87171); }
.progress-bar.warning { background: linear-gradient(90deg, #f59e0b, #fbbf24); }

/* SHIFT CARD */
.shift-card {
    background: white;
    border-radius: 16px;
    padding: 20px 24px;
    margin-bottom: 16px;
    box-shadow: var(--card-shadow);
    border-left: 5px solid var(--primary);
    display: flex;
    align-items: center;
    gap: 20px;
    transition: all .3s;
}
.shift-card:hover { transform: translateX(3px); box-shadow: 0 8px 25px rgba(0,181,156,0.15); }
.shift-card.siang  { border-color: #f59e0b; }
.shift-card.malam  { border-color: #1e293b; }
.shift-card .sc-label { font-size: 13px; font-weight: 700; color: var(--text-muted); margin-bottom: 4px; }
.shift-card .sc-val   { font-size: 28px; font-weight: 800; color: var(--text-main); }
.shift-card .sc-target{ font-size: 12px; color: var(--text-muted); margin-top: 2px; }
.shift-card .sc-progress { flex: 1; }
.shift-card .sc-pct { font-size: 18px; font-weight: 800; min-width: 50px; text-align: right; }

/* STATUS BADGE SHIFT */
.shift-status { padding: 2px 10px; border-radius: 12px; font-size: 11px; font-weight: 700; }
</style>
@endsection

@section('content')

<!-- FILTER -->
<div class="panel">
    <h3><i class='bx bx-filter-alt' style="color:var(--primary); margin-right:8px;"></i> Filter Target Produksi</h3>
    <div class="filter-bar">
        <input type="date" id="tanggal">
        <select id="filterShift">
            <option value="">Semua Shift</option>
            <option value="pagi">Shift Pagi (06-14)</option>
            <option value="siang">Shift Siang (15-22)</option>
            <option value="malam">Shift Malam (23-05)</option>
        </select>
        <button class="btn btn-primary" onclick="filterTanggal()">
            <i class='bx bx-search'></i> Tampilkan
        </button>
        <button class="btn btn-secondary" onclick="loadHariIni()">
            <i class='bx bx-calendar-check'></i> Hari Ini
        </button>
    </div>
    <div id="tanggalLabel" style="font-size:13px; color:var(--text-muted); margin-top:6px;"></div>
</div>

<!-- SHIFT CARDS -->
<div id="shiftCards">
    <!-- Pagi -->
    <div class="shift-card" id="card-pagi">
        <div style="min-width:120px;">
            <div class="sc-label">🌅 Shift Pagi</div>
            <div class="sc-val" id="pagi">—</div>
            <div class="sc-target">Target: <b>500</b> unit</div>
        </div>
        <div class="sc-progress">
            <div class="progress">
                <div class="progress-bar" id="barPagi" style="width:0%"></div>
            </div>
            <div style="font-size:11px; color:var(--text-muted); margin-top:4px;" id="subPagi">06:00 — 14:59 WIB</div>
        </div>
        <div class="sc-pct" id="pctPagi" style="color:var(--primary);">0%</div>
    </div>

    <!-- Siang -->
    <div class="shift-card siang" id="card-siang">
        <div style="min-width:120px;">
            <div class="sc-label">☀️ Shift Siang</div>
            <div class="sc-val" id="siang">—</div>
            <div class="sc-target">Target: <b>600</b> unit</div>
        </div>
        <div class="sc-progress">
            <div class="progress">
                <div class="progress-bar warning" id="barSiang" style="width:0%"></div>
            </div>
            <div style="font-size:11px; color:var(--text-muted); margin-top:4px;" id="subSiang">15:00 — 22:59 WIB</div>
        </div>
        <div class="sc-pct" id="pctSiang" style="color:#f59e0b;">0%</div>
    </div>

    <!-- Malam -->
    <div class="shift-card malam" id="card-malam">
        <div style="min-width:120px;">
            <div class="sc-label">🌙 Shift Malam</div>
            <div class="sc-val" id="malam">—</div>
            <div class="sc-target">Target: <b>400</b> unit</div>
        </div>
        <div class="sc-progress">
            <div class="progress">
                <div class="progress-bar" id="barMalam" style="width:0%; background:linear-gradient(90deg,#1e293b,#475569)"></div>
            </div>
            <div style="font-size:11px; color:var(--text-muted); margin-top:4px;" id="subMalam">23:00 — 05:59 WIB</div>
        </div>
        <div class="sc-pct" id="pctMalam" style="color:#1e293b;">0%</div>
    </div>
</div>

<!-- TABEL DETAIL PER JAM -->
<div class="panel" id="panelDetail" style="display:none;">
    <h3>Detail Output per Jam — <span id="detailShiftLabel"></span></h3>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Jam</th>
                    <th>Output</th>
                    <th>Target/Jam</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody id="detailBody"></tbody>
        </table>
    </div>
</div>

@endsection

@section('scripts')
<script>
const TARGET = { pagi: 500, siang: 600, malam: 400 };

function updateUI(data, tanggal) {
    const d = tanggal || document.getElementById('tanggal').value || new Date().toISOString().slice(0, 10);
    document.getElementById('tanggalLabel').textContent = 'Menampilkan data untuk tanggal: ' + d;

    const shifts = ['pagi', 'siang', 'malam'];
    shifts.forEach(shift => {
        const val = data[shift] || 0;
        const t   = TARGET[shift];
        const pct = t > 0 ? Math.min(100, Math.round((val / t) * 100)) : 0;

        document.getElementById(shift).textContent        = val;
        document.getElementById('bar' + capitalize(shift)).style.width = pct + '%';
        document.getElementById('pct' + capitalize(shift)).textContent = pct + '%';

        // Warna pct
        const pctEl = document.getElementById('pct' + capitalize(shift));
        if (pct >= 90)      pctEl.style.color = '#22c55e';
        else if (pct >= 60) pctEl.style.color = '#f59e0b';
        else                pctEl.style.color = '#ef4444';

        // Class bar
        const bar = document.getElementById('bar' + capitalize(shift));
        if (shift !== 'malam') {
            bar.className = 'progress-bar' + (pct < 60 ? ' danger' : (pct < 90 ? ' warning' : ''));
        }
    });

    // Highlight shift aktif
    const jam = new Date().getHours();
    const aktif = jam >= 6 && jam < 15 ? 'pagi' : (jam >= 15 && jam < 23 ? 'siang' : 'malam');
    shifts.forEach(s => {
        const el = document.getElementById('card-' + s);
        el.style.boxShadow = s === aktif ? '0 8px 25px rgba(0,181,156,0.2)' : '';
    });
}

function capitalize(s) { return s.charAt(0).toUpperCase() + s.slice(1); }

function loadHariIni() {
    const d = new Date();
    d.setMinutes(d.getMinutes() - d.getTimezoneOffset());
    const today = d.toISOString().slice(0, 10);
    document.getElementById('tanggal').value = today;
    document.getElementById('filterShift').value = '';

    fetch('/api/target-shift/' + today)
        .then(res => res.json())
        .then(data => updateUI(data, today))
        .catch(() => updateUI({ pagi: 0, siang: 0, malam: 0 }, today));
}

function filterTanggal() {
    const tgl = document.getElementById('tanggal').value;
    const shift = document.getElementById('filterShift').value;
    if (!tgl) { alert('Pilih tanggal dulu!'); return; }

    fetch('/api/target-shift/' + tgl)
        .then(res => res.json())
        .then(data => {
            updateUI(data, tgl);

            // Tampilkan detail per jam jika shift dipilih
            if (shift) {
                loadDetailJam(tgl, shift, data);
            } else {
                document.getElementById('panelDetail').style.display = 'none';
            }
        })
        .catch(() => updateUI({ pagi: 0, siang: 0, malam: 0 }, tgl));
}

function loadDetailJam(tgl, shift, shiftData) {
    const labels = {
        pagi:  ['06', '07', '08', '09', '10', '11', '12', '13', '14'],
        siang: ['15', '16', '17', '18', '19', '20', '21', '22'],
        malam: ['23', '00', '01', '02', '03', '04', '05']
    };
    const shiftLabels = { pagi: 'Pagi (06-14)', siang: 'Siang (15-22)', malam: 'Malam (23-05)' };

    document.getElementById('panelDetail').style.display = 'block';
    document.getElementById('detailShiftLabel').textContent = shiftLabels[shift] || shift;

    fetch('/api/dashboard/chart?shift=' + shift)
        .then(r => r.json())
        .then(chartData => {
            let html = '';
            const targetJam = Math.round((TARGET[shift] || 500) / (labels[shift]?.length || 9));
            chartData.data.forEach((val, idx) => {
                const jam = chartData.labels[idx] || '—';
                const status = val >= targetJam
                    ? `<span class="badge badge-running">✅ OK</span>`
                    : (val > 0
                        ? `<span class="badge badge-warning">⚠️ Kurang</span>`
                        : `<span class="badge badge-stop" style="background:#f1f5f9;color:#94a3b8;">— Belum</span>`);
                html += `<tr>
                    <td style="font-weight:700;">${jam} WIB</td>
                    <td><span style="font-weight:800; color:${val >= targetJam ? '#22c55e' : (val > 0 ? '#f59e0b' : '#cbd5e1')};">${val}</span></td>
                    <td>${targetJam}</td>
                    <td>${status}</td>
                </tr>`;
            });
            document.getElementById('detailBody').innerHTML = html || '<tr><td colspan="4" style="text-align:center;">Tidak ada data</td></tr>';
        }).catch(() => {});
}

// AUTO LOAD
loadHariIni();
setInterval(loadHariIni, 15000);
</script>
@endsection