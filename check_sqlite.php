<?php
/**
 * check_sqlite.php — ONE-TIME diagnostic only. Delete this file after
 * checking, since it reveals server configuration details that shouldn't
 * be left publicly accessible on a live site.
 *
 * Checks whether this server can read SQLite database files (like the
 * .vyp file inside a Vyapar .vyb backup) via either PDO or the SQLite3
 * extension — at least one is required for the Vyapar import feature.
 */

header('Content-Type: text/plain');

echo "=== SQLite Support Check ===\n\n";

echo "PHP Version: " . phpversion() . "\n\n";

$pdoDrivers = class_exists('PDO') ? PDO::getAvailableDrivers() : [];
$hasPdoSqlite = in_array('sqlite', $pdoDrivers, true);
echo "PDO available: " . (class_exists('PDO') ? 'YES' : 'NO') . "\n";
echo "PDO drivers found: " . (empty($pdoDrivers) ? '(none)' : implode(', ', $pdoDrivers)) . "\n";
echo "PDO SQLite driver: " . ($hasPdoSqlite ? '✅ YES — this is what we need' : '❌ NOT AVAILABLE') . "\n\n";

$hasSqlite3Class = class_exists('SQLite3');
echo "SQLite3 class available: " . ($hasSqlite3Class ? '✅ YES (alternative option)' : '❌ NOT AVAILABLE') . "\n\n";

$hasZip = class_exists('ZipArchive');
echo "ZipArchive available: " . ($hasZip ? '✅ YES — needed to unwrap the .vyb file' : '❌ NOT AVAILABLE') . "\n\n";

echo "=== RESULT ===\n";
if ($hasPdoSqlite || $hasSqlite3Class) {
    echo "✅ This server CAN read Vyapar backup files. Ready to build the import.\n";
} else {
    echo "❌ Neither PDO SQLite nor the SQLite3 extension is enabled.\n";
    echo "   Your hosting provider needs to enable one of these PHP extensions\n";
    echo "   before the Vyapar import feature can work. Contact your host\n";
    echo "   (MilesWeb support) and ask them to enable 'pdo_sqlite' or\n";
    echo "   'sqlite3' for your PHP configuration.\n";
}

if (!$hasZip) {
    echo "\n⚠️  ZipArchive is also missing — needed separately to open the\n";
    echo "   .vyb file wrapper before we can even reach the SQLite database\n";
    echo "   inside it. Ask your host to enable the 'zip' PHP extension too.\n";
}
