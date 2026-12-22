<?php
declare(strict_types=1);

/**
 * Scheduled maintenance. Configure a host cron job (every hour or daily):
 *   0 * * * * /usr/bin/php /path/to/scripts/cron/cleanup.php >> storage/logs/cron.log 2>&1
 * Shared hosts without CLI cron can run this from an authenticated admin
 * maintenance page; the same queries are idempotent and safe to repeat.
 */

define('APP_ROOT', dirname(__DIR__, 2));

spl_autoload_register(static function (string $class): void {
    if (strncmp($class, 'App\\', 4) !== 0) {
        return;
    }
    $file = APP_ROOT . '/app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

use App\Core\Config;
use App\Core\Database;

require APP_ROOT . '/app/Core/helpers.php';

Database::init((array)Config::get('db', []));

$log = static function (string $message): void {
    $line = '[' . date('c') . "] $message\n";
    @file_put_contents(APP_ROOT . '/storage/logs/cron.log', $line, FILE_APPEND | LOCK_EX);
    echo $line;
};

$revokedShares = Database::query(
    'UPDATE share_tokens SET revoked_at = NOW()
      WHERE revoked_at IS NULL AND expires_at IS NOT NULL AND expires_at < NOW()'
)->rowCount();

$prunedResets = Database::query(
    'DELETE FROM password_reset_tokens WHERE expires_at < NOW() - INTERVAL 1 DAY'
)->rowCount();

$prunedSuggestions = Database::query(
    "DELETE FROM suggestions WHERE status = 'rejected' AND rejected_at < NOW() - INTERVAL 180 DAY"
)->rowCount();

$stalledJobs = Database::query(
    "UPDATE job_queue SET status = 'failed', last_error = 'processing timed out', updated_at = NOW()
      WHERE status = 'running' AND updated_at < NOW() - INTERVAL 1 HOUR"
)->rowCount();

$log("cleanup complete: expired_shares=$revokedShares stale_reset_tokens=$prunedResets old_rejected_suggestions=$prunedSuggestions stalled_jobs=$stalledJobs");
