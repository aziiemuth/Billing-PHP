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
    if ($rxPower === null) return ['class' => 'secondary', 'label' => 'N/A'];
    if ($rxPower > -20)    return ['class' => 'success',   'label' => 'Excellent'];
    if ($rxPower > -25)    return ['class' => 'success',   'label' => 'Good'];
    if ($rxPower > -27)    return ['class' => 'warning',   'label' => 'Fair'];
    return ['class' => 'danger', 'label' => 'Weak'];
}

// ====================== CLI COMMAND TEMPLATES ======================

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
        default:
            return [];
    }
}

function getEnableCommands($brand)
{
    switch ($brand) {
        case 'zte':
            return ['enable', 'configure terminal'];
        case 'huawei':
            return ['enable', 'config'];
        case 'hioso':
        case 'hsgq':
            return ['enable', 'config'];
        case 'vsol':
            return ['enable', 'configure terminal'];
        case 'cdata':
            return ['enable', 'config'];
        case 'bdcom':
            return ['enable', 'configure terminal'];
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
    $pon = $params['pon'] ?? '1/1/1';
    $onuId = $params['onu_id'] ?? 1;
    $sn = $params['sn'] ?? '';
    $name = $params['name'] ?? 'ONU';
    $onuType = $params['onu_type'] ?? 'default';
    $vlan = $params['vlan'] ?? 100;
    $ponType = strtolower($params['pon_type'] ?? 'gpon');
    if ($ponType === 'gepon') $ponType = 'epon';

    switch ($brand) {
        case 'zte':
            if ($ponType === 'epon') {
                return [
                    'enable',
                    'configure terminal',
                    "interface epon-olt_{$pon}",
                    "onu {$onuId} type {$onuType} mac {$sn}",
                    "exit",
                    "interface epon-onu_{$pon}:{$onuId}",
                    "name {$name}",
                    "switchport mode trunk vport 1",
                    "vport-mode port 1 vlan-mode tag {$vlan}",
                    "exit",
                    "exit",
                    "write"
                ];
            } else {
                return [
                    'enable',
                    'configure terminal',
                    "interface gpon-olt_{$pon}",
                    "onu {$onuId} type {$onuType} sn {$sn}",
                    "exit",
                    "interface gpon-onu_{$pon}:{$onuId}",
                    "name {$name}",
                    "tcont 1 profile default",
                    "gemport 1 tcont 1",
                    "switchport mode trunk vport 1",
                    "service-port 1 vport 1 user-vlan {$vlan} vlan {$vlan}",
                    "exit",
                    "exit",
                    "write"
                ];
            }
        case 'huawei':
            if ($ponType === 'epon') {
                return [
                    'enable',
                    'config',
                    "interface epon 0/{$pon}",
                    "ont add {$pon} {$onuId} mac-auth \"{$sn}\" oam ont-lineprofile-id 1 ont-srvprofile-id 1 desc \"{$name}\"",
                    "ont port native-vlan {$pon} {$onuId} eth 1 vlan {$vlan} priority 0",
                    "quit",
                    "save"
                ];
            } else {
                return [
                    'enable',
                    'config',
                    "interface gpon 0/{$pon}",
                    "ont add {$pon} {$onuId} sn-auth \"{$sn}\" omci ont-lineprofile-id 1 ont-srvprofile-id 1 desc \"{$name}\"",
                    "ont port native-vlan {$pon} {$onuId} eth 1 vlan {$vlan} priority 0",
                    "quit",
                    "save"
                ];
            }
        case 'hioso':
        case 'hsgq':
            $pt = ($ponType === 'gpon') ? 'gpon' : 'epon';
            $authType = ($ponType === 'gpon') ? 'sn' : 'mac';
            return [
                'enable',
                'config',
                "interface {$pt} 0/{$pon}",
                "onu {$onuId} {$authType} {$sn}",
                "onu {$onuId} name {$name}",
                "exit",
                "exit",
                "write"
            ];
        case 'vsol':
            return [
                'enable',
                'configure terminal',
                "interface {$ponType}-olt_{$pon}",
                "onu {$onuId} type {$onuType} " . ($ponType === 'epon' ? 'mac' : 'sn') . " {$sn}",
                "exit",
                "interface {$ponType}-onu_{$pon}:{$onuId}",
                "name {$name}",
                "exit",
                "exit",
                "write"
            ];
        case 'cdata':
            $pt = ($ponType === 'gpon') ? 'gpon' : 'epon';
            $authType = ($ponType === 'gpon') ? 'sn' : 'mac';
            return [
                'enable',
                'config',
                "interface {$pt} 0/{$pon}",
                "onu add {$onuId} {$authType} {$sn} type {$onuType}",
                "onu name {$onuId} {$name}",
                "exit",
                "exit",
                "write"
            ];
        case 'bdcom':
            $pt = ($ponType === 'gpon') ? 'gpon' : 'epon';
            $authType = ($ponType === 'gpon') ? 'sn' : 'mac';
            return [
                'enable',
                'configure terminal',
                "interface ".strtoupper($pt)."0/{$pon}",
                "{$pt} bind-onu {$authType} {$sn} sequence {$onuId}",
                "exit",
                "exit",
                "write"
            ];
        default:
            return [];
    }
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
    return fetchAll("SELECT o.*, c.name as customer_name, c.pppoe_username 
                     FROM olt_onus o 
                     LEFT JOIN customers c ON o.customer_id = c.id 
                     WHERE o.olt_device_id = ? 
                     ORDER BY o.pon_port ASC, o.onu_id ASC", [(int)$oltId]);
}

function getOltOnusByPon($oltId, $ponPort)
{
    return fetchAll("SELECT o.*, c.name as customer_name, c.pppoe_username 
                     FROM olt_onus o 
                     LEFT JOIN customers c ON o.customer_id = c.id 
                     WHERE o.olt_device_id = ? AND o.pon_port = ? 
                     ORDER BY o.onu_id ASC", [(int)$oltId, $ponPort]);
}

function saveOnuData($oltId, $ponPort, $onuId, $data)
{
    $existing = fetchOne(
        "SELECT id FROM olt_onus WHERE olt_device_id = ? AND pon_port = ? AND onu_id = ?",
        [(int)$oltId, $ponPort, (int)$onuId]
    );

    $data['updated_at'] = date('Y-m-d H:i:s');

    if ($existing) {
        return update('olt_onus', $data, 'id = ?', [$existing['id']]);
    } else {
        $data['olt_device_id'] = (int)$oltId;
        $data['pon_port'] = $ponPort;
        $data['onu_id'] = (int)$onuId;
        $data['created_at'] = date('Y-m-d H:i:s');
        return insert('olt_onus', $data);
    }
}
