<?php

declare(strict_types=1);

use App\Kernel;
use App\Shared\Domain\DomainError;
use App\Shifts\Application\MarkInput;
use App\Shifts\Application\MarkShift;

require dirname(__DIR__, 2).'/vendor/autoload.php';

/** @var array{string, string, string, string, string} $argv */
[, $personId, $shiftId, $siteId, $startAt] = $argv;

$kernel = new Kernel('test', true);
$kernel->boot();
$container = $kernel->getContainer()->get('test.service_container');
assert($container instanceof Symfony\Component\DependencyInjection\ContainerInterface);
$marks = $container->get(MarkShift::class);
assert($marks instanceof MarkShift);

$now = new DateTimeImmutable();
$input = new MarkInput($personId, $shiftId, 50.0, 30.0, 10.0, $now, $now);
time_sleep_until((float) $startAt);

try {
    $marks->start($input, $siteId);
    echo 'ok';
} catch (DomainError $e) {
    echo $e->reason;
}
