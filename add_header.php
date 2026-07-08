<?php
$file = "c:/xampp/htdocs/billing-php/admin/login.php";
$content = file_get_contents($file);
$header = "\n// Prevent caching\nheader(\"Cache-Control: no-store, no-cache, must-revalidate, max-age=0\");\nheader(\"Cache-Control: post-check=0, pre-check=0\", false);\nheader(\"Pragma: no-cache\");\n";
$content = preg_replace("/<\?php\s*/", "<?php" . $header, $content, 1);
file_put_contents($file, $content);
?>
