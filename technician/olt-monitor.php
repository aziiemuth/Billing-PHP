<?php
/**
 * ONU Monitoring - Real-time ONU status from OLT via SNMP
 */


require_once '../includes/auth.php';
requireTechnicianLogin();

require_once '../includes/olt_brands.php';

$pageTitle = 'ONU Monitoring';

$devices = getAllOltDevices();
$selectedOltId = (int)($_GET['olt_id'] ?? 0);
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
.btn { padding: 10px 18px; border-radius: 8px; border: none; cursor: pointer; color: var(--btn-text); display: inline-flex; align-items: center; justify-content: center; gap: 8px; font-weight: 600; font-size: 0.9rem; transition: all 0.2s; }
.btn:disabled { opacity: 0.5; cursor: not-allowed; }
.btn-primary { background: var(--neon-cyan); color: var(--btn-text); }
.btn-primary:hover:not(:disabled) { filter: brightness(1.1); transform: translateY(-1px); }

/* Badges */
.badge { display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px; border-radius: 20px; font-size: 0.75rem; font-weight: 600; }
.badge-success { background: rgba(0,255,136,0.15); color: var(--neon-green); }
.badge-danger { background: rgba(255,71,87,0.15); color: var(--neon-red); }
.badge-info { background: rgba(0,245,255,0.15); color: var(--neon-cyan); }

/* Table */
.table-responsive { overflow-x: auto; }
.data-table { width: 100%; border-collapse: collapse; }
.data-table th { text-align: left; padding: 12px 15px; color: var(--text-muted); font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 1px solid var(--border-color); white-space: nowrap; }
.data-table td { padding: 12px 15px; border-bottom: 1px solid var(--border-color); font-size: 0.85rem; vertical-align: middle; }
.data-table tr:last-child td { border-bottom: none; }
.data-table tbody tr:hover { background: rgba(255,255,255,0.02); }
code { font-family: 'JetBrains Mono', 'Courier New', monospace; background: rgba(255,255,255,0.06); padding: 2px 6px; border-radius: 4px; font-size: 0.85em; }

