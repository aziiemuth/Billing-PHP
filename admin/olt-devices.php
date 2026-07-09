<?php
/**
 * OLT Device Management (CRUD)
 * Manage OLT devices (ZTE, Huawei, Hioso, VSOL, CData, BDCOM, HSGQ)
 */

require_once '../includes/auth.php';
requireAdminLogin();

require_once '../includes/olt_brands.php';

$pageTitle = 'OLT Devices';

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !verifyCsrfToken($_POST['csrf_token'])) {
        setFlash('error', 'Invalid CSRF token');
        redirect('olt-devices.php');
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'add' || $action === 'edit') {
        $data = [
            'name' => trim($_POST['name'] ?? ''),
            'brand' => trim($_POST['brand'] ?? ''),
            'host' => trim($_POST['host'] ?? ''),
            'snmp_community' => trim($_POST['snmp_community'] ?? 'public'),
            'snmp_port' => (int)($_POST['snmp_port'] ?: 161),
            'telnet_username' => trim($_POST['telnet_username'] ?? ''),
            'telnet_password' => trim($_POST['telnet_password'] ?? ''),
            'telnet_port' => (int)($_POST['telnet_port'] ?: 23),
            'ssh_port' => (int)($_POST['ssh_port'] ?: 22),
            'connection_type' => $_POST['connection_type'] ?? 'telnet',
            'pon_type' => $_POST['pon_type'] ?? 'gpon',
            'total_pon' => (int)($_POST['total_pon'] ?: 8),
            'description' => trim($_POST['description'] ?? ''),
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
        ];

        if (empty($data['name']) || empty($data['brand']) || empty($data['host'])) {
            setFlash('error', 'Nama, Brand, dan Host IP wajib diisi');
            redirect('olt-devices.php');
        }

        if ($action === 'add') {
            insert('olt_devices', $data);
            logActivity('OLT_ADD', "OLT added: {$data['name']} ({$data['brand']}) - {$data['host']}");
            setFlash('success', 'OLT device berhasil ditambahkan');
        } else {
            $id = (int)$_POST['id'];
            update('olt_devices', $data, 'id = ?', [$id]);
            logActivity('OLT_EDIT', "OLT updated: {$data['name']}");
            setFlash('success', 'OLT device berhasil diperbarui');
        }
    } elseif ($action === 'delete') {
        $id = (int)$_POST['id'];
        $olt = getOltDevice($id);
        if ($olt) {
            query("DELETE FROM olt_devices WHERE id = ?", [$id]);
            logActivity('OLT_DELETE', "OLT deleted: {$olt['name']}");
            setFlash('success', 'OLT device berhasil dihapus');
        }
    }

    redirect('olt-devices.php');
}

$devices = getAllOltDevices();
$brands = getOltBrands();

ob_start();
?>

<style>
    .olt-brand-badge {
        display: inline-block;
        padding: 3px 10px;
        border-radius: 6px;
        font-size: 0.75rem;
        font-weight: 700;
        color: #fff;
        letter-spacing: 0.5px;
        text-transform: uppercase;
    }
    .olt-card-stats {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 15px;
        margin-bottom: 25px;
    }
    .olt-stat-item {
        background: var(--bg-card);
        border: 1px solid var(--border-color);
        border-radius: var(--border-radius-md);
        padding: 20px;
        text-align: center;
        backdrop-filter: var(--backdrop-blur);
    }
    .olt-stat-item .stat-number {
        font-size: 2rem;
        font-weight: 800;
        background: var(--gradient-primary);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }
    .olt-stat-item .stat-label {
        color: var(--text-muted);
        font-size: 0.85rem;
        margin-top: 5px;
    }
    .test-btn {
        cursor: pointer;
        transition: all 0.3s;
    }
    .test-btn:hover {
        transform: scale(1.05);
    }
    .test-btn.testing {
        opacity: 0.6;
        pointer-events: none;
    }
</style>

