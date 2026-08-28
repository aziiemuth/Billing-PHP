<?php
/**
 * API: OLT Management
 * AJAX endpoints for OLT operations (SNMP scan, Telnet provision, traffic monitoring, etc.)
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/olt_brands.php';
require_once __DIR__ . '/../includes/olt_snmp.php';
require_once __DIR__ . '/../includes/olt_telnet.php';

// Allow admin and technician
if (!isAdminLoggedIn() && !isTechnicianLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

/**
 * Main API Dispatcher
 */
function handleOltApiRequest()
{
    try {
        $action = trim($_REQUEST['action'] ?? '');

        switch ($action) {
            case 'test_connection':
                oltApiTestConnection((int)($_REQUEST['olt_id'] ?? 0));
                break;

            case 'scan_onus':
                oltApiScanOnus((int)($_REQUEST['olt_id'] ?? 0), $_REQUEST['pon'] ?? '');
                break;

            case 'unconfigured':
                oltApiUnconfigured((int)($_REQUEST['olt_id'] ?? 0), $_REQUEST['pon'] ?? '');
                break;

            case 'provision':
                oltApiProvision((int)($_POST['olt_id'] ?? 0), $_POST);
                break;

            case 'delete_onu':
                oltApiDeleteOnu((int)($_POST['olt_id'] ?? 0), $_POST);
                break;

            case 'generate_script':
                oltApiGenerateScript((int)($_REQUEST['olt_id'] ?? 0), trim($_REQUEST['brand'] ?? ''), $_REQUEST);
                break;

            case 'get_onu':
                oltApiGetOnu((int)($_REQUEST['id'] ?? 0), trim($_REQUEST['sn'] ?? ''));
                break;

            case 'save_onu':
                oltApiSaveOnu($_POST);
                break;

            case 'delete_onu_db':
                oltApiDeleteOnuDb((int)($_POST['id'] ?? 0));
                break;

            case 'check_optical':
                oltApiCheckOptical($_REQUEST);
                break;

            case 'check_traffic':
                oltApiCheckTraffic((int)($_REQUEST['id'] ?? 0), trim($_REQUEST['sn'] ?? ''));
                break;

            case 'reboot_onu':
                oltApiRebootOnu($_POST);
                break;

            case 'db_onus':
                oltApiDbOnus((int)($_REQUEST['olt_id'] ?? 0), $_REQUEST['pon'] ?? '');
                break;

            default:
                echo json_encode(['success' => false, 'message' => 'Unknown action: ' . $action]);
                break;
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
}

/**
 * Test SNMP Connection
 */
function oltApiTestConnection(int $oltId)
{
    $olt = getOltDevice($oltId);
    if (!$olt) {
        echo json_encode(['success' => false, 'message' => 'OLT device not found']);
        return;
    }

    $snmp = new PhpSnmpClient(5, 1);
    $result = $snmp->testConnection($olt['host'], $olt['snmp_community'], (int)$olt['snmp_port']);

    if ($result['success']) {
        echo json_encode([
            'success' => true,
            'message' => 'SNMP connection successful',
            'sysDescr' => $result['sysDescr'] ?? ''
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'SNMP connection failed: No response']);
    }
}

/**
 * Scan all ONUs via SNMP
 */
function oltApiScanOnus(int $oltId, string $ponFilter)
{
    $olt = getOltDevice($oltId);
    if (!$olt) {
        echo json_encode(['success' => false, 'message' => 'OLT device not found']);
        return;
    }

    $profile = getSnmpProfile($olt['brand']);
    if (!$profile) {
        echo json_encode(['success' => false, 'message' => 'Unknown OLT brand: ' . $olt['brand']]);
        return;
    }

    $snmp = new PhpSnmpClient(8, 1);

    // Walk status table
    $statusData = $snmp->getBulk($olt['host'], $olt['snmp_community'], $profile['status_table'], (int)$olt['snmp_port'], 30);
    if (empty($statusData)) {
        $statusData = $snmp->walk($olt['host'], $olt['snmp_community'], $profile['status_table'], (int)$olt['snmp_port']);
    }

    if (empty($statusData)) {
        echo json_encode(['success' => true, 'data' => ['onus' => [], 'stats' => ['total' => 0, 'online' => 0, 'offline' => 0, 'weak' => 0]]]);
        return;
    }

    $nameData = $snmp->getBulk($olt['host'], $olt['snmp_community'], $profile['name_table'], (int)$olt['snmp_port'], 30);
    $snData = $snmp->getBulk($olt['host'], $olt['snmp_community'], $profile['sn_table'], (int)$olt['snmp_port'], 30);

    $rxData = !empty($profile['rx_power_table']) ? $snmp->getBulk($olt['host'], $olt['snmp_community'], $profile['rx_power_table'], (int)$olt['snmp_port'], 30) : [];
    $txData = !empty($profile['tx_power_table']) ? $snmp->getBulk($olt['host'], $olt['snmp_community'], $profile['tx_power_table'], (int)$olt['snmp_port'], 30) : [];
    $distData = !empty($profile['distance_table']) ? $snmp->getBulk($olt['host'], $olt['snmp_community'], $profile['distance_table'], (int)$olt['snmp_port'], 30) : [];

    $onus = [];
    $stats = ['total' => 0, 'online' => 0, 'offline' => 0, 'weak' => 0];
    $baseOidLen = strlen($profile['status_table']) + 1;

    foreach ($statusData as $oid => $statusValue) {
        $suffix = substr($oid, $baseOidLen);
        $parts = explode('.', $suffix);

        $ponPort = $suffix;
        $onuIdVal = 0;

        if (count($parts) >= 2) {
            $ponPort = implode('.', array_slice($parts, 0, -1));
            $onuIdVal = (int)end($parts);
        } elseif (count($parts) === 1) {
            $ponPort = '0';
            $onuIdVal = (int)$parts[0];
        }

        $ponDisplay = $ponPort;
        if (!empty($ponFilter) && $ponDisplay !== $ponFilter) {
            continue;
        }

        $isOnline = isOnuOnline($olt['brand'], $statusValue);

        $nameOid = $profile['name_table'] . '.' . $suffix;
        $name = $nameData[$nameOid] ?? '';

        $snOid = $profile['sn_table'] . '.' . $suffix;
        $sn = $snData[$snOid] ?? '';

        $rxOid = $profile['rx_power_table'] . '.' . $suffix;
        $rxRaw = $rxData[$rxOid] ?? null;
        $rxPower = convertOpticalPower($rxRaw, $profile['rx_power_divisor']);

        $txOid = $profile['tx_power_table'] . '.' . $suffix;
        $txRaw = $txData[$txOid] ?? null;
        $txPower = convertOpticalPower($txRaw, $profile['tx_power_divisor']);

        $distOid = $profile['distance_table'] . '.' . $suffix;
        $distRaw = $distData[$distOid] ?? null;
        $distance = convertDistance($distRaw, $profile['distance_divisor']);

        $stats['total']++;
        if ($isOnline) {
            $stats['online']++;
        } else {
            $stats['offline']++;
        }

        if ($rxPower !== null && $rxPower < -27) {
            $stats['weak']++;
        }

        $onuRecord = [
            'olt_id' => $oltId,
            'pon_port' => $ponDisplay,
            'onu_id' => $onuIdVal,
            'name' => $name,
            'sn' => $sn,
            'status' => $isOnline ? 'online' : 'offline',
            'rx_power' => $rxPower,
            'tx_power' => $txPower,
            'distance' => $distance,
            'signal_quality' => getSignalQuality($rxPower),
            'last_seen' => $isOnline ? date('Y-m-d H:i:s') : null
        ];

        saveOnuData($oltId, $ponDisplay, $onuIdVal, $onuRecord);
        $onus[] = $onuRecord;
    }

    echo json_encode([
        'success' => true,
        'data' => [
            'onus' => $onus,
            'stats' => $stats
        ]
    ]);
}

/**
 * Scan unconfigured ONUs via Telnet CLI
 */
function oltApiUnconfigured(int $oltId, string $pon)
{
    $olt = getOltDevice($oltId);
    if (!$olt) {
        echo json_encode(['success' => false, 'message' => 'OLT device not found']);
        return;
    }

    $telnet = new PhpTelnetClient(15, false);

    try {
        $telnet->connect(
            $olt['host'],
            (int)$olt['telnet_port'],
            $olt['telnet_username'],
            $olt['telnet_password'],
            $olt['brand']
        );

        $commands = getCliCommands($olt['brand'], 'find_unconfigured', [
            'pon' => $pon,
            'pon_type' => $olt['pon_type'] ?? 'gpon'
        ]);

        $results = $telnet->executeCommands($commands, 3);
        $telnet->disconnect();

        $rawOutput = '';
        foreach ($results as $r) {
            $rawOutput .= $r['output'] . "\n";
        }

        $unconfigured = parseUnconfiguredOnus($olt['brand'], $rawOutput);

        echo json_encode([
            'success' => true,
            'data' => [
                'onus' => $unconfigured,
                'raw_output' => $rawOutput
            ]
        ]);
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Telnet error: ' . $e->getMessage()
        ]);
    }
}

