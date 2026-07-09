<?php
$file = 'c:/xampp/htdocs/billing-php/includes/olt_brands.php';
$content = file_get_contents($file);

$startMarker = 'function getUnconfiguredCommands($brand, $params)';
$endMarker = '// ====================== CLI OUTPUT PARSERS ======================';

$startPos = strpos($content, $startMarker);
$endPos = strpos($content, $endMarker);

if ($startPos === false || $endPos === false) {
    die("Markers not found");
}

$replacement = <<< 'EOT'
function getUnconfiguredCommands($brand, $params)
{
    $pon = $params['pon'] ?? '1/1/1';
    $ponType = strtolower($params['pon_type'] ?? 'gpon');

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

EOT;

$newContent = substr($content, 0, $startPos) . $replacement . substr($content, $endPos);

// Also modify parseUnconfiguredOnus in $newContent
$newContent = str_replace(
    "preg_match('/gpon-olt_(\S+).*?SN:\s*(\S+)/i'",
    "preg_match('/(?:gpon|epon)-olt_(\S+).*?(?:SN|MAC):\s*(\S+)/i'",
    $newContent
);
$newContent = str_replace(
    "preg_match('/^\s*(\d+\/\d+\/\d+)\s+(\d+)\s+(\S+)/i'",
    "preg_match('/^\s*(?:[A-Za-z0-9]+-)?(\d+\/\d+\/\d+)\s+(\d+)\s+(\S+)/i'", // Catch optional prefix
    $newContent
);

file_put_contents($file, $newContent);
echo "Replaced successfully.\n";
