<?php
/*
====================================================================
 STANDALONE DIAGNOSTIC — confirms which sales_list.php is actually live
====================================================================
 Upload as-is (keep this filename) to the SAME folder as
 sales_list.php. Visit: app.successworks.in/print_diagnostic.php
====================================================================
*/
echo "<div style='font-family:monospace;font-size:15px;padding:20px;line-height:1.9;max-width:900px;'>";
echo "<h2>Print Fix — Diagnostic Report</h2>";

function ok($msg) { echo "<div style='color:#16a34a;'>✅ $msg</div>"; }
function bad($msg) { echo "<div style='color:#dc2626;font-weight:bold;'>❌ $msg</div>"; }
function info($msg) { echo "<div style='color:#2563eb;'>ℹ️ $msg</div>"; }

$phpPath = __DIR__ . '/sales_list.php';
if (!file_exists($phpPath)) {
    bad("sales_list.php not found in this folder. This diagnostic script is in the wrong folder.");
    echo "</div>";
    exit;
}

$content = file_get_contents($phpPath);
$modTime = date('d M Y, g:i:s A', filemtime($phpPath));
$fileSize = strlen($content);

info("File last modified: $modTime — Size: $fileSize bytes");

if (strpos($content, '@media print') === false) {
    bad("The live sales_list.php does NOT contain '@media print' at all. The fixed version was never actually uploaded here, or this is an old cached copy on the server.");
} else {
    ok("The live sales_list.php DOES contain '@media print'.");
}

if (strpos($content, 'html body .app .sidebar,') !== false) {
    ok("The live file contains the SPECIFICITY-FIXED version (the one with 'html body .app .sidebar,' as the hiding selector).");
} elseif (strpos($content, '.app > *:not(.main)') !== false) {
    bad("The live file still contains the OLDER, first-attempt version (the one with '.app > *:not(.main)') — NOT the specificity-fixed version I sent after that. THIS IS YOUR PROBLEM: the newer upload did not actually take effect on the server, even though you confirmed uploading it.");
} else {
    bad("Neither expected version of the print CSS was found. Something else is live here.");
}

echo "<hr>";
echo "<h3>Exact print CSS currently in the live file:</h3>";
if (preg_match('/@media print \{.*?\n    \}/s', $content, $m)) {
    echo "<pre style='background:#f1f5f9;padding:14px;border-radius:8px;white-space:pre-wrap;font-size:13px;'>" . htmlspecialchars($m[0]) . "</pre>";
} else {
    echo "<div style='color:#dc2626;'>Could not extract the @media print block for display.</div>";
}

echo "<hr>";
echo "<a href='sales_list.php' target='_blank' style='display:inline-block;padding:10px 18px;background:#2563eb;color:#fff;border-radius:8px;text-decoration:none;font-weight:700;'>Open sales_list.php directly →</a>";
echo "<p style='color:#64748b;margin-top:10px;'>Open that link, then use your browser's Print (Ctrl+P) on THAT tab specifically to test.</p>";

echo "</div>";
