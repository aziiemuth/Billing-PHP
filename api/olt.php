<?php
/**
 * API: OLT Management
 * AJAX endpoints for OLT operations (SNMP scan, Telnet provision, etc.)
 */

header('Content-Type: application/json');

require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/olt_brands.php';
require_once '../includes/olt_snmp.php';
require_once '../includes/olt_telnet.php';

// Allow admin and technician
if (!isAdminLoggedIn() && !isTechnicianLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    $method = $_SERVER['REQUEST_METHOD'];
    $action = $_REQUEST['action'] ?? '';

    switch ($action) {

        // ====================== TEST CONNECTION ======================
        case 'test_connection':
            $oltId = (int)($_REQUEST['olt_id'] ?? 0);
            $olt = getOltDevice($oltId);
            if (!$olt) {
                echo json_encode(['success' => false, 'message' => 'OLT device not found']);
                exit;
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
            break;

        // ====================== SCAN ALL ONUs ======================
        case 'scan_onus':
            $oltId = (int)($_REQUEST['olt_id'] ?? 0);
            $ponFilter = $_REQUEST['pon'] ?? '';
            $olt = getOltDevice($oltId);
            if (!$olt) {
                echo json_encode(['success' => false, 'message' => 'OLT device not found']);
                exit;
            }

            $profile = getSnmpProfile($olt['brand']);
            if (!$profile) {
                echo json_encode(['success' => false, 'message' => 'Unknown OLT brand: ' . $olt['brand']]);
                exit;
            }

            $snmp = new PhpSnmpClient(8, 1);

            // Walk status table
            $statusData = $snmp->getBulk($olt['host'], $olt['snmp_community'], $profile['status_table'], (int)$olt['snmp_port'], 30);

            if (empty($statusData)) {
                // Fallback to regular walk
                $statusData = $snmp->walk($olt['host'], $olt['snmp_community'], $profile['status_table'], (int)$olt['snmp_port']);
            }

            if (empty($statusData)) {
                echo json_encode(['success' => true, 'data' => ['onus' => [], 'stats' => ['total' => 0, 'online' => 0, 'offline' => 0, 'weak' => 0]]]);
                exit;
            }

            // Walk name table
            $nameData = $snmp->getBulk($olt['host'], $olt['snmp_community'], $profile['name_table'], (int)$olt['snmp_port'], 30);

            // Walk SN table
            $snData = $snmp->getBulk($olt['host'], $olt['snmp_community'], $profile['sn_table'], (int)$olt['snmp_port'], 30);

            // Walk Rx power
            $rxData = [];
            if (!empty($profile['rx_power_table'])) {
                $rxData = $snmp->getBulk($olt['host'], $olt['snmp_community'], $profile['rx_power_table'], (int)$olt['snmp_port'], 30);
            }

            // Walk Tx power
            $txData = [];
            if (!empty($profile['tx_power_table'])) {
                $txData = $snmp->getBulk($olt['host'], $olt['snmp_community'], $profile['tx_power_table'], (int)$olt['snmp_port'], 30);
            }

            // Walk distance
            $distData = [];
            if (!empty($profile['distance_table'])) {
                $distData = $snmp->getBulk($olt['host'], $olt['snmp_community'], $profile['distance_table'], (int)$olt['snmp_port'], 30);
            }

            // Build ONU list from status data
            $onus = [];
            $stats = ['total' => 0, 'online' => 0, 'offline' => 0, 'weak' => 0];
            $baseOidLen = strlen($profile['status_table']) + 1;

            foreach ($statusData as $oid => $statusValue) {
                $suffix = substr($oid, $baseOidLen);
                $parts = explode('.', $suffix);

                // Determine PON port and ONU ID from OID suffix
                $ponPort = $suffix;
                $onuIdVal = 0;

                if (count($parts) >= 2) {
                    $ponPort = implode('.', array_slice($parts, 0, -1));
                    $onuIdVal = (int)end($parts);
                } elseif (count($parts) === 1) {
                    $ponPort = '0';
                    $onuIdVal = (int)$parts[0];
                }

                // For readability, format the PON port
                $ponDisplay = $ponPort;

                // Apply PON filter if set
                if (!empty($ponFilter) && $ponDisplay !== $ponFilter) {
                    continue;
                }

                $isOnline = isOnuOnline($olt['brand'], $statusValue);

                // Get name
                $nameOid = $profile['name_table'] . '.' . $suffix;
                $name = $nameData[$nameOid] ?? '';

                // Get SN
                $snOid = $profile['sn_table'] . '.' . $suffix;
                $sn = $snData[$snOid] ?? '';

                // Get Rx Power
                $rxOid = $profile['rx_power_table'] . '.' . $suffix;
                $rxRaw = $rxData[$rxOid] ?? null;
                $rxPower = convertOpticalPower($rxRaw, $profile['rx_power_divisor']);

                // Get Tx Power
                $txOid = $profile['tx_power_table'] . '.' . $suffix;
                $txRaw = $txData[$txOid] ?? null;
                $txPower = convertOpticalPower($txRaw, $profile['tx_power_divisor']);

                // Get Distance
                $distance = null;
                if (!empty($profile['distance_table'])) {
                    $distOid = $profile['distance_table'] . '.' . $suffix;
                    $distRaw = $distData[$distOid] ?? null;
                    $distance = convertDistance($distRaw, $profile['distance_unit']);
                }

                $signalQuality = getSignalQuality($rxPower);

                $onu = [
                    'pon_port'    => $ponDisplay,
                    'onu_id'      => $onuIdVal,
                    'name'        => $name,
                    'sn'          => $sn,
                    'status'      => $isOnline ? 'online' : 'offline',
                    'rx_power'    => $rxPower,
                    'tx_power'    => $txPower,
                    'distance'    => $distance,
                    'signal'      => $signalQuality,
                    'raw_status'  => $statusValue,
                ];

                $onus[] = $onu;
                $stats['total']++;
                if ($isOnline) $stats['online']++;
                else $stats['offline']++;
                if ($rxPower !== null && $rxPower < -27) $stats['weak']++;

                // Save to database
                saveOnuData($oltId, $ponDisplay, $onuIdVal, [
                    'serial_number' => $sn ?: null,
                    'name' => $name ?: null,
                    'status' => $isOnline ? 'online' : 'offline',
                    'rx_power' => $rxPower,
                    'tx_power' => $txPower,
                    'distance' => $distance,
                    'last_seen' => $isOnline ? date('Y-m-d H:i:s') : null,
                ]);
            }

            // Sort by PON port then ONU ID
            usort($onus, function ($a, $b) {
                $cmp = strcmp($a['pon_port'], $b['pon_port']);
                return $cmp !== 0 ? $cmp : ($a['onu_id'] - $b['onu_id']);
            });

            echo json_encode([
                'success' => true,
                'data' => [
                    'onus' => $onus,
                    'stats' => $stats,
                    'brand' => $olt['brand'],
                    'olt_name' => $olt['name']
                ]
            ]);
            break;

        // ====================== SCAN UNCONFIGURED ======================
        case 'unconfigured':
            $oltId = (int)($_REQUEST['olt_id'] ?? 0);
            $pon = $_REQUEST['pon'] ?? '';
            $olt = getOltDevice($oltId);

            if (!$olt) {
                echo json_encode(['success' => false, 'message' => 'OLT device not found']);
                exit;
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

                $commands = getCliCommands($olt['brand'], 'unconfigured', ['pon' => $pon, 'pon_type' => $olt['pon_type'] ?? 'gpon']);
                $results = $telnet->executeCommands($commands);
                $telnet->disconnect();

                // Combine all output
                $fullOutput = '';
                foreach ($results as $r) {
                    $fullOutput .= $r['output'] . "\n";
                }

                $onus = parseUnconfiguredOnus($olt['brand'], $fullOutput, $pon);

                echo json_encode([
                    'success' => true,
                    'data' => [
                        'onus' => $onus,
                        'raw_output' => $fullOutput,
                        'total' => count($onus)
                    ]
                ]);
            } catch (Exception $e) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Telnet error: ' . $e->getMessage(),
                    'debug' => $telnet->getDebugLog()
                ]);
            }
            break;

        // ====================== PROVISION ONU ======================
        case 'provision':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'POST required']);
                exit;
            }

            $oltId = (int)($_POST['olt_id'] ?? 0);
            $olt = getOltDevice($oltId);

            if (!$olt) {
                echo json_encode(['success' => false, 'message' => 'OLT device not found']);
                exit;
            }

            $params = [
                'pon' => $_POST['pon'] ?? '',
                'onu_id' => (int)($_POST['onu_id'] ?? 0),
                'sn' => $_POST['sn'] ?? '',
                'name' => $_POST['name'] ?? 'ONU',
                'onu_type' => $_POST['onu_type'] ?? 'default',
                'vlan' => (int)($_POST['vlan'] ?? 100),
                'pon_type' => $olt['pon_type'] ?? 'gpon',
            ];

            if (empty($params['pon']) || empty($params['sn'])) {
                echo json_encode(['success' => false, 'message' => 'PON port and Serial Number are required']);
                exit;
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

                $commands = getCliCommands($olt['brand'], 'provision', $params);
                $results = $telnet->executeCommands($commands, 5);
                $telnet->disconnect();

                $fullOutput = '';
                foreach ($results as $r) {
                    $fullOutput .= "[{$r['command']}]\n{$r['output']}\n\n";
                }

                // Save to database
                $customerId = !empty($_POST['customer_id']) ? (int)$_POST['customer_id'] : null;
                saveOnuData($oltId, $params['pon'], $params['onu_id'], [
                    'serial_number' => $params['sn'],
                    'name' => $params['name'],
                    'onu_type' => $params['onu_type'],
                    'customer_id' => $customerId,
                    'vlan' => $params['vlan'],
                    'status' => 'online',
                    'last_seen' => date('Y-m-d H:i:s'),
                ]);

                logActivity('OLT_PROVISION', "ONU provisioned: SN={$params['sn']} on {$olt['name']} PON {$params['pon']}");

                echo json_encode([
                    'success' => true,
                    'message' => 'ONU berhasil di-registrasi',
                    'output' => $fullOutput,
                    'debug' => $telnet->getDebugLog()
                ]);
            } catch (Exception $e) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Provisioning error: ' . $e->getMessage(),
                    'debug' => $telnet->getDebugLog()
                ]);
            }
            break;

        // ====================== DELETE ONU ======================
        case 'delete_onu':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'POST required']);
                exit;
            }

            $oltId = (int)($_POST['olt_id'] ?? 0);
            $olt = getOltDevice($oltId);

            if (!$olt) {
                echo json_encode(['success' => false, 'message' => 'OLT device not found']);
                exit;
            }

            $params = [
                'pon' => $_POST['pon'] ?? '',
                'onu_id' => (int)($_POST['onu_id'] ?? 0),
            ];

            $telnet = new PhpTelnetClient(15, true);

            try {
                $telnet->connect(
                    $olt['host'],
                    (int)$olt['telnet_port'],
                    $olt['telnet_username'],
                    $olt['telnet_password'],
                    $olt['brand']
                );

                $commands = getCliCommands($olt['brand'], 'delete', $params);
                $results = $telnet->executeCommands($commands, 5);
                $telnet->disconnect();

                $fullOutput = '';
                foreach ($results as $r) {
                    $fullOutput .= "[{$r['command']}]\n{$r['output']}\n\n";
                }

                // Remove from database
                query("DELETE FROM olt_onus WHERE olt_device_id = ? AND pon_port = ? AND onu_id = ?",
                    [$oltId, $params['pon'], $params['onu_id']]);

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
            break;

        // ====================== GET DB ONUs (cached) ======================
        case 'db_onus':
            $oltId = (int)($_REQUEST['olt_id'] ?? 0);
            $pon = $_REQUEST['pon'] ?? '';

            if (!empty($pon)) {
                $onus = getOltOnusByPon($oltId, $pon);
            } else {
                $onus = getOltOnusByDevice($oltId);
            }

            echo json_encode(['success' => true, 'data' => $onus]);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Unknown action: ' . $action]);
    }

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
