<?php
/**
 * OLT Brand Profiles
 * SNMP OID mappings, CLI command templates, and parsers for each OLT vendor
 * Supported: ZTE, Huawei, Hioso, VSOL, CData, BDCOM, HSGQ
 */

// Auto-create OLT tables if they don't exist (for existing installations)
_ensureOltTables();

function _ensureOltTables()
{
    static $checked = false;
    if ($checked) return;
    $checked = true;

    try {
        $pdo = getDB();
        // Quick check — if table exists, return immediately
        $stmt = $pdo->query("SHOW TABLES LIKE 'olt_devices'");
        if ($stmt && $stmt->rowCount() > 0) return;

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS olt_devices (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(100) NOT NULL,
                brand VARCHAR(50) NOT NULL,
                host VARCHAR(100) NOT NULL,
                snmp_community VARCHAR(100) DEFAULT 'public',
                snmp_port INT DEFAULT 161,
                telnet_username VARCHAR(100) DEFAULT '',
                telnet_password VARCHAR(100) DEFAULT '',
                telnet_port INT DEFAULT 23,
                ssh_port INT DEFAULT 22,
                connection_type ENUM('telnet','ssh') DEFAULT 'telnet',
                pon_type ENUM('gpon','epon','gepon') DEFAULT 'gpon',
                total_pon INT DEFAULT 8,
                description TEXT,
                is_active TINYINT(1) DEFAULT 1,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS olt_onus (
                id INT AUTO_INCREMENT PRIMARY KEY,
                olt_device_id INT NOT NULL,
                pon_port VARCHAR(20) NOT NULL,
                onu_id INT DEFAULT NULL,
                serial_number VARCHAR(50) DEFAULT NULL,
                name VARCHAR(100) DEFAULT '',
                onu_type VARCHAR(50) DEFAULT '',
                customer_id INT DEFAULT NULL,
                vlan INT DEFAULT NULL,
                status VARCHAR(20) DEFAULT 'unknown',
                rx_power DECIMAL(8,2) DEFAULT NULL,
                tx_power DECIMAL(8,2) DEFAULT NULL,
                distance DECIMAL(8,2) DEFAULT NULL,
                last_seen DATETIME DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_olt_onus_sn (serial_number),
                INDEX idx_olt_onus_pon (olt_device_id, pon_port),
                FOREIGN KEY (olt_device_id) REFERENCES olt_devices(id) ON DELETE CASCADE,
                FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    } catch (Exception $e) {
        // Silently fail — tables might already exist or DB not ready
    }
}

// ====================== BRAND DEFINITIONS ======================

function getOltBrands()
{
    return [
        'zte'     => 'ZTE',
        'huawei'  => 'Huawei',
        'hioso'   => 'Hioso',
        'vsol'    => 'VSOL',
        'cdata'   => 'CData',
        'bdcom'   => 'BDCOM',
        'hsgq'    => 'HSGQ',
    ];
}

function getOltBrandBadgeClass($brand)
{
    $map = [
        'zte'     => '#2196f3',
        'huawei'  => '#e53935',
        'hioso'   => '#ff9800',
        'vsol'    => '#4caf50',
        'cdata'   => '#9c27b0',
        'bdcom'   => '#00bcd4',
        'hsgq'    => '#795548',
    ];
    return $map[strtolower($brand)] ?? '#607d8b';
}

// ====================== SNMP OID PROFILES ======================

function getSnmpProfile($brand)
{
    $profiles = [
        'zte' => [
            'name'              => 'ZTE ZXA10',
            'status_table'      => '1.3.6.1.4.1.3902.1082.500.10.2.3.3.1.3',
            'name_table'        => '1.3.6.1.4.1.3902.1082.500.10.2.3.3.1.2',
            'sn_table'          => '1.3.6.1.4.1.3902.1082.500.10.2.3.3.1.4',
            'rx_power_table'    => '1.3.6.1.4.1.3902.1082.500.10.2.3.5.1.2',
            'tx_power_table'    => '1.3.6.1.4.1.3902.1082.500.10.2.3.5.1.1',
            'distance_table'    => '1.3.6.1.4.1.3902.1082.500.10.2.3.3.1.8',
            'probe_oid'         => '1.3.6.1.4.1.3902.1082.500.10.2.3.3.1.3',
            'rx_power_divisor'  => 100,     // Value / 100 = dBm
            'tx_power_divisor'  => 100,
            'distance_unit'     => 'meter',
            'online_values'     => [1, 3],
        ],
        'huawei' => [
            'name'              => 'Huawei MA5600/MA5800',
            'status_table'      => '1.3.6.1.4.1.2011.6.128.1.1.2.46.1.15',
            'name_table'        => '1.3.6.1.4.1.2011.6.128.1.1.2.43.1.9',
            'sn_table'          => '1.3.6.1.4.1.2011.6.128.1.1.2.43.1.3',
            'rx_power_table'    => '1.3.6.1.4.1.2011.6.128.1.1.2.51.1.4',
            'tx_power_table'    => '1.3.6.1.4.1.2011.6.128.1.1.2.51.1.6',
            'distance_table'    => '1.3.6.1.4.1.2011.6.128.1.1.2.46.1.20',
            'probe_oid'         => '1.3.6.1.4.1.2011.6.128.1.1.2.46.1.15',
            'rx_power_divisor'  => 100,
            'tx_power_divisor'  => 100,
            'distance_unit'     => 'meter',
            'online_values'     => [1, 5],
        ],
        'hioso' => [
            'name'              => 'Hioso HA7302',
            'status_table'      => '1.3.6.1.4.1.63000.2.1.2.3.1.1.3',
            'name_table'        => '1.3.6.1.4.1.63000.2.1.2.3.1.1.2',
            'sn_table'          => '1.3.6.1.4.1.63000.2.1.2.3.1.1.5',
            'rx_power_table'    => '1.3.6.1.4.1.63000.2.1.2.3.2.1.7',
            'tx_power_table'    => '1.3.6.1.4.1.63000.2.1.2.3.2.1.6',
            'distance_table'    => '1.3.6.1.4.1.63000.2.1.2.3.2.1.4',
            'probe_oid'         => '1.3.6.1.4.1.63000.2.1.2.3.1.1.3',
            'rx_power_divisor'  => 100,
            'tx_power_divisor'  => 100,
            'distance_unit'     => 'decimeter', // value * 0.1 = meter
            'online_values'     => [1, 3, 4],
        ],
        'vsol' => [
            'name'              => 'VSOL V1600',
            'status_table'      => '1.3.6.1.4.1.37950.1.1.5.12.1.1.1.2',
            'name_table'        => '1.3.6.1.4.1.37950.1.1.5.12.1.1.1.5',
            'sn_table'          => '1.3.6.1.4.1.37950.1.1.5.12.1.1.1.3',
            'rx_power_table'    => '1.3.6.1.4.1.37950.1.1.5.12.1.2.1.2',
            'tx_power_table'    => '1.3.6.1.4.1.37950.1.1.5.12.1.2.1.1',
            'distance_table'    => null,
            'probe_oid'         => '1.3.6.1.4.1.37950.1.1.5.12.1.1.1.2',
            'rx_power_divisor'  => 100,
            'tx_power_divisor'  => 100,
            'distance_unit'     => null,
            'online_values'     => [1],
        ],
        'cdata' => [
            'name'              => 'CData FD16XX',
            'status_table'      => '1.3.6.1.4.1.34592.1.3.4.1.2.1.1.10',
            'name_table'        => '1.3.6.1.4.1.34592.1.3.4.1.2.1.1.2',
            'sn_table'          => '1.3.6.1.4.1.34592.1.3.4.1.2.1.1.3',
            'rx_power_table'    => '1.3.6.1.4.1.34592.1.3.4.1.4.1.1.2',
            'tx_power_table'    => '1.3.6.1.4.1.34592.1.3.4.1.4.1.1.1',
            'distance_table'    => '1.3.6.1.4.1.34592.1.3.4.1.2.1.1.11',
            'probe_oid'         => '1.3.6.1.4.1.34592.1.3.4.1.2.1.1.10',
            'rx_power_divisor'  => 100,
            'tx_power_divisor'  => 100,
            'distance_unit'     => 'meter',
            'online_values'     => [1],
        ],
        'bdcom' => [
            'name'              => 'BDCOM GP36XX',
            'status_table'      => '1.3.6.1.4.1.3320.101.10.1.1.3',
            'name_table'        => '1.3.6.1.4.1.3320.101.10.1.1.2',
            'sn_table'          => '1.3.6.1.4.1.3320.101.10.1.1.4',
            'rx_power_table'    => '1.3.6.1.4.1.3320.101.10.5.1.5',
            'tx_power_table'    => '1.3.6.1.4.1.3320.101.10.5.1.2',
            'distance_table'    => null,
            'probe_oid'         => '1.3.6.1.4.1.3320.101.10.1.1.3',
            'rx_power_divisor'  => 100,
            'tx_power_divisor'  => 100,
            'distance_unit'     => null,
            'online_values'     => [1, 3],
        ],
        'hsgq' => [
            'name'              => 'HSGQ',
            'status_table'      => '1.3.6.1.4.1.63000.2.1.2.3.1.1.3',
            'name_table'        => '1.3.6.1.4.1.63000.2.1.2.3.1.1.2',
            'sn_table'          => '1.3.6.1.4.1.63000.2.1.2.3.1.1.5',
            'rx_power_table'    => '1.3.6.1.4.1.63000.2.1.2.3.2.1.7',
            'tx_power_table'    => '1.3.6.1.4.1.63000.2.1.2.3.2.1.6',
            'distance_table'    => '1.3.6.1.4.1.63000.2.1.2.3.2.1.4',
            'probe_oid'         => '1.3.6.1.4.1.63000.2.1.2.3.1.1.3',
            'rx_power_divisor'  => 100,
            'tx_power_divisor'  => 100,
            'distance_unit'     => 'decimeter',
            'online_values'     => [1, 3, 4],
        ],
    ];

    return $profiles[strtolower($brand)] ?? null;
}

// ====================== ONU STATUS INTERPRETATION ======================

function isOnuOnline($brand, $statusValue)
{
    $profile = getSnmpProfile($brand);
    if (!$profile) return false;
    return in_array($statusValue, $profile['online_values']);
}

function convertOpticalPower($rawValue, $divisor = 100)
{
    if ($rawValue === null || $rawValue === '' || $rawValue === 'noSuchObject' || $rawValue === 'noSuchInstance') {
        return null;
    }
    $val = (int)$rawValue;
    if ($val === 0 || $val === -65535 || $val === 65535 || abs($val) > 100000) {
        return null;
    }
    return round($val / $divisor, 2);
}

function convertDistance($rawValue, $unit = 'meter')
{
    if ($rawValue === null || $rawValue === '' || $rawValue === 'noSuchObject' || $rawValue === 'noSuchInstance') {
        return null;
    }
    $val = (int)$rawValue;
    if ($unit === 'decimeter') {
        return round($val * 0.1, 1);
    }
    return $val;
}

function getSignalQuality($rxPower)
{
    if ($rxPower === null || $rxPower === '') return ['class' => 'secondary', 'label' => 'No Signal', 'color' => '#888', 'score' => 0];
    $rx = (float)$rxPower;
    if ($rx > -20)    return ['class' => 'success',   'label' => 'Sangat Bagus', 'color' => '#00ff88', 'score' => 100];
    if ($rx > -25)    return ['class' => 'success',   'label' => 'Bagus / Normal', 'color' => '#00f5ff', 'score' => 80];
    if ($rx > -27)    return ['class' => 'warning',   'label' => 'Perlu Cek', 'color' => '#ffcc00', 'score' => 50];
    if ($rx > -30)    return ['class' => 'danger',    'label' => 'Redaman Tinggi', 'color' => '#ff6b35', 'score' => 25];
    return ['class' => 'danger', 'label' => 'Kritis / Loss', 'color' => '#ff4757', 'score' => 10];
}

function getOpticalQualityDetail($rxPower)
{
    $info = getSignalQuality($rxPower);
    $rx = $rxPower !== null ? (float)$rxPower : null;
    
    $statusText = 'Normal';
    $recommendation = 'Koneksi optik stabil dan prima.';
    
    if ($rx === null) {
        $statusText = 'Offline / Tidak Terbaca';
        $recommendation = 'Pastikan ONU menyala dan kabel dropcore terhubung ke port PON.';
    } elseif ($rx > -15) {
        $statusText = 'Overpower (Sinyal Terlalu Kuat)';
        $recommendation = 'Redaman terlalu tinggi/dekat ke OLT, pasang attenuator jika perlu.';
    } elseif ($rx >= -24) {
        $statusText = 'Optimal (-15 s/d -24 dBm)';
        $recommendation = 'Kualitas redaman sangat ideal untuk layanan FTTH / Triple Play.';
    } elseif ($rx >= -27) {
        $statusText = 'Sedang / Waspada (-24 s/d -27 dBm)';
        $recommendation = 'Sinyal masih bekerja namun mendekati ambang batas penurunan performa.';
    } elseif ($rx >= -30) {
        $statusText = 'Buruk / High Attenuation (-27 s/d -30 dBm)';
        $recommendation = 'Periksa splicing fiber, konektor SC/UPC kotor atau bending pada kabel dropcore.';
    } else {
        $statusText = 'Kritis / Loss of Signal (< -30 dBm)';
        $recommendation = 'Sinyal berada di bawah sensitivitas receiver ONU, berpotensi link flapping / RDI.';
    }
    
    return array_merge($info, [
        'rx_power' => $rx,
        'status_text' => $statusText,
        'recommendation' => $recommendation
    ]);
}

// ====================== SCRIPT GENERATOR & CLI TEMPLATES ======================

function generateRegistrationScript($brand, $params)
{
    $brand = strtolower($brand);
    $pon = $params['pon'] ?? '1/1/1';
    $onuId = $params['onu_id'] ?? 1;
    $sn = trim($params['sn'] ?? '');
    $name = trim($params['name'] ?? 'Pelanggan');
    $onuType = trim($params['onu_type'] ?? 'default');
    $vlan = (int)($params['vlan'] ?? 100);
    $ponType = strtolower($params['pon_type'] ?? 'gpon');
    if ($ponType === 'gepon') $ponType = 'epon';
    
    $mode = $params['mode'] ?? 'bridge'; // 'bridge' or 'pppoe' / 'hybrid'
    $pppoeUser = trim($params['pppoe_username'] ?? '');
    $pppoePass = trim($params['pppoe_password'] ?? '');
    $lineProfile = trim($params['line_profile'] ?? '1');
    $srvProfile = trim($params['srv_profile'] ?? '1');
    $tcont = (int)($params['tcont'] ?? 1);
    $gemport = (int)($params['gemport'] ?? 1);
    $servicePort = (int)($params['service_port'] ?? $onuId);

    $cmds = [];
    $title = strtoupper($brand) . " ({$ponType}) ONU Registration Script";

    switch ($brand) {
        case 'zte':
            // Format PON: 1/1/X
            $ztePon = (strpos($pon, '/') !== false) ? $pon : "1/1/{$pon}";
            if ($ponType === 'epon') {
                $cmds = [
                    "! === [ZTE EPON ONU REGISTRATION] ===",
                    "enable",
                    "configure terminal",
                    "interface epon-olt_{$ztePon}",
                    " onu {$onuId} type {$onuType} mac {$sn}",
                    "exit",
                    "interface epon-onu_{$ztePon}:{$onuId}",
                    " name {$name}",
                    " description \"{$name}\"",
                    " switchport mode trunk vport 1",
                    " vport-mode port 1 vlan-mode tag {$vlan}",
                    "exit",
                    "exit",
                    "write"
                ];
            } else {
                $cmds = [
                    "! === [ZTE GPON ONU REGISTRATION (C300/C320/C600)] ===",
                    "enable",
                    "configure terminal",
                    "interface gpon-olt_{$ztePon}",
                    " onu {$onuId} type {$onuType} sn {$sn}",
                    "exit",
                    "interface gpon-onu_{$ztePon}:{$onuId}",
                    " name {$name}",
                    " description \"{$name}\"",
                    " tcont {$tcont} profile default",
                    " gemport {$gemport} tcont {$tcont}",
                    " switchport mode trunk vport 1",
                    " service-port {$servicePort} vport 1 user-vlan {$vlan} vlan {$vlan}",
                    "exit",
                    "pon-onu-mng gpon-onu_{$ztePon}:{$onuId}",
                    " service 1 gemport {$gemport} vlan {$vlan}",
                    " vlan port eth_0/1 mode tag vlan {$vlan}",
                    " exit",
                    "exit",
                    "write"
                ];
            }
            break;

        case 'huawei':
            // Huawei: frame/slot/port (e.g. 0/0/1) -> interface gpon 0/0, ont add 1
            $parts = explode('/', $pon);
            $hwSlot = "0/0";
            $hwPort = "1";
            if (count($parts) === 3) {
                $hwSlot = "{$parts[0]}/{$parts[1]}";
                $hwPort = $parts[2];
            } elseif (count($parts) === 2) {
                $hwSlot = "0/{$parts[0]}";
                $hwPort = $parts[1];
            } elseif (count($parts) === 1) {
                $hwPort = $parts[0];
            }

            if ($ponType === 'epon') {
                $cmds = [
                    "// === [HUAWEI EPON ONT REGISTRATION] ===",
                    "enable",
                    "config",
                    "interface epon {$hwSlot}",
                    " ont add {$hwPort} {$onuId} mac-auth \"{$sn}\" oam ont-lineprofile-id {$lineProfile} ont-srvprofile-id {$srvProfile} desc \"{$name}\"",
                    " ont port native-vlan {$hwPort} {$onuId} eth 1 vlan {$vlan} priority 0",
                    "quit",
                    "service-port vlan {$vlan} epon {$hwSlot}/{$hwPort} ont {$onuId} multi-service user-vlan {$vlan} tag-transform translate",
                    "save"
                ];
            } else {
                $cmds = [
                    "// === [HUAWEI GPON ONT REGISTRATION (MA5608T/MA5600/MA5800)] ===",
                    "enable",
                    "config",
                    "interface gpon {$hwSlot}",
                    " ont add {$hwPort} {$onuId} sn-auth \"{$sn}\" omci ont-lineprofile-id {$lineProfile} ont-srvprofile-id {$srvProfile} desc \"{$name}\"",
                    " ont port native-vlan {$hwPort} {$onuId} eth 1 vlan {$vlan} priority 0",
                    "quit",
                    "service-port vlan {$vlan} gpon {$hwSlot}/{$hwPort} ont {$onuId} multi-service user-vlan {$vlan} tag-transform translate",
                    "save"
                ];
            }
            break;

        case 'hioso':
        case 'hsgq':
            $pt = ($ponType === 'gpon') ? 'gpon' : 'epon';
            $authType = ($ponType === 'gpon') ? 'sn' : 'mac';
            $hPon = (strpos($pon, '/') !== false) ? $pon : "0/{$pon}";
            $cmds = [
                "! === [" . strtoupper($brand) . " " . strtoupper($pt) . " ONU REGISTRATION] ===",
                "enable",
                "config",
                "interface {$pt} {$hPon}",
                " onu {$onuId} {$authType} {$sn}",
                " onu {$onuId} name {$name}",
                " onu {$onuId} description {$name}",
                " onu {$onuId} vlan-mode tag {$vlan}",
                "exit",
                "exit",
                "write"
            ];
            break;

        case 'vsol':
            $vPon = (strpos($pon, '/') !== false) ? $pon : "1/1/{$pon}";
            $authType = ($ponType === 'epon') ? 'mac' : 'sn';
            $cmds = [
                "! === [VSOL V1600 " . strtoupper($ponType) . " ONU REGISTRATION] ===",
                "enable",
                "configure terminal",
                "interface {$ponType}-olt_{$vPon}",
                " onu {$onuId} type {$onuType} {$authType} {$sn}",
                "exit",
                "interface {$ponType}-onu_{$vPon}:{$onuId}",
                " name {$name}",
                " description {$name}",
                " native-vlan 1 {$vlan}",
                "exit",
                "exit",
                "write"
            ];
            break;

        case 'cdata':
            $pt = ($ponType === 'gpon') ? 'gpon' : 'epon';
            $authType = ($ponType === 'gpon') ? 'sn' : 'mac';
            $cPon = (strpos($pon, '/') !== false) ? $pon : "0/{$pon}";
            $cmds = [
                "! === [C-DATA " . strtoupper($pt) . " ONU REGISTRATION] ===",
                "enable",
                "config",
                "interface {$pt} {$cPon}",
                " onu add {$onuId} {$authType} {$sn} type {$onuType}",
                " onu name {$onuId} {$name}",
                " onu vlan {$onuId} tag {$vlan}",
                "exit",
                "exit",
                "write"
            ];
            break;

        case 'bdcom':
            $pt = ($ponType === 'gpon') ? 'gpon' : 'epon';
            $authType = ($ponType === 'gpon') ? 'sn' : 'mac';
            $bPon = (strpos($pon, '/') !== false) ? $pon : "0/{$pon}";
            $cmds = [
                "! === [BDCOM " . strtoupper($pt) . " ONU REGISTRATION] ===",
                "enable",
                "configure terminal",
                "interface ".strtoupper($pt)."{$bPon}",
                " {$pt} bind-onu {$authType} {$sn} sequence {$onuId}",
                "exit",
                "interface ".strtoupper($pt)."{$bPon}:{$onuId}",
                " description {$name}",
                " {$pt} onu port 1 c-vlan {$vlan}",
                "exit",
                "exit",
                "write"
            ];
            break;

        default:
            $cmds = [
                "! === [GENERIC ONU REGISTRATION SCRIPT] ===",
                "enable",
                "configure terminal",
                "interface pon {$pon}",
                " register onu {$onuId} sn {$sn} name {$name} vlan {$vlan}",
                "exit",
                "write"
            ];
            break;
    }

    return [
        'title' => $title,
        'brand' => $brand,
        'commands' => $cmds,
        'script_text' => implode("\n", $cmds)
    ];
}

function getCliCommands($brand, $action, $params = [])
{
    $brand = strtolower($brand);

    switch ($action) {
        case 'enable':
            return getEnableCommands($brand);
        case 'unconfigured':
            return getUnconfiguredCommands($brand, $params);
        case 'provision':
            return getProvisionCommands($brand, $params);
        case 'delete':
            return getDeleteCommands($brand, $params);
        case 'show_onu':
            return getShowOnuCommands($brand, $params);
        case 'optical_check':
            return getOpticalCheckCommands($brand, $params);
        case 'reboot_onu':
            return getRebootCommands($brand, $params);
        default:
            return [];
    }
}

function getEnableCommands($brand)
{
    switch ($brand) {
        case 'zte':
        case 'vsol':
        case 'bdcom':
            return ['enable', 'configure terminal'];
        case 'huawei':
        case 'hioso':
        case 'hsgq':
        case 'cdata':
            return ['enable', 'config'];
        default:
            return ['enable'];
    }
}

function getUnconfiguredCommands($brand, $params)
{
    $pon = $params['pon'] ?? '1/1/1';
    $ponType = strtolower($params['pon_type'] ?? 'gpon');
    if ($ponType === 'gepon') $ponType = 'epon';

    switch ($brand) {
        case 'zte':
            return [
                'enable',
                "show {$ponType} onu uncfg {$ponType}-olt_{$pon}"
            ];
        case 'huawei':
            return [
                'enable',
                'config',
                "display ont autofind all"
            ];
        case 'hioso':
        case 'hsgq':
            return [
                'enable',
                "show pon onu uncfg"
            ];
        case 'vsol':
            return [
                'enable',
                "show {$ponType} onu uncfg {$ponType}-olt_{$pon}"
            ];
        case 'cdata':
            return [
                'enable',
                'config',
                "show onu uncfg"
            ];
        case 'bdcom':
            $pt = ($ponType === 'gpon') ? 'gpon' : 'epon';
            return [
                'enable',
                "show {$pt} onu-information unconfigure interface ".strtoupper($pt)."0/{$pon}"
            ];
        default:
            return ['enable', 'show onu uncfg'];
    }
}

function getProvisionCommands($brand, $params)
{
    $res = generateRegistrationScript($brand, $params);
    // Filter out comments starting with ! or //
    return array_values(array_filter($res['commands'], function($line) {
        $trimmed = trim($line);
        return $trimmed !== '' && strpos($trimmed, '!') !== 0 && strpos($trimmed, '//') !== 0;
    }));
}

function getDeleteCommands($brand, $params)
{
    $pon = $params['pon'] ?? '1/1/1';
    $onuId = $params['onu_id'] ?? 1;
    $ponType = strtolower($params['pon_type'] ?? 'gpon');
    if ($ponType === 'gepon') $ponType = 'epon';

    switch ($brand) {
        case 'zte':
            return [
                'enable',
                'configure terminal',
                "interface {$ponType}-olt_{$pon}",
                "no onu {$onuId}",
                "exit",
                "exit",
                "write"
            ];
        case 'huawei':
            return [
                'enable',
                'config',
                "interface {$ponType} 0/{$pon}",
                "ont delete {$pon} {$onuId}",
                "quit",
                "save"
            ];
        case 'hioso':
        case 'hsgq':
            $pt = ($ponType === 'gpon') ? 'gpon' : 'epon';
            return [
                'enable',
                'config',
                "interface {$pt} 0/{$pon}",
                "no onu {$onuId}",
                "exit",
                "exit",
                "write"
            ];
        case 'vsol':
            return [
                'enable',
                'configure terminal',
                "interface {$ponType}-olt_{$pon}",
                "no onu {$onuId}",
                "exit",
                "exit",
                "write"
            ];
        case 'cdata':
            $pt = ($ponType === 'gpon') ? 'gpon' : 'epon';
            return [
                'enable',
                'config',
                "interface {$pt} 0/{$pon}",
                "no onu {$onuId}",
                "exit",
                "exit",
                "write"
            ];
        case 'bdcom':
            $pt = ($ponType === 'gpon') ? 'gpon' : 'epon';
            return [
                'enable',
                'configure terminal',
                "interface ".strtoupper($pt)."0/{$pon}",
                "no {$pt} bind-onu sequence {$onuId}",
                "exit",
                "exit",
                "write"
            ];
        default:
            return [];
    }
}

function getShowOnuCommands($brand, $params)
{
    $pon = $params['pon'] ?? '1/1/1';
    $onuId = $params['onu_id'] ?? 1;
    $ponType = strtolower($params['pon_type'] ?? 'gpon');
    if ($ponType === 'gepon') $ponType = 'epon';

    switch ($brand) {
        case 'zte':
            return ['enable', "show {$ponType} onu state {$ponType}-olt_{$pon}"];
        case 'huawei':
            return ['enable', 'config', "interface {$ponType} 0/{$pon}", "display ont info all"];
        case 'hioso':
        case 'hsgq':
            $pt = ($ponType === 'gpon') ? 'gpon' : 'epon';
            return ['enable', "show pon onu state {$pt} 0/{$pon}"];
        case 'vsol':
            return ['enable', "show {$ponType} onu state {$ponType}-olt_{$pon}"];
        case 'cdata':
            $pt = ($ponType === 'gpon') ? 'gpon' : 'epon';
            return ['enable', 'config', "show onu state {$pt} 0/{$pon}"];
        case 'bdcom':
            $pt = ($ponType === 'gpon') ? 'gpon' : 'epon';
            return ['enable', "show {$pt} onu-information interface ".strtoupper($pt)."0/{$pon}"];
        default:
            return ['enable'];
    }
}

function getOpticalCheckCommands($brand, $params)
{
    $pon = $params['pon'] ?? '1/1/1';
    $onuId = $params['onu_id'] ?? 1;
    $ponType = strtolower($params['pon_type'] ?? 'gpon');
    if ($ponType === 'gepon') $ponType = 'epon';

    switch ($brand) {
        case 'zte':
            return [
                'enable',
                "show pon power attenuation {$ponType}-onu_{$pon}:{$onuId}",
                "show {$ponType} optical-power-info {$ponType}-onu_{$pon}:{$onuId}"
            ];
        case 'huawei':
            return [
                'enable',
                'config',
                "interface {$ponType} 0/{$pon}",
                "display ont optical-info {$pon} {$onuId}"
            ];
        case 'vsol':
            return [
                'enable',
                "show {$ponType} onu optical-power {$ponType}-olt_{$pon}:{$onuId}"
            ];
        case 'cdata':
            $pt = ($ponType === 'gpon') ? 'gpon' : 'epon';
            return [
                'enable',
                'config',
                "show onu optical-power {$pt} 0/{$pon} {$onuId}"
            ];
        case 'hioso':
        case 'hsgq':
            $pt = ($ponType === 'gpon') ? 'gpon' : 'epon';
            return [
                'enable',
                "show pon onu optical-info {$pt} 0/{$pon} {$onuId}"
            ];
        case 'bdcom':
            $pt = ($ponType === 'gpon') ? 'gpon' : 'epon';
            return [
                'enable',
                "show {$pt} optical-transceiver-power interface ".strtoupper($pt)."0/{$pon}:{$onuId}"
            ];
        default:
            return ['enable'];
    }
}

function getRebootCommands($brand, $params)
{
    $pon = $params['pon'] ?? '1/1/1';
    $onuId = $params['onu_id'] ?? 1;
    $ponType = strtolower($params['pon_type'] ?? 'gpon');
    if ($ponType === 'gepon') $ponType = 'epon';

    switch ($brand) {
        case 'zte':
            return [
                'enable',
                'configure terminal',
                "pon-onu-mng {$ponType}-onu_{$pon}:{$onuId}",
                "reboot",
                "exit",
                "exit"
            ];
        case 'huawei':
            return [
                'enable',
                'config',
                "interface {$ponType} 0/{$pon}",
                "ont reset {$pon} {$onuId}",
                "quit"
            ];
        case 'vsol':
            return [
                'enable',
                'configure terminal',
                "interface {$ponType}-olt_{$pon}",
                "onu reset {$onuId}",
                "exit",
                "exit"
            ];
        case 'cdata':
            $pt = ($ponType === 'gpon') ? 'gpon' : 'epon';
            return [
                'enable',
                'config',
                "interface {$pt} 0/{$pon}",
                "onu reset {$onuId}",
                "exit",
                "exit"
            ];
        case 'hioso':
        case 'hsgq':
            $pt = ($ponType === 'gpon') ? 'gpon' : 'epon';
            return [
                'enable',
                'config',
                "interface {$pt} 0/{$pon}",
                "onu reboot {$onuId}",
                "exit",
                "exit"
            ];
        case 'bdcom':
            $pt = ($ponType === 'gpon') ? 'gpon' : 'epon';
            return [
                'enable',
                'configure terminal',
                "interface ".strtoupper($pt)."0/{$pon}",
                "{$pt} reboot-onu sequence {$onuId}",
                "exit",
                "exit"
            ];
        default:
            return [];
    }
}

// ====================== CLI OUTPUT PARSERS ======================

function parseUnconfiguredOnus($brand, $output, $pon = '')
{
    $brand = strtolower($brand);
    $onus = [];
    $lines = is_array($output) ? $output : explode("\n", $output);

    foreach ($lines as $line) {
        $line = trim($line);
        if (empty($line)) continue;

        $match = null;

        switch ($brand) {
            case 'zte':
                // Format: gpon-olt_1/1/1:  ONU Number: , SN: ZTEG12345678, ...
                if (preg_match('/(?:gpon|epon)-olt_(\S+).*?(?:SN|MAC):\s*(\S+)/i', $line, $match)) {
                    $onus[] = [
                        'pon' => $match[1],
                        'sn' => $match[2],
                        'model' => 'Unknown',
                        'vendor' => 'ZTE'
                    ];
                }
                // Also try: OnuIndex SN OnuType
                if (preg_match('/^\s*\d+\s+(\S+)\s+(\S+)/i', $line, $match)) {
                    if (strlen($match[1]) >= 8 && !preg_match('/^(ONU|Index|Num)/i', $match[1])) {
                        $onus[] = [
                            'pon' => $pon,
                            'sn' => $match[1],
                            'model' => $match[2] ?? 'Unknown',
                            'vendor' => 'ZTE'
                        ];
                    }
                }
                break;

            case 'huawei':
                // Format: F/S/P OntID SN ... 
                if (preg_match('/^\s*(?:[A-Za-z0-9]+-)?(\d+\/\d+\/\d+)\s+(\d+)\s+(\S+)/i', $line, $match)) {
                    if (strlen($match[3]) >= 8) {
                        $onus[] = [
                            'pon' => $match[1],
                            'sn' => $match[3],
                            'onu_id' => (int)$match[2],
                            'model' => 'Unknown',
                            'vendor' => 'Huawei'
                        ];
                    }
                }
                // Also: Number: X SN: XXXX
                if (preg_match('/Number.*?:\s*(\d+).*?SN.*?:\s*(\S+)/i', $line, $match)) {
                    $onus[] = [
                        'pon' => $pon,
                        'sn' => $match[2],
                        'model' => 'Unknown',
                        'vendor' => 'Huawei'
                    ];
                }
                break;

            case 'hioso':
            case 'hsgq':
                // Format: gpon 0/1:2  SN: XXXX Type: YYYY
                if (preg_match('/gpon\s+(\S+).*?SN[:\s]+(\S+)/i', $line, $match)) {
                    $onus[] = [
                        'pon' => $match[1],
                        'sn' => $match[2],
                        'model' => 'Unknown',
                        'vendor' => ucfirst($brand)
                    ];
                }
                // Also try simple: pon/onu  SN
                if (preg_match('/^\s*(\d+\/\d+):?(\d+)?\s+(\S{8,})/i', $line, $match)) {
                    $onus[] = [
                        'pon' => $match[1],
                        'sn' => $match[3],
                        'model' => 'Unknown',
                        'vendor' => ucfirst($brand)
                    ];
                }
                break;

            case 'vsol':
            case 'cdata':
                if (preg_match('/gpon-olt[_\s]+(\S+).*?SN[:\s]+(\S+)/i', $line, $match)) {
                    $onus[] = [
                        'pon' => $match[1],
                        'sn' => $match[2],
                        'model' => 'Unknown',
                        'vendor' => strtoupper($brand)
                    ];
                }
                if (preg_match('/^\s*(\d+)\s+(\S{8,})\s+(\S+)/i', $line, $match)) {
                    if (!preg_match('/^(ONU|Index|Num|---)/i', $match[2])) {
                        $onus[] = [
                            'pon' => $pon,
                            'sn' => $match[2],
                            'model' => $match[3] ?? 'Unknown',
                            'vendor' => strtoupper($brand)
                        ];
                    }
                }
                break;

            case 'bdcom':
                if (preg_match('/EPON0\/(\S+).*?MAC[:\s]+(\S+)/i', $line, $match)) {
                    $onus[] = [
                        'pon' => $match[1],
                        'sn' => $match[2],
                        'model' => 'Unknown',
                        'vendor' => 'BDCOM'
                    ];
                }
                break;
        }
    }

    return $onus;
}

// ====================== HELPER: PON PORT FORMAT ======================

function formatPonPort($brand, $slot, $port)
{
    switch (strtolower($brand)) {
        case 'zte':
            return "1/{$slot}/{$port}";
        case 'huawei':
            return "0/{$slot}/{$port}";
        case 'hioso':
        case 'hsgq':
            return "0/{$port}";
        case 'vsol':
            return "1/{$slot}/{$port}";
        case 'cdata':
            return "0/{$port}";
        case 'bdcom':
            return "{$port}";
        default:
            return "0/{$port}";
    }
}

function generatePonPorts($brand, $totalPon)
{
    $ports = [];
    $brand = strtolower($brand);

    for ($i = 1; $i <= $totalPon; $i++) {
        switch ($brand) {
            case 'zte':
                $ports[] = "1/1/{$i}";
                break;
            case 'huawei':
                $ports[] = "0/0/{$i}";
                break;
            case 'hioso':
            case 'hsgq':
                $ports[] = "0/{$i}";
                break;
            case 'vsol':
                $ports[] = "1/1/{$i}";
                break;
            case 'cdata':
                $ports[] = "0/{$i}";
                break;
            case 'bdcom':
                $ports[] = "{$i}";
                break;
            default:
                $ports[] = "0/{$i}";
        }
    }

    return $ports;
}

// ====================== OLT DATABASE HELPERS ======================

function getAllOltDevices()
{
    return fetchAll("SELECT * FROM olt_devices ORDER BY name ASC");
}

function getOltDevice($id)
{
    return fetchOne("SELECT * FROM olt_devices WHERE id = ?", [(int)$id]);
}

function getActiveOltDevices()
{
    return fetchAll("SELECT * FROM olt_devices WHERE is_active = 1 ORDER BY name ASC");
}

function getOltOnusByDevice($oltId)
{
    return fetchAll("SELECT o.*, c.name as customer_name, c.pppoe_username, c.phone as customer_phone, c.address as customer_address, c.status as customer_status
                     FROM olt_onus o 
                     LEFT JOIN customers c ON o.customer_id = c.id 
                     WHERE o.olt_device_id = ? 
                     ORDER BY o.pon_port ASC, o.onu_id ASC", [(int)$oltId]);
}

function getOltOnusByPon($oltId, $ponPort)
{
    return fetchAll("SELECT o.*, c.name as customer_name, c.pppoe_username, c.phone as customer_phone, c.address as customer_address, c.status as customer_status
                     FROM olt_onus o 
                     LEFT JOIN customers c ON o.customer_id = c.id 
                     WHERE o.olt_device_id = ? AND o.pon_port = ? 
                     ORDER BY o.onu_id ASC", [(int)$oltId, $ponPort]);
}

function getOltOnuById($id)
{
    return fetchOne("SELECT o.*, d.name as olt_name, d.brand as olt_brand, d.host as olt_host, d.pon_type,
                            c.name as customer_name, c.pppoe_username, c.phone as customer_phone, c.address as customer_address, c.status as customer_status, c.router_id
                     FROM olt_onus o
                     LEFT JOIN olt_devices d ON o.olt_device_id = d.id
                     LEFT JOIN customers c ON o.customer_id = c.id
                     WHERE o.id = ?", [(int)$id]);
}

function getOltOnuBySn($sn)
{
    return fetchOne("SELECT o.*, d.name as olt_name, d.brand as olt_brand, d.host as olt_host, d.pon_type,
                            c.name as customer_name, c.pppoe_username
                     FROM olt_onus o
                     LEFT JOIN olt_devices d ON o.olt_device_id = d.id
                     LEFT JOIN customers c ON o.customer_id = c.id
                     WHERE o.serial_number = ?", [trim($sn)]);
}

function deleteOltOnuById($id)
{
    return query("DELETE FROM olt_onus WHERE id = ?", [(int)$id]);
}

function saveOnuData($oltId, $ponPortOrData, $onuId = null, $data = [])
{
    if (is_array($ponPortOrData)) {
        $data = $ponPortOrData;
        $ponPort = $data['pon_port'] ?? '1/1/1';
        $onuId = (int)($data['onu_id'] ?? 1);
    } else {
        $ponPort = (string)$ponPortOrData;
        $onuId = (int)$onuId;
    }

    $sn = $data['serial_number'] ?? ($data['sn'] ?? '');

    $existing = null;
    if (!empty($sn)) {
        $existing = fetchOne(
            "SELECT id FROM olt_onus WHERE olt_device_id = ? AND ( (pon_port = ? AND onu_id = ?) OR serial_number = ? )",
            [(int)$oltId, $ponPort, (int)$onuId, $sn]
        );
    } else {
        $existing = fetchOne(
            "SELECT id FROM olt_onus WHERE olt_device_id = ? AND pon_port = ? AND onu_id = ?",
            [(int)$oltId, $ponPort, (int)$onuId]
        );
    }

    $data['updated_at'] = date('Y-m-d H:i:s');
    if (!empty($sn)) {
        $data['serial_number'] = $sn;
        unset($data['sn']);
    }

    if ($existing) {
        update('olt_onus', $data, 'id = ?', [$existing['id']]);
        return $existing['id'];
    } else {
        $data['olt_device_id'] = (int)$oltId;
        $data['pon_port'] = $ponPort;
        $data['onu_id'] = (int)$onuId;
        $data['created_at'] = date('Y-m-d H:i:s');
        return insert('olt_onus', $data);
    }
}

