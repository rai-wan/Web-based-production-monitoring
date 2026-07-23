@extends('layouts.app')

@section('title', 'Downtime Mesin')

@section('styles')
<style>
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
.summary-row {
    display: flex;
    gap: 14px;
    margin-bottom: 20px;
    flex-wrap: wrap;
}
.summary-mini {
    flex: 1; min-width: 140px;
    background: white;
    border-radius: 12px;
    padding: 14px 16px;
    box-shadow: var(--card-shadow);
}
.summary-mini .sm-label { font-size: 11px; font-weight: 700; text-transform: uppercase; color: var(--text-muted); margin-bottom: 4px; }
.summary-mini .sm-val   { font-size: 22px; font-weight: 800; color: var(--text-main); }
</style>
@endsection

@section('content')

<!-- INPUT DOWNTIME (ADMIN) -->
<div class="panel">
    <h3><i class='bx bx-plus-circle' style="color:var(--primary); margin-right:8px;"></i> Tambah Downtime Manual</h3>
    <div class="filter-bar">
        <select id="mesinInput">
            <option value="insert">Station Insert</option>
            <option value="timbang">Station Timbang</option>
            <option value="packing">Station Packing</option>
        </select>
        <select id="jenisInput">
            <option value="Mesin Rusak">Mesin Rusak</option>
            <option value="Kekurangan Material">Kekurangan Material</option>
            <option value="Ganti Model">Set Up / Ganti Model</option>
            <option value="Istirahat / Sholat">Istirahat / Sholat</option>
            <option value="QC Check">QC Check</option>
            <option value="Listrik Mati">Listrik / Utilitas</option>
            <option value="Lainnya">Lainnya</option>
        </select>
        <input type="number" id="durasiInput" placeholder="Durasi (menit)" min="1" max="480">
        <input type="text" id="komentarInput" placeholder="Keterangan (opsional)">
        <button class="btn btn-primary" onclick="tambah()" id="btnSubmit">
            <i class='bx bx-plus-circle'></i> Tambah
        </button>
    </div>
    <div id="alertMsg" style="display:none; padding:10px 14px; border-radius:10px; font-size:13px; font-weight:600; margin-top:8px;"></div>
</div>

<!-- FILTER + SUMMARY -->
<div class="panel">
    <h3><i class='bx bx-filter-alt' style="color:var(--primary); margin-right:8px;"></i> Filter Data Downtime</h3>
    <div class="filter-bar">
        <input type="date" id="filterDate">
        <select id="filterShift">
            <option value="">Semua Shift</option>
            <option value="pagi">Shift Pagi (06-14)</option>
            <option value="siang">Shift Siang (15-22)</option>
            <option value="malam">Shift Malam (23-05)</option>
        </select>
        <select id="filterStation">
            <option value="">Semua Station</option>
            <option value="insert">Insert</option>
            <option value="timbang">Timbang</option>
            <option value="packing">Packing</option>
        </select>
        <button class="btn btn-primary" onclick="loadDowntime()">
            <i class='bx bx-search'></i> Filter
        </button>
        <button class="btn btn-secondary" onclick="resetFilter()">
            Hari Ini
        </button>
    </div>

    <!-- SUMMARY -->
    <div class="summary-row">
        <div class="summary-mini">
            <div class="sm-label">Total Downtime</div>
            <div class="sm-val" id="sumTotal">— mnt</div>
        </div>
        <div class="summary-mini">
            <div class="sm-label">Paling Lama</div>
            <div class="sm-val" id="sumMax">—</div>
        </div>
        <div class="summary-mini">
            <div class="sm-label">Kejadian</div>
            <div class="sm-val" id="sumCount">—</div>
        </div>
        <div class="summary-mini">
            <div class="sm-label">Alasan Terbanyak</div>
            <div class="sm-val" id="sumAlasan" style="font-size:14px;">—</div>
        </div>
    </div>
</div>

<!-- TABLE -->
<div class="panel">
    <h3>Data Downtime</h3>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Station</th>
                    <th>Alasan</th>
                    <th>Durasi</th>
                    <th>Shift</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody id="dataBody">
                <tr><td colspan="6" style="text-align:center;"><i class='bx bx-loader-alt bx-spin'></i> Memuat data...</td></tr>
            </tbody>
        </table>
    </div>
</div>

@endsection

@section('scripts')
<script>
function getShiftLabel(jamStr) {
    if (!jamStr) return '—';
    const h = parseInt(jamStr.split(':')[0]);
    if (h >= 6 && h < 15)  return '<span class="badge badge-running">Pagi</span>';
    if (h >= 15 && h < 23) return '<span class="badge badge-warning">Siang</span>';
    return '<span class="badge" style="background:#1e293b;color:white;">Malam</span>';
}

function getShiftFromHour(h) {
    if (h >= 6 && h < 15)  return 'pagi';
    if (h >= 15 && h < 23) return 'siang';
    return 'malam';
}