/**
 * Provision ONU via Telnet CLI
 */
function oltApiProvision(int $oltId, array $params)
{
    $olt = getOltDevice($oltId);
    if (!$olt) {
        echo json_encode(['success' => false, 'message' => 'OLT device not found']);
        return;
    }

    $telnet = new PhpTelnetClient(15, true);

    try {
        $telnet->connect(
            $olt['host'],
            (int)$olt['telnet_port'],
            $olt['telnet_username'],
            $olt['telnet_password'],
            $olt['brand']
        );

        $commands = getCliCommands($olt['brand'], 'register_onu', [
            'pon' => $params['pon'] ?? '1/1/1',
            'onu_id' => $params['onu_id'] ?? 1,
            'sn' => $params['sn'] ?? '',
            'name' => $params['name'] ?? 'ONU',
            'onu_type' => $params['onu_type'] ?? 'default',
            'vlan' => $params['vlan'] ?? 100,
            'pon_type' => $olt['pon_type'] ?? 'gpon'
        ]);

        $results = $telnet->executeCommands($commands, 4);
        $telnet->disconnect();

        $fullOutput = '';
        foreach ($results as $r) {
            $fullOutput .= "[{$r['command']}]\n{$r['output']}\n\n";
        }

        $provisionPon = $params['pon'] ?? '';
        $provisionOnuId = (int)($params['onu_id'] ?? 1);

        saveOnuData($oltId, $provisionPon, $provisionOnuId, [
            'olt_id' => $oltId,
            'pon_port' => $provisionPon,
            'onu_id' => $provisionOnuId,
            'serial_number' => $params['sn'] ?? '',
            'name' => $params['name'] ?? '',
            'onu_type' => $params['onu_type'] ?? 'default',
            'vlan' => $params['vlan'] ?? 100,
            'customer_id' => !empty($params['customer_id']) ? (int)$params['customer_id'] : null,
            'status' => 'online',
            'last_seen' => date('Y-m-d H:i:s')
        ]);

        logActivity('OLT_PROVISION', "ONU registered on {$olt['name']} PON {$params['pon']} SN {$params['sn']}");

        echo json_encode([
            'success' => true,
            'message' => 'ONU berhasil didaftarkan',
            'output' => $fullOutput
        ]);
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Provisioning error: ' . $e->getMessage()
        ]);
    }
}

