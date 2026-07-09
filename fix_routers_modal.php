<?php
$file = 'c:/xampp/htdocs/billing-php/admin/routers.php';
$content = file_get_contents($file);

$target = <<<EOF
<!-- Add/Edit Modal -->
<div id="routerModal" class="modal"
    style="display:none; position:fixed; z-index:1001; left:0; top:0; width:100%; height:100%; background: rgba(0,0,0,0.8); overflow-y: auto; padding: 20px 0;">
    <div class="card" style="width: 500px; max-width: 95%; margin: 0 auto; position: relative;">
        <div class="card-header">
            <h3 class="card-title" id="modalTitle">Tambah Router</h3>
            <button onclick="closeModal()"
                style="background:none; border:none; color:#fff; cursor:pointer; font-size:1.5rem;">&times;</button>
        </div>
        <div class="card-body">
            <form method="POST" id="routerForm">
EOF;

$replacement = <<<EOF
<!-- Add/Edit Modal -->
<div id="routerModal" class="modal" style="display:none;">
    <div class="modal-content">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h3 style="margin: 0; font-size: 1.2rem;" id="modalTitle">Tambah Router</h3>
            <button type="button" onclick="closeModal()" class="btn btn-secondary" style="padding: 5px 10px; border-radius: 5px; background: transparent; border: none; color: var(--text-muted); font-size: 1.2rem; cursor: pointer;"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" id="routerForm">
EOF;

// Replace top block
$content = str_replace($target, $replacement, $content);

// Now fix the closing tags.
// The original had: </form> </div> </div> </div>
// The new one needs: </form> </div> </div>
$targetBottom = <<<EOF
            </form>
        </div>
    </div>
</div>
EOF;

$replacementBottom = <<<EOF
        </form>
    </div>
</div>
EOF;
$content = str_replace($targetBottom, $replacementBottom, $content);

// Update JavaScript 'block' to 'flex'
$content = str_replace("document.getElementById('routerModal').style.display = 'block';", "document.getElementById('routerModal').style.display = 'flex';", $content);

file_put_contents($file, $content);
echo "Routers modal fixed.\n";
