<?php

// K-B123: how long an installation of this egg usually takes comes from the cache. Redis, the usual cache on a panel
// that came from Pterodactyl, gives a cached number back as a string; the server page then answered 500 while a
// server was installing.
declare(strict_types=1);

namespace App\Models {
    class Server
    {
        public function __construct(public ?int $egg_id) {}
    }
}

namespace {
    require __DIR__.'/stubs/cache.php';
    require __DIR__.'/../src/Support/SafeCache.php';
    require __DIR__.'/../src/Server/Installation.php';

    use App\Models\Server;
    use Illuminate\Support\Facades\Cache;
    use Simplify\Core\Server\Installation;

    $failures = [];
    function check(bool $ok, string $what): void
    {
        global $failures;
        if (! $ok) {
            $failures[] = $what;
        }
    }
    function typical(mixed $cached): mixed
    {
        Cache::$store = ['simplify.install-typical.7' => $cached];
        try {
            return Installation::typical(new Server(7));
        } catch (\Throwable $e) {
            return $e::class.': '.$e->getMessage();
        }
    }

    check(typical('95') === 95, 'a time the cache gives back as a string (Redis) is a number: '.var_export(typical('95'), true));
    check(typical(95) === 95, 'a time the cache gives back as a number is kept');
    foreach (['abc', '95.5', ' 95', '-95', '4', '7201', '99999999999999999999', 95.0, true, [95]] as $broken) {
        check(typical($broken) === null, 'a broken cached time ('.json_encode($broken).') is no time: '.var_export(typical($broken), true));
    }
    check(Installation::typical(new Server(null)) === null, 'a server without an egg has no usual time');

    if ($failures) {
        foreach ($failures as $failure) {
            echo "FAIL $failure\n";
        }
        exit(1);
    }
    echo "PASS the usual installation time is a number again after the cache\n";
}
