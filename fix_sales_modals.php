<?php
$file = 'c:/xampp/htdocs/billing-php/admin/sales-users.php';
$content = file_get_contents($file);

// Replace Add Modal
$content = str_replace(
    '<div id="addModal" class="modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; overflow-y: auto;">',
    '<div id="addModal" class="modal" style="display: none;">',
    $content
);
$content = str_replace(
    '<div class="modal-content" style="background: var(--bg-card); margin: 5% auto; padding: 20px; width: 90%; max-width: 500px; border-radius: 10px; border: 1px solid var(--border-color); max-height: 90vh; overflow-y: auto;">',
    '<div class="modal-content">',
    $content
);

// Replace Edit Modal
$content = str_replace(
    '<div id="editModal" class="modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; overflow-y: auto;">',
    '<div id="editModal" class="modal" style="display: none;">',
    $content
);

// Replace Topup Modal
$content = str_replace(
    '<div id="topupModal" class="modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000;">',
    '<div id="topupModal" class="modal" style="display: none;">',
    $content
);
$content = str_replace(
    '<div class="modal-content" style="background: var(--bg-card); margin: 10% auto; padding: 20px; width: 90%; max-width: 400px; border-radius: 10px; border: 1px solid var(--border-color);">',
    '<div class="modal-content">',
    $content
);

// Update JavaScript 'block' to 'flex'
$content = str_replace("style.display = 'block'", "style.display = 'flex'", $content);

// Wrap titles in a modal-header flex container
$content = preg_replace(
    '/(<div class="modal-content">)\s*<h3>(.*?)<\/h3>/i',
    '$1' . "\n" . '        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">' . "\n" . '            <h3 style="margin: 0; font-size: 1.2rem;">$2</h3>' . "\n" . '            <button type="button" class="btn btn-secondary" onclick="this.closest(\'.modal\').style.display=\'none\'" style="padding: 5px 10px; border-radius: 5px; background: transparent; border: none; color: var(--text-muted); font-size: 1.2rem; cursor: pointer;"><i class="fas fa-times"></i></button>' . "\n" . '        </div>',
    $content
);

file_put_contents($file, $content);
echo "Replaced successfully.\n";
