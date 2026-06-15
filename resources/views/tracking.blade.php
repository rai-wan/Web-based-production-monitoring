@extends('layouts.app')

@section('title', 'Tracking Produk')

@section('styles')
<style>
/* FILTER BAR */
.filter-bar {
    display: flex;
    gap: 12px;
    align-items: center;
    flex-wrap: wrap;
    margin-bottom: 20px;
}
.filter-bar input, .filter-bar select {
    flex: 1;
    min-width: 130px;
}

/* TIMELINE */
.timeline {
    display: flex;
    justify-content: space-between;
    margin-top: 36px;
    position: relative;
    padding-bottom: 20px;
}
.timeline::before {
    content: '';
    position: absolute;
    top: 24px; left: 10%; right: 10%;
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
    width: 48px; height: 48px;
    border-radius: 50%;
    background: white;
    border: 4px solid #e2e8f0;
    margin: auto; margin-bottom: 12px;
    display: flex; align-items: center; justify-content: center;
    font-size: 20px; color: #cbd5e1;
    transition: all .3s;
}
.step-title { font-weight: 700; color: var(--text-muted); font-size: 14px; }
.step-time  { font-size: 11px; color: var(--text-muted); margin-top: 4px; }
.active .circle {
    border-color: var(--primary); color: var(--primary);
    box-shadow: 0 0 0 8px rgba(0,181,156,0.2);
    animation: pulse 2s infinite;
}
.active .step-title { color: var(--primary); }
.done .circle    { background: var(--primary); border-color: var(--primary); color: white; }
.done .step-title { color: var(--text-main); }
.reject .circle  { background: #ef4444; border-color: #ef4444; color: white; box-shadow: 0 0 0 8px rgba(239,68,68,0.2); }
.reject .step-title { color: #ef4444; }

/* INFO PANEL produk */
.info-panel {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    padding: 16px 20px;
    margin-top: 20px;
    display: none;
    gap: 30px;
    flex-wrap: wrap;
}
.info-panel.show { display: flex; }
.info-item label { font-size: 11px; font-weight: 700; text-transform: uppercase; color: var(--text-muted); display: block; margin-bottom: 2px; }
.info-item span  { font-size: 15px; font-weight: 700; color: var(--text-main); }

/* LIST PRODUK */
.produk-list {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
    margin-bottom: 18px;
}
.produk-chip {
    padding: 5px 14px;
    border-radius: 20px;
    background: #f1f5f9;
    border: 2px solid transparent;
    font-size: 13px; font-weight: 600;
    cursor: pointer; transition: all .2s;
}
.produk-chip:hover, .produk-chip.active {
    background: rgba(0,181,156,0.15);
    border-color: var(--primary);
    color: var(--primary);
}
</style>
@endsection

@section('content')

<!-- PANEL SEARCH -->
<div class="panel">
    <h3><i class='bx bx-barcode-reader' style="color:var(--primary); margin-right:8px;"></i> Tracking Produk Operator</h3>
    <p style="font-size:13px; color:var(--text-muted); margin-bottom:18px;">
        Cari produk berdasarkan kode produk atau kode part yang diinput operator dari station Insert.
    </p>

    <!-- FILTER -->
    <div class="filter-bar">
        <input type="text" id="kode" placeholder="Kode Produk (cth: PRD-001)" onkeydown="if(event.key==='Enter') trackProduk()">
        <input type="text" id="kodePart" placeholder="Kode Part (opsional)" onkeydown="if(event.key==='Enter') trackProduk()">
        <input type="date" id="filterDate">
        <select id="filterShift">
            <option value="">Semua Shift</option>
            <option value="pagi">Shift Pagi (06-14)</option>
            <option value="siang">Shift Siang (15-22)</option>
            <option value="malam">Shift Malam (23-05)</option>
        </select>
        <button class="btn btn-primary" onclick="trackProduk()">
            <i class='bx bx-search-alt'></i> Track
        </button>
        <button class="btn btn-secondary" onclick="loadAllProduk()">
            <i class='bx bx-list-ul'></i> Semua
        </button>
    </div>

    <!-- PRODUK LIST (chip) -->
    <div class="produk-list" id="produkList"></div>

    <!-- TIMELINE -->
    <div class="timeline">
        <div class="step" id="step-insert">
            <div class="circle" id="circ-insert"><i class='bx bx-log-in'></i></div>
            <div class="step-title">Insert</div>
            <div class="step-time" id="time-insert">—</div>
        </div>
        <div class="step" id="step-timbang">
            <div class="circle" id="circ-timbang"><i class='bx bx-tachometer'></i></div>
            <div class="step-title">Timbang</div>
            <div class="step-time" id="time-timbang">—</div>
        </div>
        <div class="step" id="step-packing">
            <div class="circle" id="circ-packing"><i class='bx bx-box'></i></div>
            <div class="step-title">Packing</div>
            <div class="step-time" id="time-packing">—</div>
        </div>
        <div class="step" id="step-finish">
            <div class="circle" id="circ-finish"><i class='bx bx-check-double'></i></div>
            <div class="step-title">Finish</div>
            <div class="step-time" id="time-finish">—</div>
        </div>
    </div>

    <!-- INFO PRODUK -->
    <div class="info-panel" id="infoProduk">
        <div class="info-item">
            <label>Kode Produk</label>
            <span id="infKode">—</span>
        </div>
        <div class="info-item">
            <label>Kode Part</label>
            <span id="infPart">—</span>
        </div>
        <div class="info-item">
            <label>Berat</label>
            <span id="infBerat">—</span>
        </div>
        <div class="info-item">
            <label>Status Akhir</label>
            <span id="infStatus">—</span>
        </div>
        <div class="info-item">
            <label>Shift</label>
            <span id="infShift">—</span>
        </div>
    </div>
</div>

<!-- RIWAYAT TRACKING -->
<div class="panel">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
        <h3>Riwayat Tracking Detail</h3>
        <span id="trackingCount" style="font-size:12px; color:var(--text-muted);"></span>
    </div>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Kode Produk</th>
                    <th>Kode Part</th>
                    <th>Station</th>
                    <th>Status</th>
                    <th>Keterangan</th>
                    <th>Shift</th>
                </tr>
            </thead>
            <tbody id="log">
                <tr><td colspan="7" style="text-align:center; color:var(--text-muted); padding:30px;">
                    <i class='bx bx-search-alt-2' style="font-size:24px; display:block; margin-bottom:8px;"></i>
                    Cari produk atau klik "Semua" untuk melihat seluruh data
                </td></tr>
            </tbody>
        </table>
    </div>
</div>

@endsection

@section('scripts')
<script>
// ===================================================
// HELPER: tentukan shift dari jam WIB
// ===================================================
function getShiftLabel(timeStr) {
    if (!timeStr) return '—';
    const h = parseInt(timeStr.split(':')[0]);
    if (h >= 6 && h < 15)  return '<span class="badge badge-running">Pagi</span>';
    if (h >= 15 && h < 23) return '<span class="badge badge-warning">Siang</span>';
    return '<span class="badge" style="background:#1e293b;color:white;">Malam</span>';
}

function getShiftName(timeStr) {
    if (!timeStr) return '—';
    const h = parseInt(timeStr.split(':')[0]);
    if (h >= 6 && h < 15)  return 'Pagi (06-14)';
    if (h >= 15 && h < 23) return 'Siang (15-22)';
    return 'Malam (23-05)';
}

// ===================================================
// TRACK PRODUK SPESIFIK
// ===================================================
function trackProduk() {
    const kode    = document.getElementById('kode').value.trim();
    const part    = document.getElementById('kodePart').value.trim();
    const date    = document.getElementById('filterDate').value;
    const shift   = document.getElementById('filterShift').value;

    if (!kode && !part && !date) {
        loadAllProduk();
        return;
    }

    // Highlight chip
    document.querySelectorAll('.produk-chip').forEach(c => c.classList.remove('active'));
    if (kode) {
        const chip = document.querySelector(`.produk-chip[data-kode="${kode}"]`);
        if (chip) chip.classList.add('active');
    }

    let url = '/tracking-api/' + (kode || '_all_');
    if (kode) {
        fetch('/tracking-api/' + encodeURIComponent(kode))
            .then(r => r.json())
            .then(data => renderData(data, true))
            .catch(() => renderEmpty());
    } else {
        loadAllProduk(date, shift, part);
    }
}

// ===================================================
// LOAD SEMUA PRODUK (dengan filter opsional)
// ===================================================
function loadAllProduk(date, shift, part) {
    date  = date  || document.getElementById('filterDate').value;
    shift = shift || document.getElementById('filterShift').value;
    part  = part  || document.getElementById('kodePart').value.trim();

    let url = '/tracking-api';
    const params = [];
    if (date)  params.push('date='  + date);
    if (shift) params.push('shift=' + shift);
    if (part)  params.push('part='  + encodeURIComponent(part));
    if (params.length) url += '?' + params.join('&');

    fetch(url)
        .then(r => r.json())
        .then(data => {
            renderData(data, false);
            // Tampilkan chips produk unik
            renderChips(data);
        })
        .catch(() => renderEmpty());
}

// ===================================================
// RENDER CHIPS PRODUK
// ===================================================
function renderChips(data) {
    const list = document.getElementById('produkList');
    const unique = [...new Set(data.map(d => d.kode_produk).filter(Boolean))].slice(0, 20);
    list.innerHTML = unique.map(k =>
        `<div class="produk-chip" data-kode="${k}" onclick="pilihProduk('${k}')">${k}</div>`
    ).join('');
}

function pilihProduk(kode) {
    document.getElementById('kode').value = kode;
    trackProduk();
}

// ===================================================
// RENDER DATA KE TABEL + TIMELINE
// ===================================================
function renderData(data, showTimeline) {
    const steps = ['insert', 'timbang', 'packing', 'finish'];

    // Reset timeline
    steps.forEach(s => {
        document.getElementById('step-' + s).className = 'step';
        document.getElementById('time-' + s).textContent = '—';
    });
    document.getElementById('infoProduk').classList.remove('show');

    const log = document.getElementById('log');
    log.innerHTML = '';

    if (!data || data.length === 0) {
        log.innerHTML = `<tr><td colspan="7" style="text-align:center; color:var(--text-muted); padding:30px;">Data tidak ditemukan</td></tr>`;
        document.getElementById('trackingCount').textContent = '0 record';
        return;
    }

    document.getElementById('trackingCount').textContent = data.length + ' record ditemukan';

    // Jika hanya 1 produk → tampilkan timeline
    if (showTimeline) {
        const stationMap = {};
        data.forEach(item => {
            if (!stationMap[item.station]) stationMap[item.station] = item;
        });

        steps.forEach(s => {
            const item = stationMap[s];
            if (!item) return;
            const stepEl = document.getElementById('step-' + s);
            if (item.status === 'reject') stepEl.className = 'step reject';
            else if (item.status === 'process') stepEl.className = 'step active';
            else stepEl.className = 'step done';

            document.getElementById('time-' + s).textContent = item.time || item.created_at || '—';
        });

        // Info produk
        const first = data[0];
        const timbangData = stationMap['timbang'];
        const lastItem = data[data.length - 1];
        document.getElementById('infoProduk').classList.add('show');
        document.getElementById('infKode').textContent   = first.kode_produk || '—';
        document.getElementById('infPart').textContent   = first.kode_part || '—';
        document.getElementById('infBerat').textContent  = timbangData ? (timbangData.berat ? timbangData.berat + ' kg' : '—') : '—';
        document.getElementById('infStatus').innerHTML   = lastItem.status === 'finish'
            ? '<span class="badge badge-running">✅ SELESAI</span>'
            : (lastItem.status === 'reject' ? '<span class="badge badge-error">❌ REJECT</span>' : '<span class="badge badge-warning">🔄 PROSES</span>');
        document.getElementById('infShift').textContent  = getShiftName(first.time);
    }

    // Tabel
    data.forEach(item => {
        const timeStr = item.time || (item.created_at ? item.created_at.substring(11, 16) : '—');
        let badgeClass = 'badge-success';
        if (item.status === 'reject') badgeClass = 'badge-error';
        if (item.status === 'process') badgeClass = 'badge-warning';

        const ket = item.berat
            ? `<b>${item.berat} kg</b> — ${item.keterangan || '—'}`
            : (item.keterangan || '—');

        log.innerHTML += `
            <tr>
                <td><i class='bx bx-time' style="color:var(--text-muted); margin-right:4px;"></i>${timeStr}</td>
                <td style="font-weight:700; color:var(--primary);">${item.kode_produk || '—'}</td>
                <td style="color:var(--text-muted);">${item.kode_part || '—'}</td>
                <td style="font-weight:600; text-transform:capitalize;">${item.station}</td>
                <td><span class="badge ${badgeClass}">${item.status.toUpperCase()}</span></td>
                <td style="font-size:13px;">${ket}</td>
                <td>${getShiftLabel(timeStr)}</td>
            </tr>`;
    });
}

function renderEmpty() {
    document.getElementById('log').innerHTML = `
        <tr><td colspan="7" style="text-align:center; color:var(--text-muted); padding:30px;">
            <i class='bx bx-error-circle' style="font-size:24px; color:#f59e0b; display:block; margin-bottom:8px;"></i>
            Gagal memuat data. Pastikan server berjalan.
        </td></tr>`;
}

// ===================================================
// INIT
// ===================================================
document.getElementById('filterDate').valueAsDate = new Date();
loadAllProduk(); // Load semua data hari ini saat pertama buka

// Auto refresh tracking jika ada kode produk yang dipilih
setInterval(() => {
    const kode = document.getElementById('kode').value.trim();
    if (kode) trackProduk();
    else {
        const date  = document.getElementById('filterDate').value;
        const shift = document.getElementById('filterShift').value;
        if (date === new Date().toISOString().slice(0, 10)) loadAllProduk();
    }
}, 10000);
</script>
@endsection