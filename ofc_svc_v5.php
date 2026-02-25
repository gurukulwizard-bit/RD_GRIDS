<?php
/**
 * ofc_svc_v4.php  –  OFC Optical Fiber Service Management
 * Five tabs: Add | Edit | Remove | View Services | Quick View Cables
 */

include('db_connect.php');

if (!isset($pdo)) {
    try {
        $host   = defined('DB_HOST') ? DB_HOST : 'localhost';
        $dbname = defined('DB_NAME') ? DB_NAME : 'grids_test';
        $user   = defined('DB_USER') ? DB_USER : 'GisDev';
        $pass   = defined('DB_PASS') ? DB_PASS : 'P@ssw0rd';
        $pdo = new PDO(
            "mysql:host={$host};dbname={$dbname};charset=utf8mb4",
            $user, $pass,
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]
        );
    } catch (PDOException $e) {
        die('<p style="color:red;padding:20px">DB Error: '.htmlspecialchars($e->getMessage()).'</p>');
    }
}

$zones = $pdo->query(
    "SELECT zone_id, zone_name FROM zone_master WHERE zone_status='ACTIVE' ORDER BY zone_name"
)->fetchAll();

$stations = $pdo->query(
    "SELECT station_id, station_name FROM ofc_station WHERE station_status='ACTIVE' ORDER BY station_name"
)->fetchAll();

