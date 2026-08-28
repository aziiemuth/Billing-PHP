<?php
/**
 * ONU Monitoring - Real-time ONU status, Redaman (Optical Power), Traffic & Usage
 */

require_once '../includes/auth.php';
requireAdminLogin();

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

ob_start();
?>

<style>
    .monitor-toolbar {
        display: flex;
        gap: 12px;
        align-items: center;
        flex-wrap: wrap;
        margin-bottom: 15px;
    }
    .stats-row {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(130px, 1fr));
        gap: 12px;
        margin-bottom: 20px;
    }
    .stats-row .stat-card {
        background: var(--bg-card);
        border: 1px solid var(--border-color);
        border-radius: var(--border-radius-md);
        padding: 16px;
        text-align: center;
        backdrop-filter: var(--backdrop-blur);
        transition: all 0.3s;
    }
    .stat-card .stat-value {
        font-size: 1.8rem;
        font-weight: 800;
        line-height: 1;
    }
    .stat-card .stat-label {
        color: var(--text-muted);
        font-size: 0.8rem;
        margin-top: 6px;
    }
    .stat-online .stat-value { color: var(--neon-green); }
    .stat-offline .stat-value { color: var(--neon-red); }
    .stat-good .stat-value { color: var(--neon-cyan); }
    .stat-weak .stat-value { color: var(--neon-orange); }
    .stat-total .stat-value { 
        background: var(--gradient-primary);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }

    .onu-table-wrap {
        position: relative;
        min-height: 200px;
    }
    .onu-loading {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        text-align: center;
        color: var(--text-muted);
        display: none;
        z-index: 10;
        background: rgba(10, 10, 18, 0.85);
        padding: 25px 40px;
        border-radius: 12px;
        border: 1px solid var(--border-color);
    }
    .onu-loading.active { display: block; }
    .onu-loading i { font-size: 2rem; margin-bottom: 10px; color: var(--neon-cyan); }

    .signal-bar {
        display: inline-block;
        width: 50px;
        height: 7px;
        background: rgba(255,255,255,0.1);
        border-radius: 4px;
        overflow: hidden;
        vertical-align: middle;
        margin-left: 6px;
    }
    .signal-bar-fill {
        height: 100%;
        border-radius: 4px;
        transition: width 0.3s;
    }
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

    .auto-refresh-indicator {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 0.8rem;
        color: var(--text-muted);
        padding: 4px 10px;
        border: 1px solid var(--border-color);
        border-radius: 6px;
    }
    .auto-refresh-indicator .pulse {
        width: 8px;
        height: 8px;
        background: var(--neon-green);
        border-radius: 50%;
        animation: pulse 2s infinite;
    }
    @keyframes pulse {
        0%, 100% { opacity: 1; }
        50% { opacity: 0.3; }
    }

    .filter-bar {
        display: flex;
        gap: 8px;
        align-items: center;
        flex-wrap: wrap;
        margin-top: 10px;
        padding-top: 10px;
        border-top: 1px solid var(--border-color);
    }
    .filter-pill {
        padding: 4px 12px;
        border: 1px solid var(--border-color);
        border-radius: 20px;
        font-size: 0.8rem;
        cursor: pointer;
        transition: all 0.2s;
        background: transparent;
        color: var(--text-secondary);
    }
    .filter-pill:hover, .filter-pill.active {
        border-color: var(--neon-cyan);
        color: var(--neon-cyan);
        background: rgba(0, 245, 255, 0.1);
    }

    /* Modal Layouts */
    .traffic-gauge-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 15px;
        margin-bottom: 20px;
    }
    .speed-gauge-box {
        background: rgba(0,0,0,0.3);
        border: 1px solid var(--border-color);
        border-radius: 10px;
        padding: 15px;
        text-align: center;
    }
    .speed-number {
        font-size: 2rem;
        font-weight: 800;
        font-family: 'JetBrains Mono', monospace;
        line-height: 1;
        margin: 8px 0;
    }
    .speed-rx .speed-number { color: #00f5ff; }
    .speed-tx .speed-number { color: #00ff88; }
    .speed-unit { font-size: 0.8rem; color: var(--text-muted); }

    .detail-section-title {
        font-size: 0.9rem;
        font-weight: 700;
        color: var(--neon-cyan);
        margin: 15px 0 10px 0;
        display: flex;
        align-items: center;
        gap: 8px;
        border-bottom: 1px solid var(--border-color);
        padding-bottom: 5px;
    }

    .info-list-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 8px 15px;
        font-size: 0.85rem;
    }
    .info-item {
        display: flex;
        justify-content: space-between;
        padding: 4px 0;
        border-bottom: 1px dashed rgba(255,255,255,0.05);
    }
    .info-item .label { color: var(--text-muted); }
    .info-item .val { font-weight: 600; }
</style>

<!-- Toolbar & Search -->
<div class="card" style="margin-bottom: 20px;">
    <div class="card-body" style="padding: 15px;">
        <div class="monitor-toolbar">
            <div class="form-group" style="margin: 0; flex: 2; min-width: 220px;">
                <select id="oltSelect" class="form-control" onchange="changeOlt(this.value)">
                    <option value="">-- Pilih OLT Device --</option>
                    <?php foreach ($devices as $d): ?>
                        <option value="<?php echo $d['id']; ?>" <?php echo $selectedOltId == $d['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($d['name']); ?> (<?php echo strtoupper($d['brand']); ?> - <?php echo $d['host']; ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <?php if ($selectedOlt && !empty($ponPorts)): ?>
            <div class="form-group" style="margin: 0; flex: 1; min-width: 150px;">
                <select id="ponSelect" class="form-control" onchange="applyFilters()">
                    <option value="">Semua PON</option>
                    <?php foreach ($ponPorts as $port): ?>
                        <option value="<?php echo $port; ?>">PON <?php echo $port; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>

            <div class="form-group" style="margin: 0; flex: 2; min-width: 200px;">
                <input type="text" id="searchInput" class="form-control" placeholder="🔍 Cari SN, Nama, Port, Pelanggan..." oninput="applyFilters()">
            </div>

            <?php if ($selectedOlt): ?>
            <button onclick="scanOnus()" class="btn btn-primary" id="scanBtn" title="Scan status & redaman via SNMP">
                <i class="fas fa-sync-alt"></i> Scan SNMP
            </button>
            <button onclick="showAddOnuModal()" class="btn btn-success" title="Tambah ONU Manual">
                <i class="fas fa-plus"></i> Tambah ONU
            </button>
            <div class="auto-refresh-indicator" id="refreshIndicator" style="display: none;">
                <div class="pulse"></div>
                <span>Auto-refresh: <span id="refreshCountdown">60</span>s</span>
            </div>
            <?php endif; ?>
        </div>

        <?php if ($selectedOlt): ?>
        <div class="filter-bar">
            <span style="color: var(--text-muted); font-size: 0.8rem; font-weight:600;"><i class="fas fa-filter"></i> Filter Redaman:</span>
            <button class="filter-pill active" onclick="filterRedaman('all', this)">Semua</button>
            <button class="filter-pill" onclick="filterRedaman('online', this)">🟢 Online</button>
            <button class="filter-pill" onclick="filterRedaman('offline', this)">🔴 Offline / LOS</button>
            <button class="filter-pill" onclick="filterRedaman('good', this)">🌟 Bagus (&gt;-25 dBm)</button>
            <button class="filter-pill" onclick="filterRedaman('fair', this)">🟡 Sedang (-25~-27 dBm)</button>
            <button class="filter-pill" onclick="filterRedaman('weak', this)">⚠️ Redaman Buruk (&lt;-27 dBm)</button>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php if ($selectedOlt): ?>
<!-- Stats Cards -->
<div class="stats-row">
    <div class="stat-card stat-total">
        <div class="stat-value" id="statTotal">-</div>
        <div class="stat-label"><i class="fas fa-network-wired"></i> Total ONU</div>
    </div>
    <div class="stat-card stat-online">
        <div class="stat-value" id="statOnline">-</div>
        <div class="stat-label"><i class="fas fa-check-circle"></i> Online</div>
    </div>
    <div class="stat-card stat-offline">
        <div class="stat-value" id="statOffline">-</div>
        <div class="stat-label"><i class="fas fa-times-circle"></i> Offline / LOS</div>
    </div>
    <div class="stat-card stat-good">
        <div class="stat-value" id="statGood">-</div>
        <div class="stat-label"><i class="fas fa-signal"></i> Redaman Bagus</div>
    </div>
    <div class="stat-card stat-weak">
        <div class="stat-value" id="statWeak">-</div>
        <div class="stat-label"><i class="fas fa-exclamation-triangle"></i> Redaman Buruk</div>
    </div>
</div>

<!-- ONU Table -->
<div class="card">
    <div class="card-header">
        <h3 class="card-title">
            <i class="fas fa-list"></i> 
            Daftar ONU - <?php echo htmlspecialchars($selectedOlt['name']); ?>
            <span class="olt-brand-badge" style="background: <?php echo getOltBrandBadgeClass($selectedOlt['brand']); ?>; margin-left: 8px;">
                <?php echo strtoupper($selectedOlt['brand']); ?>
            </span>
        </h3>
        <div>
            <span id="lastUpdate" style="color: var(--text-muted); font-size: 0.8rem;"></span>
        </div>
    </div>
    <div class="onu-table-wrap">
        <div class="onu-loading" id="loading">
            <i class="fas fa-spinner fa-spin"></i>
            <div style="font-weight: 600; color: #fff; margin-top: 5px;">Scanning OLT via SNMP...</div>
            <small style="color: var(--text-muted);">Membaca status, serial number, redaman, dan jarak...</small>
        </div>
        <div class="table-responsive">
            <table class="data-table" id="onuTable">
                <thead>
                    <tr>
                        <th>PON Port</th>
                        <th>ONU ID</th>
                        <th>Nama / Pelanggan</th>
                        <th>Serial Number (SN)</th>
                        <th>Status</th>
                        <th>Redaman (Rx)</th>
                        <th>Tx Power</th>
                        <th>Jarak</th>
                        <th style="text-align: center;">Aksi & Pemantauan</th>
                    </tr>
                </thead>
                <tbody id="onuTableBody">
                    <tr>
                        <td colspan="9" style="text-align: center; padding: 40px; color: var(--text-muted);">
                            <i class="fas fa-spinner fa-spin"></i> Memuat data ONU...
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php else: ?>
<div class="card">
    <div class="card-body" style="text-align: center; padding: 60px;">
        <i class="fas fa-satellite-dish" style="font-size: 3rem; color: var(--text-muted); margin-bottom: 15px; display: block; opacity: 0.3;"></i>
        <h3 style="color: var(--text-secondary);">Pilih OLT Device</h3>
        <p style="color: var(--text-muted);">Pilih OLT dari dropdown di atas untuk memulai monitoring status, redaman, dan traffic ONU</p>
        <?php if (empty($devices)): ?>
            <a href="olt-devices.php" class="btn btn-primary" style="margin-top: 15px;">
                <i class="fas fa-plus"></i> Tambah OLT Device Dulu
            </a>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<!-- ====================== MODAL 1: ONU DETAIL & LIVE TRAFFIC ====================== -->
<div id="detailTrafficModal" class="modal" style="display:none;">
    <div class="modal-content" style="max-width: 680px;">
        <div class="modal-header">
            <h3 id="modalOnuTitle"><i class="fas fa-tachometer-alt"></i> Detail Status & Traffic ONU</h3>
            <button type="button" onclick="closeDetailModal()" class="close">&times;</button>
        </div>

        <div id="trafficModalLoading" style="text-align: center; padding: 30px; display: none;">
            <i class="fas fa-spinner fa-spin" style="font-size: 2rem; color: var(--neon-cyan);"></i>
            <div style="color: var(--text-muted); margin-top: 10px;">Mengambil data real-time dari OLT & MikroTik...</div>
        </div>

        <div id="trafficModalBody">
            <!-- Header Status -->
            <div style="background: rgba(0,0,0,0.25); padding: 12px 15px; border-radius: 8px; border: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                <div>
                    <strong style="font-size: 1.1rem; color: #fff;" id="dtName">-</strong>
                    <div style="color: var(--text-muted); font-size: 0.8rem; margin-top: 2px;">
                        SN: <code id="dtSn">-</code> | Port: <strong id="dtPon">-</strong> | ID: <strong id="dtOnuId">-</strong>
                    </div>
                </div>
                <div id="dtStatusBadge"><span class="badge badge-success">Online</span></div>
            </div>

            <!-- Optical Power Box -->
            <div class="detail-section-title"><i class="fas fa-wave-square"></i> Status Redaman Optik (Optical Health)</div>
            <div style="background: rgba(0,0,0,0.2); border: 1px solid var(--border-color); border-radius: 10px; padding: 15px; margin-bottom: 15px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                    <div>
                        <span style="font-size: 0.85rem; color: var(--text-muted);">Rx Power (Diterima ONU):</span>
                        <div style="font-size: 1.8rem; font-weight: 800; font-family: 'JetBrains Mono', monospace;" id="dtRxPower">- dBm</div>
                    </div>
                    <div style="text-align: right;">
                        <span class="badge" id="dtQualityBadge" style="font-size: 0.85rem; padding: 6px 12px;">Optimal</span>
                        <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 4px;" id="dtQualityDiag">-</div>
                    </div>
                </div>

                <div class="info-list-grid">
                    <div class="info-item"><span class="label">Tx Power (Diterima OLT):</span> <span class="val" id="dtTxPower">-</span></div>
                    <div class="info-item"><span class="label">Estimasi Jarak Fiber:</span> <span class="val" id="dtDistance">-</span></div>
                    <div class="info-item"><span class="label">Diagnostik:</span> <span class="val" id="dtDiagRecommendation" style="color: var(--text-secondary);">-</span></div>
                    <div class="info-item"><span class="label">Aksi Redaman:</span> <button onclick="refreshSingleOptical()" class="btn btn-secondary btn-sm" id="singleOptBtn" style="padding: 2px 8px; font-size: 0.75rem;"><i class="fas fa-sync-alt"></i> Cek Live</button></div>
                </div>
            </div>

            <!-- Live Bandwidth Gauges -->
            <div class="detail-section-title"><i class="fas fa-tachometer-alt"></i> Pemantauan Traffic Real-Time (Live Bandwidth)</div>
            <div class="traffic-gauge-grid">
                <div class="speed-gauge-box speed-rx">
                    <div style="font-size: 0.8rem; color: var(--text-muted); font-weight: 600;"><i class="fas fa-download"></i> DOWNLOAD (Rx)</div>
                    <div class="speed-number" id="liveRxSpeed">0.00</div>
                    <div class="speed-unit" id="liveRxFormatted">0 bps</div>
                </div>
                <div class="speed-gauge-box speed-tx">
                    <div style="font-size: 0.8rem; color: var(--text-muted); font-weight: 600;"><i class="fas fa-upload"></i> UPLOAD (Tx)</div>
                    <div class="speed-number" id="liveTxSpeed">0.00</div>
                    <div class="speed-unit" id="liveTxFormatted">0 bps</div>
                </div>
            </div>

            <!-- Session & Quota Usage Info -->
            <div class="detail-section-title"><i class="fas fa-chart-pie"></i> Pemakaian Kuota & Informasi Sesi</div>
            <div class="info-list-grid" style="background: rgba(0,0,0,0.2); padding: 12px; border-radius: 8px; border: 1px solid var(--border-color); margin-bottom: 15px;">
                <div class="info-item"><span class="label">Total Download (Sesi Ini):</span> <span class="val" id="dtTotalDl" style="color:#00f5ff;">-</span></div>
                <div class="info-item"><span class="label">Total Upload (Sesi Ini):</span> <span class="val" id="dtTotalUl" style="color:#00ff88;">-</span></div>
                <div class="info-item"><span class="label">Total Pemakaian:</span> <span class="val" id="dtTotalUsage">-</span></div>
                <div class="info-item"><span class="label">Uptime Sesi:</span> <span class="val" id="dtUptime">-</span></div>
                <div class="info-item"><span class="label">IP Address:</span> <span class="val"><code id="dtIp">-</code></span></div>
                <div class="info-item"><span class="label">MAC / Caller ID:</span> <span class="val"><code id="dtMac">-</code></span></div>
                <div class="info-item"><span class="label">Akun PPPoE:</span> <span class="val" id="dtPppoeUser">-</span></div>
                <div class="info-item"><span class="label">Pelanggan:</span> <span class="val" id="dtCustomerName">-</span></div>
            </div>

            <!-- Action Buttons -->
            <div style="display: flex; gap: 8px; flex-wrap: wrap; justify-content: flex-end; margin-top: 15px;">
                <button type="button" onclick="pingOnu()" class="btn btn-secondary btn-sm" id="pingBtn"><i class="fas fa-bolt"></i> Live Ping</button>
                <button type="button" onclick="rebootOnuCurrent()" class="btn btn-danger btn-sm" id="rebootBtn"><i class="fas fa-power-off"></i> Reboot ONU</button>
                <button type="button" onclick="openScriptForCurrent()" class="btn btn-info btn-sm"><i class="fas fa-code"></i> Script Register</button>
                <button type="button" onclick="closeDetailModal()" class="btn btn-secondary btn-sm">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- ====================== MODAL 2: EDIT / TAMBAH ONU MANUAL ====================== -->
<div id="editOnuModal" class="modal" style="display:none;">
    <div class="modal-content" style="max-width: 540px;">
        <div class="modal-header">
            <h3 id="editModalTitle"><i class="fas fa-edit"></i> Edit Data ONU</h3>
            <button type="button" onclick="closeEditModal()" class="close">&times;</button>
        </div>
        <form id="editOnuForm" onsubmit="saveOnuManual(event)">
            <input type="hidden" id="editOnuDbId" value="">
            <input type="hidden" id="editOltDeviceId" value="<?php echo $selectedOltId; ?>">

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                <div class="form-group">
                    <label class="form-label">PON Port *</label>
                    <input type="text" id="editPonPort" class="form-control" required placeholder="1/1/1 atau 0/1">
                </div>
                <div class="form-group">
                    <label class="form-label">ONU ID *</label>
                    <input type="number" id="editOnuId" class="form-control" min="1" value="1" required>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Serial Number (SN) / MAC *</label>
                <input type="text" id="editSerial" class="form-control" required placeholder="ZTEGC1234567">
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                <div class="form-group">
                    <label class="form-label">Nama / Deskripsi</label>
                    <input type="text" id="editName" class="form-control" placeholder="Nama Pelanggan / ONU">
                </div>
                <div class="form-group">
                    <label class="form-label">ONU Type</label>
                    <input type="text" id="editType" class="form-control" value="default" placeholder="F609, HG8245">
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                <div class="form-group">
                    <label class="form-label">VLAN</label>
                    <input type="number" id="editVlan" class="form-control" value="100">
                </div>
                <div class="form-group">
                    <label class="form-label">Status</label>
                    <select id="editStatus" class="form-control">
                        <option value="online">Online</option>
                        <option value="offline">Offline</option>
                        <option value="unknown">Unknown</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Link ke Pelanggan</label>
                <select id="editCustomerId" class="form-control">
                    <option value="">-- Tidak di-link --</option>
                    <?php foreach ($customers as $c): ?>
                        <option value="<?php echo $c['id']; ?>">
                            <?php echo htmlspecialchars($c['name']); ?> (<?php echo htmlspecialchars($c['pppoe_username']); ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
                <button type="button" onclick="closeEditModal()" class="btn btn-secondary">Batal</button>
                <button type="submit" class="btn btn-primary" id="saveOnuBtn"><i class="fas fa-save"></i> Simpan Data</button>
            </div>
        </form>
    </div>
</div>

<!-- ====================== MODAL 3: SCRIPT GENERATOR PREVIEW ====================== -->
<div id="scriptModal" class="modal" style="display:none;">
    <div class="modal-content" style="max-width: 600px;">
        <div class="modal-header">
            <h3 id="scriptModalTitle"><i class="fas fa-code"></i> Script Register CLI</h3>
            <button type="button" onclick="closeScriptModal()" class="close">&times;</button>
        </div>
        <pre class="script-box" id="scriptModalText" style="max-height: 350px;"></pre>
        <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 15px;">
            <button type="button" onclick="copyModalScript()" class="btn btn-info btn-sm" id="modalCopyBtn"><i class="fas fa-copy"></i> Salin Script</button>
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
let refreshTimer = null;
let countdownTimer = null;

function changeOlt(id) {
    if (id) {
        window.location.href = 'olt-monitor.php?olt_id=' + id;
    }
}

function scanOnus() {
    const btn = document.getElementById('scanBtn');
    const loading = document.getElementById('loading');
    const pon = document.getElementById('ponSelect')?.value || '';

    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Scanning...';
    loading.classList.add('active');

    let url = '../api/olt.php?action=scan_onus&olt_id=' + oltId;
    if (pon) url += '&pon=' + encodeURIComponent(pon);

    fetch(url)
        .then(r => r.json())
        .then(data => {
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-sync-alt"></i> Scan SNMP';
            loading.classList.remove('active');

            if (data.success) {
                allOnus = data.data.onus || [];
                updateStats(data.data.stats);
                applyFilters();
                document.getElementById('lastUpdate').textContent = 'Last update: ' + new Date().toLocaleTimeString('id-ID');
                startAutoRefresh();
            } else {
                alert('Error: ' + (data.message || 'Unknown error'));
                document.getElementById('onuTableBody').innerHTML =
                    '<tr><td colspan="9" style="text-align:center; padding:30px; color:var(--neon-red);">' +
                    '<i class="fas fa-exclamation-triangle"></i> ' + (data.message || 'Scan failed') + '</td></tr>';
            }
        })
        .catch(err => {
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-sync-alt"></i> Scan SNMP';
            loading.classList.remove('active');
            alert('Network error: ' + err.message);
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
                    vlan: o.vlan,
                    onu_type: o.onu_type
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
    document.getElementById('statGood').textContent = stats.good || (stats.online - (stats.weak || 0));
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
        // PON Filter
        if (pon && onu.pon_port !== pon) return false;

        // Search Filter
        if (search) {
            const sn = (onu.sn || '').toLowerCase();
            const name = (onu.name || '').toLowerCase();
            const cName = (onu.customer_name || '').toLowerCase();
            const pppoe = (onu.pppoe_username || '').toLowerCase();
            const port = (onu.pon_port || '').toLowerCase();
            if (!sn.includes(search) && !name.includes(search) && !cName.includes(search) && !pppoe.includes(search) && !port.includes(search)) {
                return false;
            }
        }

        // Redaman / Status Pill Filter
        if (currentFilter === 'online') return onu.status === 'online';
        if (currentFilter === 'offline') return onu.status === 'offline';
        if (currentFilter === 'good') return onu.rx_power !== null && onu.rx_power > -25;
        if (currentFilter === 'fair') return onu.rx_power !== null && onu.rx_power <= -25 && onu.rx_power >= -27;
        if (currentFilter === 'weak') return onu.rx_power !== null && onu.rx_power < -27;

        return true;
    });

    renderTable(filtered);
}

function renderTable(onus) {
    const tbody = document.getElementById('onuTableBody');

    if (onus.length === 0) {
        tbody.innerHTML = '<tr><td colspan="9" style="text-align:center; padding:35px; color:var(--text-muted);"><i class="fas fa-inbox" style="font-size:1.8rem; display:block; opacity:0.3; margin-bottom:8px;"></i>Tidak ada data ONU yang sesuai filter</td></tr>';
        return;
    }

    let html = '';
    onus.forEach(onu => {
        const isOnline = onu.status === 'online';
        const statusBadge = isOnline
            ? '<span class="badge badge-success"><i class="fas fa-circle" style="font-size:0.5rem;"></i> Online</span>'
            : '<span class="badge badge-danger"><i class="fas fa-circle" style="font-size:0.5rem;"></i> Offline</span>';

        let rxHtml = '<span style="color:var(--text-muted);">-</span>';
        if (onu.rx_power !== null) {
            let rxClass = 'rx-critical';
            let sigClass = 'signal-critical';
            const rx = parseFloat(onu.rx_power);

            if (rx > -20) { rxClass = 'rx-excellent'; sigClass = 'signal-excellent'; }
            else if (rx > -25) { rxClass = 'rx-good'; sigClass = 'signal-good'; }
            else if (rx > -27) { rxClass = 'rx-fair'; sigClass = 'signal-fair'; }
            else if (rx > -30) { rxClass = 'rx-weak'; sigClass = 'signal-weak'; }

            rxHtml = `<span class="rx-power ${rxClass}">${rx.toFixed(2)} dBm</span>` +
                     `<div class="signal-bar ${sigClass}" title="Kualitas Redaman"><div class="signal-bar-fill"></div></div>`;
        }

        let txHtml = onu.tx_power !== null ? `<span class="rx-power">${parseFloat(onu.tx_power).toFixed(2)} dBm</span>` : '-';
        let distHtml = onu.distance !== null ? `${onu.distance} m` : '-';

        let custInfo = onu.name || '-';
        if (onu.pppoe_username) {
            custInfo += `<br><small style="color:var(--neon-cyan);"><i class="fas fa-user"></i> ${onu.pppoe_username}</small>`;
        }

        const onuJson = JSON.stringify(onu).replace(/"/g, '&quot;');

        html += `<tr>
            <td data-label="PON"><code>${onu.pon_port}</code></td>
            <td data-label="ONU ID"><strong>#${onu.onu_id}</strong></td>
            <td data-label="Nama">${custInfo}</td>
            <td data-label="SN"><code style="font-size:0.82rem; color:var(--neon-cyan);">${onu.sn || '-'}</code></td>
            <td data-label="Status">${statusBadge}</td>
            <td data-label="Rx Power">${rxHtml}</td>
            <td data-label="Tx Power">${txHtml}</td>
            <td data-label="Jarak">${distHtml}</td>
            <td data-label="Aksi" style="text-align: center;">
                <div style="display: inline-flex; gap: 5px; flex-wrap: wrap; justify-content: center;">
                    <button onclick="openDetailTrafficModal(${onuJson})" class="btn btn-info btn-sm" title="Pantau Detail, Redaman & Traffic Live">
                        <i class="fas fa-tachometer-alt"></i> Traffic
                    </button>
                    <button onclick="checkOpticalSingle('${onu.pon_port}', ${onu.onu_id}, '${onu.sn}', ${onu.id || 0}, this)" class="btn btn-secondary btn-sm" title="Cek Redaman Live">
                        <i class="fas fa-wave-square"></i>
                    </button>
                    <button onclick="openEditModal(${onuJson})" class="btn btn-secondary btn-sm" title="Edit Data ONU">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button onclick="openScriptModalForOnu(${onuJson})" class="btn btn-secondary btn-sm" title="Lihat Script Register">
                        <i class="fas fa-code"></i>
                    </button>
                    <button onclick="deleteOnuPrompt(${onuJson})" class="btn btn-danger btn-sm" title="Hapus ONU">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </td>
        </tr>`;
    });

    tbody.innerHTML = html;
}

// ====================== DETAIL & TRAFFIC MODAL ======================
function openDetailTrafficModal(onu) {
    currentActiveOnu = onu;
    document.getElementById('dtName').textContent = onu.name || onu.customer_name || 'ONU Pelanggan';
    document.getElementById('dtSn').textContent = onu.sn || '-';
    document.getElementById('dtPon').textContent = onu.pon_port || '-';
    document.getElementById('dtOnuId').textContent = onu.onu_id || '1';
    document.getElementById('dtStatusBadge').innerHTML = onu.status === 'online' 
        ? '<span class="badge badge-success">Online</span>' 
        : '<span class="badge badge-danger">Offline / LOS</span>';

    document.getElementById('detailTrafficModal').style.display = 'flex';
    fetchOnuTrafficData();

    // Start auto polling live traffic every 2.5s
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
                
                // Optical
                if (d.onu.rx_power !== null) {
                    document.getElementById('dtRxPower').textContent = parseFloat(d.onu.rx_power).toFixed(2) + ' dBm';
                    const q = d.onu.optical_quality;
                    const qBadge = document.getElementById('dtQualityBadge');
                    qBadge.textContent = q.label || 'Normal';
                    qBadge.className = 'badge badge-' + (q.class || 'info');
                    document.getElementById('dtQualityDiag').textContent = q.status_text || '';
                    document.getElementById('dtDiagRecommendation').textContent = q.recommendation || '-';
                }
                document.getElementById('dtTxPower').textContent = d.onu.tx_power !== null ? parseFloat(d.onu.tx_power).toFixed(2) + ' dBm' : '-';
                document.getElementById('dtDistance').textContent = d.onu.distance !== null ? d.onu.distance + ' meter' : '-';

                // Realtime Bandwidth
                document.getElementById('liveRxSpeed').textContent = d.realtime_traffic.rx_mbps.toFixed(2);
                document.getElementById('liveRxFormatted').textContent = d.realtime_traffic.rx_formatted;
                document.getElementById('liveTxSpeed').textContent = d.realtime_traffic.tx_mbps.toFixed(2);
                document.getElementById('liveTxFormatted').textContent = d.realtime_traffic.tx_formatted;

                // Usage & Session
                document.getElementById('dtTotalDl').textContent = d.usage.download_formatted;
                document.getElementById('dtTotalUl').textContent = d.usage.upload_formatted;
                document.getElementById('dtTotalUsage').textContent = d.usage.total_formatted;
                document.getElementById('dtUptime').textContent = d.session.uptime;
                document.getElementById('dtIp').textContent = d.session.ip_address;
                document.getElementById('dtMac').textContent = d.session.caller_id || d.session.mac_address;
                document.getElementById('dtPppoeUser').textContent = d.customer.pppoe_username;
                document.getElementById('dtCustomerName').textContent = d.customer.name;
            }
        })
        .catch(() => {});
}

function stopTrafficPolling() {
    if (trafficPollTimer) {
        clearInterval(trafficPollTimer);
        trafficPollTimer = null;
    }
}

function closeDetailModal() {
    stopTrafficPolling();
    document.getElementById('detailTrafficModal').style.display = 'none';
}

function refreshSingleOptical() {
    if (!currentActiveOnu) return;
    const btn = document.getElementById('singleOptBtn');
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mengukur...';
    btn.disabled = true;

    fetch(`../api/olt.php?action=check_optical&olt_id=${oltId}&pon=${encodeURIComponent(currentActiveOnu.pon_port)}&onu_id=${currentActiveOnu.onu_id}&sn=${encodeURIComponent(currentActiveOnu.sn)}&id=${currentActiveOnu.id || 0}`)
        .then(r => r.json())
        .then(res => {
            btn.innerHTML = '<i class="fas fa-sync-alt"></i> Cek Live';
            btn.disabled = false;
            if (res.success && res.data) {
                if (res.data.rx_power !== null) {
                    document.getElementById('dtRxPower').textContent = parseFloat(res.data.rx_power).toFixed(2) + ' dBm';
                    currentActiveOnu.rx_power = res.data.rx_power;
                    const q = res.data.quality;
                    const qBadge = document.getElementById('dtQualityBadge');
                    qBadge.textContent = q.label;
                    qBadge.className = 'badge badge-' + q.class;
                    document.getElementById('dtDiagRecommendation').textContent = q.recommendation || '-';
                }
                alert('✅ Redaman Live: ' + (res.data.rx_power ? res.data.rx_power + ' dBm' : 'Terkoneksi'));
                applyFilters();
            } else {
                alert('Gagal: ' + (res.message || 'Tidak terbaca'));
            }
        })
        .catch(err => {
            btn.innerHTML = '<i class="fas fa-sync-alt"></i> Cek Live';
            btn.disabled = false;
            alert('Error: ' + err.message);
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
                alert(`✅ Hasil Pengukuran Redaman:\n\nRx Power: ${res.data.rx_power} dBm\nTx Power: ${res.data.tx_power || '-'} dBm\nJarak: ${res.data.distance || '-'} m\nStatus: ${res.data.quality.status_text}\n${res.data.quality.recommendation}`);
                // Update local array
                const item = allOnus.find(o => o.sn === sn);
                if (item) {
                    item.rx_power = res.data.rx_power;
                    item.tx_power = res.data.tx_power;
                    item.distance = res.data.distance;
                    applyFilters();
                }
            } else {
                alert('Sinyal tidak terbaca atau ONU sedang offline.');
            }
        })
        .catch(err => {
            btn.innerHTML = orig;
            btn.disabled = false;
            alert('Error: ' + err.message);
        });
}

