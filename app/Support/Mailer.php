<?php
declare(strict_types=1);

namespace App\Support;

use App\Core\Config;

/**
 * Envoi d'email.
 *
 * Les notifications utilisent PHP mail() lorsqu'elles sont activées.
 * Les liens d'accès disposent d'une configuration distincte.
 */
final class Mailer
{
    public static function send(string $to, string $subject, string $body): bool
    {
        $enabled = (bool) Config::get('features.notifications', false)
            && (bool) Config::get('smtp.enabled', false);

        if (!$enabled) {
            self::log($to, $subject, $body);
            return false;
        }

        $from = (string) Config::get('smtp.from', 'no-reply@localhost');
        $fromName = (string) Config::get('smtp.from_name', 'Kanban');
        $ok = self::deliver($to, $subject, $body, $from, $fromName);
        if (!$ok) {
            self::log($to, $subject, $body);
        }
        return $ok;
    }

    public static function sendMemberLink(string $to, string $subject, string $body): bool
    {
        if (!(bool) Config::get('mail.member_links_enabled', false)) {
            return false;
        }
        $from = (string) Config::get('mail.from', '');
        $fromName = (string) Config::get('mail.from_name', 'Kanban');
        if (!filter_var($to, FILTER_VALIDATE_EMAIL) || !filter_var($from, FILTER_VALIDATE_EMAIL)
            || strpbrk($fromName, "\r\n") !== false) {
            return false;
        }
        if (!self::deliver($to, $subject, $body, $from, $fromName)) {
            error_log('[kanban] Échec de l’envoi d’un lien membre par PHP mail().');
            return false;
        }
        return true;
    }

    private static function deliver(string $to, string $subject, string $body, string $from, string $fromName): bool
    {
        $headers = [
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'From: ' . sprintf('%s <%s>', $fromName, $from),
            'Reply-To: ' . $from,
            'X-Mailer: Kanban',
        ];
        $subject = '=?UTF-8?B?' . base64_encode($subject) . '?=';

        return @mail($to, $subject, $body, implode("\r\n", $headers));
    }

    private static function log(string $to, string $subject, string $body): void
    {
        $directory = STORAGE_PATH . '/logs';
        if (!is_dir($directory)) {
            @mkdir($directory, 0o775, true);
        }
        @file_put_contents(
            $directory . '/mail-' . date('Y-m-d') . '.log',
            sprintf("[%s] À: %s\nSujet: %s\n%s\n%s\n", date('Y-m-d H:i:s'), $to, $subject, $body, str_repeat('-', 60)),
            FILE_APPEND | LOCK_EX
        );
    }
}