/**
 * Delete ONU via Telnet CLI
 */
function oltApiDeleteOnu(int $oltId, array $params)
{
    $olt = getOltDevice($oltId);
    if (!$olt) {
        echo json_encode(['success' => false, 'message' => 'OLT device not found']);
        return;
    }

    $telnet = new PhpTelnetClient(15, true);

    try {
        $telnet->connect(
            $olt['host'],
            (int)$olt['telnet_port'],
            $olt['telnet_username'],
            $olt['telnet_password'],
            $olt['brand']
        );

        $commands = getCliCommands($olt['brand'], 'delete_onu', [
            'pon' => $params['pon'] ?? '',
            'onu_id' => $params['onu_id'] ?? 1,
            'sn' => $params['sn'] ?? '',
            'pon_type' => $olt['pon_type'] ?? 'gpon'
        ]);

        $results = $telnet->executeCommands($commands, 4);
        $telnet->disconnect();

        $fullOutput = '';
        foreach ($results as $r) {
            $fullOutput .= "[{$r['command']}]\n{$r['output']}\n\n";
        }

        query(
            "DELETE FROM olt_onus WHERE olt_device_id = ? AND pon_port = ? AND onu_id = ?",
            [$oltId, $params['pon'], $params['onu_id']]
        );

        logActivity('OLT_DELETE_ONU', "ONU deleted on {$olt['name']} PON {$params['pon']} ONU#{$params['onu_id']}");

        echo json_encode([
            'success' => true,
            'message' => 'ONU berhasil dihapus',
            'output' => $fullOutput
        ]);
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Delete error: ' . $e->getMessage()
        ]);
    }
}