<!-- Stats Cards -->
<div class="olt-card-stats">
    <div class="olt-stat-item">
        <div class="stat-number"><?php echo count($devices); ?></div>
        <div class="stat-label"><i class="fas fa-server"></i> Total OLT</div>
    </div>
    <div class="olt-stat-item">
        <div class="stat-number"><?php echo count(array_filter($devices, fn($d) => $d['is_active'])); ?></div>
        <div class="stat-label"><i class="fas fa-check-circle" style="color: var(--neon-green);"></i> Active</div>
    </div>
    <div class="olt-stat-item">
        <div class="stat-number"><?php echo count(array_unique(array_column($devices, 'brand'))); ?></div>
        <div class="stat-label"><i class="fas fa-tags"></i> Brands</div>
    </div>
    <div class="olt-stat-item">
        <div class="stat-number"><?php echo array_sum(array_column($devices, 'total_pon')); ?></div>
        <div class="stat-label"><i class="fas fa-ethernet"></i> Total PON Ports</div>
    </div>
</div>

<!-- Action Buttons -->
<div style="margin-bottom: 20px; display: flex; gap: 10px; flex-wrap: wrap;">
    <button onclick="showAddModal()" class="btn btn-primary"><i class="fas fa-plus"></i> Tambah OLT</button>
    <a href="olt-monitor.php" class="btn btn-info"><i class="fas fa-chart-bar"></i> ONU Monitoring</a>
    <a href="olt-provision.php" class="btn btn-success"><i class="fas fa-plus-circle"></i> Provisioning ONU</a>
</div>

<!-- Devices Table -->
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-server"></i> Daftar OLT Devices</h3>
    </div>
    <div class="table-responsive">
        <table class="data-table" id="oltTable">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Brand</th>
                    <th>Host</th>
                    <th>SNMP</th>
                    <th>PON</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($devices)): ?>
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 40px; color: var(--text-muted);">
                            <i class="fas fa-server" style="font-size: 2rem; margin-bottom: 10px; display: block; opacity: 0.3;"></i>
                            Belum ada OLT device. Klik "Tambah OLT" untuk memulai.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($devices as $d): ?>
                        <tr>
                            <td data-label="Nama">
                                <strong><?php echo htmlspecialchars($d['name']); ?></strong>
                                <?php if ($d['description']): ?>
                                    <br><small style="color: var(--text-muted);"><?php echo htmlspecialchars($d['description']); ?></small>
                                <?php endif; ?>
                            </td>
                            <td data-label="Brand">
                                <span class="olt-brand-badge" style="background: <?php echo getOltBrandBadgeClass($d['brand']); ?>;">
                                    <?php echo htmlspecialchars(strtoupper($d['brand'])); ?>
                                </span>
                            </td>
                            <td data-label="Host"><code><?php echo htmlspecialchars($d['host']); ?></code></td>
                            <td data-label="SNMP">
                                <small><?php echo htmlspecialchars($d['snmp_community']); ?>:<?php echo $d['snmp_port']; ?></small>
                            </td>
                            <td data-label="PON"><?php echo $d['total_pon']; ?> port</td>
                            <td data-label="Status">
                                <?php if ($d['is_active']): ?>
                                    <span class="badge badge-success">Active</span>
                                <?php else: ?>
                                    <span class="badge badge-secondary">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td data-label="Aksi">
                                <div style="display: flex; gap: 5px; flex-wrap: wrap;">
                                    <button onclick="testConnection(<?php echo $d['id']; ?>, this)" class="btn btn-info btn-sm test-btn" title="Test SNMP">
                                        <i class="fas fa-plug"></i>
                                    </button>
                                    <button onclick='editDevice(<?php echo json_encode($d); ?>)' class="btn btn-secondary btn-sm" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <a href="olt-monitor.php?olt_id=<?php echo $d['id']; ?>" class="btn btn-primary btn-sm" title="Monitor">
                                        <i class="fas fa-chart-bar"></i>
                                    </a>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Hapus OLT ini dan semua data ONU-nya?')">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo $d['id']; ?>">
                                        <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
                                        <button type="submit" class="btn btn-danger btn-sm" title="Hapus"><i class="fas fa-trash"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add/Edit Modal -->
