<?php
// Step 1: Server Check
$canWriteConfig = is_writable('includes/') && (!file_exists('includes/config.php') || is_writable('includes/config.php'));
$canWriteLock = is_writable('includes/') && (!file_exists('includes/installed.lock') || is_writable('includes/installed.lock'));
$permissionsOk = is_writable('.') && $canWriteConfig && $canWriteLock;

// Check logs and uploads directories
$logsWritable = (is_dir('logs') && is_writable('logs')) || (!is_dir('logs') && is_writable('.'));
$uploadsWritable = (is_dir('uploads') && is_writable('uploads')) || (!is_dir('uploads') && is_writable('.'));

// Detect web server
$webServer = php_sapi_name();
$serverSoftware = $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown';
$isNginx = stripos($serverSoftware, 'nginx') !== false;
$isApache = stripos($serverSoftware, 'apache') !== false;
$isLiteSpeed = stripos($serverSoftware, 'litespeed') !== false;

$checks = [
    'PHP Version' => [
        'check' => version_compare(PHP_VERSION, '7.4', '>='),
        'message' => 'PHP Version: ' . PHP_VERSION . ' (Required: 7.4+)',
        'icon' => version_compare(PHP_VERSION, '7.4', '>=') ? 'fas fa-check-circle' : 'fas fa-times-circle'
    ],
    'PDO MySQL Extension' => [
        'check' => extension_loaded('pdo_mysql'),
        'message' => 'PDO MySQL Extension: ' . (extension_loaded('pdo_mysql') ? 'Installed' : 'Not Installed'),
        'icon' => extension_loaded('pdo_mysql') ? 'fas fa-check-circle' : 'fas fa-times-circle'
    ],
    'CURL Extension' => [
        'check' => extension_loaded('curl'),
        'message' => 'CURL Extension: ' . (extension_loaded('curl') ? 'Installed' : 'Not Installed'),
        'icon' => extension_loaded('curl') ? 'fas fa-check-circle' : 'fas fa-times-circle'
    ],
    'JSON Extension' => [
        'check' => extension_loaded('json'),
        'message' => 'JSON Extension: ' . (extension_loaded('json') ? 'Installed' : 'Not Installed'),
        'icon' => extension_loaded('json') ? 'fas fa-check-circle' : 'fas fa-times-circle'
    ],
    'MBString Extension' => [
        'check' => extension_loaded('mbstring'),
        'message' => 'MBString Extension: ' . (extension_loaded('mbstring') ? 'Installed' : 'Not Installed — aktifkan di PHP Settings'),
        'icon' => extension_loaded('mbstring') ? 'fas fa-check-circle' : 'fas fa-times-circle'
    ],
    'GD Extension' => [
        'check' => extension_loaded('gd'),
        'message' => 'GD Extension: ' . (extension_loaded('gd') ? 'Installed' : 'Not Installed (Optional)'),
        'icon' => extension_loaded('gd') ? 'fas fa-check-circle' : 'fas fa-exclamation-circle',
        'optional' => true
    ],
    'Intl Extension' => [
        'check' => extension_loaded('intl'),
        'message' => 'Intl Extension: ' . (extension_loaded('intl') ? 'Installed' : 'Not Installed (Optional)'),
        'icon' => extension_loaded('intl') ? 'fas fa-check-circle' : 'fas fa-exclamation-circle',
        'optional' => true
    ],
    'FileInfo Extension' => [
        'check' => extension_loaded('fileinfo'),
        'message' => 'FileInfo Extension: ' . (extension_loaded('fileinfo') ? 'Installed' : 'Not Installed (Optional)'),
        'icon' => extension_loaded('fileinfo') ? 'fas fa-check-circle' : 'fas fa-exclamation-circle',
        'optional' => true
    ],
    'Session Support' => [
        'check' => function_exists('session_start'),
        'message' => 'Session Support: ' . (function_exists('session_start') ? 'Available' : 'Not Available'),
        'icon' => function_exists('session_start') ? 'fas fa-check-circle' : 'fas fa-times-circle'
    ],
    'File Permissions' => [
        'check' => $permissionsOk,
        'message' => 'File Permissions (includes/): ' . ($permissionsOk ? 'Writable' : 'Not Writable — chmod 755 atau 775'),
        'icon' => $permissionsOk ? 'fas fa-check-circle' : 'fas fa-times-circle'
    ],
    'Logs Directory' => [
        'check' => $logsWritable,
        'message' => 'Logs Directory: ' . ($logsWritable ? 'Writable' : 'Not Writable — akan dibuat otomatis saat install'),
        'icon' => $logsWritable ? 'fas fa-check-circle' : 'fas fa-exclamation-circle',
        'optional' => true
    ],
    'Web Server' => [
        'check' => true,
        'message' => 'Web Server: ' . htmlspecialchars($serverSoftware),
        'icon' => 'fas fa-check-circle'
    ]
];

