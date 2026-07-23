<?php
/**
 * ONU Provisioning - Register new ONUs to OLT via Telnet CLI
 */


require_once '../includes/auth.php';
requireTechnicianLogin();

require_once '../includes/olt_brands.php';

$pageTitle = 'ONU Provisioning';

$devices = getActiveOltDevices();
$customers = fetchAll("SELECT id, name, pppoe_username, phone FROM customers ORDER BY name ASC");

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ONU Provisioning - Teknisi</title>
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
.btn { padding: 10px 20px; border-radius: 8px; border: none; cursor: pointer; color: var(--text-primary); display: inline-flex; align-items: center; justify-content: center; gap: 8px; font-weight: 600; font-size: 0.9rem; transition: all 0.2s; }
.btn:disabled { opacity: 0.5; cursor: not-allowed; }
.btn-info { background: var(--neon-cyan); color: var(--btn-text); font-weight: bold; }
.btn-info:hover:not(:disabled) { filter: brightness(1.1); transform: translateY(-1px); }
.btn-success { background: var(--neon-green); color: var(--btn-text); font-weight: bold; }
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
        background: #0d1117;
        color: #c9d1d9;
        font-family: 'JetBrains Mono', 'Courier New', monospace;
        font-size: 0.8rem;
        padding: 15px;
        border-radius: 8px;
        border: 1px solid #30363d;
        max-height: 400px;
        overflow-y: auto;
        white-space: pre-wrap;
        word-break: break-all;
        line-height: 1.6;
    }
    .cli-output .cmd { color: #58a6ff; }
    .cli-output .success { color: #3fb950; }
    .cli-output .error { color: #f85149; }
    .cli-output .info { color: #d29922; }

    .uncfg-list {
        list-style: none;
        padding: 0;
        margin: 0;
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
    .step i { margin-right: 5px; }
</style>
</head>
<body>
<div class="header">
    <a href="dashboard.php" class="back-btn"><i class="fas fa-arrow-left"></i></a>
    <h2 style="font-size:1.2rem;">ONU Provisioning</h2>
</div>
<div class="container">

<!-- Steps Indicator -->
<div class="step-indicator">
    <div class="step active" id="step1"><i class="fas fa-server"></i> Pilih OLT</div>
    <div class="step" id="step2"><i class="fas fa-search"></i> Scan Unconfigured</div>
    <div class="step" id="step3"><i class="fas fa-plus-circle"></i> Register ONU</div>
</div>

<div class="provision-grid">
    <!-- Left Panel: Configuration -->
    <div>
        <!-- Step 1: Select OLT -->
        <div class="card" id="configCard">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-cog"></i> Konfigurasi Provisioning</h3>
            </div>
            <div class="card-body">
                <div class="form-group">
                    <label class="form-label">OLT Device *</label>
                    <select id="oltSelect" class="form-control" onchange="onOltChange()">
                        <option value="">-- Pilih OLT --</option>
                        <?php foreach ($devices as $d): ?>
                            <option value="<?php echo $d['id']; ?>" 
                                    data-brand="<?php echo $d['brand']; ?>" 
                                    data-pon="<?php echo $d['total_pon']; ?>"
                                    data-host="<?php echo htmlspecialchars($d['host']); ?>">
                                <?php echo htmlspecialchars($d['name']); ?> (<?php echo strtoupper($d['brand']); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">PON Port *</label>
                    <select id="ponSelect" class="form-control" disabled>
                        <option value="">-- Pilih OLT dulu --</option>
                    </select>
                </div>

                <div style="text-align: right; margin-bottom: 15px;">
                    <button onclick="scanUnconfigured()" class="btn btn-info" id="scanUncfgBtn" disabled>
                        <i class="fas fa-search"></i> Scan Unconfigured ONU
                    </button>
                </div>

                <hr style="border-color: var(--border-color); margin: 20px 0;">

                <!-- Provision Form -->
                <h4 style="font-size: 0.95rem; color: var(--neon-cyan); margin-bottom: 15px;"><i class="fas fa-plus-circle"></i> Register ONU</h4>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <div class="form-group">
                        <label class="form-label">ONU ID *</label>
                        <input type="number" id="onuId" class="form-control" min="1" placeholder="1">
                    </div>
                    <div class="form-group">
                        <label class="form-label">VLAN</label>
                        <input type="number" id="vlan" class="form-control" value="100" min="1" max="4094">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">SN / MAC Address *</label>
                    <input type="text" id="serialNumber" class="form-control" required placeholder="Contoh: ZTEG12345678 / 0011.2233.4455">
                </div>

                <div class="form-group">
                    <label class="form-label">Nama ONU</label>
                    <input type="text" id="onuName" class="form-control" placeholder="Pelanggan-001">
                </div>

                <div class="form-group">
                    <label class="form-label">ONU Type</label>
                    <input type="text" id="onuType" class="form-control" value="default" placeholder="HG260, F660, dll.">
                </div>

                <div class="form-group">
                    <label class="form-label">Link ke Customer (opsional)</label>
                    <select id="customerSelect" class="form-control">
                        <option value="">-- Tidak di-link --</option>
                        <?php foreach ($customers as $c): ?>
                            <option value="<?php echo $c['id']; ?>">
                                <?php echo htmlspecialchars($c['name']); ?> (<?php echo htmlspecialchars($c['pppoe_username']); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button onclick="provisionOnu()" class="btn btn-success" id="provisionBtn" style="width: 100%;">
                    <i class="fas fa-check-circle"></i> Register ONU
                </button>
            </div>
        </div>
    </div>

    <!-- Right Panel: Results -->
    <div>
        <!-- Unconfigured ONUs -->
        <div class="card" id="uncfgCard">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-question-circle"></i> Unconfigured ONUs</h3>
                <span id="uncfgCount" class="badge badge-info" style="display: none;">0</span>
            </div>
            <div class="card-body">
                <div id="uncfgLoading" style="display: none; text-align: center; padding: 30px;">
                    <i class="fas fa-spinner fa-spin" style="font-size: 1.5rem; color: var(--neon-cyan);"></i>
                    <div style="color: var(--text-muted); margin-top: 10px;">Scanning via Telnet...</div>
                </div>
                <ul class="uncfg-list" id="uncfgList">
                    <li style="text-align: center; padding: 30px; color: var(--text-muted);">
                        <i class="fas fa-search" style="font-size: 1.5rem; opacity: 0.3; display: block; margin-bottom: 10px;"></i>
                        Pilih OLT dan PON, lalu klik "Scan Unconfigured ONU"
                    </li>
                </ul>
            </div>
        </div>

        <!-- CLI Output -->
        <div class="card" style="margin-top: 20px;">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-terminal"></i> CLI Output</h3>
                <button onclick="clearOutput()" class="btn btn-secondary btn-sm"><i class="fas fa-eraser"></i> Clear</button>
            </div>
            <div class="card-body" style="padding: 0;">
                <div class="cli-output" id="cliOutput">Menunggu perintah...</div>
            </div>
        </div>
    </div>
</div>

<script>
let currentBrand = '';
let currentOltId = 0;

function onOltChange() {
    const select = document.getElementById('oltSelect');
    const option = select.options[select.selectedIndex];
    currentOltId = parseInt(select.value) || 0;
    currentBrand = option?.dataset?.brand || '';
    const totalPon = parseInt(option?.dataset?.pon) || 8;

    const ponSelect = document.getElementById('ponSelect');
    ponSelect.innerHTML = '<option value="">-- Pilih PON Port --</option>';
    ponSelect.disabled = !currentOltId;
    document.getElementById('scanUncfgBtn').disabled = !currentOltId;

    if (currentOltId) {
        // Generate PON ports based on brand
        const ports = generatePonPorts(currentBrand, totalPon);
        ports.forEach(port => {
            const opt = document.createElement('option');
            opt.value = port;
            opt.textContent = 'PON ' + port;
            ponSelect.appendChild(opt);
        });

        setStep(1);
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

function scanUnconfigured() {
    if (!currentOltId) { alert('Pilih OLT terlebih dahulu'); return; }

    const pon = document.getElementById('ponSelect').value;
    const btn = document.getElementById('scanUncfgBtn');
    const loading = document.getElementById('uncfgLoading');
    const list = document.getElementById('uncfgList');

    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Scanning...';
    loading.style.display = 'block';
    list.innerHTML = '';

    appendOutput('info', '🔍 Scanning unconfigured ONU via Telnet...');
    setStep(2);

    let url = '../api/olt.php?action=unconfigured&olt_id=' + currentOltId;
    if (pon) url += '&pon=' + encodeURIComponent(pon);

    fetch(url)
        .then(r => r.json())
        .then(data => {
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-search"></i> Scan Unconfigured ONU';
            loading.style.display = 'none';

            if (data.success) {
                const onus = data.data.onus || [];
                const countBadge = document.getElementById('uncfgCount');
                countBadge.style.display = 'inline';
                countBadge.textContent = onus.length;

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
                                <div class="uncfg-sn">${onu.sn}</div>
                                <div class="uncfg-meta">PON: ${onu.pon || '-'} | Model: ${onu.model || 'Unknown'} | Vendor: ${onu.vendor || '-'}</div>
                            </div>
                            <i class="fas fa-arrow-right" style="color: var(--text-muted);"></i>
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
            btn.innerHTML = '<i class="fas fa-search"></i> Scan Unconfigured ONU';
            loading.style.display = 'none';
            appendOutput('error', '❌ Network error: ' + err.message);
        });
}

function selectUnconfigured(onu, element) {
    // Deselect all
    document.querySelectorAll('.uncfg-item').forEach(el => el.classList.remove('selected'));
    element.classList.add('selected');

    // Fill form
    document.getElementById('serialNumber').value = onu.sn || '';
    document.getElementById('onuType').value = onu.model || 'default';
    if (onu.pon) {
        document.getElementById('ponSelect').value = onu.pon;
    }

    appendOutput('info', '📌 Selected ONU: ' + onu.sn);
    setStep(3);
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

    if (!confirm(`Register ONU?\n\nPON: ${pon}\nONU ID: ${onuId}\nSN: ${sn}\nName: ${name}\nVLAN: ${vlan}`)) {
        return;
    }

    const btn = document.getElementById('provisionBtn');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Registering...';
    appendOutput('info', '🚀 Provisioning ONU: ' + sn + ' on PON ' + pon + '...');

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
        btn.innerHTML = '<i class="fas fa-check-circle"></i> Register ONU';

        if (data.success) {
            appendOutput('success', '✅ ' + (data.message || 'ONU berhasil di-registrasi'));
            if (data.output) {
                appendOutput('cmd', data.output);
            }
            // Clear form
            document.getElementById('serialNumber').value = '';
            document.getElementById('onuName').value = '';
            document.getElementById('onuId').value = '';
        } else {
            appendOutput('error', '❌ ' + (data.message || 'Provisioning failed'));
            if (data.output) {
                appendOutput('cmd', data.output);
            }
        }
    })
    .catch(err => {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-check-circle"></i> Register ONU';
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


<script>
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function() {
            navigator.serviceWorker.register('../sw.js');
        });
    }
</script>
</body>
</html>