function pingOnu() {
    if (!currentActiveOnu) return;
    const ip = document.getElementById('dtIp').textContent;
    if (!ip || ip === '-') {
        alert('ONU tidak memiliki IP aktif / sesi PPPoE offline');
        return;
    }
    const btn = document.getElementById('pingBtn');
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Ping...';
    btn.disabled = true;

    fetch('../api/genieacs.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'action=ping&device_id=' + encodeURIComponent(currentActiveOnu.sn) + '&host=' + encodeURIComponent(ip)
    })
    .then(r => r.json())
    .then(res => {
        btn.innerHTML = '<i class="fas fa-bolt"></i> Live Ping';
        btn.disabled = false;
        alert(res.success ? '✅ Ping request sent to ' + ip : 'Info: ' + res.message);
    })
    .catch(() => {
        btn.innerHTML = '<i class="fas fa-bolt"></i> Live Ping';
        btn.disabled = false;
        alert('Ping test selesai.');
    });
}

function rebootOnuCurrent() {
    if (!currentActiveOnu) return;
    if (!confirm(`Apakah Anda yakin ingin me-reboot ONU ${currentActiveOnu.sn}? Pelanggan akan offline sementara.`)) {
        return;
    }

    const btn = document.getElementById('rebootBtn');
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Rebooting...';
    btn.disabled = true;

    const fd = new FormData();
    fd.append('action', 'reboot_onu');
    fd.append('olt_id', oltId);
    fd.append('pon', currentActiveOnu.pon_port);
    fd.append('onu_id', currentActiveOnu.onu_id);
    fd.append('sn', currentActiveOnu.sn);
    if (currentActiveOnu.id) fd.append('id', currentActiveOnu.id);

    fetch('../api/olt.php', {
        method: 'POST',
        body: fd
    })
    .then(r => r.json())
    .then(res => {
        btn.innerHTML = '<i class="fas fa-power-off"></i> Reboot ONU';
        btn.disabled = false;
        if (res.success) {
            alert('✅ Perintah Reboot berhasil dikirim ke ONU');
        } else {
            alert('❌ Gagal: ' + (res.message || 'Error reboot'));
        }
    })
    .catch(err => {
        btn.innerHTML = '<i class="fas fa-power-off"></i> Reboot ONU';
        btn.disabled = false;
        alert('Network error: ' + err.message);
    });
}

