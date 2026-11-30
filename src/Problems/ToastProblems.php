<?php

declare(strict_types=1);

namespace Simplify\Core\Problems;

use App\Models\Server;
use Throwable;

/**
 * Explain's button on Simplify's own red and yellow messages (toasts), when Explain is installed (ADDONS.md, Errors).
 * The browser only names which message it shows, from the list below; the text is translated here and Explain keeps it
 * on the panel with the server it happened on, so the browser never chooses what is sent. Without Explain: null.
 */
final class ToastProblems
{
    /** The error messages of Simplify's scripts (lang/<locale>/js.php) that may get Explain's button. */
    public const KEYS = [
        'dashboard.server_error',
        'dashboard.the_action_could_not_be_completed',
        'dashboard.the_power_action_could_not_be',
        'dashboard.older_notifications_could_not_be_loaded',
        'dashboard.the_notification_could_not_be_marked',
        'dashboard.the_notification_could_not_be_cleared',
        'dashboard.archived_notifications_could_not_be_loaded',
        'dashboard.your_groups_could_not_be_saved',
    ];

    /** Explain's public way to keep a message for the signed-in user (Explain 2.0+). */
    private const EXPLAIN = 'Simplify\\Explain\\Problems\\Problems';

    /** The error id of a known message, for the signed-in user, or null (unknown message, no Explain, not allowed). */
    public static function forKey(string $key, ?Server $server = null): ?string
    {
        return in_array($key, self::KEYS, true) ? self::forText(__('simplify::js.'.$key), $server) : null;
    }

    /** The error id of a message the panel itself wrote, for the signed-in user, or null. */
    public static function forText(string $text, ?Server $server = null): ?string
    {
        if (! class_exists(self::EXPLAIN) || ! method_exists(self::EXPLAIN, 'remember')) {
            return null;
        }
        try {
            $id = (self::EXPLAIN)::remember($text, '', $server);
        } catch (Throwable $error) {
            report($error);

            return null;
        }

        return is_string($id) ? $id : null;
    }
}
