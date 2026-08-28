<?php
/**
 * ONU Provisioning & Script Generator - Teknisi
 */

require_once '../includes/auth.php';
requireTechnicianLogin();

require_once '../includes/olt_brands.php';

$pageTitle = 'ONU Provisioning & Script Generator';

$devices = getActiveOltDevices();
$customers = fetchAll("SELECT id, name, pppoe_username, phone FROM customers ORDER BY name ASC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ONU Provisioning & Script - Teknisi</title>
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
.card { background: var(--bg-card); border-radius: var(--border-radius-md); border: 1px solid var(--border-color); margin-bottom: 20px; padding: 0; backdrop-filter: var(--backdrop-blur); overflow: hidden; }
.card-header { display: flex; justify-content: space-between; align-items: center; padding: 15px 18px; border-bottom: 1px solid var(--border-color); }
.card-title { font-size: 1rem; font-weight: 600; display: flex; align-items: center; gap: 8px; }
.card-body { padding: 18px; }

/* Form */
.form-group { margin-bottom: 15px; }
.form-label { display: block; margin-bottom: 5px; color: var(--text-secondary); font-size: 0.85rem; }
.form-control { width: 100%; padding: 10px 12px; background: var(--bg-input); border: 1px solid var(--border-color); color: var(--text-primary); border-radius: 8px; font-size: 0.9rem; transition: border-color 0.2s; }
.form-control:focus { outline: none; border-color: var(--neon-cyan); }
select.form-control { appearance: auto; }

/* Buttons */
.btn { padding: 10px 18px; border-radius: 8px; border: none; cursor: pointer; color: var(--text-primary); display: inline-flex; align-items: center; justify-content: center; gap: 8px; font-weight: 600; font-size: 0.9rem; transition: all 0.2s; }
.btn:disabled { opacity: 0.5; cursor: not-allowed; }
.btn-info { background: var(--neon-cyan); color: #000; font-weight: bold; }
.btn-info:hover:not(:disabled) { filter: brightness(1.1); transform: translateY(-1px); }
.btn-success { background: var(--neon-green); color: #000; font-weight: bold; }
.btn-success:hover:not(:disabled) { filter: brightness(1.1); transform: translateY(-1px); }
.btn-secondary { background: rgba(255,255,255,0.1); color: var(--text-primary); border: 1px solid var(--border-color); }
.btn-secondary:hover { background: rgba(255,255,255,0.2); }
.btn-sm { padding: 6px 12px; font-size: 0.8rem; }

/* Badges */
.badge { display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px; border-radius: 20px; font-size: 0.75rem; font-weight: 600; }
.badge-success { background: rgba(0,255,136,0.15); color: var(--neon-green); }
.badge-danger { background: rgba(255,71,87,0.15); color: var(--neon-red); }
.badge-info { background: rgba(0,245,255,0.15); color: var(--neon-cyan); }

.provision-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}
@media (max-width: 992px) {
    .provision-grid { grid-template-columns: 1fr; }
}
.cli-output {
    background: #090d16;
    color: #c9d1d9;
    font-family: 'JetBrains Mono', 'Courier New', monospace;
    font-size: 0.8rem;
    padding: 15px;
    border-radius: 8px;
    border: 1px solid rgba(255,255,255,0.08);
    max-height: 380px;
    overflow-y: auto;
    white-space: pre-wrap;
    word-break: break-all;
    line-height: 1.6;
}
.cli-output .cmd { color: #58a6ff; }
.cli-output .success { color: #3fb950; font-weight: bold; }
.cli-output .error { color: #f85149; font-weight: bold; }
.cli-output .info { color: #d29922; }

.script-box {
    background: #090d16;
    color: #38ef7d;
    font-family: 'JetBrains Mono', 'Courier New', monospace;
    font-size: 0.82rem;
    padding: 15px;
    border-radius: 8px;
    border: 1px solid rgba(0, 245, 255, 0.2);
    max-height: 380px;
    overflow-y: auto;
    white-space: pre-wrap;
    word-break: break-all;
    line-height: 1.6;
}

.uncfg-list {
    list-style: none;
    padding: 0;
    margin: 0;
    max-height: 250px;
    overflow-y: auto;
}
.uncfg-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 12px 15px;
    border: 1px solid var(--border-color);
    border-radius: 10px;
    margin-bottom: 8px;
    background: var(--bg-card);
    transition: all 0.2s;
    cursor: pointer;
}
.uncfg-item:hover {
    border-color: var(--neon-cyan);
    background: rgba(0, 245, 255, 0.05);
}
.uncfg-item.selected {
    border-color: var(--neon-green);
    background: rgba(0, 255, 136, 0.08);
}
.uncfg-sn {
    font-family: monospace;
    font-size: 0.9rem;
    font-weight: 600;
    color: var(--neon-cyan);
}
.uncfg-meta {
    font-size: 0.75rem;
    color: var(--text-muted);
}

.step-indicator {
    display: flex;
    gap: 0;
    margin-bottom: 25px;
}
.step {
    flex: 1;
    text-align: center;
    padding: 12px;
    background: var(--bg-card);
    border: 1px solid var(--border-color);
    color: var(--text-muted);
    font-size: 0.85rem;
    position: relative;
    transition: all 0.3s;
}
.step:first-child { border-radius: 10px 0 0 10px; }
.step:last-child { border-radius: 0 10px 10px 0; }
.step.active {
    background: rgba(0, 245, 255, 0.1);
    border-color: var(--neon-cyan);
    color: var(--neon-cyan);
    font-weight: 600;
}
.step.done {
    background: rgba(0, 255, 136, 0.1);
    border-color: var(--neon-green);
    color: var(--neon-green);
}

.tab-btn-group {
    display: flex;
    gap: 6px;
    margin-bottom: 15px;
    background: rgba(0,0,0,0.25);
    padding: 5px;
    border-radius: 10px;
    border: 1px solid var(--border-color);
    overflow-x: auto;
}
.tab-btn {
    flex: 1;
    padding: 8px 10px;
    border: none;
    background: transparent;
    color: var(--text-muted);
    border-radius: 7px;
    font-size: 0.8rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    white-space: nowrap;
}
.tab-btn:hover:not(.active) {
    color: var(--text-primary);
    background: rgba(255,255,255,0.05);
}
.tab-btn.active {
    background: var(--neon-cyan);
    color: #000;
    box-shadow: 0 2px 8px rgba(0, 245, 255, 0.3);
}
.tab-badge {
    background: rgba(255, 255, 255, 0.15);
    color: var(--text-primary);
    padding: 1px 7px;
    border-radius: 12px;
    font-size: 0.75rem;
    font-weight: 700;
    display: inline-block;
    line-height: 1.2;
}
.tab-btn.active .tab-badge {
    background: rgba(0, 0, 0, 0.25);
    color: #000;
}

.adv-accordion {
    background: rgba(0,0,0,0.2);
    border: 1px dashed var(--border-color);
    border-radius: 8px;
    padding: 12px;
    margin-top: 15px;
    margin-bottom: 15px;
}
.adv-toggle {
    display: flex;
    justify-content: space-between;
    align-items: center;
    cursor: pointer;
    font-size: 0.85rem;
    color: var(--neon-cyan);
    font-weight: 600;
}
</style>
</head>
<body>
<div class="header">
    <a href="dashboard.php" class="back-btn"><i class="fas fa-arrow-left"></i></a>
    <h2 style="font-size:1.2rem;">ONU Provisioning & Script Generator</h2>
</div>
<div class="container">

<!-- Steps Indicator -->
<div class="step-indicator">
    <div class="step active" id="step1"><i class="fas fa-server"></i> 1. Pilih OLT</div>
    <div class="step" id="step2"><i class="fas fa-search"></i> 2. Scan Uncfg</div>
    <div class="step" id="step3"><i class="fas fa-file-code"></i> 3. Generate / Push</div>
</div>

<div class="provision-grid">
    <!-- Left Panel: Configuration -->
    <div>
        <div class="card" id="configCard">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-sliders-h"></i> Form Provisioning</h3>
            </div>
            <div class="card-body">
                <div class="form-group">
                    <label class="form-label">OLT Device *</label>
                    <select id="oltSelect" class="form-control" onchange="onOltChange()">
                        <option value="">-- Pilih OLT Device --</option>
                        <?php foreach ($devices as $d): ?>
                            <option value="<?php echo $d['id']; ?>" 
                                    data-brand="<?php echo $d['brand']; ?>" 
                                    data-pon="<?php echo $d['total_pon']; ?>"
                                    data-pontype="<?php echo $d['pon_type'] ?? 'gpon'; ?>"
                                    data-host="<?php echo htmlspecialchars($d['host']); ?>">
                                <?php echo htmlspecialchars($d['name']); ?> (<?php echo strtoupper($d['brand']); ?> - <?php echo strtoupper($d['pon_type'] ?? 'GPON'); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 12px;">
                    <div class="form-group">
                        <label class="form-label">PON Port *</label>
                        <select id="ponSelect" class="form-control" disabled onchange="onInputChange()">
                            <option value="">-- Pilih OLT dulu --</option>
                        </select>
                    </div>
                    <div class="form-group" style="display: flex; align-items: flex-end;">
                        <button type="button" onclick="scanUnconfigured()" class="btn btn-info" id="scanUncfgBtn" disabled style="width: 100%; white-space: nowrap;">
                            <i class="fas fa-search"></i> Scan
                        </button>
                    </div>
                </div>

                <hr style="border-color: var(--border-color); margin: 15px 0;">

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <div class="form-group">
                        <label class="form-label">ONU ID *</label>
                        <input type="number" id="onuId" class="form-control" min="1" value="1" placeholder="1" oninput="onInputChange()">
                    </div>
                    <div class="form-group">
                        <label class="form-label">VLAN ID *</label>
                        <input type="number" id="vlan" class="form-control" value="100" min="1" max="4094" oninput="onInputChange()">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Serial Number (SN) / MAC *</label>
                    <div style="display: flex; gap: 8px;">
                        <input type="text" id="serialNumber" class="form-control" required placeholder="Contoh: ZTEGC1234567" oninput="onInputChange()">
                        <button type="button" class="btn btn-secondary" onclick="pasteClipboard()" title="Paste"><i class="fas fa-paste"></i></button>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <div class="form-group">
                        <label class="form-label">Nama / Deskripsi</label>
                        <input type="text" id="onuName" class="form-control" placeholder="Pelanggan-001" oninput="onInputChange()">
                    </div>
                    <div class="form-group">
                        <label class="form-label">ONU Type / Model</label>
                        <input type="text" id="onuType" class="form-control" value="default" placeholder="default, F609, HG8245" oninput="onInputChange()">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Link ke Pelanggan</label>
                    <select id="customerSelect" class="form-control" onchange="onCustomerChange()">
                        <option value="">-- Tidak di-link --</option>
                        <?php foreach ($customers as $c): ?>
                            <option value="<?php echo $c['id']; ?>" data-name="<?php echo htmlspecialchars($c['name']); ?>" data-username="<?php echo htmlspecialchars($c['pppoe_username']); ?>">
                                <?php echo htmlspecialchars($c['name']); ?> (<?php echo htmlspecialchars($c['pppoe_username']); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Advanced Accordion -->
                <div class="adv-accordion">
                    <div class="adv-toggle" onclick="toggleAdvanced()">
                        <span><i class="fas fa-cogs"></i> Pengaturan Profile Lanjutan</span>
                        <i class="fas fa-chevron-down" id="advIcon"></i>
                    </div>
                    <div id="advContent" style="display: none; margin-top: 12px;">
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                            <div class="form-group" style="margin-bottom: 8px;">
                                <label class="form-label">Mode Layanan</label>
                                <select id="onuMode" class="form-control" onchange="onInputChange()">
                                    <option value="bridge">Bridge (PPPoE di Router)</option>
                                    <option value="pppoe">PPPoE di ONT</option>
                                </select>
                            </div>
                            <div class="form-group" style="margin-bottom: 8px;">
                                <label class="form-label">Line Profile / TCONT</label>
                                <input type="text" id="lineProfile" class="form-control" value="1" oninput="onInputChange()">
                            </div>
                        </div>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                            <div class="form-group" style="margin-bottom: 8px;">
                                <label class="form-label">Service Profile / GEM</label>
                                <input type="text" id="srvProfile" class="form-control" value="1" oninput="onInputChange()">
                            </div>
                            <div class="form-group" style="margin-bottom: 8px;">
                                <label class="form-label">Service Port ID</label>
                                <input type="number" id="servicePort" class="form-control" placeholder="Auto" oninput="onInputChange()">
                            </div>
                        </div>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-top: 20px;">
                    <button type="button" onclick="generateScript()" class="btn btn-info" id="genScriptBtn" style="width: 100%;">
                        <i class="fas fa-code"></i> Generate Script
                    </button>
                    <button type="button" onclick="provisionOnu()" class="btn btn-success" id="provisionBtn" style="width: 100%;">
                        <i class="fas fa-rocket"></i> Register ke OLT
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Panel: Results -->
    <div>
        <div class="tab-btn-group">
            <button type="button" class="tab-btn active" id="tabScriptBtn" onclick="switchTab('script')">
                <i class="fas fa-file-code"></i> Script Register
            </button>
            <button type="button" class="tab-btn" id="tabUncfgBtn" onclick="switchTab('uncfg')">
                <i class="fas fa-search"></i> Unconfigured <span class="tab-badge" id="uncfgCount">0</span>
            </button>
            <button type="button" class="tab-btn" id="tabCliBtn" onclick="switchTab('cli')">
                <i class="fas fa-terminal"></i> Terminal CLI
            </button>
        </div>

        <!-- Script Generator Tab -->
        <div class="card" id="cardScript">
            <div class="card-header">
                <h3 class="card-title" id="scriptTitle"><i class="fas fa-code"></i> Preview Script CLI</h3>
                <div style="display: flex; gap: 6px;">
                    <button type="button" onclick="copyScript()" class="btn btn-secondary btn-sm" id="copyBtn"><i class="fas fa-copy"></i> Salin</button>
                    <button type="button" onclick="downloadScript()" class="btn btn-secondary btn-sm" title="Unduh"><i class="fas fa-download"></i></button>
                </div>
            </div>
            <div class="card-body" style="padding: 0;">
                <pre class="script-box" id="scriptOutput">-- Pilih OLT dan isi formulir untuk meng-generate script CLI register --</pre>
            </div>
        </div>

        <!-- Unconfigured ONUs Tab -->
        <div class="card" id="cardUncfg" style="display: none;">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-question-circle"></i> Unconfigured ONUs</h3>
                <button onclick="scanUnconfigured()" class="btn btn-info btn-sm"><i class="fas fa-sync-alt"></i> Rescan</button>
            </div>
            <div class="card-body">
                <div id="uncfgLoading" style="display: none; text-align: center; padding: 30px;">
                    <i class="fas fa-spinner fa-spin" style="font-size: 1.5rem; color: var(--neon-cyan);"></i>
                    <div style="color: var(--text-muted); margin-top: 10px;">Scanning unconfigured ONU via Telnet...</div>
                </div>
                <ul class="uncfg-list" id="uncfgList">
                    <li style="text-align: center; padding: 30px; color: var(--text-muted);">
                        <i class="fas fa-search" style="font-size: 1.5rem; opacity: 0.3; display: block; margin-bottom: 10px;"></i>
                        Pilih OLT dan klik "Scan" untuk mendeteksi ONT baru
                    </li>
                </ul>
            </div>
        </div>

        <!-- CLI Output Terminal Tab -->
        <div class="card" id="cardCli" style="display: none;">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-terminal"></i> Terminal CLI Output</h3>
                <button onclick="clearOutput()" class="btn btn-secondary btn-sm"><i class="fas fa-eraser"></i> Clear</button>
            </div>
            <div class="card-body" style="padding: 0;">
                <div class="cli-output" id="cliOutput">Menunggu eksekusi perintah...</div>
            </div>
        </div>
    </div>
</div>

<script>
let currentBrand = '';
let currentPonType = 'gpon';
let currentOltId = 0;
let generatedScriptText = '';

function switchTab(tab) {
    document.getElementById('cardScript').style.display = tab === 'script' ? 'block' : 'none';
    document.getElementById('cardUncfg').style.display = tab === 'uncfg' ? 'block' : 'none';
    document.getElementById('cardCli').style.display = tab === 'cli' ? 'block' : 'none';

    document.getElementById('tabScriptBtn').classList.toggle('active', tab === 'script');
    document.getElementById('tabUncfgBtn').classList.toggle('active', tab === 'uncfg');
    document.getElementById('tabCliBtn').classList.toggle('active', tab === 'cli');
}

function toggleAdvanced() {
    const el = document.getElementById('advContent');
    const icon = document.getElementById('advIcon');
    if (el.style.display === 'none') {
        el.style.display = 'block';
        icon.className = 'fas fa-chevron-up';
    } else {
        el.style.display = 'none';
        icon.className = 'fas fa-chevron-down';
    }
}

function onOltChange() {
    const select = document.getElementById('oltSelect');
    const option = select.options[select.selectedIndex];
    currentOltId = parseInt(select.value) || 0;
    currentBrand = option?.dataset?.brand || '';
    currentPonType = option?.dataset?.pontype || 'gpon';
    const totalPon = parseInt(option?.dataset?.pon) || 8;

    const ponSelect = document.getElementById('ponSelect');
    ponSelect.innerHTML = '<option value="">-- Pilih PON Port --</option>';
    ponSelect.disabled = !currentOltId;
    document.getElementById('scanUncfgBtn').disabled = !currentOltId;

    if (currentOltId) {
        const ports = generatePonPorts(currentBrand, totalPon);
        ports.forEach(port => {
            const opt = document.createElement('option');
            opt.value = port;
            opt.textContent = 'PON ' + port;
            ponSelect.appendChild(opt);
        });

        if (ports.length > 0) {
            ponSelect.value = ports[0];
        }

        setStep(1);
        generateScript();
    }
}

function onCustomerChange() {
    const select = document.getElementById('customerSelect');
    const option = select.options[select.selectedIndex];
    if (option && select.value) {
        const name = option.dataset.name || '';
        document.getElementById('onuName').value = name;
        onInputChange();
    }
}

function onInputChange() {
    if (currentOltId) {
        generateScript();
    }
}

function generatePonPorts(brand, total) {
    const ports = [];
    for (let i = 1; i <= total; i++) {
        switch (brand) {
            case 'zte':    ports.push('1/1/' + i); break;
            case 'huawei': ports.push('0/0/' + i); break;
            case 'hioso':
            case 'hsgq':   ports.push('0/' + i); break;
            case 'vsol':   ports.push('1/1/' + i); break;
            case 'cdata':  ports.push('0/' + i); break;
            case 'bdcom':  ports.push('' + i); break;
            default:       ports.push('0/' + i);
        }
    }
    return ports;
}

function generateScript() {
    const pon = document.getElementById('ponSelect').value || '1/1/1';
    const onuId = document.getElementById('onuId').value || '1';
    const sn = document.getElementById('serialNumber').value || 'ZTEGC1234567';
    const name = document.getElementById('onuName').value || 'Pelanggan';
    const onuType = document.getElementById('onuType').value || 'default';
    const vlan = document.getElementById('vlan').value || '100';
    const mode = document.getElementById('onuMode').value || 'bridge';
    const lineProfile = document.getElementById('lineProfile').value || '1';
    const srvProfile = document.getElementById('srvProfile').value || '1';
    const servicePort = document.getElementById('servicePort').value || onuId;

    const select = document.getElementById('oltSelect');
    const option = select.options[select.selectedIndex];
    const brand = option?.dataset?.brand || currentBrand || 'zte';
    const ponType = option?.dataset?.pontype || currentPonType || 'gpon';

    const params = new URLSearchParams({
        action: 'generate_script',
        olt_id: currentOltId,
        brand: brand,
        pon_type: ponType,
        pon: pon,
        onu_id: onuId,
        sn: sn,
        name: name,
        onu_type: onuType,
        vlan: vlan,
        mode: mode,
        line_profile: lineProfile,
        srv_profile: srvProfile,
        service_port: servicePort
    });

    fetch('../api/olt.php?' + params.toString())
        .then(r => r.json())
        .then(res => {
            if (res.success && res.data) {
                generatedScriptText = res.data.script_text;
                document.getElementById('scriptOutput').textContent = generatedScriptText;
                document.getElementById('scriptTitle').innerHTML = '<i class="fas fa-code"></i> ' + (res.data.title || 'Script Register');
            }
        })
        .catch(err => console.error(err));
}

function copyScript() {
    if (!generatedScriptText) generateScript();
    navigator.clipboard.writeText(generatedScriptText).then(() => {
        const btn = document.getElementById('copyBtn');
        const orig = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-check" style="color:var(--neon-green);"></i> Tersalin!';
        setTimeout(() => btn.innerHTML = orig, 2000);
    }).catch(err => alert('Gagal menyalin: ' + err.message));
}

function downloadScript() {
    if (!generatedScriptText) return;
    const blob = new Blob([generatedScriptText], { type: 'text/plain;charset=utf-8' });
    const a = document.createElement('a');
    const sn = document.getElementById('serialNumber').value || 'ONU';
    a.href = URL.createObjectURL(blob);
    a.download = `register_${currentBrand}_${sn}.txt`;
    a.click();
}

function pasteClipboard() {
    navigator.clipboard.readText().then(text => {
        if (text) {
            document.getElementById('serialNumber').value = text.trim();
            onInputChange();
        }
    }).catch(err => alert('Gunakan Ctrl+V untuk menempel SN'));
}

function scanUnconfigured() {
    if (!currentOltId) { alert('Pilih OLT terlebih dahulu'); return; }

    const pon = document.getElementById('ponSelect').value;
    const btn = document.getElementById('scanUncfgBtn');
    const loading = document.getElementById('uncfgLoading');
    const list = document.getElementById('uncfgList');

    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
    loading.style.display = 'block';
    list.innerHTML = '';

    switchTab('uncfg');
    appendOutput('info', '🔍 Scanning unconfigured ONU via Telnet...');
    setStep(2);

    let url = '../api/olt.php?action=unconfigured&olt_id=' + currentOltId;
    if (pon) url += '&pon=' + encodeURIComponent(pon);

    fetch(url)
        .then(r => r.json())
        .then(data => {
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-search"></i> Scan';
            loading.style.display = 'none';

            if (data.success) {
                const onus = data.data.onus || [];
                document.getElementById('uncfgCount').textContent = onus.length;

                if (data.data.raw_output) {
                    appendOutput('cmd', data.data.raw_output);
                }

                if (onus.length === 0) {
                    list.innerHTML = '<li style="text-align:center; padding:20px; color:var(--text-muted);"><i class="fas fa-check-circle" style="color:var(--neon-green); font-size:1.5rem; display:block; margin-bottom:8px;"></i>Tidak ada ONU unconfigured ditemukan</li>';
                    appendOutput('success', '✅ Tidak ada unconfigured ONU');
                } else {
                    appendOutput('success', '✅ Ditemukan ' + onus.length + ' unconfigured ONU');
                    onus.forEach((onu, idx) => {
                        const li = document.createElement('li');
                        li.className = 'uncfg-item';
                        li.onclick = () => selectUnconfigured(onu, li);
                        li.innerHTML = `
                            <div>
                                <div class="uncfg-sn"><i class="fas fa-microchip"></i> ${onu.sn}</div>
                                <div class="uncfg-meta">PON: <strong>${onu.pon || '-'}</strong> | Model: ${onu.model || 'Unknown'} | Vendor: ${onu.vendor || '-'}</div>
                            </div>
                            <span class="badge badge-info"><i class="fas fa-arrow-right"></i> Pilih</span>
                        `;
                        list.appendChild(li);
                    });
                }
            } else {
                list.innerHTML = '<li style="text-align:center; padding:20px; color:var(--neon-red);"><i class="fas fa-exclamation-triangle"></i> ' + (data.message || 'Scan failed') + '</li>';
                appendOutput('error', '❌ ' + (data.message || 'Scan failed'));
            }
        })
        .catch(err => {
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-search"></i> Scan';
            loading.style.display = 'none';
            appendOutput('error', '❌ Network error: ' + err.message);
        });
}

function selectUnconfigured(onu, element) {
    document.querySelectorAll('.uncfg-item').forEach(el => el.classList.remove('selected'));
    element.classList.add('selected');

    document.getElementById('serialNumber').value = onu.sn || '';
    if (onu.model && onu.model !== 'Unknown') {
        document.getElementById('onuType').value = onu.model;
    }
    if (onu.pon) {
        document.getElementById('ponSelect').value = onu.pon;
    }

    appendOutput('info', '📌 Selected Unconfigured ONU: ' + onu.sn);
    setStep(3);
    generateScript();
    switchTab('script');
}

function provisionOnu() {
    if (!currentOltId) { alert('Pilih OLT terlebih dahulu'); return; }

    const pon = document.getElementById('ponSelect').value;
    const onuId = document.getElementById('onuId').value;
    const sn = document.getElementById('serialNumber').value;
    const name = document.getElementById('onuName').value || 'ONU';
    const onuType = document.getElementById('onuType').value || 'default';
    const vlan = document.getElementById('vlan').value || '100';
    const customerId = document.getElementById('customerSelect').value;

    if (!pon || !sn) {
        alert('PON Port dan Serial Number wajib diisi!');
        return;
    }
    if (!onuId) {
        alert('ONU ID wajib diisi!');
        return;
    }

    if (!confirm(`Konfirmasi Register ONU ke OLT?\n\nOLT ID: ${currentOltId}\nPON: ${pon}\nONU ID: ${onuId}\nSN: ${sn}\nNama: ${name}\nVLAN: ${vlan}`)) {
        return;
    }

    const btn = document.getElementById('provisionBtn');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mendaftarkan...';
    
    switchTab('cli');
    appendOutput('info', '🚀 Mengeksekusi CLI Provisioning ke OLT: ' + sn + ' pada PON ' + pon + '...');

    const formData = new FormData();
    formData.append('action', 'provision');
    formData.append('olt_id', currentOltId);
    formData.append('pon', pon);
    formData.append('onu_id', onuId);
    formData.append('sn', sn);
    formData.append('name', name);
    formData.append('onu_type', onuType);
    formData.append('vlan', vlan);
    if (customerId) formData.append('customer_id', customerId);

    fetch('../api/olt.php?action=provision', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-rocket"></i> Register ke OLT';

        if (data.success) {
            appendOutput('success', '✅ ' + (data.message || 'ONU berhasil di-registrasi ke OLT'));
            if (data.output) {
                appendOutput('cmd', data.output);
            }
            alert('✅ ONU Berhasil Di-registrasi ke OLT!');
        } else {
            appendOutput('error', '❌ ' + (data.message || 'Provisioning failed'));
            if (data.output) {
                appendOutput('cmd', data.output);
            }
            alert('❌ Gagal: ' + (data.message || 'Gagal eksekusi perintah'));
        }
    })
    .catch(err => {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-rocket"></i> Register ke OLT';
        appendOutput('error', '❌ Network error: ' + err.message);
    });
}

function appendOutput(type, text) {
    const output = document.getElementById('cliOutput');
    const timestamp = new Date().toLocaleTimeString('id-ID');
    const span = document.createElement('span');
    span.className = type;
    span.textContent = `[${timestamp}] ${text}\n`;
    output.appendChild(span);
    output.scrollTop = output.scrollHeight;
}

function clearOutput() {
    document.getElementById('cliOutput').innerHTML = '';
}

function setStep(num) {
    for (let i = 1; i <= 3; i++) {
        const el = document.getElementById('step' + i);
        el.classList.remove('active', 'done');
        if (i < num) el.classList.add('done');
        if (i === num) el.classList.add('active');
    }
}
</script>

</div>
</body>
</html>
