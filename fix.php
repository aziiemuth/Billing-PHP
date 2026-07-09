<?php
$content = file_get_contents('c:/xampp/htdocs/billing-php/admin/olt-monitor.php');
$content = str_replace("requireAdminLogin();", "requireTechnicianLogin();\nrequire_once '../../includes/auth.php';", $content);
$content = str_replace("require_once '../includes/auth.php';", "", $content);

$content = preg_replace('/ob_start\(\);\s*/', '', $content);
$content = preg_replace('/<\?php\s*\$content = ob_get_clean\(\);\s*require_once \'\.\.\/includes\/layout\.php\';\s*\?>/s', '</div>

<?php require_once \'../includes/bottom_nav.php\'; ?>
<script>
    if (\'serviceWorker\' in navigator) {
        window.addEventListener(\'load\', function() {
            navigator.serviceWorker.register(\'../../sw.js\');
        });
    }
</script>
</body>
</html>', $content);

$header = <<<EOT
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ONU Monitoring - Teknisi</title>
    <meta name="theme-color" content="#0a0a12">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
EOT;

$content = str_replace('<style>', $header . "\n<style>\n" . '
:root {
    --primary: #00f5ff;
    --bg-dark: #0a0a12;
    --bg-card: #161628;
    --text-primary: #ffffff;
    --text-secondary: #b0b0c0;
    --border-color: rgba(255,255,255,0.1);
}
* { margin: 0; padding: 0; box-sizing: border-box; font-family: \'Segoe UI\', sans-serif; }
body { background: var(--bg-dark); color: var(--text-primary); padding-bottom: 80px; }
.header { background: var(--bg-card); padding: 15px 20px; display: flex; align-items: center; gap: 15px; position: sticky; top: 0; z-index: 100; border-bottom: 1px solid var(--border-color); }
.back-btn { color: var(--text-primary); text-decoration: none; font-size: 1.2rem; }
.container { padding: 15px; }
', $content);

$content = str_replace('</style>', '</style>
</head>
<body>
<div class="header">
    <a href="../dashboard.php" class="back-btn"><i class="fas fa-arrow-left"></i></a>
    <h2 style="font-size:1.2rem;">ONU Monitoring</h2>
</div>
<div class="container">', $content);

file_put_contents('c:/xampp/htdocs/billing-php/technician/olt-monitor.php', $content);

// For provision
$content2 = file_get_contents('c:/xampp/htdocs/billing-php/admin/olt-provision.php');
$content2 = str_replace("requireAdminLogin();", "requireTechnicianLogin();\nrequire_once '../../includes/auth.php';", $content2);
$content2 = str_replace("require_once '../includes/auth.php';", "", $content2);

$content2 = preg_replace('/ob_start\(\);\s*/', '', $content2);
$content2 = preg_replace('/<\?php\s*\$content = ob_get_clean\(\);\s*require_once \'\.\.\/includes\/layout\.php\';\s*\?>/s', '</div>

<?php require_once \'../includes/bottom_nav.php\'; ?>
<script>
    if (\'serviceWorker\' in navigator) {
        window.addEventListener(\'load\', function() {
            navigator.serviceWorker.register(\'../../sw.js\');
        });
    }
</script>
</body>
</html>', $content2);

$header2 = <<<EOT
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ONU Provisioning - Teknisi</title>
    <meta name="theme-color" content="#0a0a12">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
EOT;

$content2 = str_replace('<style>', $header2 . "\n<style>\n" . '
:root {
    --primary: #00f5ff;
    --bg-dark: #0a0a12;
    --bg-card: #161628;
    --text-primary: #ffffff;
    --text-secondary: #b0b0c0;
    --border-color: rgba(255,255,255,0.1);
}
* { margin: 0; padding: 0; box-sizing: border-box; font-family: \'Segoe UI\', sans-serif; }
body { background: var(--bg-dark); color: var(--text-primary); padding-bottom: 80px; }
.header { background: var(--bg-card); padding: 15px 20px; display: flex; align-items: center; gap: 15px; position: sticky; top: 0; z-index: 100; border-bottom: 1px solid var(--border-color); }
.back-btn { color: var(--text-primary); text-decoration: none; font-size: 1.2rem; }
.container { padding: 15px; }
.card { background: var(--bg-card); border-radius: 12px; border: 1px solid var(--border-color); margin-bottom: 20px; padding: 15px; }
.form-group { margin-bottom: 15px; }
.form-label { display: block; margin-bottom: 5px; color: var(--text-secondary); }
.form-control { width: 100%; padding: 10px; background: rgba(0,0,0,0.2); border: 1px solid var(--border-color); color: white; border-radius: 8px; }
.btn { padding: 10px 20px; border-radius: 8px; border: none; cursor: pointer; color: white; display: inline-flex; align-items: center; justify-content: center; gap: 8px; }
.btn-info { background: #00f5ff; color: #000; font-weight: bold; }
.btn-success { background: #00ff88; color: #000; font-weight: bold; }
', $content2);

$content2 = str_replace('</style>', '</style>
</head>
<body>
<div class="header">
    <a href="../dashboard.php" class="back-btn"><i class="fas fa-arrow-left"></i></a>
    <h2 style="font-size:1.2rem;">ONU Provisioning</h2>
</div>
<div class="container">', $content2);

file_put_contents('c:/xampp/htdocs/billing-php/technician/olt-provision.php', $content2);

echo "Done";