/**
 * Generate CLI registration script
 */
function oltApiGenerateScript(int $oltId, string $brand, array $params)
{
    if ($oltId > 0) {
        $olt = getOltDevice($oltId);
        if ($olt) {
            $brand = $olt['brand'];
            if (empty($params['pon_type'])) {
                $params['pon_type'] = $olt['pon_type'] ?? 'gpon';
            }
        }
    }

    if (empty($brand)) {
        $brand = 'zte';
    }

    $scriptData = generateRegistrationScript($brand, $params);

    echo json_encode([
        'success' => true,
        'data' => $scriptData
    ]);
}

/**
 * Get Single ONU info
 */
function oltApiGetOnu(int $id, string $sn)
{
    $onu = null;
    if ($id > 0) {
        $onu = getOltOnuById($id);
    } elseif (!empty($sn)) {
        $onu = getOltOnuBySn($sn);
    }

    if (!$onu) {
        echo json_encode(['success' => false, 'message' => 'ONU tidak ditemukan']);
        return;
    }

    $onu['optical_quality'] = getOpticalQualityDetail($onu['rx_power']);

    echo json_encode([
        'success' => true,
        'data' => $onu
    ]);
}

/**
 * Save or update ONU in DB
 */
function oltApiSaveOnu(array $params)
{
    $id = (int)($params['id'] ?? 0);
    $oltId = (int)($params['olt_device_id'] ?? ($params['olt_id'] ?? 0));
    $ponPort = trim($params['pon_port'] ?? '');
    $onuId = (int)($params['onu_id'] ?? 0);
    $sn = trim($params['serial_number'] ?? ($params['sn'] ?? ''));
    $name = trim($params['name'] ?? '');
    $onuType = trim($params['onu_type'] ?? 'default');
    $vlan = !empty($params['vlan']) ? (int)$params['vlan'] : null;
    $customerId = !empty($params['customer_id']) ? (int)$params['customer_id'] : null;
    $status = trim($params['status'] ?? 'unknown');

    if (empty($oltId) || empty($ponPort) || empty($sn)) {
        echo json_encode(['success' => false, 'message' => 'OLT Device, PON Port, dan Serial Number wajib diisi']);
        return;
    }

    $data = [
        'olt_device_id' => $oltId,
        'pon_port'      => $ponPort,
        'onu_id'        => $onuId > 0 ? $onuId : 1,
        'serial_number' => $sn,
        'name'          => $name,
        'onu_type'      => $onuType,
        'vlan'          => $vlan,
        'customer_id'   => $customerId,
        'status'        => $status,
        'updated_at'    => date('Y-m-d H:i:s')
    ];

    if ($id > 0) {
        update('olt_onus', $data, 'id = ?', [$id]);
        $savedId = $id;
        logActivity('OLT_ONU_UPDATE', "ONU #{$id} updated: SN={$sn}");
    } else {
        $data['created_at'] = date('Y-m-d H:i:s');
        $savedId = insert('olt_onus', $data);
        logActivity('OLT_ONU_ADD', "ONU added manually: SN={$sn} on OLT #{$oltId}");
    }

    echo json_encode([
        'success' => true,
        'message' => 'Data ONU berhasil disimpan',
        'id' => $savedId
    ]);
}

/**
 * Delete ONU from DB only
 */
function oltApiDeleteOnuDb(int $id)
{
    if ($id <= 0) {
        echo json_encode(['success' => false, 'message' => 'ID tidak valid']);
        return;
    }

    $onu = getOltOnuById($id);
    if ($onu) {
        deleteOltOnuById($id);
        logActivity('OLT_DELETE_ONU_DB', "ONU removed from DB: SN={$onu['serial_number']}");
        echo json_encode(['success' => true, 'message' => 'ONU berhasil dihapus dari database']);
    } else {
        echo json_encode(['success' => false, 'message' => 'ONU tidak ditemukan']);
    }
}

/**
 * Check single ONU live optical power
 */