/* OLT brand badge */
.olt-brand-badge { display: inline-block; padding: 2px 8px; border-radius: 5px; font-size: 0.7rem; font-weight: 700; color: #fff; letter-spacing: 0.5px; text-transform: uppercase; }

    .monitor-toolbar {
        display: flex;
        gap: 12px;
        align-items: center;
        flex-wrap: wrap;
        margin-bottom: 20px;
    }
    .monitor-toolbar select {
        min-width: 200px;
    }
    .stats-row {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
        gap: 12px;
        margin-bottom: 20px;
    }
    .stats-row .stat-card {
        background: var(--bg-card);
        border: 1px solid var(--border-color);
        border-radius: var(--border-radius-md);
        padding: 18px;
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
    }
    .onu-loading.active { display: block; }
    .onu-loading i { font-size: 2rem; margin-bottom: 10px; }

    .signal-bar {
        display: inline-block;
        width: 60px;
        height: 8px;
        background: rgba(255,255,255,0.1);
        border-radius: 4px;
        overflow: hidden;
        vertical-align: middle;
        margin-left: 5px;
    }
    .signal-bar-fill {
        height: 100%;
        border-radius: 4px;
        transition: width 0.3s;
    }
    .signal-excellent .signal-bar-fill { background: var(--neon-green); width: 100%; }
    .signal-good .signal-bar-fill { background: var(--neon-green); width: 75%; }
    .signal-fair .signal-bar-fill { background: var(--neon-orange); width: 50%; }
    .signal-weak .signal-bar-fill { background: var(--neon-red); width: 25%; }

    .rx-power { font-family: 'JetBrains Mono', monospace; font-size: 0.85rem; }
    .rx-good { color: var(--neon-green); }
    .rx-fair { color: var(--neon-orange); }
    .rx-weak { color: var(--neon-red); }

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

    /* Responsive: card-style table on mobile */
    @media (max-width: 768px) {
        .data-table thead { display: none; }
        .data-table tr { display: block; margin-bottom: 12px; border: 1px solid var(--border-color); border-radius: 10px; padding: 10px; background: var(--bg-card); }
        .data-table td { display: flex; justify-content: space-between; padding: 6px 10px; border-bottom: 1px solid rgba(255,255,255,0.03); font-size: 0.82rem; }
        .data-table td::before { content: attr(data-label); font-weight: 600; color: var(--text-muted); margin-right: 10px; white-space: nowrap; }
        .data-table td:last-child { border-bottom: none; }
        .stats-row { grid-template-columns: repeat(2, 1fr); }
    }
</style>
</head>
<body>
<div class="header">
    <a href="dashboard.php" class="back-btn"><i class="fas fa-arrow-left"></i></a>
    <h2 style="font-size:1.2rem;">ONU Monitoring</h2>
</div>
<div class="container">

<!-- Toolbar -->
<div class="card" style="margin-bottom: 20px;">
    <div class="card-body" style="padding: 15px;">
        <div class="monitor-toolbar">
            <div class="form-group" style="margin: 0; flex: 1; min-width: 200px;">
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
            <div class="form-group" style="margin: 0;">
                <select id="ponSelect" class="form-control" onchange="filterByPon(this.value)">
                    <option value="">Semua PON</option>
                    <?php foreach ($ponPorts as $port): ?>
                        <option value="<?php echo $port; ?>">PON <?php echo $port; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>

            <?php if ($selectedOlt): ?>
            <button onclick="scanOnus()" class="btn btn-primary" id="scanBtn">
                <i class="fas fa-sync-alt"></i> Scan SNMP
            </button>
            <div class="auto-refresh-indicator" id="refreshIndicator" style="display: none;">
                <div class="pulse"></div>
                <span>Auto-refresh: <span id="refreshCountdown">30</span>s</span>
            </div>
            <?php endif; ?>
        </div>

        <?php if ($selectedOlt): ?>
        <div class="filter-bar">
            <span style="color: var(--text-muted); font-size: 0.8rem;">Filter:</span>
            <button class="filter-pill active" onclick="filterStatus('all', this)">Semua</button>
            <button class="filter-pill" onclick="filterStatus('online', this)">🟢 Online</button>
            <button class="filter-pill" onclick="filterStatus('offline', this)">🔴 Offline</button>
            <button class="filter-pill" onclick="filterStatus('weak', this)">🟡 Weak Signal</button>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php if ($selectedOlt): ?>
<!-- Stats -->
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
        <div class="stat-label"><i class="fas fa-times-circle"></i> Offline</div>
    </div>
    <div class="stat-card stat-weak">
        <div class="stat-value" id="statWeak">-</div>
        <div class="stat-label"><i class="fas fa-exclamation-triangle"></i> Weak Signal</div>
    </div>
</div>

<!-- ONU Table -->
<div class="card">
    <div class="card-header">
        <h3 class="card-title">
            <i class="fas fa-list"></i> 
            ONU List - <?php echo htmlspecialchars($selectedOlt['name']); ?>
            <span class="olt-brand-badge" style="background: <?php echo getOltBrandBadgeClass($selectedOlt['brand']); ?>; margin-left: 8px;">
                <?php echo strtoupper($selectedOlt['brand']); ?>
            </span>
        </h3>
        <span id="lastUpdate" style="color: var(--text-muted); font-size: 0.8rem;"></span>
    </div>
    <div class="onu-table-wrap">
        <div class="onu-loading" id="loading">
            <i class="fas fa-spinner fa-spin"></i>
            <div>Scanning ONU via SNMP...</div>
            <small>Ini mungkin memakan waktu beberapa detik</small>
        </div>
        <div class="table-responsive">
            <table class="data-table" id="onuTable">
                <thead>
                    <tr>
                        <th>PON Port</th>
                        <th>ONU ID</th>
                        <th>Nama</th>
                        <th>Serial Number</th>
                        <th>Status</th>
                        <th>Rx Power</th>
                        <th>Tx Power</th>
                        <th>Distance</th>
                    </tr>
                </thead>
                <tbody id="onuTableBody">
                    <tr>
                        <td colspan="8" style="text-align: center; padding: 40px; color: var(--text-muted);">
                            Klik "Scan SNMP" untuk memulai scanning ONU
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
        <p style="color: var(--text-muted);">Pilih OLT dari dropdown di atas untuk memulai monitoring ONU</p>
        <?php if (empty($devices)): ?>
            <a href="olt-devices.php" class="btn btn-primary" style="margin-top: 15px;">
                <i class="fas fa-plus"></i> Tambah OLT Device Dulu
            </a>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<?php if ($selectedOlt): ?>
<script>
const oltId = <?php echo $selectedOltId; ?>;
let allOnus = [];
let currentFilter = 'all';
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
                renderTable(allOnus);
                document.getElementById('lastUpdate').textContent = 'Last update: ' + new Date().toLocaleTimeString('id-ID');
                startAutoRefresh();
            } else {
                alert('Error: ' + (data.message || 'Unknown error'));
                document.getElementById('onuTableBody').innerHTML =
                    '<tr><td colspan="8" style="text-align:center; padding:30px; color:var(--neon-red);">' +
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

function updateStats(stats) {
    document.getElementById('statTotal').textContent = stats.total || 0;
    document.getElementById('statOnline').textContent = stats.online || 0;
    document.getElementById('statOffline').textContent = stats.offline || 0;
    document.getElementById('statWeak').textContent = stats.weak || 0;
}

function renderTable(onus) {
    const tbody = document.getElementById('onuTableBody');

    let filtered = onus;
    if (currentFilter === 'online') {
        filtered = onus.filter(o => o.status === 'online');
    } else if (currentFilter === 'offline') {
        filtered = onus.filter(o => o.status === 'offline');
    } else if (currentFilter === 'weak') {
        filtered = onus.filter(o => o.rx_power !== null && o.rx_power < -27);
    }

    if (filtered.length === 0) {
        tbody.innerHTML = '<tr><td colspan="8" style="text-align:center; padding:30px; color:var(--text-muted);">Tidak ada ONU ditemukan</td></tr>';
        return;
    }

    let html = '';
    filtered.forEach(onu => {
        const statusBadge = onu.status === 'online'
            ? '<span class="badge badge-success"><i class="fas fa-circle" style="font-size:0.5rem;"></i> Online</span>'
            : '<span class="badge badge-danger"><i class="fas fa-circle" style="font-size:0.5rem;"></i> Offline</span>';

        let rxHtml = '-';
        if (onu.rx_power !== null) {
            const rxClass = onu.rx_power > -25 ? 'rx-good' : (onu.rx_power > -27 ? 'rx-fair' : 'rx-weak');
            const sigClass = onu.rx_power > -20 ? 'signal-excellent' : (onu.rx_power > -25 ? 'signal-good' : (onu.rx_power > -27 ? 'signal-fair' : 'signal-weak'));
            rxHtml = '<span class="rx-power ' + rxClass + '">' + onu.rx_power + ' dBm</span>' +
                     '<div class="signal-bar ' + sigClass + '"><div class="signal-bar-fill"></div></div>';
        }

        let txHtml = onu.tx_power !== null ? '<span class="rx-power">' + onu.tx_power + ' dBm</span>' : '-';
        let distHtml = onu.distance !== null ? onu.distance + ' m' : '-';

        html += '<tr>' +
            '<td data-label="PON"><code>' + onu.pon_port + '</code></td>' +
            '<td data-label="ONU ID">' + onu.onu_id + '</td>' +
            '<td data-label="Nama">' + (onu.name || '<span style="color:var(--text-muted);">-</span>') + '</td>' +
            '<td data-label="SN"><code style="font-size:0.8rem;">' + (onu.sn || '-') + '</code></td>' +
            '<td data-label="Status">' + statusBadge + '</td>' +
            '<td data-label="Rx Power">' + rxHtml + '</td>' +
            '<td data-label="Tx Power">' + txHtml + '</td>' +
            '<td data-label="Distance">' + distHtml + '</td>' +
            '</tr>';
    });

    tbody.innerHTML = html;
}

function filterStatus(status, btn) {
    currentFilter = status;
    document.querySelectorAll('.filter-pill').forEach(p => p.classList.remove('active'));
    btn.classList.add('active');
    renderTable(allOnus);
}

function filterByPon(pon) {
    // Re-scan with PON filter
    if (pon) {
        scanOnus();
    } else {
        scanOnus();
    }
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

// Initial load: try to load cached data first
document.addEventListener('DOMContentLoaded', function() {
    // Auto-scan on page load
    scanOnus();
});
</script>
<?php endif; ?>

</div>


<script>
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function() {
            navigator.serviceWorker.register('../sw.js');
        });
    }
</script>
</body>
</html>
