<?php
/**
 * ONU Monitoring - Real-time ONU status from OLT via SNMP - Teknisi
 */

require_once '../includes/auth.php';
requireTechnicianLogin();

require_once '../includes/olt_brands.php';

$pageTitle = 'ONU Monitoring & Traffic';

$devices = getAllOltDevices();
$customers = fetchAll("SELECT id, name, pppoe_username, phone FROM customers ORDER BY name ASC");

$selectedOltId = (int)($_GET['olt_id'] ?? 0);
if (!$selectedOltId && !empty($devices)) {
    $selectedOltId = (int)$devices[0]['id'];
}
$selectedOlt = $selectedOltId ? getOltDevice($selectedOltId) : null;
$ponPorts = [];

if ($selectedOlt) {
    $ponPorts = generatePonPorts($selectedOlt['brand'], $selectedOlt['total_pon']);
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ONU Monitoring - Teknisi</title>
    <meta name="theme-color" content="#0a0a12">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
:root {
    --btn-text: #000000;
    --primary: #00f5ff;
    --bg-dark: #0a0a12;
    --bg-card: rgba(22, 22, 40, 0.85);
    --bg-input: rgba(0, 0, 0, 0.25);
    --text-primary: #ffffff;
    --text-secondary: #b0b0c0;
    --text-muted: #6b6b80;
    --border-color: rgba(255,255,255,0.08);
    --border-radius-md: 12px;
    --backdrop-blur: blur(12px);
    --neon-green: #00ff88;
    --neon-red: #ff4757;
    --neon-orange: #ffcc00;
    --neon-cyan: #00f5ff;
    --neon-pink: #ff6b9d;
    --gradient-primary: linear-gradient(135deg, #00f5ff, #7b61ff);
}
* { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }
body { background: var(--bg-dark); color: var(--text-primary); padding-bottom: 80px; }
.header { background: var(--bg-card); padding: 15px 20px; display: flex; align-items: center; gap: 15px; position: sticky; top: 0; z-index: 100; border-bottom: 1px solid var(--border-color); backdrop-filter: var(--backdrop-blur); }
.back-btn { color: var(--text-primary); text-decoration: none; font-size: 1.2rem; }
.container { padding: 15px; max-width: 1200px; margin: 0 auto; }

/* Card */
.card { background: var(--bg-card); border: 1px solid var(--border-color); border-radius: var(--border-radius-md); backdrop-filter: var(--backdrop-blur); overflow: hidden; margin-bottom: 15px; }
.card-header { display: flex; justify-content: space-between; align-items: center; padding: 15px 18px; border-bottom: 1px solid var(--border-color); }
.card-title { font-size: 1rem; font-weight: 600; display: flex; align-items: center; gap: 8px; }
.card-body { padding: 18px; }

/* Form */
.form-group { margin-bottom: 12px; }
.form-label { display: block; margin-bottom: 5px; color: var(--text-secondary); font-size: 0.85rem; }
.form-control { width: 100%; padding: 10px 12px; background: var(--bg-input); border: 1px solid var(--border-color); color: var(--text-primary); border-radius: 8px; font-size: 0.9rem; transition: border-color 0.2s; }
.form-control:focus { outline: none; border-color: var(--neon-cyan); }
select.form-control { appearance: auto; }

/* Buttons */
.btn { padding: 10px 16px; border-radius: 8px; border: none; cursor: pointer; color: var(--text-primary); display: inline-flex; align-items: center; justify-content: center; gap: 6px; font-weight: 600; font-size: 0.85rem; transition: all 0.2s; }
.btn:disabled { opacity: 0.5; cursor: not-allowed; }
.btn-primary { background: var(--neon-cyan); color: #000; font-weight: bold; }
.btn-success { background: var(--neon-green); color: #000; font-weight: bold; }
.btn-info { background: var(--neon-cyan); color: #000; font-weight: bold; }
.btn-danger { background: var(--neon-red); color: #fff; }
.btn-secondary { background: rgba(255,255,255,0.1); color: var(--text-primary); border: 1px solid var(--border-color); }
.btn-sm { padding: 5px 10px; font-size: 0.75rem; }

/* Badges */
.badge { display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px; border-radius: 20px; font-size: 0.75rem; font-weight: 600; }
.badge-success { background: rgba(0,255,136,0.15); color: var(--neon-green); }
.badge-danger { background: rgba(255,71,87,0.15); color: var(--neon-red); }
.badge-info { background: rgba(0,245,255,0.15); color: var(--neon-cyan); }
.badge-warning { background: rgba(255,204,0,0.15); color: var(--neon-orange); }

/* Table */
.table-responsive { overflow-x: auto; }
.data-table { width: 100%; border-collapse: collapse; }
.data-table th { text-align: left; padding: 12px 15px; color: var(--text-muted); font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 1px solid var(--border-color); white-space: nowrap; }
.data-table td { padding: 12px 15px; border-bottom: 1px solid var(--border-color); font-size: 0.85rem; vertical-align: middle; }
.data-table tr:last-child td { border-bottom: none; }
.data-table tbody tr:hover { background: rgba(255,255,255,0.02); }
code { font-family: 'JetBrains Mono', 'Courier New', monospace; background: rgba(255,255,255,0.06); padding: 2px 6px; border-radius: 4px; font-size: 0.85em; }

.olt-brand-badge { display: inline-block; padding: 2px 8px; border-radius: 5px; font-size: 0.7rem; font-weight: 700; color: #fff; letter-spacing: 0.5px; text-transform: uppercase; }

.monitor-toolbar { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; margin-bottom: 15px; }
.stats-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(110px, 1fr)); gap: 10px; margin-bottom: 15px; }
.stat-card { background: var(--bg-card); border: 1px solid var(--border-color); border-radius: var(--border-radius-md); padding: 14px 10px; text-align: center; }
.stat-card .stat-value { font-size: 1.6rem; font-weight: 800; line-height: 1; }
.stat-card .stat-label { color: var(--text-muted); font-size: 0.75rem; margin-top: 5px; }
.stat-online .stat-value { color: var(--neon-green); }
.stat-offline .stat-value { color: var(--neon-red); }
.stat-good .stat-value { color: var(--neon-cyan); }
.stat-weak .stat-value { color: var(--neon-orange); }
.stat-total .stat-value { background: var(--gradient-primary); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }

.onu-table-wrap { position: relative; min-height: 200px; }
.onu-loading { position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); text-align: center; color: var(--text-muted); display: none; z-index: 10; background: rgba(10, 10, 18, 0.9); padding: 20px 30px; border-radius: 12px; border: 1px solid var(--border-color); }
.onu-loading.active { display: block; }
.onu-loading i { font-size: 1.8rem; margin-bottom: 8px; color: var(--neon-cyan); }

.signal-bar { display: inline-block; width: 45px; height: 6px; background: rgba(255,255,255,0.1); border-radius: 4px; overflow: hidden; vertical-align: middle; margin-left: 5px; }
.signal-bar-fill { height: 100%; border-radius: 4px; }
.signal-excellent .signal-bar-fill { background: #00ff88; width: 100%; }
.signal-good .signal-bar-fill { background: #00f5ff; width: 80%; }
.signal-fair .signal-bar-fill { background: #ffcc00; width: 55%; }
.signal-weak .signal-bar-fill { background: #ff6b35; width: 30%; }
.signal-critical .signal-bar-fill { background: #ff4757; width: 15%; }

.rx-power { font-family: 'JetBrains Mono', monospace; font-size: 0.85rem; font-weight: 600; }
.rx-excellent { color: #00ff88; }
.rx-good { color: #00f5ff; }
.rx-fair { color: #ffcc00; }
.rx-weak { color: #ff6b35; }
.rx-critical { color: #ff4757; }

.filter-bar { display: flex; gap: 6px; align-items: center; flex-wrap: wrap; margin-top: 10px; padding-top: 10px; border-top: 1px solid var(--border-color); }
.filter-pill { padding: 4px 10px; border: 1px solid var(--border-color); border-radius: 20px; font-size: 0.75rem; cursor: pointer; background: transparent; color: var(--text-secondary); }
.filter-pill.active { border-color: var(--neon-cyan); color: var(--neon-cyan); background: rgba(0, 245, 255, 0.1); }

/* Modal */
.modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0, 0, 0, 0.75); backdrop-filter: blur(8px); z-index: 2000; justify-content: center; align-items: center; padding: 15px; }
.modal-content { background: #12121e; border: 1px solid var(--border-color); border-radius: var(--border-radius-md); padding: 20px; width: 100%; max-width: 600px; max-height: 90vh; overflow-y: auto; }
.modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; padding-bottom: 10px; border-bottom: 1px solid var(--border-color); }
.close { background: none; border: none; font-size: 1.5rem; color: var(--text-muted); cursor: pointer; }

.traffic-gauge-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 15px; }
.speed-gauge-box { background: rgba(0,0,0,0.3); border: 1px solid var(--border-color); border-radius: 8px; padding: 12px; text-align: center; }
.speed-number { font-size: 1.6rem; font-weight: 800; font-family: 'JetBrains Mono', monospace; line-height: 1; margin: 6px 0; }
.speed-rx .speed-number { color: #00f5ff; }
.speed-tx .speed-number { color: #00ff88; }
.speed-unit { font-size: 0.75rem; color: var(--text-muted); }

.detail-section-title { font-size: 0.85rem; font-weight: 700; color: var(--neon-cyan); margin: 12px 0 8px 0; border-bottom: 1px solid var(--border-color); padding-bottom: 4px; }
.info-list-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 6px 12px; font-size: 0.8rem; }
.info-item { display: flex; justify-content: space-between; padding: 3px 0; border-bottom: 1px dashed rgba(255,255,255,0.05); }
.info-item .label { color: var(--text-muted); }

@media (max-width: 768px) {
    .data-table thead { display: none; }
    .data-table tr { display: block; margin-bottom: 12px; border: 1px solid var(--border-color); border-radius: 10px; padding: 12px; background: var(--bg-card); }
    .data-table td { display: flex; justify-content: space-between; align-items: center; padding: 6px 4px; border-bottom: 1px solid rgba(255,255,255,0.04); font-size: 0.82rem; }
    .data-table td::before { content: attr(data-label); font-weight: 600; color: var(--text-muted); margin-right: 10px; white-space: nowrap; }
    .data-table td:last-child { border-bottom: none; justify-content: center; padding-top: 10px; }
    .stats-row { grid-template-columns: repeat(2, 1fr); }
    .info-list-grid { grid-template-columns: 1fr; }
}
</style>
</head>
<body>
<div class="header">
    <a href="dashboard.php" class="back-btn"><i class="fas fa-arrow-left"></i></a>
    <h2 style="font-size:1.2rem;">ONU Monitoring & Traffic</h2>
</div>
<div class="container">

<!-- Toolbar -->
<div class="card">
    <div class="card-body" style="padding: 12px;">
        <div class="monitor-toolbar">
            <div class="form-group" style="margin: 0; flex: 2; min-width: 180px;">
                <select id="oltSelect" class="form-control" onchange="changeOlt(this.value)">
                    <option value="">-- Pilih OLT --</option>
                    <?php foreach ($devices as $d): ?>
                        <option value="<?php echo $d['id']; ?>" <?php echo $selectedOltId == $d['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($d['name']); ?> (<?php echo strtoupper($d['brand']); ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <?php if ($selectedOlt && !empty($ponPorts)): ?>
            <div class="form-group" style="margin: 0; flex: 1; min-width: 120px;">
                <select id="ponSelect" class="form-control" onchange="applyFilters()">
                    <option value="">Semua PON</option>
                    <?php foreach ($ponPorts as $port): ?>
                        <option value="<?php echo $port; ?>">PON <?php echo $port; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>

            <div class="form-group" style="margin: 0; flex: 2; min-width: 160px;">
                <input type="text" id="searchInput" class="form-control" placeholder="🔍 Cari SN, Nama, Port..." oninput="applyFilters()">
            </div>

            <?php if ($selectedOlt): ?>
            <button onclick="scanOnus()" class="btn btn-primary" id="scanBtn">
                <i class="fas fa-sync-alt"></i> Scan
            </button>
            <button onclick="showAddOnuModal()" class="btn btn-success" title="Tambah ONU Manual">
                <i class="fas fa-plus"></i> Tambah
            </button>
            <?php endif; ?>
        </div>

        <?php if ($selectedOlt): ?>
        <div class="filter-bar">
            <button class="filter-pill active" onclick="filterRedaman('all', this)">Semua</button>
            <button class="filter-pill" onclick="filterRedaman('online', this)">🟢 Online</button>
            <button class="filter-pill" onclick="filterRedaman('offline', this)">🔴 Offline</button>
            <button class="filter-pill" onclick="filterRedaman('good', this)">🌟 Bagus</button>
            <button class="filter-pill" onclick="filterRedaman('weak', this)">⚠️ Buruk (&lt;-27dBm)</button>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php if ($selectedOlt): ?>
<!-- Stats -->
<div class="stats-row">
    <div class="stat-card stat-total">
        <div class="stat-value" id="statTotal">-</div>
        <div class="stat-label">Total ONU</div>
    </div>
    <div class="stat-card stat-online">
        <div class="stat-value" id="statOnline">-</div>
        <div class="stat-label">Online</div>
    </div>
    <div class="stat-card stat-offline">
        <div class="stat-value" id="statOffline">-</div>
        <div class="stat-label">Offline / LOS</div>
    </div>
    <div class="stat-card stat-good">
        <div class="stat-value" id="statGood">-</div>
        <div class="stat-label">Redaman Bagus</div>
    </div>
    <div class="stat-card stat-weak">
        <div class="stat-value" id="statWeak">-</div>
        <div class="stat-label">Redaman Buruk</div>
    </div>
</div>

<!-- Table -->
<div class="card">
    <div class="card-header">
        <h3 class="card-title">
            <i class="fas fa-list"></i> ONU List - <?php echo htmlspecialchars($selectedOlt['name']); ?>
        </h3>
        <span id="lastUpdate" style="color: var(--text-muted); font-size: 0.75rem;"></span>
    </div>
    <div class="onu-table-wrap">
        <div class="onu-loading" id="loading">
            <i class="fas fa-spinner fa-spin"></i>
            <div>Scanning SNMP...</div>
        </div>
        <div class="table-responsive">
            <table class="data-table" id="onuTable">
                <thead>
                    <tr>
                        <th>PON</th>
                        <th>ID</th>
                        <th>Nama</th>
                        <th>SN</th>
                        <th>Status</th>
                        <th>Redaman (Rx)</th>
                        <th>Tx</th>
                        <th>Jarak</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody id="onuTableBody">
                    <tr><td colspan="9" style="text-align: center; padding: 30px; color: var(--text-muted);"><i class="fas fa-spinner fa-spin"></i> Memuat...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- ====================== MODAL DETAIL & TRAFFIC ====================== -->
<div id="detailTrafficModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 style="font-size: 1.05rem;"><i class="fas fa-tachometer-alt"></i> Detail & Traffic Live</h3>
            <button type="button" onclick="closeDetailModal()" class="close">&times;</button>
        </div>
        <div id="trafficModalBody">
            <div style="background: rgba(0,0,0,0.25); padding: 10px 12px; border-radius: 8px; border: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                <div>
                    <strong style="color: #fff;" id="dtName">-</strong>
                    <div style="color: var(--text-muted); font-size: 0.75rem;">SN: <code id="dtSn">-</code> | Port: <strong id="dtPon">-</strong> #<strong id="dtOnuId">-</strong></div>
                </div>
                <div id="dtStatusBadge"><span class="badge badge-success">Online</span></div>
            </div>

            <!-- Optical Power -->
            <div class="detail-section-title"><i class="fas fa-wave-square"></i> Sinyal Redaman Optik</div>
            <div style="background: rgba(0,0,0,0.2); border: 1px solid var(--border-color); border-radius: 8px; padding: 12px; margin-bottom: 12px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                    <div>
                        <span style="font-size: 0.75rem; color: var(--text-muted);">Rx Power:</span>
                        <div style="font-size: 1.5rem; font-weight: 800; font-family: 'JetBrains Mono', monospace;" id="dtRxPower">- dBm</div>
                    </div>
                    <div style="text-align: right;">
                        <span class="badge" id="dtQualityBadge" style="font-size: 0.8rem;">Optimal</span>
                        <div style="font-size: 0.7rem; color: var(--text-muted); margin-top: 3px;" id="dtQualityDiag">-</div>
                    </div>
                </div>
                <div class="info-list-grid">
                    <div class="info-item"><span class="label">Tx Power:</span> <span class="val" id="dtTxPower">-</span></div>
                    <div class="info-item"><span class="label">Jarak Fiber:</span> <span class="val" id="dtDistance">-</span></div>
                    <div class="info-item"><span class="label">Diagnosa:</span> <span class="val" id="dtDiagRecommendation" style="color:var(--text-secondary);">-</span></div>
                    <div class="info-item"><span class="label">Cek Live:</span> <button onclick="refreshSingleOptical()" class="btn btn-secondary btn-sm" id="singleOptBtn"><i class="fas fa-sync-alt"></i> Refresh</button></div>
                </div>
            </div>

            <!-- Realtime Bandwidth -->
            <div class="detail-section-title"><i class="fas fa-tachometer-alt"></i> Real-Time Bandwidth</div>
            <div class="traffic-gauge-grid">
                <div class="speed-gauge-box speed-rx">
                    <div style="font-size: 0.75rem; color: var(--text-muted);"><i class="fas fa-download"></i> DOWNLOAD (Rx)</div>
                    <div class="speed-number" id="liveRxSpeed">0.00</div>
                    <div class="speed-unit" id="liveRxFormatted">0 bps</div>
                </div>
                <div class="speed-gauge-box speed-tx">
                    <div style="font-size: 0.75rem; color: var(--text-muted);"><i class="fas fa-upload"></i> UPLOAD (Tx)</div>
                    <div class="speed-number" id="liveTxSpeed">0.00</div>
                    <div class="speed-unit" id="liveTxFormatted">0 bps</div>
                </div>
            </div>

            <!-- Session & Usage -->
            <div class="detail-section-title"><i class="fas fa-chart-pie"></i> Pemakaian & Sesi</div>
            <div class="info-list-grid" style="background: rgba(0,0,0,0.2); padding: 10px; border-radius: 8px; border: 1px solid var(--border-color); margin-bottom: 12px;">
                <div class="info-item"><span class="label">Download Sesi:</span> <span class="val" id="dtTotalDl" style="color:#00f5ff;">-</span></div>
                <div class="info-item"><span class="label">Upload Sesi:</span> <span class="val" id="dtTotalUl" style="color:#00ff88;">-</span></div>
                <div class="info-item"><span class="label">Total Kuota:</span> <span class="val" id="dtTotalUsage">-</span></div>
                <div class="info-item"><span class="label">Uptime:</span> <span class="val" id="dtUptime">-</span></div>
                <div class="info-item"><span class="label">IP Address:</span> <span class="val"><code id="dtIp">-</code></span></div>
                <div class="info-item"><span class="label">PPPoE User:</span> <span class="val" id="dtPppoeUser">-</span></div>
            </div>

            <div style="display: flex; gap: 6px; flex-wrap: wrap; justify-content: flex-end;">
                <button type="button" onclick="pingOnu()" class="btn btn-secondary btn-sm" id="pingBtn"><i class="fas fa-bolt"></i> Ping</button>
                <button type="button" onclick="rebootOnuCurrent()" class="btn btn-danger btn-sm" id="rebootBtn"><i class="fas fa-power-off"></i> Reboot</button>
                <button type="button" onclick="openScriptForCurrent()" class="btn btn-info btn-sm"><i class="fas fa-code"></i> Script</button>
                <button type="button" onclick="closeDetailModal()" class="btn btn-secondary btn-sm">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- ====================== MODAL EDIT / TAMBAH ONU ====================== -->
<div id="editOnuModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="editModalTitle"><i class="fas fa-edit"></i> Edit ONU</h3>
            <button type="button" onclick="closeEditModal()" class="close">&times;</button>
        </div>
        <form id="editOnuForm" onsubmit="saveOnuManual(event)">
            <input type="hidden" id="editOnuDbId" value="">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                <div class="form-group">
                    <label class="form-label">PON Port *</label>
                    <input type="text" id="editPonPort" class="form-control" required placeholder="1/1/1">
                </div>
                <div class="form-group">
                    <label class="form-label">ONU ID *</label>
                    <input type="number" id="editOnuId" class="form-control" min="1" value="1" required>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">SN / MAC *</label>
                <input type="text" id="editSerial" class="form-control" required placeholder="ZTEGC1234567">
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                <div class="form-group">
                    <label class="form-label">Nama</label>
                    <input type="text" id="editName" class="form-control" placeholder="Pelanggan">
                </div>
                <div class="form-group">
                    <label class="form-label">VLAN</label>
                    <input type="number" id="editVlan" class="form-control" value="100">
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Link Pelanggan</label>
                <select id="editCustomerId" class="form-control">
                    <option value="">-- Tidak di-link --</option>
                    <?php foreach ($customers as $c): ?>
                        <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?> (<?php echo htmlspecialchars($c['pppoe_username']); ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div style="display: flex; justify-content: flex-end; gap: 8px; margin-top: 15px;">
                <button type="button" onclick="closeEditModal()" class="btn btn-secondary btn-sm">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm" id="saveOnuBtn"><i class="fas fa-save"></i> Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- ====================== MODAL SCRIPT ====================== -->
<div id="scriptModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="scriptModalTitle"><i class="fas fa-code"></i> Script Register CLI</h3>
            <button type="button" onclick="closeScriptModal()" class="close">&times;</button>
        </div>
        <pre class="script-box" id="scriptModalText" style="max-height: 300px; font-size: 0.75rem;"></pre>
        <div style="display: flex; justify-content: flex-end; gap: 8px; margin-top: 12px;">
            <button type="button" onclick="copyModalScript()" class="btn btn-info btn-sm" id="modalCopyBtn"><i class="fas fa-copy"></i> Salin</button>
            <button type="button" onclick="closeScriptModal()" class="btn btn-secondary btn-sm">Tutup</button>
        </div>
    </div>
</div>

<script>
const oltId = <?php echo $selectedOltId; ?>;
let allOnus = [];
let currentFilter = 'all';
let currentActiveOnu = null;
let trafficPollTimer = null;

function changeOlt(id) {
    if (id) window.location.href = 'olt-monitor.php?olt_id=' + id;
}

function scanOnus() {
    const btn = document.getElementById('scanBtn');
    const loading = document.getElementById('loading');
    const pon = document.getElementById('ponSelect')?.value || '';

    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
    loading.classList.add('active');

    let url = '../api/olt.php?action=scan_onus&olt_id=' + oltId;
    if (pon) url += '&pon=' + encodeURIComponent(pon);

    fetch(url)
        .then(r => r.json())
        .then(data => {
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-sync-alt"></i> Scan';
            loading.classList.remove('active');

            if (data.success) {
                allOnus = data.data.onus || [];
                updateStats(data.data.stats);
                applyFilters();
                document.getElementById('lastUpdate').textContent = new Date().toLocaleTimeString('id-ID');
            } else {
                alert('Error: ' + (data.message || 'Gagal scan'));
            }
        })
        .catch(err => {
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-sync-alt"></i> Scan';
            loading.classList.remove('active');
            alert('Error network: ' + err.message);
        });
}

function loadCachedDbOnus() {
    fetch('../api/olt.php?action=db_onus&olt_id=' + oltId)
        .then(r => r.json())
        .then(data => {
            if (data.success && data.data && data.data.length > 0) {
                allOnus = data.data.map(o => ({
                    id: o.id,
                    pon_port: o.pon_port,
                    onu_id: parseInt(o.onu_id) || 1,
                    name: o.name || o.customer_name || '',
                    sn: o.serial_number || '',
                    status: o.status || 'unknown',
                    rx_power: o.rx_power !== null ? parseFloat(o.rx_power) : null,
                    tx_power: o.tx_power !== null ? parseFloat(o.tx_power) : null,
                    distance: o.distance !== null ? parseFloat(o.distance) : null,
                    customer_name: o.customer_name,
                    pppoe_username: o.pppoe_username,
                    customer_id: o.customer_id,
                    vlan: o.vlan
                }));
                calculateLocalStats();
                applyFilters();
            }
        })
        .catch(() => {});
}

function calculateLocalStats() {
    const stats = { total: allOnus.length, online: 0, offline: 0, weak: 0, good: 0 };
    allOnus.forEach(o => {
        if (o.status === 'online') stats.online++;
        else stats.offline++;
        if (o.rx_power !== null) {
            if (o.rx_power > -25) stats.good++;
            else if (o.rx_power < -27) stats.weak++;
        }
    });
    updateStats(stats);
}

function updateStats(stats) {
    document.getElementById('statTotal').textContent = stats.total || 0;
    document.getElementById('statOnline').textContent = stats.online || 0;
    document.getElementById('statOffline').textContent = stats.offline || 0;
    document.getElementById('statGood').textContent = stats.good || 0;
    document.getElementById('statWeak').textContent = stats.weak || 0;
}

function filterRedaman(status, btn) {
    currentFilter = status;
    document.querySelectorAll('.filter-pill').forEach(p => p.classList.remove('active'));
    btn.classList.add('active');
    applyFilters();
}

function applyFilters() {
    const search = document.getElementById('searchInput')?.value.toLowerCase().trim() || '';
    const pon = document.getElementById('ponSelect')?.value || '';

    let filtered = allOnus.filter(onu => {
        if (pon && onu.pon_port !== pon) return false;
        if (search) {
            const sn = (onu.sn || '').toLowerCase();
            const name = (onu.name || '').toLowerCase();
            const pppoe = (onu.pppoe_username || '').toLowerCase();
            if (!sn.includes(search) && !name.includes(search) && !pppoe.includes(search)) return false;
        }
        if (currentFilter === 'online') return onu.status === 'online';
        if (currentFilter === 'offline') return onu.status === 'offline';
        if (currentFilter === 'good') return onu.rx_power !== null && onu.rx_power > -25;
        if (currentFilter === 'weak') return onu.rx_power !== null && onu.rx_power < -27;
        return true;
    });

    renderTable(filtered);
}

function renderTable(onus) {
    const tbody = document.getElementById('onuTableBody');
    if (onus.length === 0) {
        tbody.innerHTML = '<tr><td colspan="9" style="text-align:center; padding:25px; color:var(--text-muted);">Tidak ada ONU sesuai filter</td></tr>';
        return;
    }

    let html = '';
    onus.forEach(onu => {
        const isOnline = onu.status === 'online';
        const statusBadge = isOnline ? '<span class="badge badge-success">Online</span>' : '<span class="badge badge-danger">Offline</span>';

        let rxHtml = '-';
        if (onu.rx_power !== null) {
            let rxClass = 'rx-critical';
            let sigClass = 'signal-critical';
            const rx = parseFloat(onu.rx_power);
            if (rx > -20) { rxClass = 'rx-excellent'; sigClass = 'signal-excellent'; }
            else if (rx > -25) { rxClass = 'rx-good'; sigClass = 'signal-good'; }
            else if (rx > -27) { rxClass = 'rx-fair'; sigClass = 'signal-fair'; }
            else if (rx > -30) { rxClass = 'rx-weak'; sigClass = 'signal-weak'; }
            rxHtml = `<span class="rx-power ${rxClass}">${rx.toFixed(2)} dBm</span>` +
                     `<div class="signal-bar ${sigClass}"><div class="signal-bar-fill"></div></div>`;
        }

        let cust = onu.name || '-';
        if (onu.pppoe_username) cust += `<br><small style="color:var(--neon-cyan);">${onu.pppoe_username}</small>`;

        const onuJson = JSON.stringify(onu).replace(/"/g, '&quot;');

        html += `<tr>
            <td data-label="PON"><code>${onu.pon_port}</code></td>
            <td data-label="ID">#${onu.onu_id}</td>
            <td data-label="Nama">${cust}</td>
            <td data-label="SN"><code style="color:var(--neon-cyan);">${onu.sn || '-'}</code></td>
            <td data-label="Status">${statusBadge}</td>
            <td data-label="Redaman">${rxHtml}</td>
            <td data-label="Tx">${onu.tx_power !== null ? parseFloat(onu.tx_power).toFixed(2) : '-'}</td>
            <td data-label="Jarak">${onu.distance !== null ? onu.distance + 'm' : '-'}</td>
            <td data-label="Aksi">
                <div style="display:flex; gap:4px; justify-content:center; flex-wrap:wrap;">
                    <button onclick="openDetailTrafficModal(${onuJson})" class="btn btn-info btn-sm" title="Traffic"><i class="fas fa-tachometer-alt"></i></button>
                    <button onclick="checkOpticalSingle('${onu.pon_port}', ${onu.onu_id}, '${onu.sn}', ${onu.id || 0}, this)" class="btn btn-secondary btn-sm" title="Cek"><i class="fas fa-wave-square"></i></button>
                    <button onclick="openEditModal(${onuJson})" class="btn btn-secondary btn-sm" title="Edit"><i class="fas fa-edit"></i></button>
                    <button onclick="openScriptModalForOnu(${onuJson})" class="btn btn-secondary btn-sm" title="Script"><i class="fas fa-code"></i></button>
                    <button onclick="deleteOnuPrompt(${onuJson})" class="btn btn-danger btn-sm" title="Hapus"><i class="fas fa-trash"></i></button>
                </div>
            </td>
        </tr>`;
    });

    tbody.innerHTML = html;
}

function openDetailTrafficModal(onu) {
    currentActiveOnu = onu;
    document.getElementById('dtName').textContent = onu.name || onu.customer_name || 'ONU Pelanggan';
    document.getElementById('dtSn').textContent = onu.sn || '-';
    document.getElementById('dtPon').textContent = onu.pon_port || '-';
    document.getElementById('dtOnuId').textContent = onu.onu_id || '1';
    document.getElementById('dtStatusBadge').innerHTML = onu.status === 'online' 
        ? '<span class="badge badge-success">Online</span>' 
        : '<span class="badge badge-danger">Offline</span>';

    document.getElementById('detailTrafficModal').style.display = 'flex';
    fetchOnuTrafficData();
    stopTrafficPolling();
    trafficPollTimer = setInterval(fetchOnuTrafficData, 2500);
}

function fetchOnuTrafficData() {
    if (!currentActiveOnu) return;
    let url = '../api/olt.php?action=check_traffic&olt_id=' + oltId + '&sn=' + encodeURIComponent(currentActiveOnu.sn);
    if (currentActiveOnu.id) url += '&id=' + currentActiveOnu.id;

    fetch(url)
        .then(r => r.json())
        .then(res => {
            if (res.success && res.data) {
                const d = res.data;
                if (d.onu.rx_power !== null) {
                    document.getElementById('dtRxPower').textContent = parseFloat(d.onu.rx_power).toFixed(2) + ' dBm';
                    const q = d.onu.optical_quality;
                    const qBadge = document.getElementById('dtQualityBadge');
                    qBadge.textContent = q.label;
                    qBadge.className = 'badge badge-' + q.class;
                    document.getElementById('dtQualityDiag').textContent = q.status_text;
                    document.getElementById('dtDiagRecommendation').textContent = q.recommendation || '-';
                }
                document.getElementById('dtTxPower').textContent = d.onu.tx_power !== null ? parseFloat(d.onu.tx_power).toFixed(2) + ' dBm' : '-';
                document.getElementById('dtDistance').textContent = d.onu.distance !== null ? d.onu.distance + ' m' : '-';

                document.getElementById('liveRxSpeed').textContent = d.realtime_traffic.rx_mbps.toFixed(2);
                document.getElementById('liveRxFormatted').textContent = d.realtime_traffic.rx_formatted;
                document.getElementById('liveTxSpeed').textContent = d.realtime_traffic.tx_mbps.toFixed(2);
                document.getElementById('liveTxFormatted').textContent = d.realtime_traffic.tx_formatted;

                document.getElementById('dtTotalDl').textContent = d.usage.download_formatted;
                document.getElementById('dtTotalUl').textContent = d.usage.upload_formatted;
                document.getElementById('dtTotalUsage').textContent = d.usage.total_formatted;
                document.getElementById('dtUptime').textContent = d.session.uptime;
                document.getElementById('dtIp').textContent = d.session.ip_address;
                document.getElementById('dtPppoeUser').textContent = d.customer.pppoe_username;
            }
        })
        .catch(() => {});
}

function stopTrafficPolling() {
    if (trafficPollTimer) clearInterval(trafficPollTimer);
}

function closeDetailModal() {
    stopTrafficPolling();
    document.getElementById('detailTrafficModal').style.display = 'none';
}

function refreshSingleOptical() {
    if (!currentActiveOnu) return;
    const btn = document.getElementById('singleOptBtn');
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
    btn.disabled = true;

    fetch(`../api/olt.php?action=check_optical&olt_id=${oltId}&pon=${encodeURIComponent(currentActiveOnu.pon_port)}&onu_id=${currentActiveOnu.onu_id}&sn=${encodeURIComponent(currentActiveOnu.sn)}&id=${currentActiveOnu.id || 0}`)
        .then(r => r.json())
        .then(res => {
            btn.innerHTML = '<i class="fas fa-sync-alt"></i> Refresh';
            btn.disabled = false;
            if (res.success && res.data && res.data.rx_power !== null) {
                document.getElementById('dtRxPower').textContent = parseFloat(res.data.rx_power).toFixed(2) + ' dBm';
                alert('✅ Redaman Live: ' + res.data.rx_power + ' dBm');
            }
        })
        .catch(() => {
            btn.innerHTML = '<i class="fas fa-sync-alt"></i> Refresh';
            btn.disabled = false;
        });
}

function checkOpticalSingle(pon, onuIdVal, sn, dbId, btn) {
    const orig = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
    btn.disabled = true;

    fetch(`../api/olt.php?action=check_optical&olt_id=${oltId}&pon=${encodeURIComponent(pon)}&onu_id=${onuIdVal}&sn=${encodeURIComponent(sn)}&id=${dbId}`)
        .then(r => r.json())
        .then(res => {
            btn.innerHTML = orig;
            btn.disabled = false;
            if (res.success && res.data && res.data.rx_power !== null) {
                alert(`✅ Rx: ${res.data.rx_power} dBm | Tx: ${res.data.tx_power || '-'} dBm | Jarak: ${res.data.distance || '-'} m`);
                const item = allOnus.find(o => o.sn === sn);
                if (item) {
                    item.rx_power = res.data.rx_power;
                    applyFilters();
                }
            } else {
                alert('Sinyal tidak terbaca');
            }
        })
        .catch(() => {
            btn.innerHTML = orig;
            btn.disabled = false;
        });
}

function pingOnu() {
    if (!currentActiveOnu) return;
    const ip = document.getElementById('dtIp').textContent;
    if (!ip || ip === '-') { alert('IP tidak aktif'); return; }
    const btn = document.getElementById('pingBtn');
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
    btn.disabled = true;

    fetch('../api/genieacs.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'action=ping&device_id=' + encodeURIComponent(currentActiveOnu.sn) + '&host=' + encodeURIComponent(ip)
    })
    .then(r => r.json())
    .then(res => {
        btn.innerHTML = '<i class="fas fa-bolt"></i> Ping';
        btn.disabled = false;
        alert(res.success ? '✅ Ping request sent to ' + ip : 'Info: ' + res.message);
    })
    .catch(() => {
        btn.innerHTML = '<i class="fas fa-bolt"></i> Ping';
        btn.disabled = false;
    });
}

function rebootOnuCurrent() {
    if (!currentActiveOnu || !confirm(`Reboot ONU ${currentActiveOnu.sn}?`)) return;
    const btn = document.getElementById('rebootBtn');
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
    btn.disabled = true;

    const fd = new FormData();
    fd.append('action', 'reboot_onu');
    fd.append('olt_id', oltId);
    fd.append('pon', currentActiveOnu.pon_port);
    fd.append('onu_id', currentActiveOnu.onu_id);
    fd.append('sn', currentActiveOnu.sn);
    if (currentActiveOnu.id) fd.append('id', currentActiveOnu.id);

    fetch('../api/olt.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(res => {
            btn.innerHTML = '<i class="fas fa-power-off"></i> Reboot';
            btn.disabled = false;
            alert(res.success ? '✅ Reboot terkirim' : '❌ ' + res.message);
        })
        .catch(() => {
            btn.innerHTML = '<i class="fas fa-power-off"></i> Reboot';
            btn.disabled = false;
        });
}

function showAddOnuModal() {
    document.getElementById('editModalTitle').innerHTML = '<i class="fas fa-plus"></i> Tambah ONU';
    document.getElementById('editOnuDbId').value = '';
    document.getElementById('editPonPort').value = '1/1/1';
    document.getElementById('editOnuId').value = '1';
    document.getElementById('editSerial').value = '';
    document.getElementById('editName').value = '';
    document.getElementById('editVlan').value = '100';
    document.getElementById('editCustomerId').value = '';
    document.getElementById('editOnuModal').style.display = 'flex';
}

function openEditModal(onu) {
    document.getElementById('editModalTitle').innerHTML = '<i class="fas fa-edit"></i> Edit ONU';
    document.getElementById('editOnuDbId').value = onu.id || '';
    document.getElementById('editPonPort').value = onu.pon_port || '1/1/1';
    document.getElementById('editOnuId').value = onu.onu_id || '1';
    document.getElementById('editSerial').value = onu.sn || '';
    document.getElementById('editName').value = onu.name || '';
    document.getElementById('editVlan').value = onu.vlan || '100';
    document.getElementById('editCustomerId').value = onu.customer_id || '';
    document.getElementById('editOnuModal').style.display = 'flex';
}

function closeEditModal() {
    document.getElementById('editOnuModal').style.display = 'none';
}

function saveOnuManual(e) {
    e.preventDefault();
    const btn = document.getElementById('saveOnuBtn');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

    const fd = new FormData();
    fd.append('action', 'save_onu');
    fd.append('id', document.getElementById('editOnuDbId').value);
    fd.append('olt_id', oltId);
    fd.append('pon_port', document.getElementById('editPonPort').value);
    fd.append('onu_id', document.getElementById('editOnuId').value);
    fd.append('serial_number', document.getElementById('editSerial').value);
    fd.append('name', document.getElementById('editName').value);
    fd.append('vlan', document.getElementById('editVlan').value);
    fd.append('customer_id', document.getElementById('editCustomerId').value);

    fetch('../api/olt.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(res => {
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-save"></i> Simpan';
            if (res.success) {
                alert('✅ ' + res.message);
                closeEditModal();
                loadCachedDbOnus();
            } else {
                alert('❌ ' + res.message);
            }
        })
        .catch(() => {
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-save"></i> Simpan';
        });
}

function deleteOnuPrompt(onu) {
    if (!confirm(`Hapus ONU ${onu.sn}?`)) return;
    if (onu.id) {
        const fd = new FormData();
        fd.append('action', 'delete_onu_db');
        fd.append('id', onu.id);
        fetch('../api/olt.php', { method: 'POST', body: fd }).then(() => {
            allOnus = allOnus.filter(o => o.id !== onu.id);
            applyFilters();
        });
    } else {
        allOnus = allOnus.filter(o => o.sn !== onu.sn);
        applyFilters();
    }
}

function openScriptModalForOnu(onu) {
    const params = new URLSearchParams({
        action: 'generate_script',
        olt_id: oltId,
        pon: onu.pon_port,
        onu_id: onu.onu_id,
        sn: onu.sn,
        name: onu.name || 'Pelanggan',
        vlan: onu.vlan || 100
    });

    fetch('../api/olt.php?' + params.toString())
        .then(r => r.json())
        .then(res => {
            if (res.success && res.data) {
                document.getElementById('scriptModalTitle').innerHTML = '<i class="fas fa-code"></i> ' + (res.data.title || 'Script Register');
                document.getElementById('scriptModalText').textContent = res.data.script_text;
                document.getElementById('scriptModal').style.display = 'flex';
            }
        });
}

function openScriptForCurrent() {
    if (currentActiveOnu) {
        closeDetailModal();
        openScriptModalForOnu(currentActiveOnu);
    }
}

function copyModalScript() {
    const text = document.getElementById('scriptModalText').textContent;
    navigator.clipboard.writeText(text).then(() => {
        const btn = document.getElementById('modalCopyBtn');
        const orig = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-check"></i> Tersalin!';
        setTimeout(() => btn.innerHTML = orig, 2000);
    });
}

function closeScriptModal() {
    document.getElementById('scriptModal').style.display = 'none';
}

document.addEventListener('DOMContentLoaded', function() {
    loadCachedDbOnus();
    scanOnus();
});
</script>

</div>
</body>
</html>
