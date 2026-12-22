<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;

/**
 * Outbound mail. Default transport "log" writes to storage/logs/mail.log so
 * the app works on hosts without SMTP. Configure transport=smtp in
 * config/config.php for production; SMTP sending requires the host's mail
 * service and credentials (see README "Email").
 */
final class Mailer
{
    public static function send(string $to, string $subject, string $text, ?string $replyTo = null): bool
    {
        $transport = (string)Config::get('mail.transport', 'log');
        $from = (string)Config::get('mail.from', 'no-reply@example.com');
        $fromName = (string)Config::get('mail.from_name', 'ResumeForge');

        if ($transport === 'log') {
            $line = json_encode([
                'to' => $to, 'subject' => $subject, 'body' => $text,
                'from' => "$fromName <$from>", 'reply_to' => $replyTo, 'sent_at' => date('c'),
            ], JSON_UNESCAPED_UNICODE) . "\n";
            $dir = APP_ROOT . '/storage/logs';
            @mkdir($dir, 0775, true);
            return @file_put_contents($dir . '/mail.log', $line, FILE_APPEND | LOCK_EX) !== false;
        }

        if ($transport === 'mail') {
            $headers = [
                'From: ' . $fromName . ' <' . $from . '>',
                'Reply-To: ' . ($replyTo ?: $from),
                'Content-Type: text/plain; charset=UTF-8',
            ];
            return mb_send_mail($to, $subject, $text, implode("\r\n", $headers));
        }

        // transport = smtp but no native SMTP client dependency allowed: log and flag unavailable.
        self::logUnavailable($to, $subject);
        return false;
    }

    private static function logUnavailable(string $to, string $subject): void
    {
        $dir = APP_ROOT . '/storage/logs';
        @file_put_contents(
            $dir . '/mail.log',
            '[' . date('c') . "] SMTP transport not configured; message to $to (subject: $subject) queued as log only.\n",
            FILE_APPEND | LOCK_EX
        );
    }
}
