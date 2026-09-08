<?php
// TEMPORARY — delete after use
ini_set('display_errors', 1);
error_reporting(E_ALL);

echo "<h2>Checking action_menu_fn.php on THIS server right now</h2>";

$path = __DIR__ . '/action_menu_fn.php';
echo "<p>Full path being checked: <code>" . htmlspecialchars($path) . "</code></p>";

if (file_exists($path)) {
    echo "✅ File EXISTS.<br>";
    echo "Size: " . filesize($path) . " bytes<br>";
    echo "Readable: " . (is_readable($path) ? "YES" : "NO ❌") . "<br>";
    echo "Permissions: " . substr(sprintf('%o', fileperms($path)), -4) . "<br>";

    echo "<h3>Attempting to actually include it:</h3>";
    try {
        include $path;
        if (function_exists('actionMenu')) {
            echo "✅ actionMenu() function is now defined successfully.<br>";
        } else {
            echo "❌ File included but actionMenu() function was NOT defined. File content may be wrong.<br>";
        }
    } catch (Throwable $e) {
        echo "❌ Error while including: " . htmlspecialchars($e->getMessage()) . "<br>";
    }
} else {
    echo "❌ FILE DOES NOT EXIST at this path.<br>";
    echo "<p>Listing all files in this directory that start with 'action':</p><ul>";
    foreach (scandir(__DIR__) as $f) {
        if (stripos($f, 'action') === 0) {
            echo "<li>" . htmlspecialchars($f) . "</li>";
        }
    }
    echo "</ul>";
}

echo "<hr><h2>Now testing payments_in_list.php directly</h2>";
register_shutdown_function(function () {
    $error = error_get_last();
    if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        echo "<div style='background:#fee;padding:15px;border:2px solid red;'>";
        echo "<h3 style='color:red;'>FATAL ERROR:</h3>";
        echo "<pre>" . htmlspecialchars(print_r($error, true)) . "</pre>";
        echo "</div>";
    }
});

try {
    include __DIR__ . '/payments_in_list.php';
} catch (Throwable $e) {
    echo "<div style='background:#fee;padding:15px;border:2px solid red;'>";
    echo "<b>Exception:</b> " . htmlspecialchars($e->getMessage()) . "<br>";
    echo "<b>File:</b> " . htmlspecialchars($e->getFile()) . " Line: " . $e->getLine();
    echo "</div>";
}
