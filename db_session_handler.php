<?php
// ══════════════════════════════════════════════════════════════
// DATABASE-BACKED SESSION HANDLER — db_session_handler.php
// ══════════════════════════════════════════════════════════════
// WHY THIS EXISTS:
// app.successworks.in, hotel.successworks.in, garage.successworks.in,
// and supplier.successworks.in are each separate hosting accounts on
// MilesWeb (confirmed), even though session.cookie_domain lets the
// browser send the same session cookie to all of them. PHP's DEFAULT
// session storage is a file on disk in each account's own, isolated
// filesystem — so even with the right cookie arriving, hotel's PHP
// process can never see the session file app's PHP process wrote,
// and silently starts a blank (logged-out) session instead.
//
// The fix: store session data as rows in the ONE shared MySQL
// database every subdomain already connects to (db.php), instead of
// in per-account files. Any subdomain's PHP can then read any other
// subdomain's session, because they're all reading the same table.
//
// HOW TO USE IN A PAGE:
// Replace the page's own `session_start();` call with:
//
//     require_once 'db_session_handler.php';
//
// That's it — this file starts the session itself (using the DB
// handler) before returning, so every other line in the page that
// depends on $_SESSION being ready works exactly as before. Do NOT
// call session_start() again after including this file.
//
// This file requires db.php's $pdo connection, so it loads db.php
// itself if it isn't already loaded — pages don't need to worry
// about include order between this file and db.php.
// ══════════════════════════════════════════════════════════════

if (session_status() === PHP_SESSION_ACTIVE) {
    // A session is already running (e.g. this file was accidentally
    // included twice) — nothing more to do.
    return;
}

require_once __DIR__ . '/db.php';

// Self-healing: create the sessions table if it doesn't exist yet,
// same pattern used throughout this codebase (raw_materials,
// costing_history, hotel tables, etc.) — no manual migration needed.
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS php_sessions (
        session_id VARCHAR(128) NOT NULL PRIMARY KEY,
        session_data MEDIUMTEXT NOT NULL DEFAULT '',
        last_activity INT UNSIGNED NOT NULL,
        INDEX idx_last_activity (last_activity)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
} catch (Exception $e) {
    error_log('[' . date('Y-m-d H:i:s') . '] db_session_handler: failed to create php_sessions table: ' . $e->getMessage());
    // If the table truly can't be created, fall back to PHP's default
    // file-based sessions rather than fatally breaking every page —
    // cross-subdomain login just won't work until this is fixed.
    session_start();
    return;
}

class DbSessionHandler implements SessionHandlerInterface
{
    private PDO $pdo;
    private int $maxLifetime;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        // Matches PHP's own session.gc_maxlifetime default (24 min) unless
        // the server has it configured differently — read it either way.
        $this->maxLifetime = (int)(ini_get('session.gc_maxlifetime') ?: 1440);
    }

    public function open($savePath, $sessionName): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function read($id): string|false
    {
        try {
            $stmt = $this->pdo->prepare("SELECT session_data FROM php_sessions WHERE session_id = ? AND last_activity > ?");
            $stmt->execute([$id, time() - $this->maxLifetime]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ? $row['session_data'] : '';
        } catch (Exception $e) {
            error_log('[' . date('Y-m-d H:i:s') . '] db_session_handler read failed: ' . $e->getMessage());
            return '';
        }
    }

    public function write($id, $data): bool
    {
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO php_sessions (session_id, session_data, last_activity)
                VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE session_data = VALUES(session_data), last_activity = VALUES(last_activity)
            ");
            return $stmt->execute([$id, $data, time()]);
        } catch (Exception $e) {
            error_log('[' . date('Y-m-d H:i:s') . '] db_session_handler write failed: ' . $e->getMessage());
            return false;
        }
    }

    public function destroy($id): bool
    {
        try {
            $stmt = $this->pdo->prepare("DELETE FROM php_sessions WHERE session_id = ?");
            return $stmt->execute([$id]);
        } catch (Exception $e) {
            error_log('[' . date('Y-m-d H:i:s') . '] db_session_handler destroy failed: ' . $e->getMessage());
            return false;
        }
    }

    public function gc($max_lifetime): int|false
    {
        try {
            $stmt = $this->pdo->prepare("DELETE FROM php_sessions WHERE last_activity <= ?");
            $stmt->execute([time() - $max_lifetime]);
            return $stmt->rowCount();
        } catch (Exception $e) {
            error_log('[' . date('Y-m-d H:i:s') . '] db_session_handler gc failed: ' . $e->getMessage());
            return false;
        }
    }
}

$dbSessionHandler = new DbSessionHandler($pdo);
session_set_save_handler($dbSessionHandler, true);
session_start();

// ══════════════════════════════════════════════════════════════
// REDIRECT HELPER — use this instead of header("Location: ...")
// + exit() directly. It forces the session to be written to the
// database FIRST (session_write_close()), before sending the
// redirect response — closing a real race condition where the
// next page's read() could run before this page's write() had
// actually landed in the database.
// ══════════════════════════════════════════════════════════════
function db_session_redirect(string $url): void {
    session_write_close();
    header("Location: " . $url);
    exit();
}