function zoneOptions($zones) {
    $html = "<option value=''>-- Select Zone --</option>";
    foreach ($zones as $z)
        $html .= "<option value='".htmlspecialchars($z['zone_id'])."'>".htmlspecialchars($z['zone_name'])."</option>";
    return $html;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>OFC Service Management - Dual Fiber</title>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<style>
/* ── Reset ─────────────────────────────────────────────── */
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Segoe UI',Arial,sans-serif;background:linear-gradient(135deg,#0f2027,#203a43,#2c5364);min-height:100vh;color:#1e293b}

/* ── Header ────────────────────────────────────────────── */
.top-header{background:linear-gradient(90deg,#1a1a2e,#16213e,#0f3460);padding:0 30px;display:flex;align-items:center;gap:18px;box-shadow:0 4px 24px rgba(0,0,0,.5);border-bottom:3px solid #e94560}
.top-header .logo{font-size:2.4rem;padding:14px 0;color:#e94560}
.top-header h1{color:#fff;font-size:1.45rem;font-weight:700}
.top-header h1 span{color:#64b5f6;display:block;font-size:.75rem;font-weight:400;letter-spacing:2px;text-transform:uppercase;margin-bottom:2px}

/* ── Tabs ──────────────────────────────────────────────── */
.nav-tabs{display:flex;background:linear-gradient(90deg,#0d1b2a,#1b263b);padding:0 30px;gap:4px;border-bottom:3px solid #e94560;overflow-x:auto}
.nav-tabs button{padding:14px 26px;border:none;background:transparent;color:#94a3b8;font-size:.92rem;font-weight:600;cursor:pointer;border-bottom:3px solid transparent;margin-bottom:-3px;transition:all .2s;white-space:nowrap;display:flex;align-items:center;gap:8px}
.nav-tabs button:hover{color:#fff;background:rgba(255,255,255,.06)}
.nav-tabs button.active{color:#fff;border-bottom-color:#e94560;background:rgba(233,69,96,.1)}
.tab-icon{font-size:1.1rem}

/* ── Content ───────────────────────────────────────────── */
.content-area{padding:28px 30px 60px;max-width:1300px;margin:0 auto}
.tab-panel{display:none}
.tab-panel.active{display:block}

/* ── Card ──────────────────────────────────────────────── */
.card{background:#fff;border-radius:14px;padding:28px 32px;box-shadow:0 8px 32px rgba(0,0,0,.22);margin-bottom:24px}
.card-header{display:flex;align-items:center;gap:14px;margin-bottom:22px;padding-bottom:14px;border-bottom:2px solid #f1f5f9}
.ch-icon{width:44px;height:44px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:1.3rem;flex-shrink:0}
.ch-icon.add   {background:linear-gradient(135deg,#22c55e,#16a34a);color:#fff}
.ch-icon.edit  {background:linear-gradient(135deg,#3b82f6,#1d4ed8);color:#fff}
.ch-icon.remove{background:linear-gradient(135deg,#ef4444,#b91c1c);color:#fff}
.ch-icon.view  {background:linear-gradient(135deg,#8b5cf6,#6d28d9);color:#fff}
.ch-icon.quick {background:linear-gradient(135deg,#f59e0b,#d97706);color:#fff}
.card-header h2{font-size:1.18rem;font-weight:700;color:#1e293b}
.card-header p {font-size:.82rem;color:#64748b;margin-top:3px}

/* ── Selector grid ─────────────────────────────────────── */
.selector-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(195px,1fr));gap:16px;margin-bottom:20px}
.form-group label{display:block;font-size:.75rem;font-weight:700;color:#475569;letter-spacing:.7px;text-transform:uppercase;margin-bottom:6px}
.form-group select,.form-group input[type=text]{width:100%;padding:9px 12px;border:2px solid #e2e8f0;border-radius:8px;font-size:.9rem;color:#1e293b;background:#f8fafc;transition:border-color .2s,box-shadow .2s;appearance:none}
.form-group select{background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath d='M6 8L1 3h10z' fill='%2364748b'/%3E%3C/svg%3E");background-repeat:no-repeat;background-position:right 12px center}
.form-group select:focus,.form-group input[type=text]:focus{outline:none;border-color:#3b82f6;box-shadow:0 0 0 3px rgba(59,130,246,.15);background:#fff}

/* ── Search (Quick View) ─────────────────────────────── */
.search-container{background:#f8fafc;border:2px solid #e2e8f0;border-radius:10px;padding:14px 18px;margin:18px 0;display:flex;align-items:center;gap:12px}
.search-input{flex:1;padding:10px 16px;border:2px solid #cbd5e1;border-radius:8px;font-size:.92rem;color:#1e293b;background:#fff;transition:all .2s}
.search-input:focus{outline:none;border-color:#f59e0b;box-shadow:0 0 0 3px rgba(245,158,11,.15)}
.search-hint{font-size:.82rem;color:#64748b;font-weight:600;min-width:120px;text-align:right}
.searchable-row.hidden{display:none!important}

/* ── Fibre section title ────────────────────────────────── */
.sec-title{font-size:.78rem;font-weight:700;color:#475569;letter-spacing:.7px;text-transform:uppercase;margin:20px 0 10px;display:flex;align-items:center;gap:8px}
.sec-title::after{content:'';flex:1;height:1px;background:#e2e8f0}

/* ── Fibre table ───────────────────────────────────────── */
.fiber-table{width:100%;border-collapse:separate;border-spacing:0;font-size:.86rem;border-radius:10px;overflow:hidden;box-shadow:0 2px 12px rgba(0,0,0,.08)}
.fiber-table thead tr{background:linear-gradient(90deg,#1e3a5f,#0f3460)}
.fiber-table thead th{color:#fff;padding:10px 13px;font-weight:600;font-size:.76rem;letter-spacing:.5px;text-align:left;white-space:nowrap}
.fiber-table tbody tr{transition:background .12s}
.fiber-table tbody tr:nth-child(even){background:#f8fafc}
.fiber-table tbody tr:hover{background:#e0f2fe}
.fiber-table tbody td{padding:9px 13px;border-bottom:1px solid #e8edf3;vertical-align:middle}
.fiber-table input[type=radio],.fiber-table input[type=checkbox]{width:17px;height:17px;cursor:pointer;accent-color:#3b82f6}
.row-service{background:#f0fdf4!important}.row-service:hover{background:#dcfce7!important}
.row-spare  {background:#fefce8!important}.row-spare:hover  {background:#fef9c3!important}

/* ── Checkbox cell ──────────────────────────────────────── */
.chk-cell{text-align:center}
.fiber-checkbox{transform:scale(1.2)}
.fiber-checkbox:disabled{opacity:0.4;cursor:not-allowed}

/* ── Inline ferule inputs ───────────────────────────────── */
.ferule-cell{padding:6px 8px!important}
.ferule-input{width:100%;padding:6px 10px;border:2px solid #e2e8f0;border-radius:6px;font-size:.84rem;color:#1e293b;background:#fff;transition:all .2s;font-family:inherit}
.ferule-input:focus{outline:none;border-color:#10b981;box-shadow:0 0 0 3px rgba(16,185,129,.15)}
.ferule-input:disabled{background:#f1f5f9;color:#94a3b8;cursor:not-allowed;border-color:#e2e8f0}
.ferule-input.filled{background:#f0fdf4;border-color:#86efac;font-weight:600}
.req-star{color:#ef4444;font-size:.9rem}

/* ── Fiber hint ─────────────────────────────────────────── */
.fiber-hint{background:#eff6ff;border-left:4px solid #3b82f6;padding:12px 16px;margin:14px 0;border-radius:8px;font-size:.88rem;color:#1e40af;display:flex;align-items:center;gap:10px}
.hint-icon{font-size:1.2rem}

/* ── Colour badge ──────────────────────────────────────── */
.colour-badge{display:inline-block;padding:3px 10px;border-radius:20px;font-size:.76rem;font-weight:600;background:#e2e8f0;color:#334155}

/* ── Impl-type radios ──────────────────────────────────── */
.impl-group{display:flex;gap:18px;align-items:center;margin-top:8px}
.impl-radio{display:flex;align-items:center;gap:6px;cursor:pointer;font-weight:600;color:#475569;font-size:.9rem}
.impl-radio input[type=radio]{accent-color:#e94560;width:15px;height:15px}

/* ── Buttons ───────────────────────────────────────────── */
.btn{display:inline-flex;align-items:center;gap:8px;padding:10px 24px;border:none;border-radius:8px;font-size:.9rem;font-weight:700;cursor:pointer;transition:all .2s;letter-spacing:.3px}
.btn:active{transform:scale(.97)}
.btn-success{background:linear-gradient(135deg,#22c55e,#16a34a);color:#fff;box-shadow:0 4px 14px rgba(34,197,94,.35)}
.btn-success:hover{background:linear-gradient(135deg,#16a34a,#15803d)}
.btn-primary{background:linear-gradient(135deg,#3b82f6,#1d4ed8);color:#fff;box-shadow:0 4px 14px rgba(59,130,246,.35)}
.btn-primary:hover{background:linear-gradient(135deg,#2563eb,#1e40af)}
.btn-danger{background:linear-gradient(135deg,#ef4444,#b91c1c);color:#fff;box-shadow:0 4px 14px rgba(239,68,68,.35)}
.btn-danger:hover{background:linear-gradient(135deg,#dc2626,#991b1b)}
.btn-secondary{background:#e2e8f0;color:#475569}
.btn-secondary:hover{background:#cbd5e1}

/* ── Alerts ────────────────────────────────────────────── */
.alert{padding:13px 17px;border-radius:10px;font-size:.89rem;font-weight:500;margin:14px 0;display:flex;align-items:flex-start;gap:10px;border-left:5px solid;animation:slideIn .3s ease}
@keyframes slideIn{from{opacity:0;transform:translateY(-6px)}to{opacity:1;transform:translateY(0)}}
.alert-success{background:#f0fdf4;border-color:#22c55e;color:#15803d}
.alert-error  {background:#fef2f2;border-color:#ef4444;color:#991b1b}
.alert-info   {background:#eff6ff;border-color:#3b82f6;color:#1d4ed8}

/* ── Spinner ───────────────────────────────────────────── */
.spinner{display:inline-block;width:16px;height:16px;border:3px solid rgba(59,130,246,.3);border-top-color:#3b82f6;border-radius:50%;animation:spin .7s linear infinite;vertical-align:middle}
@keyframes spin{to{transform:rotate(360deg)}}

/* ── View summary badges ────────────────────────────────── */
.view-summary{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:14px}
.badge{padding:5px 14px;border-radius:20px;font-size:.78rem;font-weight:700}
.badge-info   {background:#dbeafe;color:#1d4ed8}
.badge-success{background:#dcfce7;color:#15803d}
.badge-spare  {background:#fef9c3;color:#854d0e}

/* ── No data ────────────────────────────────────────────── */
.no-data{background:#fff7ed;border:2px dashed #fb923c;color:#9a3412;padding:16px 20px;border-radius:10px;font-weight:600;text-align:center;margin:12px 0}

/* ── Divider ────────────────────────────────────────────── */
hr.divider{border:none;border-top:2px solid #f1f5f9;margin:22px 0}

/* ── Edit panel ─────────────────────────────────────────── */
.edit-panel{background:#f8fafc;border:2px solid #e2e8f0;border-radius:12px;padding:18px;margin-top:16px}
.edit-panel h4{font-size:.8rem;font-weight:700;color:#475569;text-transform:uppercase;letter-spacing:.5px;margin-bottom:14px}

/* ── Legend ─────────────────────────────────────────────── */
.legend{display:flex;align-items:center;gap:20px;flex-wrap:wrap;font-size:.8rem;color:#64748b;margin-top:14px}
.legend-dot{width:14px;height:14px;border-radius:3px;display:inline-block;flex-shrink:0}

@media(max-width:768px){
  .content-area{padding:16px}
  .card{padding:18px 14px}
  .selector-grid{grid-template-columns:1fr 1fr}
  .nav-tabs button{padding:11px 14px;font-size:.82rem}
}
@media(max-width:480px){
  .selector-grid{grid-template-columns:1fr}
}
</style>
</head>
<body>

<!-- HEADER -->
<header class="top-header">
  <div class="logo">📡</div>
  <div>
    <h1><span style="color:yellow;">Grids OFC Service Module  </span>Optical Fiber Service Management (Dual-Fiber RX/TX)</h1>
  </div>
</header>

<!-- TAB NAV -->
<nav class="nav-tabs">
  <button class="active" onclick="showTab('addTab',this)"><span class="tab-icon">➕</span>Add Service</button>
  <button onclick="showTab('editTab',this)"><span class="tab-icon">✏️</span>Edit Service</button>
  <button onclick="showTab('removeTab',this)"><span class="tab-icon">🗑️</span>Remove Service</button>
  <button onclick="showTab('viewTab',this)"><span class="tab-icon">👁️</span>View Services</button>
  <button onclick="showTab('quickTab',this)"><span class="tab-icon">🔍</span>Quick View</button>
</nav>

<div class="content-area">

<!-- ══════════════════════════════════════════════════════
     TAB 1 – ADD SERVICE (DUAL FIBER WITH CHECKBOXES)
══════════════════════════════════════════════════════════ -->
<div id="addTab" class="tab-panel active">
  <div class="card">
    <div class="card-header">
      <div class="ch-icon add">➕</div>
      <div>
        <h2>Add New Service (RX/TX Dual-Fiber)</h2>
        <p>Select Zone → Station → FMS → Cable, then pick <strong>exactly 2 SPARE fibres</strong> and fill ferule details.</p>
      </div>
    </div>
    <form id="svcForm">
      <div class="selector-grid">
        <div class="form-group">
          <label>Zone</label>
          <select id="a_zone" name="zone_id">
            <?= zoneOptions($zones) ?>
          </select>
        </div>
        <div class="form-group">
          <label>Station</label>
          <select id="a_station" name="station_id"><option value="">-- Select Station --</option></select>
        </div>
        <div class="form-group">
          <label>FMS</label>
          <select id="a_fms" name="fms_id"><option value="">-- Select FMS --</option></select>
        </div>
        <div class="form-group">
          <label>Cable</label>
          <select id="a_cable" name="cable_detail_id"><option value="">-- Select Cable --</option></select>
        </div>
      </div>

      <div class="sec-title">🔌 Available SPARE Fibres (Select 2 for RX/TX)</div>
      <div id="a_fibers"><p style="color:#94a3b8;font-style:italic;font-size:.88rem">Select Zone → Station → FMS → Cable to load fibres.</p></div>

      <hr class="divider">

      <div class="selector-grid" style="grid-template-columns:2fr 1fr">
        <div class="form-group">
          <label>Service Description</label>
          <input type="text" name="service_desc" id="a_desc" placeholder="Enter service description…">
        </div>
        <div class="form-group">
          <label>Implementation Type</label>
          <div class="impl-group">
            <label class="impl-radio"><input type="radio" name="service_impl_type" value="IT" checked> IT</label>
            <label class="impl-radio"><input type="radio" name="service_impl_type" value="OT"> OT</label>
          </div>
        </div>
      </div>
      <div id="a_msg"></div>
      <button type="button" id="a_saveBtn" class="btn btn-success">💾 Save Service (Both Fibres)</button>
    </form>
  </div>
</div>

<!-- ══════════════════════════════════════════════════════
     TAB 2 – EDIT SERVICE
══════════════════════════════════════════════════════════ -->
<div id="editTab" class="tab-panel">
  <div class="card">
    <div class="card-header">
      <div class="ch-icon edit">✏️</div>
      <div><h2>Edit Existing Service</h2><p>Select location → pick a service → update description / impl type / fibre.</p></div>
    </div>

    <div class="selector-grid">
      <div class="form-group"><label>Zone</label>
        <select id="e_zone"><option value="">-- Select Zone --</option><?= zoneOptions($zones) ?></select></div>
      <div class="form-group"><label>Station</label>
        <select id="e_station"><option value="">-- Select Station --</option></select></div>
      <div class="form-group"><label>FMS</label>
        <select id="e_fms"><option value="">-- Select FMS --</option></select></div>
      <div class="form-group"><label>Cable</label>
        <select id="e_cable"><option value="">-- Select Cable --</option></select></div>
    </div>

    <div class="sec-title">🔎 Step 1 — Select a Service to Edit</div>
    <div id="e_svcList"><p style="color:#94a3b8;font-style:italic;font-size:.88rem">Select location to load services.</p></div>

    <div id="e_form" style="display:none">
      <hr class="divider">
      <input type="hidden" id="e_old_id">

      <div class="selector-grid" style="grid-template-columns:2fr 1fr">
        <div class="form-group">
          <label>Service Description</label>
          <input type="text" id="e_desc" placeholder="Update description…">
        </div>
        <div class="form-group">
          <label>Implementation Type</label>
          <div class="impl-group">
            <label class="impl-radio"><input type="radio" name="e_impl_type" value="IT" checked> IT</label>
            <label class="impl-radio"><input type="radio" name="e_impl_type" value="OT"> OT</label>
          </div>
        </div>
      </div>

      <div class="edit-panel">
        <h4>🔄 Step 2 (Optional) — Re-assign to a Different SPARE Fibre</h4>
        <p style="color:#64748b;font-size:.83rem;margin-bottom:10px">Leave unselected to keep the current fibre connection.</p>
        <div id="e_spareList"><p style="color:#94a3b8;font-style:italic;font-size:.88rem">Loading spare fibres…</p></div>
      </div>

      <div id="e_msg"></div>
      <div style="display:flex;gap:12px;margin-top:16px;flex-wrap:wrap">
        <button type="button" id="e_updateBtn" class="btn btn-primary">💾 Update Service</button>
        <button type="button" onclick="e_reset()" class="btn btn-secondary">↩ Cancel</button>
      </div>
    </div>
  </div>
</div>

<!-- ══════════════════════════════════════════════════════
     TAB 3 – REMOVE SERVICE
══════════════════════════════════════════════════════════ -->
<div id="removeTab" class="tab-panel">
  <div class="card">
    <div class="card-header">
      <div class="ch-icon remove">🗑️</div>
      <div><h2>Remove Service</h2><p>Releases the fibre back to the SPARE pool and clears service data.</p></div>
    </div>

    <div class="selector-grid">
      <div class="form-group"><label>Zone</label>
        <select id="r_zone"><option value="">-- Select Zone --</option><?= zoneOptions($zones) ?></select></div>
      <div class="form-group"><label>Station</label>
        <select id="r_station"><option value="">-- Select Station --</option></select></div>
      <div class="form-group"><label>FMS</label>
        <select id="r_fms"><option value="">-- Select FMS --</option></select></div>
      <div class="form-group"><label>Cable</label>
        <select id="r_cable"><option value="">-- Select Cable --</option></select></div>
    </div>

    <div class="sec-title">🔍 Select Service to Remove</div>
    <div id="r_svcList"><p style="color:#94a3b8;font-style:italic;font-size:.88rem">Select location to load services.</p></div>

    <div id="r_confirm" style="display:none;margin-top:16px">
      <div class="alert alert-info"><span>⚠️</span><span id="r_confirmMsg">Selected service will be released to SPARE pool.</span></div>
      <div id="r_msg"></div>
      <div style="display:flex;gap:12px;flex-wrap:wrap">
        <button type="button" id="r_removeBtn" class="btn btn-danger">🗑️ Confirm Remove</button>
        <button type="button" onclick="r_reset()" class="btn btn-secondary">↩ Cancel</button>
      </div>
    </div>
  </div>
</div>

<!-- ══════════════════════════════════════════════════════
     TAB 4 – VIEW SERVICES
══════════════════════════════════════════════════════════ -->
<div id="viewTab" class="tab-panel">
  <div class="card">
    <div class="card-header">
      <div class="ch-icon view">👁️</div>
      <div><h2>View All Fibre Records</h2><p>Read-only view — all fibres (SPARE &amp; IN-SERVICE) for the selected cable.</p></div>
    </div>

    <div class="selector-grid">
      <div class="form-group"><label>Zone</label>
        <select id="v_zone"><option value="">-- Select Zone --</option><?= zoneOptions($zones) ?></select></div>
      <div class="form-group"><label>Station</label>
        <select id="v_station"><option value="">-- Select Station --</option></select></div>
      <div class="form-group"><label>FMS</label>
        <select id="v_fms"><option value="">-- Select FMS --</option></select></div>
      <div class="form-group"><label>Cable</label>
        <select id="v_cable"><option value="">-- Select Cable --</option></select></div>
    </div>

    <div class="sec-title">📋 Fibre Details</div>
    <div id="v_fibers"><p style="color:#94a3b8;font-style:italic;font-size:.88rem">Select Zone → Station → FMS → Cable to load records.</p></div>

    <div class="legend">
      <span><span class="legend-dot" style="background:#f0fdf4;border:2px solid #22c55e"></span> IN-SERVICE fibre</span>
      <span><span class="legend-dot" style="background:#fefce8;border:2px solid #eab308"></span> SPARE fibre</span>
    </div>
  </div>
</div>


<!-- ══════════════════════════════════════════════════════
     TAB 5 – QUICK VIEW CABLES
══════════════════════════════════════════════════════════ -->
<div id="quickTab" class="tab-panel">
  <div class="card">
    <div class="card-header">
      <div class="ch-icon quick">🔍</div>
      <div>
        <h2>Quick View Cables</h2>
        <p>Select Station → Cable to instantly view all fibres with global search.</p>
      </div>
    </div>

    <div class="selector-grid" style="grid-template-columns:1fr 1fr">
      <div class="form-group">
        <label>Station</label>
        <select id="q_station">
          <option value="">-- Select Station --</option>
          <?php foreach ($stations as $s): ?>
          <option value="<?= htmlspecialchars($s['station_id']) ?>"><?= htmlspecialchars($s['station_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Cable</label>
        <select id="q_cable"><option value="">-- Select Cable --</option></select>
      </div>
    </div>

    <div class="sec-title">📋 Fibre Records (All Services)</div>
    <div id="q_fibers"><p style="color:#94a3b8;font-style:italic;font-size:.88rem">Select Station → Cable to load records with search capability.</p></div>

    <div class="legend">
      <span><span class="legend-dot" style="background:#f0fdf4;border:2px solid #22c55e"></span> IN-SERVICE fibre</span>
      <span><span class="legend-dot" style="background:#fefce8;border:2px solid #eab308"></span> SPARE fibre</span>
    </div>
  </div>
</div>

</div><!-- /.content-area -->

<!-- ══════════════════════════════════════════════════════
     JAVASCRIPT
══════════════════════════════════════════════════════════ -->
<script>
const AJAX = 'ajax_handlers_v5.php';

/* ── Tab switch ───────────────────────────────────────── */
function showTab(id, btn) {
  document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
  document.querySelectorAll('.nav-tabs button').forEach(b => b.classList.remove('active'));
  document.getElementById(id).classList.add('active');
  if (btn) btn.classList.add('active');
}

/* ── Shared helpers ───────────────────────────────────── */
function msg(selector, type, html) {
  const icon = {success:'✅',error:'❌',info:'ℹ️'}[type] || 'ℹ️';
  $(selector).html(`<div class="alert alert-${type}"><span>${icon}</span><span>${html}</span></div>`);
}

function loading(selector) {
  $(selector).html('<div style="padding:10px;color:#64748b"><span class="spinner"></span> Loading…</div>');
}

function loadStations(zoneSelId, stationSelId, fmsSelId, cableSelId, fibresId) {
  const zone_id = $(zoneSelId).val();
  $(stationSelId).html('<option value="">-- Select Station --</option>');
  $(fmsSelId).html('<option value="">-- Select FMS --</option>');
  $(cableSelId).html('<option value="">-- Select Cable --</option>');
  if (fibresId) $(fibresId).html('');
  if (!zone_id) return;
  $(stationSelId).html('<option value="">Loading…</option>');
  $.post(AJAX, {action:'getStations', zone_id}, html => $(stationSelId).html(html));
}

function loadFMS(stationSelId, fmsSelId, cableSelId, fibresId) {
  const station_id = $(stationSelId).val();
  $(fmsSelId).html('<option value="">-- Select FMS --</option>');
  $(cableSelId).html('<option value="">-- Select Cable --</option>');
  if (fibresId) $(fibresId).html('');
  if (!station_id) return;
  $(fmsSelId).html('<option value="">Loading…</option>');
  $.post(AJAX, {action:'getFMS', station_id}, html => $(fmsSelId).html(html));
}

function loadCables(fmsSelId, cableSelId, fibresId) {
  const fms_id = $(fmsSelId).val();
  $(cableSelId).html('<option value="">-- Select Cable --</option>');
  if (fibresId) $(fibresId).html('');
  if (!fms_id) return;
  $(cableSelId).html('<option value="">Loading…</option>');
  $.post(AJAX, {action:'getCables', fms_id}, html => $(cableSelId).html(html));
}

/* ═══════════════════════════════════════════════════════
   TAB 1 – ADD SERVICE (DUAL FIBER WITH CHECKBOXES)
═══════════════════════════════════════════════════════ */
$('#a_zone').on('change', function() {
  loadStations('#a_zone','#a_station','#a_fms','#a_cable','#a_fibers');
});
$('#a_station').on('change', function() {
  loadFMS('#a_station','#a_fms','#a_cable','#a_fibers');
});
$('#a_fms').on('change', function() {
  loadCables('#a_fms','#a_cable','#a_fibers');
});
$('#a_cable').on('change', function() {
  const cable = $(this).val();
  const fms   = $('#a_fms').val();
  if (!cable || !fms) { $('#a_fibers').html(''); return; }
  loading('#a_fibers');
  $.post(AJAX, {action:'getSpareFibers', fms_id:fms, cable_detail_id:cable}, function(html) {
    $('#a_fibers').html(html);
    initCheckboxLogic();
  });
});

/* ── Checkbox logic: max 2 selections, enable/disable ferule inputs ── */
function initCheckboxLogic() {
  const $checkboxes = $('.fiber-checkbox');
  const $feruleInputs = $('.ferule-input');

  // On checkbox change
  $checkboxes.on('change', function() {
    const checkedCount = $checkboxes.filter(':checked').length;
    
    // If 2 are checked, disable unchecked ones
    if (checkedCount >= 2) {
      $checkboxes.not(':checked').prop('disabled', true);
    } else {
      $checkboxes.prop('disabled', false);
    }

    // Enable/disable ferule inputs based on checkbox state
    $checkboxes.each(function() {
      const fiberId = $(this).val();
      const isChecked = $(this).is(':checked');
      $(`input[name="ferule1_${fiberId}"], input[name="ferule2_${fiberId}"]`)
        .prop('disabled', !isChecked);
    });
  });

  // Visual feedback when ferule input is filled
  $feruleInputs.on('input', function() {
    $(this).toggleClass('filled', $(this).val().trim() !== '');
  });
}

/* ── Save service (validates 2 fibers + ferule values) ── */
$('#a_saveBtn').on('click', function() {
  const checked = $('.fiber-checkbox:checked');
  
  if (checked.length !== 2) {
    msg('#a_msg','error','Please select exactly 2 fibres (one for RX, one for TX).');
    return;
  }
  
  if (!$('#a_desc').val().trim()) {
    msg('#a_msg','error','Service description is required.');
    return;
  }

  // Validate ferule values
  let feruleError = false;
  checked.each(function() {
    const fiberId = $(this).val();
    const f1 = $(`input[name="ferule1_${fiberId}"]`).val().trim();
    const f2 = $(`input[name="ferule2_${fiberId}"]`).val().trim();
    if (!f1 || !f2) {
      feruleError = true;
      return false;
    }
  });
  
  if (feruleError) {
    msg('#a_msg','error','Both Ferule-1 and Ferule-2 must be filled for all selected fibres.');
    return;
  }

  if (!confirm('Confirm: Save this dual-fiber service (RX/TX)?')) return;

  const $b = $(this).prop('disabled',true).html('<span class="spinner"></span> Saving both fibres…');
  $.post(AJAX, $('#svcForm').serialize()+'&action=saveService', function(resp) {
    try {
      const r = JSON.parse(resp);
      msg('#a_msg', r.status, r.msg);
      if (r.status==='success') {
        $('#svcForm')[0].reset();
        $('#a_fibers').html('');
        $('#a_station,#a_fms,#a_cable').html('<option value="">-- Select --</option>');
      }
    } catch(e) { msg('#a_msg','error', resp); }
    $b.prop('disabled',false).html('💾 Save Service (Both Fibres)');
  });
});

/* ═══════════════════════════════════════════════════════

/* ═══════════════════════════════════════════════════════
   TAB 2 – EDIT SERVICE (V5: Paired service_id logic + editable ferules)
═══════════════════════════════════════════════════════ */
$('#e_zone').on('change', function() {
  loadStations('#e_zone','#e_station','#e_fms','#e_cable','#e_svcList');
  e_reset();
});
$('#e_station').on('change', function() {
  loadFMS('#e_station','#e_fms','#e_cable','#e_svcList');
  e_reset();
});
$('#e_fms').on('change', function() {
  loadCables('#e_fms','#e_cable','#e_svcList');
  e_reset();
});
$('#e_cable').on('change', function() {
  const cable = $(this).val();
  const fms   = $('#e_fms').val();
  e_reset();
  if (!cable || !fms) { $('#e_svcList,#e_spareList').html(''); return; }
  loading('#e_svcList'); loading('#e_spareList');
  $.post(AJAX, {action:'getServiceFibers', fms_id:fms, cable_detail_id:cable}, function(h) {
    $('#e_svcList').html(h);
    initEditPairedCheckboxes();
  });
  $.post(AJAX, {action:'getEditSpareFibers', fms_id:fms, cable_detail_id:cable}, function(h) {
    $('#e_spareList').html(h);
    initSpareCheckboxes();
  });
});

/* Initialize PAIRED checkbox logic for Edit Service */
function initEditPairedCheckboxes() {
  const $checkboxes = $('.edit-fiber-checkbox');
  const $ferules = $('.edit-ferule');
  
  $checkboxes.on('change', function() {
    const $this = $(this);
    const selectedServiceId = $this.data('service-id');
    const isChecked = $this.is(':checked');
    
    if (isChecked) {
      // When checked: disable all OTHER service_ids, enable only SAME service_id
      $checkboxes.each(function() {
        const $box = $(this);
        const boxServiceId = $box.data('service-id');
        
        if (boxServiceId !== selectedServiceId && !$box.is(':checked')) {
          $box.prop('disabled', true);
          $box.closest('tr').css('opacity', '0.4');
        }
      });
    } else {
      // When unchecked: check if ANY checkbox still checked
      const anyChecked = $checkboxes.filter(':checked').length > 0;
      
      if (!anyChecked) {
        // No checkboxes selected: re-enable all
        $checkboxes.prop('disabled', false);
        $checkboxes.closest('tr').css('opacity', '1');
      } else {
        // Still have checked boxes: maintain current disable state
        const stillSelectedId = $checkboxes.filter(':checked').first().data('service-id');
        $checkboxes.each(function() {
          const $box = $(this);
          const boxServiceId = $box.data('service-id');
          if (boxServiceId !== stillSelectedId && !$box.is(':checked')) {
            $box.prop('disabled', true);
            $box.closest('tr').css('opacity', '0.4');
          }
        });
      }
    }
    
    // Enable/disable ferule inputs for THIS fiber
    const fiberId = $this.val();
    $(`input[name="edit_ferule1_${fiberId}"], input[name="edit_ferule2_${fiberId}"]`)
      .prop('disabled', !isChecked);
    
    // Show/hide edit form
    const checkedCount = $checkboxes.filter(':checked').length;
    if (checkedCount > 0) {
      const $first = $checkboxes.filter(':checked').first();
      $('#e_desc').val($first.data('desc'));
      const impl = $first.data('impltype');
      $('input[name="e_impl_type"]').each(function() {
        $(this).prop('checked', $(this).val() === impl);
      });
      $('#e_form').slideDown(220);
    } else {
      $('#e_form').hide();
    }
    
    $('#e_msg').html('');
  });
  
  // Visual feedback when ferule filled
  $ferules.on('input', function() {
    $(this).toggleClass('filled', $(this).val().trim() !== '');
  });
}

/* Initialize spare fiber checkboxes (max 2) */
function initSpareCheckboxes() {
  const $checkboxes = $('.spare-fiber-checkbox');
  const $ferules = $('.spare-ferule');
  
  $checkboxes.on('change', function() {
    const checkedCount = $checkboxes.filter(':checked').length;
    
    // Disable unchecked when 2 selected
    if (checkedCount >= 2) {
      $checkboxes.not(':checked').prop('disabled', true);
    } else {
      $checkboxes.prop('disabled', false);
    }
    
    // Enable/disable ferules
    $checkboxes.each(function() {
      const fiberId = $(this).val();
      const isChecked = $(this).is(':checked');
      $(`input[name="new_ferule1_${fiberId}"], input[name="new_ferule2_${fiberId}"]`)
        .prop('disabled', !isChecked);
    });
  });
  
  $ferules.on('input', function() {
    $(this).toggleClass('filled', $(this).val().trim() !== '');
  });
}

function e_reset() {
  $('#e_form').hide();
  $('#e_desc').val('');
  $('#e_msg').html('');
  $('.edit-fiber-checkbox, .spare-fiber-checkbox').prop('checked', false).prop('disabled', false);
  $('.edit-ferule, .spare-ferule').prop('disabled', true);
  $('#edit-service-table tr').css('opacity', '1');
}

$('#e_updateBtn').on('click', function() {
  const checked = $('.edit-fiber-checkbox:checked');
  const desc    = $('#e_desc').val().trim();
  const impl    = $('input[name="e_impl_type"]:checked').val();
  const newChecked = $('.spare-fiber-checkbox:checked');
  
  if (checked.length === 0) {
    msg('#e_msg','error','Please select at least one service to edit.');
    return;
  }
  
  if (!desc) {
    msg('#e_msg','error','Service description is required.');
    return;
  }
  
  // Validate ferules for selected services
  let feruleError = false;
  checked.each(function() {
    const fid = $(this).val();
    const f1 = $(`input[name="edit_ferule1_${fid}"]`).val().trim();
    const f2 = $(`input[name="edit_ferule2_${fid}"]`).val().trim();
    if (!f1 || !f2) {
      feruleError = true;
      return false;
    }
  });
  
  if (feruleError) {
    msg('#e_msg','error','Both Ferule-1 and Ferule-2 must be filled for selected services.');
    return;
  }
  
  // Validate new fibres if selected
  if (newChecked.length > 0) {
    if (newChecked.length !== checked.length) {
      msg('#e_msg','error','Number of new fibres must match number of services selected.');
      return;
    }
    
    let newFeruleError = false;
    newChecked.each(function() {
      const fid = $(this).val();
      const f1 = $(`input[name="new_ferule1_${fid}"]`).val().trim();
      const f2 = $(`input[name="new_ferule2_${fid}"]`).val().trim();
      if (!f1 || !f2) {
        newFeruleError = true;
        return false;
      }
    });
    
    if (newFeruleError) {
      msg('#e_msg','error','Both Ferule-1 and Ferule-2 must be filled for new fibres.');
      return;
    }
  }
  
  const confirmMsg = newChecked.length > 0
    ? `Confirm: Update ${checked.length} service(s) AND re-assign to new fibre(s)?`
    : `Confirm: Update ${checked.length} service(s) (same fibre)?`;
  if (!confirm(confirmMsg)) return;
  
  const $b = $(this).prop('disabled',true).html('<span class="spinner"></span> Updating…');
  
  // Build form data
  const formData = new FormData();
  formData.append('action', 'updateService');
  formData.append('edit_service_desc', desc);
  formData.append('edit_service_impl_type', impl);
  
  // Add selected service IDs and their ferules
  checked.each(function() {
    const fid = $(this).val();
    formData.append('edit_fibre_ids[]', fid);
    formData.append(`edit_ferule1_${fid}`, $(`input[name="edit_ferule1_${fid}"]`).val());
    formData.append(`edit_ferule2_${fid}`, $(`input[name="edit_ferule2_${fid}"]`).val());
  });
  
  // Add new fibres if selected
  if (newChecked.length > 0) {
    newChecked.each(function() {
      const fid = $(this).val();
      formData.append('new_fibre_ids[]', fid);
      formData.append(`new_ferule1_${fid}`, $(`input[name="new_ferule1_${fid}"]`).val());
      formData.append(`new_ferule2_${fid}`, $(`input[name="new_ferule2_${fid}"]`).val());
    });
  }
  
  $.ajax({
    url: AJAX,
    type: 'POST',
    data: formData,
    processData: false,
    contentType: false,
    success: function(resp) {
      try {
        const r = JSON.parse(resp);
        msg('#e_msg', r.status, r.msg);
        if (r.status==='success') {
          const cable = $('#e_cable').val(), fms = $('#e_fms').val();
          loading('#e_svcList'); loading('#e_spareList');
          $.post(AJAX, {action:'getServiceFibers', fms_id:fms, cable_detail_id:cable}, h => {
            $('#e_svcList').html(h);
            initEditPairedCheckboxes();
          });
          $.post(AJAX, {action:'getEditSpareFibers', fms_id:fms, cable_detail_id:cable}, h => {
            $('#e_spareList').html(h);
            initSpareCheckboxes();
          });
          e_reset();
        }
      } catch(e) { msg('#e_msg','error', resp); }
      $b.prop('disabled',false).html('💾 Update Service');
    }
  });
});

/* ═══════════════════════════════════════════════════════
   TAB 3 – REMOVE SERVICE
═══════════════════════════════════════════════════════ */
$('#r_zone').on('change', function() {
  loadStations('#r_zone','#r_station','#r_fms','#r_cable','#r_svcList');
  r_reset();
});
$('#r_station').on('change', function() {
  loadFMS('#r_station','#r_fms','#r_cable','#r_svcList');
  r_reset();
});
$('#r_fms').on('change', function() {
  loadCables('#r_fms','#r_cable','#r_svcList');
  r_reset();
});
$('#r_cable').on('change', function() {
  const cable = $(this).val();
  const fms   = $('#r_fms').val();
  r_reset();
  if (!cable || !fms) { $('#r_svcList').html(''); return; }
  loading('#r_svcList');
  $.post(AJAX, {action:'getRemoveFibers', fms_id:fms, cable_detail_id:cable}, h => $('#r_svcList').html(h));
});

$(document).on('change', '#r_svcList input[type="radio"]', function() {
  const sid  = $(this).data('svcid');
  const desc = $(this).data('desc');
  $('#r_confirmMsg').html(
    'Service ID <strong>' + sid + '</strong>' +
    (desc ? ' — "' + desc + '"' : '') +
    ' will be permanently released back to the SPARE pool.'
  );
  $('#r_confirm').slideDown(200);
  $('#r_msg').html('');
});

function r_reset() {
  $('#r_confirm').hide();
  $('#r_msg').html('');
}

$('#r_removeBtn').on('click', function() {
  const impl_id = $('#r_svcList input[type="radio"]:checked').val();
  if (!impl_id) { msg('#r_msg','error','No fibre selected.'); return; }
  if (!confirm('Are you absolutely sure? This action cannot be undone.')) return;

  const $b = $(this).prop('disabled',true).html('<span class="spinner"></span> Removing…');
  $.post(AJAX, {action:'removeService', fibre_impl_id:impl_id}, function(resp) {
    try {
      const r = JSON.parse(resp);
      msg('#r_msg', r.status, r.msg);
      if (r.status==='success') {
        const cable = $('#r_cable').val(), fms = $('#r_fms').val();
        loading('#r_svcList');
        $.post(AJAX, {action:'getRemoveFibers', fms_id:fms, cable_detail_id:cable}, h => $('#r_svcList').html(h));
        $('#r_confirm').hide();
      }
    } catch(e) { msg('#r_msg','error', resp); }
    $b.prop('disabled',false).html('🗑️ Confirm Remove');
  });
});

/* ═══════════════════════════════════════════════════════
   TAB 4 – VIEW SERVICES
═══════════════════════════════════════════════════════ */
$('#v_zone').on('change', function() {
  loadStations('#v_zone','#v_station','#v_fms','#v_cable','#v_fibers');
});
$('#v_station').on('change', function() {
  loadFMS('#v_station','#v_fms','#v_cable','#v_fibers');
});
$('#v_fms').on('change', function() {
  loadCables('#v_fms','#v_cable','#v_fibers');
});
$('#v_cable').on('change', function() {
  const cable = $(this).val();
  const fms   = $('#v_fms').val();
  if (!cable || !fms) { $('#v_fibers').html(''); return; }
  loading('#v_fibers');
  $.post(AJAX, {action:'viewFibers', fms_id:fms, cable_detail_id:cable}, h => $('#v_fibers').html(h));
});

/* ═══════════════════════════════════════════════════════
   TAB 5 – QUICK VIEW CABLES
═══════════════════════════════════════════════════════ */
$('#q_station').on('change', function() {
  const station_id = $(this).val();
  $('#q_cable').html('<option value="">-- Select Cable --</option>');
  $('#q_fibers').html('');
  if (!station_id) return;
  $('#q_cable').html('<option value="">Loading…</option>');
  $.post(AJAX, {action:'getCablesByStation', station_id}, html => $('#q_cable').html(html));
});

$('#q_cable').on('change', function() {
  const cable_id = $(this).val();
  if (!cable_id) { $('#q_fibers').html(''); return; }
  loading('#q_fibers');
  $.post(AJAX, {action:'quickViewCable', cable_detail_id:cable_id}, function(html) {
    $('#q_fibers').html(html);
    initQuickSearch();
  });
});

/* Initialize global search for Quick View */
function initQuickSearch() {
  const $input = $('#globalSearch');
  const $rows = $('.searchable-row');
  const $count = $('#searchResultCount');
  
  $input.on('input', function() {
    const searchTerm = $(this).val().toLowerCase().trim();
    
    if (!searchTerm) {
      $rows.removeClass('hidden');
      $count.text('');
      return;
    }
    
    let visibleCount = 0;
    $rows.each(function() {
      const searchData = $(this).data('search');
      if (searchData && searchData.includes(searchTerm)) {
        $(this).removeClass('hidden');
        visibleCount++;
      } else {
        $(this).addClass('hidden');
      }
    });
    
    $count.text(visibleCount + ' result' + (visibleCount !== 1 ? 's' : '') + ' found');
  });
}
</script>

</body>
</html>