function oltApiCheckOptical(array $params)
{
    $id = (int)($params['id'] ?? 0);
    $onu = null;
    if ($id > 0) {
        $onu = getOltOnuById($id);
    }

    $oltId = (int)($onu['olt_device_id'] ?? ($params['olt_id'] ?? 0));
    $pon = $onu['pon_port'] ?? ($params['pon'] ?? '');
    $onuId = (int)($onu['onu_id'] ?? ($params['onu_id'] ?? 1));
    $sn = $onu['serial_number'] ?? ($params['sn'] ?? '');

    $olt = getOltDevice($oltId);
    if (!$olt) {
        echo json_encode(['success' => false, 'message' => 'OLT device not found']);
        return;
    }

    $rxPower = null;
    $txPower = null;
    $distance = null;
    $cliOutput = '';

    // Try CLI optical check command via Telnet
    try {
        $telnet = new PhpTelnetClient(10, false);
        $telnet->connect(
            $olt['host'],
            (int)$olt['telnet_port'],
            $olt['telnet_username'],
            $olt['telnet_password'],
            $olt['brand']
        );

        $cmds = getCliCommands($olt['brand'], 'optical_check', [
            'pon' => $pon,
            'onu_id' => $onuId,
            'sn' => $sn,
            'pon_type' => $olt['pon_type'] ?? 'gpon'
        ]);

        $results = $telnet->executeCommands($cmds, 3);
        $telnet->disconnect();

        foreach ($results as $r) {
            $cliOutput .= "[{$r['command']}]\n{$r['output']}\n\n";

            if (preg_match('/(?:Rx|receive|Rx\s*optical|CATV\s*Rx)\s*power.*?[:=]\s*([+-]?\d+(?:\.\d+)?)/i', $r['output'], $m)) {
                $rxPower = (float)$m[1];
            }
            if (preg_match('/(?:Tx|transmit|Tx\s*optical)\s*power.*?[:=]\s*([+-]?\d+(?:\.\d+)?)/i', $r['output'], $m)) {
                $txPower = (float)$m[1];
            }
            if (preg_match('/(?:distance|fiber\s*length|distance\(m\)|distance\(km\)).*?[:=]\s*([+-]?\d+(?:\.\d+)?)/i', $r['output'], $m)) {
                $distVal = (float)$m[1];
                $distance = ($distVal > 0 && $distVal < 100) ? round($distVal * 1000, 1) : round($distVal, 1);
            }
        }
    } catch (Exception $e) {
        // Fallback
    }

    if ($rxPower === null) {
        $profile = getSnmpProfile($olt['brand']);
        if ($profile && !empty($profile['rx_power_table'])) {
            $snmp = new PhpSnmpClient(4, 1);
            $snmp->getBulk($olt['host'], $olt['snmp_community'], $profile['rx_power_table'], (int)$olt['snmp_port'], 30);
            if ($onu && $onu['rx_power'] !== null) {
                $rxPower = (float)$onu['rx_power'];
                $txPower = $onu['tx_power'] !== null ? (float)$onu['tx_power'] : null;
                $distance = $onu['distance'] !== null ? (float)$onu['distance'] : null;
            }
        }
    }

    if ($onu && $rxPower !== null) {
        update('olt_onus', [
            'rx_power' => $rxPower,
            'tx_power' => $txPower ?? $onu['tx_power'],
            'distance' => $distance ?? $onu['distance'],
            'last_seen' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ], 'id = ?', [$onu['id']]);
    }

    $quality = getOpticalQualityDetail($rxPower);

    echo json_encode([
        'success' => true,
        'data' => [
            'rx_power' => $rxPower,
            'tx_power' => $txPower,
            'distance' => $distance,
            'quality'  => $quality,
            'cli_output' => $cliOutput,
            'timestamp' => date('d/m/Y H:i:s')
        ]
    ]);
}

/**
 * Check ONU live status, traffic bandwidth and quota usage
 */
