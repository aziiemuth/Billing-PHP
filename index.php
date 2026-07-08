<?php
/**
 * Athiief Billing ISP - Modern Landing Page
 */

// Check for installation
if (!file_exists(__DIR__ . '/includes/installed.lock')) {
    header("Location: install.php");
    exit;
}

require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'public_register') {
    if (!isset($_POST['csrf_token']) || !verifyCsrfToken($_POST['csrf_token'])) {
        redirect('index.php?reg=csrf');
    }

    $name = trim((string) sanitize($_POST['name'] ?? ''));
    $phoneRaw = trim((string) sanitize($_POST['phone'] ?? ''));
    $address = trim((string) sanitize($_POST['address'] ?? ''));
    $package = trim((string) sanitize($_POST['package'] ?? ''));
    $notes = trim((string) sanitize($_POST['notes'] ?? ''));

    if (mb_strlen($name) < 3 || mb_strlen($phoneRaw) < 8 || mb_strlen($address) < 6) {
        redirect('index.php?reg=invalid');
    }

    $digits = preg_replace('/\D+/', '', $phoneRaw);
    if ($digits === '') {
        redirect('index.php?reg=invalid');
    }
    if (strpos($digits, '0') === 0) {
        $digits = '62' . substr($digits, 1);
    } elseif (strpos($digits, '62') !== 0) {
        $digits = '62' . $digits;
    }

    $appNameForMsg = trim((string) getSetting('app_name', defined('APP_NAME') ? APP_NAME : ''));
    if ($appNameForMsg === '') {
        $appNameForMsg = 'Athiief Billing';
    }
    $adminWa = trim((string) getSetting('WHATSAPP_ADMIN_NUMBER', ''));

    $adminMsg = "Pendaftaran Pelanggan Baru\n\n";
    $adminMsg .= "Nama: {$name}\n";
    $adminMsg .= "No HP: {$digits}\n";
    $adminMsg .= "Alamat: {$address}\n";
    if ($package !== '') {
        $adminMsg .= "Paket: {$package}\n";
    }
    if ($notes !== '') {
        $adminMsg .= "Catatan: {$notes}\n";
    }
    $adminMsg .= "\nSumber: Landing Page";
    if (function_exists('getWhatsAppFooter')) {
        $adminMsg .= getWhatsAppFooter();
    }

    $customerMsg = "Halo {$name},\n\n";
    $customerMsg .= "Terima kasih, pendaftaran Anda sudah kami terima.\n";
    $customerMsg .= "Tim {$appNameForMsg} akan menghubungi Anda untuk proses selanjutnya.\n";
    if ($adminWa !== '') {
        $adminDigits = preg_replace('/\D+/', '', $adminWa);
        if ($adminDigits !== '') {
            if (strpos($adminDigits, '0') === 0) {
                $adminDigits = '62' . substr($adminDigits, 1);
            } elseif (strpos($adminDigits, '62') !== 0) {
                $adminDigits = '62' . $adminDigits;
            }
            $customerMsg .= "\nCS/WA: {$adminDigits}";
        }
    }
    if (function_exists('getWhatsAppFooter')) {
        $customerMsg .= getWhatsAppFooter();
    }

    $adminDigits = preg_replace('/\D+/', '', $adminWa);
    if ($adminDigits !== '') {
        if (strpos($adminDigits, '0') === 0) {
            $adminDigits = '62' . substr($adminDigits, 1);
        } elseif (strpos($adminDigits, '62') !== 0) {
            $adminDigits = '62' . $adminDigits;
        }
        sendWhatsApp($adminDigits, $adminMsg);
    }

    $techs = fetchAll("SELECT phone FROM technician_users WHERE status = 'active' AND phone IS NOT NULL AND phone <> '' LIMIT 1");
    foreach ($techs as $t) {
        $tDigits = preg_replace('/\D+/', '', (string) ($t['phone'] ?? ''));
        if ($tDigits === '') {
            continue;
        }
        if (strpos($tDigits, '0') === 0) {
            $tDigits = '62' . substr($tDigits, 1);
        } elseif (strpos($tDigits, '62') !== 0) {
            $tDigits = '62' . $tDigits;
        }
        sendWhatsApp($tDigits, $adminMsg);
    }

    sendWhatsApp($digits, $customerMsg);

    redirect('index.php?reg=success');
}