// ===================================================
// LOAD DOWNTIME
// ===================================================
function loadDowntime() {
    const date    = document.getElementById('filterDate').value;
    const shift   = document.getElementById('filterShift').value;
    const station = document.getElementById('filterStation').value;

    let url = '/api/downtime/data';
    const params = [];
    if (date)    params.push('date='    + encodeURIComponent(date));
    if (shift)   params.push('shift='   + encodeURIComponent(shift));
    if (station) params.push('station=' + encodeURIComponent(station));
    if (params.length) url += '?' + params.join('&');

    fetch(url)
        .then(res => {
            if (!res.ok) throw new Error("HTTP error " + res.status);
            return res.json();
        })
        .then(data => {
            if (!Array.isArray(data)) {
                console.warn("Data received is not an array:", data);
                data = [];
            }
            updateSummary(data);

            let html = '';
            if (data.length === 0) {
                html = `<tr><td colspan="6" style="text-align:center; padding:30px; color:var(--text-muted);">
                    <i class='bx bx-check-circle' style="font-size:24px; color:#22c55e; display:block; margin-bottom:8px;"></i>
                    Tidak ada downtime untuk periode ini
                </td></tr>`;
            } else {
                data.forEach(item => {
                    const jamStr = item.time || item.jam || '—';
                    let badgeClass = 'badge-error';
                    if (item.alasan === 'Istirahat / Sholat' || item.alasan === 'QC Check') badgeClass = 'badge-running';
                    else if (item.alasan === 'Ganti Model' || item.alasan === 'Kekurangan Material') badgeClass = 'badge-warning';

                    html += `
                        <tr>
                            <td><i class='bx bx-time-five' style="color:var(--text-muted); margin-right:4px;"></i>${jamStr}</td>
                            <td style="font-weight:700; text-transform:capitalize;">${item.station || '—'}</td>
                            <td><span class="badge ${badgeClass}">${item.alasan || '—'}</span></td>
                            <td><span style="font-weight:800; color:#ef4444;">${item.durasi || 0}</span> <span style="color:var(--text-muted);">mnt</span></td>
                            <td>${getShiftLabel(jamStr)}</td>
                            <td style="font-size:13px; color:var(--text-muted);">${item.komentar || '—'}</td>
                        </tr>`;
                });
            }
            document.getElementById('dataBody').innerHTML = html;
        })
        .catch(err => {
            console.error("Downtime load error:", err);
            document.getElementById('dataBody').innerHTML = `<tr><td colspan="6" style="text-align:center; color:#ef4444;">Gagal memuat data</td></tr>`;
        });
}

// ===================================================
// UPDATE SUMMARY
// ===================================================
function updateSummary(data) {
    if (data.length === 0) {
        document.getElementById('sumTotal').textContent  = '0 mnt';
        document.getElementById('sumMax').textContent    = '—';
        document.getElementById('sumCount').textContent  = '0 kejadian';
        document.getElementById('sumAlasan').textContent = '—';
        return;
    }

    const total = data.reduce((s, d) => s + (parseInt(d.durasi) || 0), 0);
    const max   = Math.max(...data.map(d => parseInt(d.durasi) || 0));
    const alasanCount = {};
    data.forEach(d => { alasanCount[d.alasan] = (alasanCount[d.alasan] || 0) + 1; });
    const topAlasan = Object.entries(alasanCount).sort((a, b) => b[1] - a[1])[0]?.[0] || '—';

    document.getElementById('sumTotal').textContent  = total + ' mnt';
    document.getElementById('sumMax').textContent    = max + ' mnt';
    document.getElementById('sumCount').textContent  = data.length + ' kejadian';
    document.getElementById('sumAlasan').textContent = topAlasan;
}

// ===================================================
// TAMBAH DOWNTIME MANUAL
// ===================================================
function tambah() {
    const mesin   = document.getElementById('mesinInput').value;
    const jenis   = document.getElementById('jenisInput').value;
    const durasi  = document.getElementById('durasiInput').value;
    const komentar= document.getElementById('komentarInput').value;

    if (!durasi) {
        showAlert('Mohon isi durasi downtime!', 'error');
        return;
    }

    const btn = document.getElementById('btnSubmit');
    btn.disabled = true;
    btn.innerHTML = "<i class='bx bx-loader-alt bx-spin'></i> Menyimpan";

    fetch('/api/downtime', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({
            station: mesin,
            jam: new Date().getHours(),
            alasan: jenis,
            durasi: durasi,
            komentar: komentar || '-',
            tanggal: new Date().toISOString().slice(0, 10)
        })
    })
    .then(r => r.json())
    .then(data => {
        document.getElementById('durasiInput').value  = '';
        document.getElementById('komentarInput').value = '';
        showAlert('✅ Downtime berhasil disimpan!', 'success');
        loadDowntime();
        btn.disabled = false;
        btn.innerHTML = "<i class='bx bx-plus-circle'></i> Tambah";
    })
    .catch(err => {
        showAlert('❌ Gagal menyimpan. Coba lagi.', 'error');
        btn.disabled = false;
        btn.innerHTML = "<i class='bx bx-plus-circle'></i> Tambah";
    });
}

function showAlert(msg, type) {
    const el = document.getElementById('alertMsg');
    el.style.display = 'block';
    el.style.background = type === 'success' ? '#dcfce7' : '#fee2e2';
    el.style.color = type === 'success' ? '#15803d' : '#b91c1c';
    el.textContent = msg;
    setTimeout(() => { el.style.display = 'none'; }, 3000);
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
    document.getElementById('filterStation').value = '';
    loadDowntime();
}

// INIT
document.getElementById('filterDate').value = getTodayLocalString();
loadDowntime();
setInterval(loadDowntime, 15000);
</script>
@endsection