<div id="oltModal" class="modal" style="display:none;">
    <div class="modal-content" style="max-width: 600px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h3 style="margin: 0; font-size: 1.2rem;" id="modalTitle"><i class="fas fa-plus"></i> Tambah OLT Device</h3>
            <button type="button" onclick="closeModal()" class="btn btn-secondary" style="padding: 5px 10px; border-radius: 5px; background: transparent; border: none; color: var(--text-muted); font-size: 1.2rem; cursor: pointer;"><i class="fas fa-times"></i></button>
        </div>
            <form method="POST" id="oltForm">
                <input type="hidden" name="action" id="formAction" value="add">
                <input type="hidden" name="id" id="deviceId">
                <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div class="form-group">
                        <label class="form-label">Nama OLT *</label>
                        <input type="text" name="name" id="dName" class="form-control" required placeholder="OLT Pusat">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Brand *</label>
                        <select name="brand" id="dBrand" class="form-control" required>
                            <option value="">-- Pilih Brand --</option>
                            <?php foreach ($brands as $key => $label): ?>
                                <option value="<?php echo $key; ?>"><?php echo $label; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 15px;">
                    <div class="form-group">
                        <label class="form-label">Host IP *</label>
                        <input type="text" name="host" id="dHost" class="form-control" required placeholder="192.168.1.100">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Total PON Port</label>
                        <input type="number" name="total_pon" id="dTotalPon" class="form-control" value="8" min="1" max="128">
                    </div>
                </div>

                <div style="border-top: 1px solid var(--border-color); margin: 15px 0; padding-top: 15px;">
                    <h4 style="font-size: 0.95rem; color: var(--neon-cyan); margin-bottom: 12px;"><i class="fas fa-broadcast-tower"></i> SNMP Settings</h4>
                    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 15px;">
                        <div class="form-group">
                            <label class="form-label">Community</label>
                            <input type="text" name="snmp_community" id="dSnmpCommunity" class="form-control" value="public">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Port</label>
                            <input type="number" name="snmp_port" id="dSnmpPort" class="form-control" value="161">
                        </div>
                    </div>
                </div>

                <div style="border-top: 1px solid var(--border-color); margin: 15px 0; padding-top: 15px;">
                    <h4 style="font-size: 0.95rem; color: var(--neon-cyan); margin-bottom: 12px;"><i class="fas fa-terminal"></i> CLI Access (Telnet/SSH)</h4>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                        <div class="form-group">
                            <label class="form-label">Username</label>
                            <input type="text" name="telnet_username" id="dTelnetUser" class="form-control" placeholder="admin">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Password</label>
                            <input type="password" name="telnet_password" id="dTelnetPass" class="form-control">
                        </div>
                    </div>
                    <div style="display: grid; grid-template-columns: 1fr 1fr 1fr 1fr; gap: 15px;">
                        <div class="form-group">
                            <label class="form-label">Connection</label>
                            <select name="connection_type" id="dConnType" class="form-control">
                                <option value="telnet">Telnet</option>
                                <option value="ssh">SSH</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">PON Type</label>
                            <select name="pon_type" id="dPonType" class="form-control">
                                <option value="gpon">GPON</option>
                                <option value="epon">EPON</option>
                                <option value="gepon">GEPON</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Telnet Port</label>
                            <input type="number" name="telnet_port" id="dTelnetPort" class="form-control" value="23">
                        </div>
                        <div class="form-group">
                            <label class="form-label">SSH Port</label>
                            <input type="number" name="ssh_port" id="dSshPort" class="form-control" value="22">
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Keterangan</label>
                    <textarea name="description" id="dDesc" class="form-control" rows="2" placeholder="Lokasi, catatan, dll."></textarea>
                </div>

                <div class="form-group">
                    <label style="display:flex; align-items:center; gap:10px; cursor:pointer;">
                        <input type="checkbox" name="is_active" id="dActive" checked> Active
                    </label>
                </div>

                <div style="text-align: right; margin-top: 20px; display: flex; gap: 10px; justify-content: flex-end;">
                    <button type="button" onclick="closeModal()" class="btn btn-secondary">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan</button>
                </div>
            </form>
    </div>
