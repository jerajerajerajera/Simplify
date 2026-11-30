<?php

declare(strict_types=1);

namespace Hello\Addon\Problems;

use App\Models\User;
use Illuminate\Support\Facades\Cache;

/**
 * Gives Explain (when it is installed) the log of a failed save, so the error gets an "Explain" button. Tagged
 * "simplify.problems" in the service provider; without Explain nothing calls it.
 */
final class HelloProblems
{
    /** Ids look like "hello-addon:save:<n>": the plugin id, a kind and a reference. */
    public const SAVE = 'hello-addon:save:';

    private const CACHE = 'hello-addon.save-error';

    /** @param list<string> $lines */
    public static function remember(array $lines): string
    {
        $ref = (string) time();
        Cache::put(self::CACHE, ['ref' => $ref, 'lines' => $lines], now()->addHour());

        return self::SAVE.$ref;
    }

    /** Called on every render of the button, so it stays cheap: is the id ours, and may this user see it? */
    public function canExplainProblem(string $id, User $user): bool
    {
        $saved = Cache::get(self::CACHE);

        return $user->isRootAdmin() && is_array($saved) && $id === self::SAVE.$saved['ref'];
    }

    /** @return array{title: string, context: string, lines: list<string>}|null called only after a click */
    public function explainProblem(string $id, User $user): ?array
    {
        if (! $this->canExplainProblem($id, $user)) {
            return null;
        }

        return [
            'title' => 'Hello could not save',
            'context' => 'A Pelican plugin could not write its settings file to the local storage disk.',
            'lines' => Cache::get(self::CACHE)['lines'],
        ];
    }
}