function oltApiCheckTraffic(int $id, string $sn)
{
    $onu = null;
    if ($id > 0) {
        $onu = getOltOnuById($id);
    } elseif (!empty($sn)) {
        $onu = getOltOnuBySn($sn);
    }

    if (!$onu) {
        echo json_encode(['success' => false, 'message' => 'ONU tidak ditemukan']);
        return;
    }

    $pppoeUser = $onu['pppoe_username'] ?? '';
    $routerId = (int)($onu['router_id'] ?? 0);

    $trafficData = [
        'onu' => [
            'id' => $onu['id'],
            'sn' => $onu['serial_number'],
            'name' => $onu['name'],
            'pon_port' => $onu['pon_port'],
            'onu_id' => $onu['onu_id'],
            'status' => $onu['status'],
            'rx_power' => $onu['rx_power'],
            'tx_power' => $onu['tx_power'],
            'distance' => $onu['distance'],
            'olt_name' => $onu['olt_name'],
            'olt_brand' => $onu['olt_brand'],
            'optical_quality' => getOpticalQualityDetail($onu['rx_power']),
        ],
        'customer' => [
            'name' => $onu['customer_name'] ?? '-',
            'pppoe_username' => $pppoeUser ?: '-',
            'phone' => $onu['customer_phone'] ?? '-',
            'status' => $onu['customer_status'] ?? '-',
        ],
        'session' => [
            'is_online' => false,
            'ip_address' => '-',
            'mac_address' => '-',
            'uptime' => '-',
            'caller_id' => '-',
            'service' => 'pppoe',
        ],
        'realtime_traffic' => [
            'rx_bps' => 0,
            'tx_bps' => 0,
            'rx_formatted' => '0 bps',
            'tx_formatted' => '0 bps',
            'rx_mbps' => 0,
            'tx_mbps' => 0,
        ],
        'usage' => [
            'bytes_in' => 0,
            'bytes_out' => 0,
            'download_formatted' => '0 MB',
            'upload_formatted' => '0 MB',
            'total_formatted' => '0 MB',
        ],
        'genieacs' => null
    ];

    if (!empty($pppoeUser)) {
        require_once '../includes/mikrotik_api.php';
        try {
            $socket = getMikrotikConnection($routerId);
            if ($socket) {
                mikrotikWrite($socket, '/ppp/active/print');
                mikrotikWrite($socket, '?name=' . $pppoeUser);
                mikrotikWrite($socket, '');

                $words = [];
                $done = false;
                $timeout = time() + 5;
                while (!$done && time() < $timeout) {
                    $sentence = mikrotikReadSentence($socket);
                    if (empty($sentence)) break;
                    foreach ($sentence as $w) {
                        $words[] = $w;
                        if ($w === '!done') {
                            $done = true;
                            break;
                        }
                    }
                }

                $sessions = mikrotikParseUsers($words);
                if (!empty($sessions)) {
                    $sess = $sessions[0];
                    $trafficData['session']['is_online'] = true;
                    $trafficData['session']['ip_address'] = $sess['address'] ?? '-';
                    $trafficData['session']['caller_id'] = $sess['caller-id'] ?? '-';
                    $trafficData['session']['mac_address'] = $sess['caller-id'] ?? '-';
                    $trafficData['session']['uptime'] = $sess['uptime'] ?? '-';
                    $trafficData['session']['service'] = $sess['service'] ?? 'pppoe';

                    $ifaceName = "<pppoe-{$pppoeUser}>";

                    mikrotikWrite($socket, '/interface/monitor-traffic');
                    mikrotikWrite($socket, '=interface=' . $ifaceName);
                    mikrotikWrite($socket, '=once=');
                    mikrotikWrite($socket, '');

                    $monWords = [];
                    $done = false;
                    $timeout = time() + 5;
                    while (!$done && time() < $timeout) {
                        $sentence = mikrotikReadSentence($socket);
                        if (empty($sentence)) break;
                        foreach ($sentence as $w) {
                            $monWords[] = $w;
                            if ($w === '!done') {
                                $done = true;
                                break;
                            }
                        }
                    }

                    $monData = mikrotikParseResponse($monWords);
                    $rxBps = (int)($monData['rx-bits-per-second'] ?? 0);
                    $txBps = (int)($monData['tx-bits-per-second'] ?? 0);

                    $trafficData['realtime_traffic']['rx_bps'] = $txBps;
                    $trafficData['realtime_traffic']['tx_bps'] = $rxBps;
                    $trafficData['realtime_traffic']['rx_mbps'] = round($txBps / 1000000, 2);
                    $trafficData['realtime_traffic']['tx_mbps'] = round($rxBps / 1000000, 2);
                    $trafficData['realtime_traffic']['rx_formatted'] = formatBits($txBps);
                    $trafficData['realtime_traffic']['tx_formatted'] = formatBits($rxBps);

                    mikrotikWrite($socket, '/interface/print');
                    mikrotikWrite($socket, '?name=' . $ifaceName);
                    mikrotikWrite($socket, '');

                    $ifWords = [];
                    $done = false;
                    $timeout = time() + 5;
                    while (!$done && time() < $timeout) {
                        $sentence = mikrotikReadSentence($socket);
                        if (empty($sentence)) break;
                        foreach ($sentence as $w) {
                            $ifWords[] = $w;
                            if ($w === '!done') {
                                $done = true;
                                break;
                            }
                        }
                    }

                    $ifList = mikrotikParseUsers($ifWords);
                    if (!empty($ifList)) {
                        $ifStats = $ifList[0];
                        $bytesTx = (float)($ifStats['tx-byte'] ?? 0);
                        $bytesRx = (float)($ifStats['rx-byte'] ?? 0);

                        $trafficData['usage']['bytes_in'] = $bytesTx;
                        $trafficData['usage']['bytes_out'] = $bytesRx;
                        $trafficData['usage']['download_formatted'] = formatBytes($bytesTx);
                        $trafficData['usage']['upload_formatted'] = formatBytes($bytesRx);
                        $trafficData['usage']['total_formatted'] = formatBytes($bytesTx + $bytesRx);
                    }
                }
            }
        } catch (Exception $e) {
            // MikroTik check optional
        }
    }

    if (function_exists('genieacsGetDeviceInfo') && !empty($onu['serial_number'])) {
        try {
            $gInfo = genieacsGetDeviceInfo($onu['serial_number']);
            if ($gInfo) {
                $trafficData['genieacs'] = [
                    'model' => $gInfo['model'] ?? '',
                    'software_version' => $gInfo['software_version'] ?? '',
                    'uptime' => $gInfo['uptime'] ?? '',
                    'wifi_ssid' => $gInfo['wifi_ssid'] ?? '',
                    'optical_rx' => $gInfo['optical_rx'] ?? null,
                    'optical_tx' => $gInfo['optical_tx'] ?? null,
                ];
            }
        } catch (Exception $e) {}
    }

    echo json_encode([
        'success' => true,
        'data' => $trafficData
    ]);
}

