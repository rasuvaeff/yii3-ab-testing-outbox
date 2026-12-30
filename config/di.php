<?php

declare(strict_types=1);

use Psr\Container\ContainerInterface;
use Rasuvaeff\AbTesting\Tracking\EventTracker;
use Rasuvaeff\Outbox\Outbox;
use Rasuvaeff\Yii3AbTestingOutbox\TrackerFactory;

/** @var array $params */

return [
    EventTracker::class => static fn (Outbox $outbox, ContainerInterface $container): EventTracker => (new TrackerFactory(
        outbox: $outbox,
        container: $container,
    ))->create($params['rasuvaeff/yii3-ab-testing-outbox'] ?? []),
];
