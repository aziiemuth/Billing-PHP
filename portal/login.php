<?php
// Prevent caching
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
/**
 * Customer Portal Login
 */

require_once '../includes/auth.php';

// Check if already logged in
if (isCustomerLoggedIn()) {
    redirect('dashboard.php');
}

// Handle login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !verifyCsrfToken($_POST['csrf_token'])) {
        setFlash('error', 'Sesi tidak valid atau telah kadaluarsa. Silakan coba lagi.');
        redirect('login.php');
    }

    $phone = $_POST['phone'] ?? '';
    $password = $_POST['password'] ?? '';
    $throttleStatus = getLoginThrottleStatus('customer', $phone, 5, 900, 900);
    if ($throttleStatus['blocked']) {
        $retryAfter = max(1, (int) ceil($throttleStatus['retry_after'] / 60));
        setFlash('error', 'Terlalu banyak percobaan login. Coba lagi dalam ' . $retryAfter . ' menit.');
        redirect('login.php');
    }

    if (customerLogin($phone, $password)) {
        clearLoginFailures('customer', $phone);
        setFlash('success', 'Login berhasil! Selamat datang.');
        redirect('dashboard.php');
    } else {
        addLoginFailure('customer', $phone, 5, 900, 900);
        setFlash('error', 'Nomor HP atau password salah!');
        redirect('login.php');
    }
}

$appName = getSetting('app_name', 'Athiief Billing');
$pageTitle = 'Login Pelanggan';
$content = '';

ob_start();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? $pageTitle : "Portal Pelanggan"; ?> - <?php echo htmlspecialchars(isset($appName) ? $appName : "Athiief Billing"); ?></title>
    
    <!-- PWA Meta Tags -->
    <meta name="theme-color" content="#0a0a12">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <link rel="manifest" href="../manifest.json">
    <link rel="apple-touch-icon" href="../assets/icons/icon-192x192.png">
    <link rel="icon" type="image/png" href="../assets/icons/icon-192x192.png">
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <style>
    body {
        margin: 0;
        padding: 0;
        font-family: "Inter", system-ui, -apple-system, sans-serif;
        background: radial-gradient(circle at top right, #1e1e2f 0%, #0a0a12 100%);
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #f1f5f9;
    }

    .login-wrapper {
        width: 100%;
        max-width: 420px;
        padding: 40px;
        background: rgba(25, 25, 38, 0.6);
        backdrop-filter: blur(20px);
        -webkit-backdrop-filter: blur(20px);
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 24px;
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5), inset 0 1px 0 rgba(255, 255, 255, 0.1);
        margin: 20px;
    }

    .login-header {
        text-align: center;
        margin-bottom: 35px;
    }

    .login-header i {
        font-size: 3.5rem;
        background: linear-gradient(135deg, #6366f1 0%, #a855f7 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        margin-bottom: 15px;
        display: inline-block;
        filter: drop-shadow(0 4px 6px rgba(99, 102, 241, 0.3));
    }

    .login-header h1 {
        font-size: 1.8rem;
        font-weight: 700;
        margin: 0 0 5px 0;
        color: #ffffff;
        letter-spacing: -0.5px;
    }

    .login-header p {
        color: #94a3b8;
        font-size: 0.95rem;
        margin: 0;
    }

    .form-group {
        margin-bottom: 24px;
    }

    .form-label {
        display: block;
        margin-bottom: 8px;
        font-weight: 500;
        font-size: 0.9rem;
        color: #cbd5e1;
    }

    .form-control {
        width: 100%;
        padding: 14px 16px;
        background: rgba(15, 15, 26, 0.6);
        border: 1px solid rgba(255, 255, 255, 0.1);
        border-radius: 12px;
        color: #ffffff;
        font-size: 1rem;
        font-family: inherit;
        transition: all 0.3s ease;
        box-sizing: border-box;
    }

    .form-control:focus {
        outline: none;
        border-color: #6366f1;
        box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.25);
        background: rgba(15, 15, 26, 0.9);
    }

    .form-control::placeholder {
        color: #475569;
    }

    .btn-primary {
        width: 100%;
        padding: 14px;
        border: none;
        border-radius: 12px;
        font-size: 1rem;
        font-weight: 600;
        color: #ffffff;
        background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
        cursor: pointer;
        transition: all 0.3s ease;
        box-shadow: 0 4px 15px rgba(99, 102, 241, 0.4);
        display: flex;
        justify-content: center;
        align-items: center;
        gap: 8px;
    }

    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(99, 102, 241, 0.5);
    }

    .btn-primary:active {
        transform: translateY(0);
    }

    .alert {
        padding: 16px;
        border-radius: 12px;
        margin-bottom: 24px;
        display: flex;
        align-items: center;
        gap: 12px;
        font-size: 0.95rem;
    }

    .alert-error {
        background: rgba(239, 68, 68, 0.1);
        border: 1px solid rgba(239, 68, 68, 0.2);
        color: #ef4444;
    }
    
    .alert-success {
        background: rgba(46, 213, 115, 0.1);
        border: 1px solid rgba(46, 213, 115, 0.2);
        color: #2ed573;
    }

    .login-footer {
        text-align: center;
        margin-top: 25px;
        font-size: 0.85rem;
        color: #64748b;
    }

    @media (max-width: 480px) {
        .login-wrapper {
            padding: 30px 20px;
            margin: 15px;
        }
        .login-header h1 {
            font-size: 1.5rem;
        }
    }
</style>
</head>
<body>
    <div class="login-wrapper">
        <div class="login-header">
            <i class="fas fa-user-circle"></i>
            <h1>Portal Pelanggan</h1>
            <p>Login Pelanggan</p>
        </div>

        <?php if (function_exists("hasFlash") && hasFlash("error")): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle" style="font-size: 1.2rem;"></i>
                <?php echo htmlspecialchars(getFlash("error")); ?>
            </div>
        <?php endif; ?>
        
        <?php if (function_exists("hasFlash") && hasFlash("success")): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle" style="font-size: 1.2rem;"></i>
                <?php echo htmlspecialchars(getFlash("success")); ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo function_exists("generateCsrfToken") ? generateCsrfToken() : ""; ?>">
            
        <div class="form-group">
            <label class="form-label">Nomor HP</label>
            <input type="text" name="phone" class="form-control" placeholder="08xxxxxxxxxx" required autofocus>
        </div>
        <div class="form-group">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control" placeholder="Masukkan password" required>
        </div>
            <button type="submit" class="btn-primary">
                <i class="fas fa-sign-in-alt"></i> Login
            </button>
        </form>

        <div class="login-footer">
            <p><i class="fas fa-shield-alt"></i> Hubungi admin jika lupa password.</p>
        </div>
        <div style="text-align: center; margin-top: 15px;"><a href="../index.php" style="color: #64748b; text-decoration: none; font-size: 0.85rem;"><i class="fas fa-arrow-left"></i> Kembali ke Beranda</a></div>
    </div>

    <script>
        if ("serviceWorker" in navigator) {
            window.addEventListener("load", function() {
                navigator.serviceWorker.register("../sw.js").catch(function(error) {
                    console.log("ServiceWorker registration failed: ", error);
                });
            });
        }
    </script>
<?php
$content = ob_get_clean();
echo $content;
?>
</body>
</html>