/**
 * Reboot ONU via Telnet CLI
 */
function oltApiRebootOnu(array $params)
{
    $id = (int)($params['id'] ?? 0);
    $onu = null;
    if ($id > 0) {
        $onu = getOltOnuById($id);
    }

    $oltId = (int)($onu['olt_device_id'] ?? ($params['olt_id'] ?? 0));
    $pon = $onu['pon_port'] ?? ($params['pon'] ?? '');
    $onuId = (int)($onu['onu_id'] ?? ($params['onu_id'] ?? 1));
    $sn = $onu['serial_number'] ?? ($params['sn'] ?? '');

    $olt = getOltDevice($oltId);
    if (!$olt) {
        echo json_encode(['success' => false, 'message' => 'OLT device not found']);
        return;
    }

    $telnet = new PhpTelnetClient(12, true);

    try {
        $telnet->connect(
            $olt['host'],
            (int)$olt['telnet_port'],
            $olt['telnet_username'],
            $olt['telnet_password'],
            $olt['brand']
        );

        $commands = getCliCommands($olt['brand'], 'reboot_onu', [
            'pon' => $pon,
            'onu_id' => $onuId,
            'sn' => $sn,
            'pon_type' => $olt['pon_type'] ?? 'gpon'
        ]);

        $results = $telnet->executeCommands($commands, 4);
        $telnet->disconnect();

        $fullOutput = '';
        foreach ($results as $r) {
            $fullOutput .= "[{$r['command']}]\n{$r['output']}\n\n";
        }

        logActivity('OLT_REBOOT_ONU', "Reboot command sent to ONU {$sn} on {$olt['name']}");

        echo json_encode([
            'success' => true,
            'message' => 'Perintah reboot berhasil dikirim ke ONU',
            'output' => $fullOutput
        ]);
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Reboot error: ' . $e->getMessage()
        ]);
    }
}

/**
 * Get DB ONUs (cached)
 */
function oltApiDbOnus(int $oltId, string $pon)
{
    if (!empty($pon)) {
        $onus = getOltOnusByPon($oltId, $pon);
    } else {
        $onus = getOltOnusByDevice($oltId);
    }

    echo json_encode(['success' => true, 'data' => $onus]);
}

// Execute request
handleOltApiRequest();
