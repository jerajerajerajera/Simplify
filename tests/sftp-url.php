<?php

// The SFTP link in a server's ⋯ menu always names a host: Pelican's link without one gets the node's address (K-B133).
// Run: php tests/sftp-url.php
declare(strict_types=1);

require __DIR__.'/../src/Overview/SftpUrl.php';

use Simplify\Core\Overview\SftpUrl;

$failures = [];
$check = function (bool $ok, string $what) use (&$failures): void {
    if (! $ok) {
        $failures[] = $what;
    }
};

$cases = [
    ['sftp://klant.3151a9c9@:8022', 'lab-b.localhost', 'sftp://klant.3151a9c9@lab-b.localhost:8022', 'no host gets the node\'s'],
    ['sftp://klant.3151a9c9@', 'node.example.com', 'sftp://klant.3151a9c9@node.example.com', 'no host and no port'],
    ['sftp://klant.3151a9c9@:2022', '2001:db8::1', 'sftp://klant.3151a9c9@[2001:db8::1]:2022', 'an IPv6 node in brackets'],
    ['sftp://klant.3151a9c9@sftp.example.com:2022', 'node.example.com', 'sftp://klant.3151a9c9@sftp.example.com:2022', 'Pelican\'s own host stays'],
    ['sftp://klant.3151a9c9@:8022', '', null, 'no host anywhere: no link'],
    ['sftp://klant.3151a9c9@:8022', 'bad host/"x', null, 'a strange node address is never put in a link'],
    ['', 'node.example.com', null, 'no link stays no link'],
];
foreach ($cases as [$url, $host, $want, $what]) {
    $got = SftpUrl::complete($url, $host);
    $check($got === $want, "$what: ".var_export($got, true));
}

if ($failures) {
    echo "FAIL SFTP link:\n  ".implode("\n  ", $failures)."\n";
    exit(1);
}
echo "PASS the SFTP link always names a host\n";
