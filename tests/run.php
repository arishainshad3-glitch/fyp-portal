<?php

declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

$failures = 0;

function check(string $name, bool $condition): void
{
    global $failures;
    echo ($condition ? 'PASS' : 'FAIL') . ' ' . $name . PHP_EOL;
    if (!$condition) {
        $failures++;
    }
}

check('env() returns the default for a missing key', env('NO_SUCH_KEY', 'fallback') === 'fallback');
check('BASE_PATH points at the project root', is_file(BASE_PATH . '/composer.json'));

exit($failures === 0 ? 0 : 1);