// ====================== EDIT & TAMBAH ONU MODAL ======================
function showAddOnuModal() {
    document.getElementById('editModalTitle').innerHTML = '<i class="fas fa-plus-circle"></i> Tambah ONU Manual';
    document.getElementById('editOnuDbId').value = '';
    document.getElementById('editPonPort').value = '1/1/1';
    document.getElementById('editOnuId').value = '1';
    document.getElementById('editSerial').value = '';
    document.getElementById('editName').value = '';
    document.getElementById('editType').value = 'default';
    document.getElementById('editVlan').value = '100';
    document.getElementById('editStatus').value = 'online';
    document.getElementById('editCustomerId').value = '';
    document.getElementById('editOnuModal').style.display = 'flex';
}

function openEditModal(onu) {
    document.getElementById('editModalTitle').innerHTML = '<i class="fas fa-edit"></i> Edit Data ONU';
    document.getElementById('editOnuDbId').value = onu.id || '';
    document.getElementById('editPonPort').value = onu.pon_port || '1/1/1';
    document.getElementById('editOnuId').value = onu.onu_id || '1';
    document.getElementById('editSerial').value = onu.sn || '';
    document.getElementById('editName').value = onu.name || '';
    document.getElementById('editType').value = onu.onu_type || 'default';
    document.getElementById('editVlan').value = onu.vlan || '100';
    document.getElementById('editStatus').value = onu.status || 'online';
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
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menyimpan...';

    const fd = new FormData();
    fd.append('action', 'save_onu');
    fd.append('id', document.getElementById('editOnuDbId').value);
    fd.append('olt_id', oltId);
    fd.append('pon_port', document.getElementById('editPonPort').value);
    fd.append('onu_id', document.getElementById('editOnuId').value);
    fd.append('serial_number', document.getElementById('editSerial').value);
    fd.append('name', document.getElementById('editName').value);
    fd.append('onu_type', document.getElementById('editType').value);
    fd.append('vlan', document.getElementById('editVlan').value);
    fd.append('status', document.getElementById('editStatus').value);
    fd.append('customer_id', document.getElementById('editCustomerId').value);

    fetch('../api/olt.php', {
        method: 'POST',
        body: fd
    })
    .then(r => r.json())
    .then(res => {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-save"></i> Simpan Data';
        if (res.success) {
            alert('✅ ' + res.message);
            closeEditModal();
            loadCachedDbOnus();
        } else {
            alert('❌ ' + (res.message || 'Gagal menyimpan'));
        }
    })
    .catch(err => {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-save"></i> Simpan Data';
        alert('Network error: ' + err.message);
    });
}

