<?php
session_start();
if (!isset($_SESSION["logged_in"]) || $_SESSION["logged_in"] !== true) {
    header("Location: login.php");
    exit;
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Production / Raw Coffee</title>
<style>
*{box-sizing:border-box}
html,body{margin:0;height:100%;font-family:Arial,sans-serif;background:#f7f4f2;color:#382b26}
body{overflow:hidden}
.app{height:100vh;padding:8px;display:grid;grid-template-rows:auto auto minmax(0,1fr);gap:6px}
.toolbar,.filters{display:flex;align-items:center;gap:6px;flex-wrap:wrap}
.toolbar{justify-content:space-between}
.title{font-size:15px;font-weight:800;color:#4b342c}
.muted{font-size:9px;color:#8b7d77}
.controls{display:flex;gap:5px;align-items:center;flex-wrap:wrap}
select,button,input{height:30px;border:1px solid #d9cfca;border-radius:6px;background:#fff;padding:0 9px;font-size:11px;color:#4b342c}
button{cursor:pointer;font-weight:700}
.primary{background:#5d4037;color:#fff;border-color:#5d4037}
.danger{color:#9a2f28}
.exportwrap,.settings{position:relative}
.exportmenu,.menu{display:none;position:absolute;right:0;top:34px;background:#fff;border:1px solid #ddd2cd;border-radius:7px;padding:5px;min-width:190px;z-index:30;box-shadow:0 8px 22px rgba(0,0,0,.13)}
.exportmenu.open,.menu.open{display:block}
.exportmenu button,.menu button{display:block;width:100%;text-align:left;border:0;background:#fff}
.exportmenu button:hover,.menu button:hover{background:#f5f1ef}
.uploadbox{display:none;align-items:center;gap:5px}
.uploadbox.open{display:flex}
.msg{font-size:10px;padding:5px 8px;border-radius:5px;display:none}
.msg.ok{display:block;background:#eaf5ec;color:#276536}
.msg.err{display:block;background:#faecea;color:#8a3029}
.card{min-height:0;background:#fff;border:1px solid #e6ddd9;border-radius:8px;overflow:hidden;display:flex;flex-direction:column}
.tablewrap{min-height:0;overflow:auto;flex:1}
table{border-collapse:collapse;width:100%;min-width:1200px;font-size:9px}
th,td{padding:4px 5px;border-bottom:1px solid #eee7e4;white-space:nowrap;text-align:right}
th:first-child,td:first-child,.text{text-align:left}
thead th{position:sticky;top:0;background:#4b342c;color:#fff;z-index:3;font-size:8px}
.actions{display:none}
.editmode .actions{display:table-cell}
.rowbtn{height:23px;padding:0 5px;font-size:9px}
.report{display:none;padding:12px;overflow:auto;flex:1}
.report.show{display:block}
.report-grid{display:grid;grid-template-columns:repeat(6,1fr);gap:6px;margin-top:10px}
.metric{border:1px solid #e5dbd6;border-radius:7px;padding:8px;background:#faf8f7}
.metric span{font-size:8px;color:#8b7d77;text-transform:uppercase}
.metric strong{display:block;margin-top:3px;font-size:12px}
.summary-table{width:100%;min-width:780px;border-collapse:collapse;margin-top:12px;font-size:9.5px}
.summary-table th,.summary-table td{border:1px solid #333;padding:4px 6px;text-align:right}
.summary-table th{background:#4b342c;color:#fff;text-align:center}
.summary-table td:first-child{text-align:left;font-weight:700}
@media(max-width:900px){
  .app{height:auto;min-height:100vh;overflow:visible}
  body{overflow:auto}
  .card{min-height:65vh}
  .report-grid{grid-template-columns:repeat(3,1fr)}
}
@media(max-width:600px){
  .app{padding:5px}
  .title{font-size:13px}
  select,button,input{height:28px;font-size:10px}
  .controls>*{flex:1 1 auto}
  .uploadbox.open{width:100%;flex-wrap:wrap}
  .report-grid{grid-template-columns:repeat(2,1fr)}
}
@media print{
  body{overflow:visible;background:#fff}
  .toolbar,.filters,.msg{display:none!important}
  .card{border:0;box-shadow:none}
}
</style>
</head>
<body>
<div class="app" id="rcApp">
  <div class="toolbar">
    <div>
      <span class="title">Production / Raw Coffee</span>
      <span class="muted" id="rcStatusNote">Ready</span>
    </div>
    <div class="controls">
      <button type="button" id="rcBtnData" class="primary">Production Data</button>
      <button type="button" id="rcBtnSummary">Production Summary</button>
      <div class="exportwrap">
        <button type="button" id="rcBtnExport">Export ▾</button>
        <div class="exportmenu" id="rcExportMenu">
          <button type="button" id="rcExpCsv">Download CSV</button>
          <button type="button" id="rcExpPrint">Print / Save PDF</button>
        </div>
      </div>
      <div class="settings">
        <button type="button" id="rcBtnSettings">Settings ▾</button>
        <div class="menu" id="rcMenu">
          <button type="button" id="rcToggleUpload">Upload Excel / CSV</button>
          <button type="button" id="rcToggleEdit">Toggle Edit Mode</button>
          <button type="button" id="rcDeleteAll" class="danger">Delete All Records</button>
        </div>
      </div>
      <form class="uploadbox" id="rcUploadForm" enctype="multipart/form-data">
        <input type="file" name="raw_coffee_excel" id="rcFileInput" accept=".xlsx,.xlsm,.xltx,.csv" required>
        <button type="submit" class="primary">Upload</button>
      </form>
    </div>
  </div>

  <div class="filters">
    <select id="rcSeason"><option value="">All Seasons</option></select>
    <select id="rcCoffeeType"><option value="">All Coffee Types</option></select>
    <select id="rcMethod"><option value="">All Processing Methods</option></select>
    <select id="rcRegion"><option value="">All Regions</option></select>
    <button type="button" id="rcReset">Reset</button>
    <div class="msg" id="rcMsg"></div>
  </div>

  <div class="card">
    <div class="tablewrap" id="rcTableWrap">
      <table>
        <thead>
          <tr>
            <th>SN</th>
            <th>SUPPLIER NAME</th>
            <th>TOTAL WEIGHT</th>
            <th>RECEIVING GRADE</th>
            <th>PROCESSING METHOD</th>
            <th>WAREHOUSE</th>
            <th>SEASON</th>
            <th>COFFEE TYPE</th>
            <th>ZONE</th>
            <th>REGION</th>
            <th class="actions">Actions</th>
          </tr>
        </thead>
        <tbody id="rcTbody"></tbody>
      </table>
    </div>

    <div class="report" id="rcSummaryView">
      <h2 style="margin:0;font-size:14px">Raw Coffee Production Summary</h2>
      <div class="report-grid" id="rcMetrics"></div>
      <table class="summary-table">
        <thead>
          <tr>
            <th>RECEIVING GRADE</th>
            <th>PROCESSING METHOD</th>
            <th>COFFEE TYPE</th>
            <th>Records</th>
            <th>Suppliers</th>
            <th>TOTAL WEIGHT (Kg)</th>
          </tr>
        </thead>
        <tbody id="rcSumTbody"></tbody>
      </table>
    </div>
  </div>
</div>

<script>
const RC_API = 'index.php?module=raw_coffee';
let rcRows = [];
let rcEditMode = false;

const el = id => document.getElementById(id);
function showMsg(text, isErr = false) {
  const m = el('rcMsg');
  m.textContent = text;
  m.className = 'msg ' + (isErr ? 'err' : 'ok');
}
function clearMsg() {
  const m = el('rcMsg');
  m.className = 'msg';
  m.textContent = '';
}
function fmtNum(v, dec = 2) {
  if (v === null || v === undefined || v === '' || Number.isNaN(Number(v))) return '';
  return Number(v).toLocaleString(undefined, { minimumFractionDigits: dec, maximumFractionDigits: dec });
}
function esc(v) {
  return String(v ?? '').replace(/[&<>"']/g, c => ({'&':'&','<':'<','>':'>','"':'"',"'":'''}[c]));
}

async function rcApi(url, opts = {}) {
  const res = await fetch(url, opts);
  const json = await res.json();
  if (!res.ok || !json.success) {
    throw new Error(json.message || 'Request failed');
  }
  return json.data || {};
}

function fillSelect(selectEl, items, defaultLabel, keepValue = '') {
  const prev = keepValue || selectEl.value;
  selectEl.innerHTML = `<option value="">${defaultLabel}</option>` +
    (items || []).map(v => `<option value="${esc(v)}">${esc(v)}</option>`).join('');
  if ([...(items || [])].includes(prev)) selectEl.value = prev;
}

async function loadFilters(selectLatest = false) {
  const data = await rcApi(`${RC_API}&action=filters`);
  fillSelect(el('rcSeason'), data.seasons, 'All Seasons', selectLatest && data.latest?.season ? data.latest.season : '');
  fillSelect(el('rcCoffeeType'), data.coffee_types, 'All Coffee Types');
  fillSelect(el('rcMethod'), data.processing_methods, 'All Processing Methods');
  fillSelect(el('rcRegion'), data.regions, 'All Regions');
}

function renderTable() {
  const tb = el('rcTbody');
  if (!rcRows.length) {
    tb.innerHTML = '<tr><td colspan="11" class="text" style="padding:12px">No production records found.</td></tr>';
    return;
  }
  tb.innerHTML = rcRows.map(r => `
    <tr data-id="${r.id}">
      <td data-f="sn">${esc(r.sn ?? '')}</td>
      <td class="text" data-f="supplier_name">${esc(r.supplier_name)}</td>
      <td data-f="total_weight">${fmtNum(r.total_weight)}</td>
      <td class="text" data-f="receiving_grade">${esc(r.receiving_grade)}</td>
      <td class="text" data-f="processing_method">${esc(r.processing_method)}</td>
      <td class="text" data-f="warehouse">${esc(r.warehouse)}</td>
      <td class="text" data-f="season">${esc(r.season)}</td>
      <td class="text" data-f="coffee_type">${esc(r.coffee_type)}</td>
      <td class="text" data-f="zone">${esc(r.zone)}</td>
      <td class="text" data-f="region">${esc(r.region)}</td>
      <td class="actions">
        <button type="button" class="rowbtn" onclick="rcEditRow(${r.id}, this)">Edit</button>
        <button type="button" class="rowbtn danger" onclick="rcDeleteRow(${r.id})">Del</button>
      </td>
    </tr>
  `).join('');
}

window.rcEditRow = function(id, btn) {
  const tr = btn.closest('tr');
  const saving = btn.dataset.saving === '1';
  const editable = ['sn','supplier_name','total_weight','receiving_grade','processing_method','warehouse','season','coffee_type','zone','region'];
  if (!saving) {
    tr.querySelectorAll('td[data-f]').forEach(td => {
      const f = td.dataset.f;
      if (!editable.includes(f)) return;
      const rawVal = f === 'total_weight' ? td.textContent.replace(/,/g, '').trim() : td.textContent.trim();
      td.innerHTML = `<input value="${esc(rawVal)}" style="height:22px;width:95px;padding:0 4px;font-size:9px">`;
    });
    btn.textContent = 'Save';
    btn.dataset.saving = '1';
  } else {
    const payload = { id };
    tr.querySelectorAll('td[data-f]').forEach(td => {
      const f = td.dataset.f;
      const inp = td.querySelector('input');
      if (inp) payload[f] = inp.value.trim();
    });
    rcApi(`${RC_API}&action=update`, {
      method: 'POST',
      headers: {'Content-Type':'application/json'},
      body: JSON.stringify(payload)
    }).then(() => {
      showMsg('Row updated.');
      fetchRows();
    }).catch(e => showMsg(e.message, true));
  }
};

window.rcDeleteRow = function(id) {
  if (!confirm('Delete this production record?')) return;
  rcApi(`${RC_API}&action=delete`, {
    method: 'POST',
    headers: {'Content-Type':'application/json'},
    body: JSON.stringify({ id })
  }).then(() => {
    showMsg('Row deleted.');
    fetchRows();
  }).catch(e => showMsg(e.message, true));
};

function filterParams() {
  return new URLSearchParams({
    season: el('rcSeason').value,
    coffee_type: el('rcCoffeeType').value,
    processing_method: el('rcMethod').value,
    region: el('rcRegion').value
  });
}

async function fetchRows() {
  clearMsg();
  const data = await rcApi(`${RC_API}&action=fetch&${filterParams().toString()}`);
  rcRows = data.rows || [];
  el('rcStatusNote').textContent = `${rcRows.length} record(s) loaded`;
  renderTable();
  if (el('rcSummaryView').classList.contains('show')) await loadSummary();
}

async function loadSummary() {
  const data = await rcApi(`${RC_API}&action=summary&${filterParams().toString()}`);
  const s = data.summary || {};
  const t = s.totals || {};
  el('rcMetrics').innerHTML = `
    <div class="metric"><span>Records</span><strong>${Number(t.records || 0).toLocaleString()}</strong></div>
    <div class="metric"><span>Suppliers</span><strong>${Number(t.suppliers || 0).toLocaleString()}</strong></div>
    <div class="metric"><span>Total Weight (Kg)</span><strong>${fmtNum(t.total_weight)}</strong></div>
    <div class="metric"><span>Arabica (Kg)</span><strong>${fmtNum(t.arabica_weight)}</strong></div>
    <div class="metric"><span>Robusta (Kg)</span><strong>${fmtNum(t.robusta_weight)}</strong></div>
    <div class="metric"><span>H/Arabica (Kg)</span><strong>${fmtNum(t.harabica_weight)}</strong></div>
  `;
  el('rcSumTbody').innerHTML = (s.by_breakdown || []).map(row => `
    <tr>
      <td>${esc(row.receiving_grade)}</td>
      <td>${esc(row.processing_method)}</td>
      <td>${esc(row.coffee_type)}</td>
      <td>${Number(row.records || 0).toLocaleString()}</td>
      <td>${Number(row.suppliers || 0).toLocaleString()}</td>
      <td>${fmtNum(row.total_weight)}</td>
    </tr>
  `).join('');
}

function setView(mode) {
  const isSum = mode === 'summary';
  el('rcBtnData').classList.toggle('primary', !isSum);
  el('rcBtnSummary').classList.toggle('primary', isSum);
  el('rcTableWrap').style.display = isSum ? 'none' : 'block';
  el('rcSummaryView').classList.toggle('show', isSum);
  if (isSum) loadSummary().catch(e => showMsg(e.message, true));
}

el('rcBtnData').onclick = () => setView('data');
el('rcBtnSummary').onclick = () => setView('summary');
el('rcSeason').onchange = fetchRows;
el('rcCoffeeType').onchange = fetchRows;
el('rcMethod').onchange = fetchRows;
el('rcRegion').onchange = fetchRows;
el('rcReset').onclick = async () => {
  el('rcSeason').value = '';
  el('rcCoffeeType').value = '';
  el('rcMethod').value = '';
  el('rcRegion').value = '';
  await fetchRows();
};

el('rcBtnExport').onclick = e => { e.stopPropagation(); el('rcExportMenu').classList.toggle('open'); el('rcMenu').classList.remove('open'); };
el('rcBtnSettings').onclick = e => { e.stopPropagation(); el('rcMenu').classList.toggle('open'); el('rcExportMenu').classList.remove('open'); };
document.addEventListener('click', () => { el('rcExportMenu').classList.remove('open'); el('rcMenu').classList.remove('open'); });

el('rcExpPrint').onclick = () => window.print();
el('rcExpCsv').onclick = () => {
  if (!rcRows.length) return showMsg('No rows to export.', true);
  const cols = ['sn','supplier_name','total_weight','receiving_grade','processing_method','warehouse','season','coffee_type','zone','region'];
  const headers = ['SN','SUPPLIER NAME','TOTAL WEIGHT','RECEIVING GRADE','PROCESSING METHOD','WAREHOUSE','SEASON','COFFEE TYPE','ZONE','REGION'];
  const csv = [
    headers.join(','),
    ...rcRows.map(r => cols.map(c => `"${String(r[c] ?? '').replace(/"/g,'""')}"`).join(','))
  ].join('\n');
  const a = document.createElement('a');
  a.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8;' }));
  a.download = 'raw_coffee_production.csv';
  a.click();
};

el('rcToggleUpload').onclick = () => el('rcUploadForm').classList.toggle('open');
el('rcToggleEdit').onclick = () => {
  rcEditMode = !rcEditMode;
  el('rcApp').classList.toggle('editmode', rcEditMode);
  showMsg(rcEditMode ? 'Edit mode enabled.' : 'Edit mode disabled.');
};

el('rcDeleteAll').onclick = async () => {
  if (!confirm('Delete ALL Raw Coffee production records?')) return;
  try {
    await rcApi(`${RC_API}&action=delete_all`, { method: 'POST' });
    showMsg('All Raw Coffee records deleted.');
    await loadFilters(false);
    await fetchRows();
  } catch (e) { showMsg(e.message, true); }
};

async function submitUpload(confirmReplace = false) {
  const input = el('rcFileInput');
  if (!input.files.length) return showMsg('Choose an Excel or CSV file first.', true);
  const fd = new FormData();
  fd.append('raw_coffee_excel', input.files[0]);
  if (confirmReplace) fd.append('confirm_replace', '1');
  try {
    const res = await fetch(`${RC_API}&action=upload`, { method: 'POST', body: fd });
    const json = await res.json();
    if (!res.ok || !json.success) {
      throw new Error(json.message || 'Upload failed');
    }
    const d = json.data || {};
    if (d.requires_confirmation) {
      if (confirm(`${d.existing_count} matching record(s) already exist (${d.new_record_count} new). Replace existing records?`)) {
        await submitUpload(true);
      }
      return;
    }
    showMsg(json.message || 'Uploaded successfully.');
    input.value = '';
    el('rcUploadForm').classList.remove('open');
    await loadFilters(true);
    await fetchRows();
  } catch (e) {
    showMsg(e.message, true);
  }
}

el('rcUploadForm').onsubmit = e => { e.preventDefault(); submitUpload(false); };

(async function init() {
  try {
    await loadFilters(true);
    await fetchRows();
  } catch (e) {
    showMsg(e.message, true);
  }
})();
</script>
</body>
</html>