// Fetch Packages
$packages = [];
try {
    $pdo = getDB();
    $packages = $pdo->query("SELECT * FROM packages ORDER BY price ASC LIMIT 3")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // Fail silently
}

// App settings
$appName = getSetting('app_name', 'Athiief Billing');

// Landing settings
$heroTitle = getSiteSetting('hero_title', 'Internet Cepat <br>Tanpa Batas');
$heroDesc = getSiteSetting('hero_description', 'Nikmati koneksi internet fiber optic super cepat, stabil, dan unlimited untuk kebutuhan rumah maupun bisnis Anda. Gabung sekarang!');
$contactPhone = getSiteSetting('contact_phone', '+62 812-3456-7890');
$contactEmail = getSiteSetting('contact_email', 'info@Athiief Billing.net');
$contactAddress = getSiteSetting('contact_address', 'Jakarta, Indonesia');
$footerAbout = getSiteSetting('footer_about', 'Penyedia layanan internet terpercaya dengan jaringan fiber optic berkualitas untuk menunjang aktivitas digital Anda.');

// Feature settings
$f1_title = getSiteSetting('feature_1_title', 'Kecepatan Tinggi');
$f1_desc = getSiteSetting('feature_1_desc', 'Koneksi fiber optic dengan kecepatan simetris upload dan download.');

$f2_title = getSiteSetting('feature_2_title', 'Unlimited Quota');
$f2_desc = getSiteSetting('feature_2_desc', 'Akses internet sepuasnya tanpa batasan kuota (FUP).');

$f3_title = getSiteSetting('feature_3_title', 'Support 24/7');
$f3_desc = getSiteSetting('feature_3_desc', 'Tim teknis kami siap membantu Anda kapanpun jika terjadi gangguan.');

// Social settings
$s_fb = getSiteSetting('social_facebook', '#');
$s_ig = getSiteSetting('social_instagram', '#');
$s_tw = getSiteSetting('social_twitter', '#');
$s_yt = getSiteSetting('social_youtube', '#');

// Theme settings
$themeColor = getSiteSetting('theme_color', 'neon');

// Landing template settings
$landingTemplate = getSiteSetting('landing_template', 'neon');

// Map template names to file paths
$templateFiles = [
    'neon' => 'templates/landing/template_neon.php',
    'modern' => 'templates/landing/template_modern.php',
    'corporate' => 'templates/landing/template_corporate.php',
    'minimal' => 'templates/landing/template_minimal.php',
    'glassmorphism' => 'templates/landing/template_glassmorphism.php',
    'neumorphism' => 'templates/landing/template_neumorphism.php',
    'bento' => 'templates/landing/template_bento.php',
    'modern_ultra' => 'templates/landing/template_modern_ultra.php'
];

// Validate template selection
$templateFile = isset($templateFiles[$landingTemplate]) ? $templateFiles[$landingTemplate] : $templateFiles['neon'];

$voucherOrderUrl = rtrim(APP_URL, '/') . '/voucher-order.php';

ob_start();
if (file_exists(__DIR__ . '/' . $templateFile)) {
    include __DIR__ . '/' . $templateFile;
} else {
    include __DIR__ . '/templates/landing/template_neon.php';
}
$html = ob_get_clean();

$showPublicButtons = !isAdminLoggedIn() && !isSalesLoggedIn() && !isTechnicianLoggedIn() && !isCustomerLoggedIn();
$voucherButton = '';
if ($showPublicButtons) {
    $voucherButton = '<a href="' . htmlspecialchars($voucherOrderUrl, ENT_QUOTES, 'UTF-8') . '" style="position:fixed;right:16px;bottom:16px;z-index:9999;background:#22d3ee;color:#0f172a;padding:10px 14px;border-radius:999px;font-weight:700;text-decoration:none;box-shadow:0 8px 20px rgba(0,0,0,.25);font-family:Arial,sans-serif;font-size:13px;">Order Voucher</a>';
}

