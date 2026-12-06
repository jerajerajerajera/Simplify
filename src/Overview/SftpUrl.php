<?php

declare(strict_types=1);

namespace Simplify\Core\Overview;

/**
 * Pelican's SFTP link, with the node's address filled in when Pelican left the host out: on a node whose address it
 * does not use for SFTP (seen with fqdn "lab-b.localhost") the link was "sftp://name.server@:8022" (K-B133).
 */
final class SftpUrl
{
    public static function complete(string $url, string $host): ?string
    {
        if (preg_match('~^(sftp://[^@/\s]+@)(:\d{1,5})?/?$~', $url, $match) !== 1) {
            return $url !== '' ? $url : null;
        }
        $host = trim($host);
        if (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false) {
            $host = '['.$host.']';
        } elseif (preg_match('/^[A-Za-z0-9](?:[A-Za-z0-9.-]{0,251}[A-Za-z0-9])?$/', $host) !== 1) {
            return null;
        }

        return $match[1].$host.($match[2] ?? '');
    }
}