</div>

<script>
function showAddModal() {
    document.getElementById('modalTitle').innerHTML = '<i class="fas fa-plus"></i> Tambah OLT Device';
    document.getElementById('formAction').value = 'add';
    document.getElementById('oltForm').reset();
    document.getElementById('dActive').checked = true;
    document.getElementById('dSnmpCommunity').value = 'public';
    document.getElementById('dSnmpPort').value = '161';
    document.getElementById('dTelnetPort').value = '23';
    document.getElementById('dSshPort').value = '22';
    document.getElementById('dTotalPon').value = '8';
    document.getElementById('oltModal').style.display = 'flex';
}

function editDevice(data) {
    document.getElementById('modalTitle').innerHTML = '<i class="fas fa-edit"></i> Edit OLT Device';
    document.getElementById('formAction').value = 'edit';
    document.getElementById('deviceId').value = data.id;
    document.getElementById('dName').value = data.name;
    document.getElementById('dBrand').value = data.brand;
    document.getElementById('dHost').value = data.host;
    document.getElementById('dSnmpCommunity').value = data.snmp_community;
    document.getElementById('dSnmpPort').value = data.snmp_port;
    document.getElementById('dTelnetUser').value = data.telnet_username;
    document.getElementById('dTelnetPass').value = data.telnet_password;
    document.getElementById('dTelnetPort').value = data.telnet_port;
    document.getElementById('dSshPort').value = data.ssh_port;
    document.getElementById('dConnType').value = data.connection_type;
    document.getElementById('dPonType').value = data.pon_type || 'gpon';
    document.getElementById('dTotalPon').value = data.total_pon;
    document.getElementById('dDesc').value = data.description || '';
    document.getElementById('dActive').checked = data.is_active == 1;
    document.getElementById('oltModal').style.display = 'flex';
}

function closeModal() {
    document.getElementById('oltModal').style.display = 'none';
}

function testConnection(oltId, btn) {
    btn.classList.add('testing');
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

    fetch('../api/olt.php?action=test_connection&olt_id=' + oltId)
        .then(r => r.json())
        .then(data => {
            btn.classList.remove('testing');
            if (data.success) {
                btn.innerHTML = '<i class="fas fa-check"></i>';
                btn.className = btn.className.replace('btn-info', 'btn-success');
                alert('✅ Connection OK!\n\n' + (data.sysDescr || 'SNMP Reachable'));
            } else {
                btn.innerHTML = '<i class="fas fa-times"></i>';
                btn.className = btn.className.replace('btn-info', 'btn-danger');
                alert('❌ Connection Failed!\n\n' + (data.message || 'No response'));
            }
            setTimeout(() => {
                btn.innerHTML = '<i class="fas fa-plug"></i>';
                btn.className = btn.className.replace('btn-success', 'btn-info').replace('btn-danger', 'btn-info');
            }, 3000);
        })
        .catch(err => {
            btn.classList.remove('testing');
            btn.innerHTML = '<i class="fas fa-plug"></i>';
            alert('Error: ' + err.message);
        });
}

// Close modal on outside click
window.addEventListener('click', function(e) {
    if (e.target === document.getElementById('oltModal')) {
        closeModal();
    }
});

// Auto-adjust connection type when brand changes
document.getElementById('dBrand').addEventListener('change', function() {
    const brand = this.value;
    if (brand === 'huawei') {
        document.getElementById('dConnType').value = 'ssh';
    } else {
        document.getElementById('dConnType').value = 'telnet';
    }
});
</script>

<?php
$content = ob_get_clean();
require_once '../includes/layout.php';
?>