$allPassed = true;
foreach ($checks as $check) {
    if (!$check['check'] && !isset($check['optional'])) {
        $allPassed = false;
        break;
    }
}
?>

<h2 style="margin-bottom: 10px; color: #333;"><i class="fas fa-search" style="color: #667eea; margin-right: 10px;"></i> Server Requirements Check</h2>
<p style="margin-bottom: 20px; color: #666;">Kami akan mengecek apakah server Anda memenuhi requirements untuk menjalankan Athiief Billing.</p>

<?php foreach ($checks as $name => $check): ?>
    <div class="check-item <?php echo $check['check'] ? 'success' : 'error'; ?>">
        <i class="<?php echo $check['icon']; ?>"></i>
        <div>
            <strong style="color: #333;"><?php echo $name; ?></strong>
            <p style="margin: 5px 0 0 0; color: #666; font-size: 0.9rem;"><?php echo $check['message']; ?></p>
        </div>
    </div>
<?php endforeach; ?>

<?php if ($isNginx): ?>
    <div style="margin-top: 15px; padding: 15px; background: rgba(255, 107, 53, 0.1); border: 1px solid #ff6b35; border-radius: 8px;">
        <strong style="color: #dc3545;"><i class="fas fa-exclamation-triangle"></i> Nginx Detected — Perlu Konfigurasi Tambahan</strong>
        <p style="margin: 8px 0 0 0; color: #666; font-size: 0.9rem;">
            Nginx tidak support <code>.htaccess</code>. Tambahkan rewrite rules di konfigurasi site Nginx/aaPanel:
        </p>
        <pre style="margin: 10px 0 0 0; padding: 10px; background: #f8f9fa; border-radius: 6px; color: #333; border: 1px solid #e9ecef; font-size: 0.8rem; overflow-x: auto;">location ~ /\.(htaccess|env|git) {
    deny all;
}
location ~ ^/(logs|uploads)/ {
    deny all;
}
location ~ ^/includes/ {
    deny all;
}</pre>
    </div>
<?php endif; ?>

<?php if ($allPassed): ?>
    <div class="alert alert-success" style="display: flex; align-items: center; gap: 10px;">
        <i class="fas fa-check-circle" style="font-size: 1.5rem;"></i>
        <div>
            <strong>Semua Requirements Terpenuhi!</strong>
            <p style="margin: 5px 0 0 0;">Server Anda siap untuk menginstal Athiief Billing.</p>
        </div>
    </div>
    <form method="POST" action="install.php?step=1" style="margin-top: 18px;">
        <div class="alert alert-info">
            <strong><i class="fas fa-satellite-dish"></i> Persetujuan</strong>
            <p style="margin: 6px 0 0 0; color: #666;">Dengan menginstal aplikasi ini, Anda menyetujui syarat penggunaan aplikasi ini, dan pengembang tidak bertanggung jawab atas kerugian akibat penggunaan aplikasi ini.</p>
            <label style="display:flex;gap:10px;align-items:center;margin-top:10px;">
                <input type="checkbox" name="relay_consent" value="1" style="width:auto;" checked required>
                Saya setuju lanjutkan instalasi
            </label>
        </div>
        <div style="text-align: right; margin-top: 16px;">
            <button type="submit" class="btn btn-primary">
                Lanjut <i class="fas fa-arrow-right"></i>
            </button>
        </div>
    </form>
<?php else: ?>
    <div class="alert alert-error" style="display: flex; align-items: center; gap: 10px;">
        <i class="fas fa-exclamation-circle" style="font-size: 1.5rem;"></i>
        <div>
            <strong>Beberapa Requirements Tidak Terpenuhi</strong>
            <p style="margin: 5px 0 0 0;">Silakan hubungi provider hosting Anda untuk mengaktifkan extension yang diperlukan.<br>
            <small>Jika menggunakan aaPanel: Website → PHP → Extensions → Install yang dibutuhkan</small></p>
        </div>
    </div>
    <div style="text-align: right; margin-top: 20px;">
        <button class="btn btn-primary" onclick="location.reload()"><i class="fas fa-sync-alt"></i> Cek Ulang</button>
    </div>
<?php endif; ?>
