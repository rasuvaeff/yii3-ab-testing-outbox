<?php

declare(strict_types=1);

/**
 * An exposure and an order become messages of the outbox. The storage is in memory here;
 * an application installs rasuvaeff/yii3-outbox-db. Run: php examples/basic-usage.php
 */

use Psr\Clock\ClockInterface;
use Rasuvaeff\AbTesting\AbTesting;
use Rasuvaeff\AbTesting\ConfigExperimentProvider;
use Rasuvaeff\AbTesting\Event\ConversionValue;
use Rasuvaeff\AbTesting\ExperimentProvider;
use Rasuvaeff\AbTesting\SystemClock;
use Rasuvaeff\Outbox\InMemoryStorage;
use Rasuvaeff\Outbox\StorageInterface;
use Yiisoft\Di\Container;
use Yiisoft\Di\ContainerConfig;

require __DIR__ . '/../vendor/autoload.php';

$wrapper = __DIR__ . '/../vendor/rasuvaeff/yii3-ab-testing/config';
$params = [...require $wrapper . '/params.php', ...require __DIR__ . '/../config/params.php'];
$params['rasuvaeff/yii3-ab-testing']['experiments'] = [
    'checkout' => ['variants' => ['control' => 50, 'green' => 50], 'fallbackVariant' => 'control'],
];

$container = new Container(ContainerConfig::create()->withDefinitions([
    ...require $wrapper . '/di.php',
    ...require __DIR__ . '/../config/di.php',
    ExperimentProvider::class => ConfigExperimentProvider::class,
    ClockInterface::class => SystemClock::class,
    StorageInterface::class => $storage = new InMemoryStorage(),
]));
$abTesting = $container->get(AbTesting::class);

$exposure = $abTesting->expose($abTesting->assign('checkout', 'user-1'));

if ($exposure !== null) {
    // in an application: inside the transaction that saves the order
    $abTesting->convert($exposure->receipt(), 'purchase', key: 'order-1', value: new ConversionValue(4_990, 'EUR'));
    $abTesting->convert($exposure->receipt(), 'purchase', key: 'order-1', value: new ConversionValue(4_990, 'EUR'));
    $abTesting->refund('order-1', 'refund-1', new ConversionValue(1_000, 'EUR'));
}

// the order was reported twice and is one message
foreach ($storage->findPending() as $message) {
    printf("%-18s %s\n", $message->getType(), $message->getPayload());
}
