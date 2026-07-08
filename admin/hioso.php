<?php
/**
 * Hioso OLT Management
 */

require_once '../includes/auth.php';
requireAdminLogin();

$pageTitle = 'Hioso OLT Management';

ob_start();
?>

<div class="card mb-4">
    <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
        <h3 class="card-title"><i class="fas fa-server" style="color: var(--neon-cyan); margin-right: 8px;"></i> Hioso OLT Management</h3>
        <span style="background: rgba(255, 107, 53, 0.15); color: var(--neon-orange); padding: 6px 12px; border-radius: 8px; font-size: 0.85rem; font-weight: 600; border: 1px solid var(--neon-orange);">
            <i class="fas fa-tools"></i> Under Development
        </span>
    </div>
    <div style="padding: 60px 20px; text-align: center; background: rgba(0,0,0,0.02); border-radius: 0 0 14px 14px;">
        <div style="font-size: 5rem; color: var(--neon-cyan); margin-bottom: 25px; filter: drop-shadow(0 0 15px rgba(0, 245, 255, 0.3));">
            <i class="fas fa-laptop-code"></i>
        </div>
        <h2 style="color: var(--text-primary); margin-bottom: 15px; font-weight: 700;">Modul Sedang Dikembangkan</h2>
        <p style="color: var(--text-secondary); max-width: 600px; margin: 0 auto 30px auto; line-height: 1.8; font-size: 1.05rem;">
            Integrasi langsung untuk perangkat <strong>Hioso EPON / GPON OLT</strong> saat ini sedang dalam tahap pengembangan (<em>Work In Progress</em>). <br><br>
            Pada pembaruan (<em>update</em>) versi berikutnya, Anda akan dapat:
        </p>
        
        <div style="display: flex; justify-content: center; gap: 20px; flex-wrap: wrap; margin-bottom: 40px; max-width: 800px; margin-left: auto; margin-right: auto;">
            <div style="background: var(--bg-secondary); padding: 20px; border-radius: 12px; border: 1px solid var(--border-color); flex: 1; min-width: 200px; box-shadow: var(--shadow-card);">
                <i class="fas fa-signal" style="font-size: 2rem; color: var(--neon-purple); margin-bottom: 15px;"></i>
                <h4 style="color: var(--text-primary); margin-bottom: 10px;">Monitor Redaman</h4>
                <p style="color: var(--text-muted); font-size: 0.9rem;">Cek RX/TX Power ONU pelanggan secara langsung</p>
            </div>
            <div style="background: var(--bg-secondary); padding: 20px; border-radius: 12px; border: 1px solid var(--border-color); flex: 1; min-width: 200px; box-shadow: var(--shadow-card);">
                <i class="fas fa-network-wired" style="font-size: 2rem; color: var(--neon-green); margin-bottom: 15px;"></i>
                <h4 style="color: var(--text-primary); margin-bottom: 10px;">Status ONU</h4>
                <p style="color: var(--text-muted); font-size: 0.9rem;">Pantau status Online/Offline perangkat di jaringan</p>
            </div>
            <div style="background: var(--bg-secondary); padding: 20px; border-radius: 12px; border: 1px solid var(--border-color); flex: 1; min-width: 200px; box-shadow: var(--shadow-card);">
                <i class="fas fa-microchip" style="font-size: 2rem; color: var(--neon-cyan); margin-bottom: 15px;"></i>
                <h4 style="color: var(--text-primary); margin-bottom: 10px;">Manajemen Port</h4>
                <p style="color: var(--text-muted); font-size: 0.9rem;">Reboot ONU atau kontrol port PON langsung dari panel</p>
            </div>
        </div>

        <div>
            <a href="dashboard.php" style="display: inline-flex; align-items: center; gap: 8px; background: linear-gradient(135deg, var(--neon-cyan) 0%, var(--neon-purple) 100%); color: #fff; padding: 12px 24px; border-radius: 10px; text-decoration: none; font-weight: 600; transition: transform 0.2s, box-shadow 0.2s; box-shadow: 0 4px 15px rgba(0, 245, 255, 0.3);">
                <i class="fas fa-arrow-left"></i> Kembali ke Dashboard
            </a>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
require_once '../includes/layout.php';
?>
