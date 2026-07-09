<?php
$file = 'c:/xampp/htdocs/billing-php/includes/olt_brands.php';
$content = file_get_contents($file);

// We want to replace the block starting from `function getUnconfiguredCommands` down to the end of `getShowOnuCommands`.
// Let's just use preg_replace or str_replace for the whole block from `function getUnconfiguredCommands` to `default: return []; } }` at the end of getShowOnuCommands.

$pattern = '/function getUnconfiguredCommands\(.*?function getShowOnuCommands\([^}]+\}\s*\}\s*\}/s';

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
            return ['enable', "show {$ponType} onu detail-info {$ponType}-onu_{$pon}:{$onuId}"];
        case 'huawei':
            return ['enable', 'config', "display ont info {$pon} {$onuId}"];
        case 'bdcom':
            $pt = ($ponType === 'gpon') ? 'gpon' : 'epon';
            return ['enable', "show {$pt} onu-information interface ".strtoupper($pt)."0/{$pon}:{$onuId}"];
        default:
            return ['enable', 'show onu info'];
    }
}
EOT;

$newContent = preg_replace($pattern, $replacement, $content);
if ($newContent !== null && $newContent !== $content) {
    file_put_contents($file, $newContent);
    echo "Replaced successfully.\n";
} else {
    echo "Failed to replace or no changes made.\n";
}