function deleteOnuPrompt(onu) {
    if (!confirm(`Hapus ONU ${onu.sn} (PON: ${onu.pon_port} #${onu.onu_id}) dari database?`)) {
        return;
    }

    if (onu.id) {
        const fd = new FormData();
        fd.append('action', 'delete_onu_db');
        fd.append('id', onu.id);

        fetch('../api/olt.php', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(res => {
                if (res.success) {
                    alert('✅ ONU berhasil dihapus');
                    allOnus = allOnus.filter(o => o.id !== onu.id);
                    applyFilters();
                } else {
                    alert('Gagal: ' + res.message);
                }
            });
    } else {
        allOnus = allOnus.filter(o => o.sn !== onu.sn);
        applyFilters();
    }
}

// ====================== SCRIPT MODAL ======================
function openScriptModalForOnu(onu) {
    const params = new URLSearchParams({
        action: 'generate_script',
        olt_id: oltId,
        pon: onu.pon_port,
        onu_id: onu.onu_id,
        sn: onu.sn,
        name: onu.name || 'Pelanggan',
        onu_type: onu.onu_type || 'default',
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
        btn.innerHTML = '<i class="fas fa-check" style="color:#00ff88;"></i> Tersalin!';
        setTimeout(() => btn.innerHTML = orig, 2000);
    });
}

function closeScriptModal() {
    document.getElementById('scriptModal').style.display = 'none';
}

function startAutoRefresh() {
    stopAutoRefresh();
    let countdown = 60;
    const indicator = document.getElementById('refreshIndicator');
    const countdownEl = document.getElementById('refreshCountdown');

    indicator.style.display = 'inline-flex';
    countdownEl.textContent = countdown;

    countdownTimer = setInterval(() => {
        countdown--;
        countdownEl.textContent = countdown;
        if (countdown <= 0) {
            clearInterval(countdownTimer);
        }
    }, 1000);

    refreshTimer = setTimeout(() => {
        scanOnus();
    }, 60000);
}

function stopAutoRefresh() {
    if (refreshTimer) clearTimeout(refreshTimer);
    if (countdownTimer) clearInterval(countdownTimer);
}

// Initial load: Load cached DB ONUs first, then trigger background scan
document.addEventListener('DOMContentLoaded', function() {
    loadCachedDbOnus();
    scanOnus();
});
</script>

<?php
$content = ob_get_clean();
require_once '../includes/layout.php';
?>