$csrf = htmlspecialchars(generateCsrfToken(), ENT_QUOTES, 'UTF-8');
$pkgOptions = '<option value="">Pilih paket (opsional)</option>';
foreach ($packages as $p) {
    $pName = trim((string) ($p['name'] ?? ''));
    if ($pName === '') continue;
    $pkgOptions .= '<option value="' . htmlspecialchars($pName, ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($pName, ENT_QUOTES, 'UTF-8') . '</option>';
}
$pkgOptions .= '<option value="Lainnya">Lainnya</option>';

$registerModal = '
<div id="athiiefRegOverlay" style="position:fixed;inset:0;background:rgba(10,10,18,.8);backdrop-filter:blur(8px);-webkit-backdrop-filter:blur(8px);z-index:10000;display:none;align-items:center;justify-content:center;padding:20px;animation:modalFadeIn 0.3s ease;">
  <div style="width:100%;max-width:520px;background:rgba(25,25,38,0.7);backdrop-filter:blur(20px);-webkit-backdrop-filter:blur(20px);color:#fff;border:1px solid rgba(255,255,255,0.08);border-radius:24px;box-shadow:0 25px 50px -12px rgba(0,0,0,0.5),inset 0 1px 0 rgba(255,255,255,0.1);overflow:hidden;font-family:\'Inter\',system-ui,sans-serif;">
    <div style="display:flex;align-items:center;justify-content:space-between;padding:20px 25px;background:rgba(0,0,0,0.2);border-bottom:1px solid rgba(255,255,255,0.05);">
      <div style="font-weight:700;font-size:1.1rem;display:flex;align-items:center;gap:10px;"><i class="fas fa-user-plus" style="color:#00f5ff;"></i> Pendaftaran Pelanggan Baru</div>
      <button type="button" onclick="window.__athiiefCloseRegisterModal && window.__athiiefCloseRegisterModal()" style="background:transparent;border:none;color:#94a3b8;font-size:24px;cursor:pointer;line-height:1;transition:0.2s;">&times;</button>
    </div>
    <form method="POST" action="' . htmlspecialchars(rtrim(APP_URL, '/') . '/index.php', ENT_QUOTES, 'UTF-8') . '" style="padding:25px;">
      <input type="hidden" name="action" value="public_register">
      <input type="hidden" name="csrf_token" value="' . $csrf . '">
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:15px;">
        <div>
          <label style="display:block;font-size:13px;font-weight:500;color:#cbd5e1;margin-bottom:8px;">Nama Lengkap</label>
          <input name="name" required minlength="3" placeholder="Sesuai KTP" style="width:100%;padding:12px 15px;border-radius:12px;border:1px solid rgba(255,255,255,0.1);background:rgba(15,15,26,0.6);color:#fff;outline:none;transition:all 0.3s;box-sizing:border-box;">
        </div>
        <div>
          <label style="display:block;font-size:13px;font-weight:500;color:#cbd5e1;margin-bottom:8px;">No WhatsApp</label>
          <input name="phone" required minlength="8" placeholder="08xxxxxxxx" style="width:100%;padding:12px 15px;border-radius:12px;border:1px solid rgba(255,255,255,0.1);background:rgba(15,15,26,0.6);color:#fff;outline:none;transition:all 0.3s;box-sizing:border-box;">
        </div>
      </div>
      <div style="margin-top:15px;">
        <label style="display:block;font-size:13px;font-weight:500;color:#cbd5e1;margin-bottom:8px;">Alamat Lengkap</label>
        <textarea name="address" required minlength="6" rows="2" placeholder="Jalan, RT/RW, Desa, Patokan..." style="width:100%;padding:12px 15px;border-radius:12px;border:1px solid rgba(255,255,255,0.1);background:rgba(15,15,26,0.6);color:#fff;resize:vertical;outline:none;transition:all 0.3s;box-sizing:border-box;"></textarea>
      </div>
      <div style="margin-top:15px;">
        <label style="display:block;font-size:13px;font-weight:500;color:#cbd5e1;margin-bottom:8px;">Paket Internet (opsional)</label>
        <select name="package" id="athiiefRegPackage" style="width:100%;padding:12px 15px;border-radius:12px;border:1px solid rgba(255,255,255,0.1);background:rgba(15,15,26,0.6);color:#fff;outline:none;transition:all 0.3s;box-sizing:border-box;appearance:auto;">
          ' . $pkgOptions . '
        </select>
      </div>
      <div style="margin-top:15px;">
        <label style="display:block;font-size:13px;font-weight:500;color:#cbd5e1;margin-bottom:8px;">Catatan (opsional)</label>
        <input name="notes" placeholder="Contoh: Jam ideal pemasangan..." style="width:100%;padding:12px 15px;border-radius:12px;border:1px solid rgba(255,255,255,0.1);background:rgba(15,15,26,0.6);color:#fff;outline:none;transition:all 0.3s;box-sizing:border-box;">
      </div>
      <div style="display:flex;gap:12px;justify-content:flex-end;margin-top:25px;">
        <button type="button" onclick="window.__athiiefCloseRegisterModal && window.__athiiefCloseRegisterModal()" style="background:rgba(255,255,255,0.05);border:1px solid rgba(255,255,255,0.1);color:#cbd5e1;padding:12px 20px;border-radius:12px;cursor:pointer;font-weight:600;transition:all 0.2s;">Batal</button>
        <button type="submit" style="background:linear-gradient(135deg, #00f5ff 0%, #0088cc 100%);border:none;color:#fff;padding:12px 24px;border-radius:12px;cursor:pointer;font-weight:600;box-shadow:0 4px 15px rgba(0,245,255,0.3);transition:all 0.2s;">Kirim Pendaftaran <i class="fas fa-paper-plane" style="margin-left:5px;"></i></button>
      </div>
    </form>
  </div>
</div>
<script>
  (function() {
    const overlay = document.getElementById("athiiefRegOverlay");
    const packageSelect = document.getElementById("athiiefRegPackage");
    window.__athiiefOpenRegisterModal = function() { if (overlay) overlay.style.display = "flex"; };
    window.__athiiefCloseRegisterModal = function() { if (overlay) overlay.style.display = "none"; };
    window.__athiiefOpenRegisterModalWithPackage = function(pkg) {
      if (packageSelect && typeof pkg === "string" && pkg !== "") {
        let found = false;
        for (let i = 0; i < packageSelect.options.length; i++) {
          if (packageSelect.options[i].value === pkg) {
            found = true;
            break;
          }
        }
        packageSelect.value = found ? pkg : "Lainnya";
      }
      window.__athiiefOpenRegisterModal && window.__athiiefOpenRegisterModal();
    };
    if (overlay) {
      overlay.addEventListener("click", function(e) { if (e.target === overlay) window.__athiiefCloseRegisterModal(); });
    }
    const p = new URLSearchParams(window.location.search);
    const reg = p.get("reg");
    if (reg === "success") alert("Pendaftaran berhasil dikirim. Kami akan segera menghubungi Anda.");
    if (reg === "invalid") alert("Data belum lengkap. Mohon cek kembali Nama/No HP/Alamat.");
    if (reg === "csrf") alert("Sesi tidak valid. Silakan refresh halaman dan coba lagi.");
    if (reg === "open") {
      const pkg = p.get("pkg") || "";
      window.__athiiefOpenRegisterModalWithPackage && window.__athiiefOpenRegisterModalWithPackage(pkg);
    }
  })();
</script>';

$inject = $voucherButton . $registerModal;
if (stripos($html, '</body>') !== false) {
    $html = preg_replace('/<\/body>/i', $inject . '</body>', $html, 1);
} else {
    $html .= $inject;
}
echo $html;
?>
